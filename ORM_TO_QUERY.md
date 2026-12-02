# ORM → Query
## FindIt — Pemetaan Eloquent ORM ke SQL

| Item | Keterangan |
|---|---|
| Proyek | FindIt (Laravel 13) |
| Dokumen | Penjelasan ORM dan query yang dihasilkan |
| Database | MySQL 8 (`findit`) |
| Tujuan | Menunjukkan bahwa setiap kode Eloquent punya padanan SQL yang jelas |

---

## 1. Apa itu ORM?

**ORM (Object Relational Mapping)** adalah lapisan yang menghubungkan **tabel database** dengan **class PHP**. Di Laravel namanya **Eloquent**.

| Dunia database | Dunia Laravel |
|---|---|
| Tabel `reports` | Class `App\Models\Report` |
| Baris (row) | Satu object `$report` |
| Kolom `title` | Properti `$report->title` |
| Relasi foreign key | Method `$report->category()` |
| Query SQL | Method builder Eloquent |

Contoh paling sederhana:

```php
// Eloquent
$reports = Report::where('status', 'approved')->get();

// SQL yang dijalankan
SELECT * FROM `reports` WHERE `status` = 'approved';
```

ORM **tidak menghilangkan SQL**. ORM hanya **menuliskan SQL untuk kita**. Dokumen ini membuktikannya.

---

## 2. Cara Melihat Query Asli

Ada tiga cara, semuanya bisa dipakai saat presentasi.

### Cara 1 — `toSql()` + `getBindings()`

```php
$query = Report::where('status', 'approved')->where('type', 'lost');
echo $query->toSql();
// select * from `reports` where `status` = ? and `type` = ?
print_r($query->getBindings());
// [0 => 'approved', 1 => 'lost']
```

Tanda `?` adalah **binding** — nilai dikirim terpisah agar aman dari SQL injection.

### Cara 2 — Query log

```php
use Illuminate\Support\Facades\DB;

DB::enableQueryLog();
Report::visible()->latest()->take(5)->get();
dd(DB::getQueryLog());
```

Output berisi `query`, `bindings`, dan `time` (dalam milidetik).

### Cara 3 — `DB::listen()` (melihat semua query satu halaman)

Tambahkan sementara di `app/Providers/AppServiceProvider.php` bagian `boot()`:

```php
use Illuminate\Support\Facades\DB;

public function boot(): void
{
    DB::listen(function ($query) {
        logger()->info($query->sql, ['bindings' => $query->bindings]);
    });
}
```

Lalu buka `storage/logs/laravel.log`. Setiap query yang dijalankan halaman akan tercatat.

> Untuk demo di kelas, **Cara 1** paling cepat dan tidak mengubah konfigurasi.

---

## 3. Konvensi Nama: Kenapa Tabelnya Ditebak Benar?

Eloquent memakai konvensi:

| Model | Tabel yang dicari |
|---|---|
| `Report` | `reports` (bentuk jamak) |
| `Category` | `categories` (bukan `categorys`) |
| `Location` | `locations` |
| `Claim` | `claims` |
| `HandoverTransaction` | `handover_transactions` (snake_case) |
| `User` | `users` |

Kolom `created_at` dan `updated_at` juga otomatis diisi Eloquent saat `create()` / `update()`.

Primary key diasumsikan `id`, dan foreign key diasumsikan `nama_model_id`:

- `Report::user()` → `user_id`
- `Report::category()` → `category_id`
- `HandoverTransaction::admin()` → **bukan** `admin_id` otomatis (modelnya `User`), jadi ditulis eksplisit:

```php
return $this->belongsTo(User::class, 'admin_id');
```

---

## 4. Struktur Tabel dan Relasi

```
users ──1:N──> reports          (reports.user_id)
users ──1:N──> claims           (claims.user_id)
users ──1:N──> handover_transactions (handover_transactions.admin_id)

categories ──1:N──> reports     (reports.category_id)
locations  ──1:N──> reports     (reports.location_id)

reports ──1:N──> claims         (claims.report_id)
claims  ──1:1──> handover_transactions (handover_transactions.claim_id, UNIQUE)
```

### 4.1 `belongsTo` — sisi "milik"

```php
// Report.php
public function category(): BelongsTo
{
    return $this->belongsTo(Category::class);
}
```

Dipakai:

```php
$report->category->name;
```

SQL yang dijalankan (satu query per akses bila belum di-eager load):

```sql
SELECT * FROM `categories` WHERE `id` = 2 LIMIT 1;
```

`belongsTo` mencari **satu** baris di tabel tujuan berdasarkan `category_id` milik report.

### 4.2 `hasMany` — sisi "punya banyak"

```php
// Report.php
public function claims(): HasMany
{
    return $this->hasMany(Claim::class);
}
```

Dipakai:

```php
$report->claims; // collection
```

SQL:

```sql
SELECT * FROM `claims` WHERE `report_id` = 7;
```

Perhatikan: **tidak ada JOIN**. Eloquent mengambil `report_id` dari object report, lalu membuat query kedua. Inilah sebabnya eager loading penting (bagian 8).

### 4.3 `hasOne` — sisi "punya satu"

```php
// Claim.php
public function handoverTransaction(): HasOne
{
    return $this->hasOne(HandoverTransaction::class);
}
```

SQL:

```sql
SELECT * FROM `handover_transactions` WHERE `claim_id` = 5 LIMIT 1;
```

Database juga menjaga ini dengan `UNIQUE(claim_id)`, sehingga satu klaim mustahil punya dua serah terima.

### 4.4 Relasi bertingkat (nested)

```php
$handover->claim->report->title;
```

Query berantai:

```sql
SELECT * FROM `claims` WHERE `id` = 5 LIMIT 1;
SELECT * FROM `reports` WHERE `id` = 7 LIMIT 1;
```

Bisa diringkas dengan eager loading:

```php
$handover->load('claim.report');
```

Menjadi:

```sql
SELECT * FROM `claims` WHERE `id` = 5 LIMIT 1;
SELECT * FROM `reports` WHERE `id` = 7 LIMIT 1;
```

Untuk banyak handover sekaligus, `with('claim.report')` menghasilkan query `WHERE id IN (...)` — jauh lebih sedikit.

---

## 5. CRUD Dasar: Eloquent vs SQL

### 5.1 CREATE

```php
Report::create([
    'user_id'    => 3,
    'title'      => 'Tas hitam',
    'category_id'=> 1,
    'location_id'=> 2,
    'event_date' => '2026-12-01',
    'type'       => 'lost',
    'status'     => 'pending',
]);
```

SQL:

```sql
INSERT INTO `reports`
(`user_id`, `title`, `category_id`, `location_id`, `event_date`, `type`, `status`, `updated_at`, `created_at`)
VALUES
(3, 'Tas hitam', 1, 2, '2026-12-01', 'lost', 'pending', '2026-12-02 21:00:00', '2026-12-02 21:00:00');
```

Catatan penting proyek ini: `Report` punya event `creating` yang mengisi `item_name` dari `title` (kolom legacy). Jadi insert sebenarnya juga menyertakan `item_name`.

### 5.2 READ satu baris

```php
$report = Report::findOrFail($id);
```

SQL:

```sql
SELECT * FROM `reports` WHERE `id` = 7 LIMIT 1;
```

Jika tidak ada → otomatis 404, bukan error putih.

### 5.3 READ banyak baris dengan kondisi

```php
$reports = Report::where('type', 'found')->orderByDesc('created_at')->get();
```

SQL:

```sql
SELECT * FROM `reports` WHERE `type` = 'found' ORDER BY `created_at` DESC;
```

### 5.4 UPDATE

```php
$report->update(['status' => 'approved']);
```

SQL:

```sql
UPDATE `reports`
SET `status` = 'approved', `updated_at` = '2026-12-02 21:05:00'
WHERE `id` = 7;
```

`updated_at` diisi otomatis.

### 5.5 DELETE

```php
$report->delete();
```

SQL:

```sql
DELETE FROM `reports` WHERE `id` = 7;
```

### 5.6 UPDATE massal (banyak baris sekaligus)

```php
Claim::where('report_id', 7)
    ->where('id', '!=', 5)
    ->where('status', 'pending')
    ->update(['status' => 'rejected']);
```

SQL:

```sql
UPDATE `claims`
SET `status` = 'rejected', `updated_at` = '...'
WHERE `report_id` = 7 AND `id` != 5 AND `status` = 'pending';
```

Satu query untuk semua baris — bukan looping. Ini dipakai di transaksi persetujuan klaim.

---

## 6. Query Halaman Daftar Laporan

Kode di `ReportController@index`:

```php
$query = Report::with(['category', 'location', 'user'])->latest();

if ($request->boolean('mine')) {
    $query->where('user_id', $user->id);
} elseif (! $user->isStaff()) {
    $query->visible(); // status approved / resolved
}

$query->filter($request->only(['type', 'category', 'location', 'q']))
      ->sorted($request->input('sort'));

$reports = $query->paginate(9)->withQueryString();
```

Misal siswa membuka `/reports?type=found&q=botol&sort=oldest`, maka SQL-nya:

**Query 1 — hitung total untuk pagination:**

```sql
SELECT count(*) AS aggregate
FROM `reports`
WHERE `status` IN ('approved', 'resolved')
  AND `type` = 'found'
  AND (`title` LIKE '%botol%' OR `description` LIKE '%botol%' OR `contact` LIKE '%botol%');
```

**Query 2 — ambil 9 data halaman pertama:**

```sql
SELECT *
FROM `reports`
WHERE `status` IN ('approved', 'resolved')
  AND `type` = 'found'
  AND (`title` LIKE '%botol%' OR `description` LIKE '%botol%' OR `contact` LIKE '%botol%')
ORDER BY `created_at` ASC
LIMIT 9 OFFSET 0;
```

**Query 3–5 — eager loading relasi:**

```sql
SELECT * FROM `categories` WHERE `id` IN (1, 2, 3);
SELECT * FROM `locations`  WHERE `id` IN (2, 4);
SELECT * FROM `users`      WHERE `id` IN (3, 5, 8);
```

Total 5 query untuk satu halaman, berapa pun jumlah barisnya. Tanpa `with()`, bisa jadi puluhan query (N+1).

---

## 7. Scope: Filter dan Sorting

`scopeFilter()` dan `scopeSorted()` ada di `app/Models/Report.php`. Scope membuat controller tetap pendek dan query tetap bisa dipakai ulang (halaman admin dan export Excel).

### 7.1 Filter jenis

```php
->when(filled($filters['type'] ?? null), fn ($q) => $q->where('type', $filters['type']))
```

SQL:

```sql
AND `type` = 'lost'
```

### 7.2 Filter kategori dan lokasi

```php
->when(filled($filters['category'] ?? null), fn ($q) => $q->where('category_id', $filters['category']))
->when(filled($filters['location'] ?? null), fn ($q) => $q->where('location_id', $filters['location']))
```

SQL:

```sql
AND `category_id` = 1
AND `location_id` = 3
```

### 7.3 Pencarian kata kunci

```php
->when(filled($filters['q'] ?? null), function (Builder $q) use ($filters) {
    $term = '%'.$filters['q'].'%';

    $q->where(function (Builder $w) use ($term) {
        $w->where('title', 'like', $term)
          ->orWhere('description', 'like', $term)
          ->orWhere('contact', 'like', $term);
    });
});
```

SQL (perhatikan tanda kurung, supaya `OR` tidak "bocor" ke kondisi lain):

```sql
AND (
    `title` LIKE '%tas%'
    OR `description` LIKE '%tas%'
    OR `contact` LIKE '%tas%'
)
```

### 7.4 Filter status (khusus halaman admin)

```php
->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
```

SQL:

```sql
AND `status` = 'pending'
```

### 7.5 Sorting dengan whitelist

```php
return match ($sort) {
    'oldest'         => $query->oldest(),
    'title'          => $query->orderBy('title'),
    'event_date'     => $query->orderByDesc('event_date'),
    'event_date_asc' => $query->orderBy('event_date'),
    default          => $query->latest(),
};
```

| Input user | SQL `ORDER BY` |
|---|---|
| `oldest` | `ORDER BY created_at ASC` |
| `title` | `ORDER BY title ASC` |
| `event_date` | `ORDER BY event_date DESC` |
| `event_date_asc` | `ORDER BY event_date ASC` |
| kosong / lainnya | `ORDER BY created_at DESC` |

**Kenapa whitelist?** Karena nama kolom **tidak boleh** langsung masuk ke `orderBy($request->sort)`. Kalau diteruskan mentah, user bisa menyisipkan SQL. Dengan `match`, hanya lima pilihan yang diizinkan; selain itu jatuh ke default.

### 7.6 Scope `visible()`

```php
public function scopeVisible(Builder $query): Builder
{
    return $query->whereIn('status', ['approved', 'resolved']);
}
```

SQL:

```sql
WHERE `status` IN ('approved', 'resolved')
```

Dipakai di landing page, dashboard, dan daftar laporan siswa — satu definisi, konsisten di semua tempat.

---

## 8. Eager Loading: Menghindari N+1

### Tanpa eager loading

```php
$reports = Report::visible()->take(9)->get();

foreach ($reports as $report) {
    echo $report->category->name; // 1 query per report
}
```

Query:

```sql
SELECT * FROM `reports` WHERE `status` IN ('approved','resolved') LIMIT 9;
SELECT * FROM `categories` WHERE `id` = 1 LIMIT 1;
SELECT * FROM `categories` WHERE `id` = 2 LIMIT 1;
SELECT * FROM `categories` WHERE `id` = 1 LIMIT 1;
... (9 kali)
```

Total ±10 query. Ini disebut **N+1 problem** (1 query utama + N query relasi).

### Dengan eager loading

```php
$reports = Report::with(['category', 'location', 'user'])->visible()->take(9)->get();
```

Query:

```sql
SELECT * FROM `reports` WHERE `status` IN ('approved','resolved') LIMIT 9;
SELECT * FROM `categories` WHERE `id` IN (1, 2, 3);
SELECT * FROM `locations`  WHERE `id` IN (2, 4);
SELECT * FROM `users`      WHERE `id` IN (3, 5, 8);
```

Total 4 query, tetap 4 walau datanya 100 baris. Inilah alasan `with()` dipakai di hampir semua controller.

---

## 9. `whereHas` / `orWhereHas` — Pencarian Relasi

Kode di `ClaimController@index`:

```php
$claims = Claim::with(['report.category', 'report.location', 'user', 'handoverTransaction'])
    ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
    ->when($request->filled('q'), function ($q) use ($request) {
        $term = '%'.$request->q.'%';
        $q->where(function ($w) use ($term) {
            $w->whereHas('report', fn ($r) => $r->where('title', 'like', $term))
              ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
        });
    })
    ->latest()
    ->paginate(12);
```

SQL yang dihasilkan memakai **EXISTS subquery**, bukan JOIN:

```sql
SELECT *
FROM `claims`
WHERE `status` = 'pending'
  AND (
      EXISTS (
          SELECT * FROM `reports`
          WHERE `claims`.`report_id` = `reports`.`id`
            AND `title` LIKE '%tas%'
      )
      OR EXISTS (
          SELECT * FROM `users`
          WHERE `claims`.`user_id` = `users`.`id`
            AND `name` LIKE '%tas%'
      )
  )
ORDER BY `created_at` DESC
LIMIT 12 OFFSET 0;
```

**Kenapa EXISTS, bukan JOIN?** Karena kita hanya ingin **menyaring** klaim, bukan menggandakan baris. `EXISTS` berhenti begitu menemukan satu kecocokan, jadi lebih aman dan sering lebih cepat.

---

## 10. `withCount` — Menghitung Relasi

### 10.1 Jumlah laporan per kategori (halaman data master)

```php
$items = Category::withCount('reports')->orderBy('name')->get();
```

SQL:

```sql
SELECT `categories`.*,
       (
           SELECT count(*)
           FROM `reports`
           WHERE `categories`.`id` = `reports`.`category_id`
       ) AS `reports_count`
FROM `categories`
ORDER BY `name` ASC;
```

Hasil `reports_count` ditampilkan di tabel kategori, sehingga admin tahu kategori mana yang paling banyak dipakai.

### 10.2 Jumlah laporan & klaim per user (halaman admin)

```php
$users = User::withCount(['reports', 'claims'])->paginate(12);
```

SQL:

```sql
SELECT `users`.*,
       (SELECT count(*) FROM `reports` WHERE `users`.`id` = `reports`.`user_id`) AS `reports_count`,
       (SELECT count(*) FROM `claims`  WHERE `users`.`id` = `claims`.`user_id`)  AS `claims_count`
FROM `users`
LIMIT 12 OFFSET 0;
```

---

## 11. Agregat: `count()`

```php
$lostCount = Report::visible()->where('type', 'lost')->count();
```

SQL:

```sql
SELECT count(*) AS aggregate
FROM `reports`
WHERE `status` IN ('approved', 'resolved') AND `type` = 'lost';
```

`count()` dipakai untuk kartu statistik dashboard: jumlah hilang, ditemukan, selesai, dan antrean verifikasi/klaim.

---

## 12. Transaksi Database — Persetujuan Klaim

Kode di `ClaimController@approve`:

```php
DB::transaction(function () use ($claim) {
    $claim->update(['status' => 'approved', 'admin_note' => null]);

    Claim::where('report_id', $claim->report_id)
        ->where('id', '!=', $claim->id)
        ->where('status', 'pending')
        ->update([
            'status' => 'rejected',
            'admin_note' => 'Barang sudah diklaim oleh pengguna lain.',
        ]);

    $claim->report->update(['status' => 'resolved']);
});
```

Urutan SQL sebenarnya:

```sql
START TRANSACTION;

-- 1. Setujui klaim yang dipilih
UPDATE `claims`
SET `status` = 'approved', `admin_note` = NULL, `updated_at` = '2026-12-02 21:10:00'
WHERE `id` = 5;

-- 2. Tolak klaim lain pada laporan yang sama
UPDATE `claims`
SET `status` = 'rejected',
    `admin_note` = 'Barang sudah diklaim oleh pengguna lain.',
    `updated_at` = '2026-12-02 21:10:00'
WHERE `report_id` = 7 AND `id` != 5 AND `status` = 'pending';

-- 3. Tandai laporan selesai
UPDATE `reports`
SET `status` = 'resolved', `updated_at` = '2026-12-02 21:10:00'
WHERE `id` = 7;

COMMIT;
```

Jika salah satu gagal (misalnya koneksi putus di tengah), Laravel menjalankan:

```sql
ROLLBACK;
```

Semua perubahan dibatalkan. Tidak akan ada kondisi "klaim sudah disetujui tapi laporan masih aktif".

**Tiga tabel yang terlibat:** `claims` (2 update) dan `reports` (1 update). Total 3 operasi tulis dalam satu transaksi.

---

## 13. Transaksi Database — Serah Terima

Kode di `HandoverTransactionController@store`:

```php
$handover = DB::transaction(function () use ($data, $claim, $request) {
    $handover = HandoverTransaction::create([
        'claim_id'      => $claim->id,
        'admin_id'      => $request->user()->id,
        'receiver_name' => $data['receiver_name'],
        'handover_date' => $data['handover_date'],
        'proof_image'   => $data['proof_image'] ?? null,
        'notes'         => $data['notes'] ?? null,
    ]);

    $claim->update(['status' => 'completed']);
    $claim->report->update(['status' => 'resolved']);

    return $handover;
});
```

Urutan SQL:

```sql
START TRANSACTION;

-- 1. Catat serah terima
INSERT INTO `handover_transactions`
(`claim_id`, `admin_id`, `receiver_name`, `handover_date`, `proof_image`, `notes`, `created_at`, `updated_at`)
VALUES
(5, 1, 'Rani Putri', '2026-12-02 10:30:00', 'handovers/bukti.jpg', 'Diserahkan di ruang BK', '...', '...');

-- 2. Klaim selesai
UPDATE `claims`
SET `status` = 'completed', `updated_at` = '...'
WHERE `id` = 5;

-- 3. Laporan selesai
UPDATE `reports`
SET `status` = 'resolved', `updated_at` = '...'
WHERE `id` = 7;

COMMIT;
```

**Tiga tabel:** `handover_transactions` (insert), `claims` (update), `reports` (update).

### 13.1 Pembatalan serah terima

```php
DB::transaction(function () use ($handover) {
    $claim = $handover->claim;
    $handover->delete();
    $claim->update(['status' => 'approved']);
    $claim->report->update(['status' => 'resolved']);
});
```

SQL:

```sql
START TRANSACTION;

DELETE FROM `handover_transactions` WHERE `id` = 1;

UPDATE `claims`
SET `status` = 'approved', `updated_at` = '...'
WHERE `id` = 5;

UPDATE `reports`
SET `status` = 'resolved', `updated_at` = '...'
WHERE `id` = 7;

COMMIT;
```

---

## 14. Query Export Excel

Kode di `ExportController`:

```php
private function query(Request $request)
{
    return Report::query()
        ->filter($request->only(['type', 'status', 'category', 'location', 'q']))
        ->sorted($request->input('sort'));
}
```

Artinya **export memakai filter yang sama** dengan tabel di layar. Guru memfilter `status=pending` lalu klik Excel, isinya hanya laporan pending.

```php
return Excel::download(
    new ReportsExport($query),
    'laporan-findit-'.now()->format('Ymd-His').'.xlsx'
);
```

`ReportsExport` memakai `FromQuery`, jadi Maatwebsite membaca data **per chunk** (potongan) agar hemat memori. Query intinya:

```sql
SELECT * FROM `reports`
WHERE ...filter...
ORDER BY `id` ASC
LIMIT 1000 OFFSET 0;
```

Lalu `map()` mengubah setiap baris menjadi kolom Excel:

```php
return [
    $report->id,
    $report->type_label,
    $report->title,
    $report->status_label,
    $report->category?->name ?? '-',
    $report->location?->name ?? '-',
    optional($report->event_date)->format('d/m/Y'),
    $report->user?->name ?? '-',
    $report->contact ?? '-',
    $report->description ?? '-',
];
```

`$report->category?->name` memakai relasi yang sudah di-eager load, jadi tidak menambah query per baris.

---

## 15. Query Builder & SQL Mentah (Sebagai Pembanding)

ORM bukan satu-satunya cara. Kadang Query Builder atau SQL mentah lebih jelas untuk laporan.

### 15.1 Query Builder

```php
use Illuminate\Support\Facades\DB;

$rows = DB::table('reports')
    ->join('categories', 'categories.id', '=', 'reports.category_id')
    ->select('reports.title', 'categories.name as kategori')
    ->where('reports.status', 'approved')
    ->get();
```

SQL:

```sql
SELECT `reports`.`title`, `categories`.`name` AS `kategori`
FROM `reports`
INNER JOIN `categories` ON `categories`.`id` = `reports`.`category_id`
WHERE `reports`.`status` = 'approved';
```

### 15.2 SQL mentah dengan binding

```php
$rows = DB::select(
    'SELECT title, status FROM reports WHERE type = ? AND status = ?',
    ['found', 'approved']
);
```

SQL:

```sql
SELECT title, status FROM reports WHERE type = 'found' AND status = 'approved';
```

### 15.3 Kapan memakai apa?

| Kebutuhan | Pilihan |
|---|---|
| CRUD + relasi + validasi | **Eloquent** (dipakai proyek ini) |
| Laporan statistik kompleks, join banyak tabel | Query Builder |
| Query yang butuh fungsi SQL khusus | `DB::raw` / `DB::select` dengan binding |

---

## 16. Perbandingan Cepat ORM vs SQL

| Kode Eloquent | SQL |
|---|---|
| `Report::all()` | `SELECT * FROM reports` |
| `Report::find(7)` | `SELECT * FROM reports WHERE id = 7 LIMIT 1` |
| `Report::where('status','approved')->get()` | `SELECT * FROM reports WHERE status = 'approved'` |
| `Report::create([...])` | `INSERT INTO reports (...) VALUES (...)` |
| `$report->update([...])` | `UPDATE reports SET ... WHERE id = ?` |
| `$report->delete()` | `DELETE FROM reports WHERE id = ?` |
| `$report->category` | `SELECT * FROM categories WHERE id = ? LIMIT 1` |
| `$report->claims` | `SELECT * FROM claims WHERE report_id = ?` |
| `Report::with('category')->get()` | 2 query: reports + `categories WHERE id IN (...)` |
| `Report::withCount('claims')` | `SELECT ..., (SELECT count(*) ...) AS claims_count` |
| `$report->claims()->create([...])` | `INSERT INTO claims (report_id, ...) VALUES (...)` |
| `DB::transaction(fn () => ...)` | `START TRANSACTION ... COMMIT / ROLLBACK` |
| `->paginate(9)` | `SELECT count(*) ...` lalu `... LIMIT 9 OFFSET 0` |

---

## 17. Latihan Demo di Depan Guru (5 Menit)

Jalankan di terminal proyek:

```bash
php artisan tinker
```

Lalu ketik satu per satu:

```php
// 1. Lihat SQL tanpa menjalankan
Report::where('status', 'approved')->where('type', 'lost')->toSql();

// 2. Lihat nilai binding
Report::where('status', 'approved')->where('type', 'lost')->getBindings();

// 3. Lihat query yang benar-benar jalan
DB::enableQueryLog();
Report::with(['category','location','user'])->visible()->take(3)->get();
DB::getQueryLog();

// 4. Bandingkan dengan Query Builder
DB::table('reports')->where('status','approved')->toSql();

// 5. Hitung relasi
Category::withCount('reports')->orderByDesc('reports_count')->take(3)->get();
```

Kalimat yang bisa diucapkan:

> "Saya tidak menulis SQL-nya secara manual di controller. Saya memakai Eloquent, lalu saya bisa membuktikan query yang dijalankan dengan `toSql()` dan `getQueryLog()`. Contohnya `Report::visible()` menghasilkan `WHERE status IN ('approved','resolved')`. Untuk transaksi, saya membungkus tiga operasi tulis dengan `DB::transaction`, sehingga kalau satu gagal, semuanya di-rollback."

---

## 18. Pertanyaan Guru yang Mungkin Muncul

**1. "Di mana query SQL-nya ditulis?"**
Di model dan controller memakai Eloquent. SQL asli bisa dilihat dengan `toSql()`, `getBindings()`, atau `DB::getQueryLog()`.

**2. "Apa bedanya `belongsTo` dan `hasMany`?"**
`belongsTo` = tabel ini menyimpan foreign key, mencari satu induk (`report->category`). `hasMany` = tabel lain menyimpan foreign key, mencari banyak anak (`report->claims`).

**3. "Kenapa pakai `with()`?"**
Mencegah N+1. Tanpa `with()`, 9 laporan bisa menghasilkan 10+ query. Dengan `with()`, relasi diambil sekali lewat `WHERE id IN (...)`.

**4. "Kenapa sorting pakai `match`, bukan langsung `orderBy($request->sort)`?"**
Keamanan. Nama kolom dari user tidak boleh masuk ke SQL. `match` membatasi hanya pilihan yang diizinkan (whitelist).

**5. "Kenapa transaksi penting?"**
Karena satu aksi mengubah beberapa tabel. Tanpa transaksi, bisa terjadi data setengah jadi. Transaksi menjamin semua berhasil atau semua dibatalkan.

**6. "Apa itu binding `?`?"**
Nilai dikirim terpisah dari perintah SQL, sehingga user tidak bisa menyisipkan perintah berbahaya (SQL injection).

**7. "Kenapa export isinya sama dengan filter di layar?"**
Karena `ExportController` memanggil `scopeFilter()` dan `scopeSorted()` yang sama dengan halaman daftar. Satu sumber logika, tidak ada duplikasi.

**8. "Apa fungsi `withCount`?"**
Menambahkan kolom hitungan relasi lewat subquery, tanpa mengambil seluruh baris relasi. Dipakai untuk tabel kategori dan tabel pengguna di area admin.

---

## 19. Ringkasan Satu Paragraf (Untuk Hafalan)

> FindIt memakai Eloquent ORM. Setiap model terhubung ke tabel lewat konvensi nama. Relasi ditulis dengan `belongsTo`, `hasMany`, dan `hasOne`. CRUD memakai `create`, `update`, `delete`, dan `findOrFail`. Daftar laporan memakai scope `filter()` untuk jenis/kategori/lokasi/kata kunci, scope `sorted()` dengan whitelist untuk urutan, dan scope `visible()` untuk membatasi status. Relasi dimuat dengan `with()` agar tidak N+1. Pencarian relasi memakai `whereHas` yang menghasilkan `EXISTS`. Statistik memakai `count()` dan `withCount()`. Dua alur penting memakai `DB::transaction`: persetujuan klaim (2 update di `claims` + 1 update di `reports`) dan serah terima (insert `handover_transactions` + update `claims` + update `reports`). Export Excel memakai scope filter yang sama, sehingga hasil unduhan selalu sesuai tampilan.
