# Penjelasan Kode Proyek FindIt

Dokumen ini menjelaskan **semua bagian kode** yang ada di proyek FindIt, disusun agar mudah dipresentasikan ke guru. Urutannya: gambaran umum → database → model → routing/middleware → controller per fitur → tampilan → keamanan → perbaikan bug → cara uji → skenario demo → kemungkinan pertanyaan.

---

## 1. Gambaran Umum

**FindIt** adalah website lost & found (barang hilang & temuan) untuk lingkungan sekolah.

**Teknologi yang dipakai:**

| Bagian | Teknologi |
|---|---|
| Framework | Laravel 13 (PHP 8.3) |
| Database | MySQL (development), SQLite in-memory (testing) |
| Tampilan | Blade Template + CSS sendiri (`public/css/findit.css`) |
| Export Excel | `maatwebsite/excel` |
| QR Code | `simplesoftwareio/simple-qrcode` (package tambahan) |

**Pola arsitektur: MVC (Model–View–Controller)**

```
Browser
  │  request (klik / submit form)
  ▼
routes/web.php  ──►  Middleware (auth, role)  ──►  Controller
                                                      │
                                          ┌───────────┴───────────┐
                                          ▼                       ▼
                                       Model (Eloquent)        View (Blade)
                                          │                       │
                                          ▼                       ▼
                                       MySQL                  HTML + CSS
```

Alur singkatnya:
1. User membuka URL → Laravel mencocokkan di `routes/web.php`.
2. Middleware mengecek apakah user sudah login dan role-nya boleh.
3. Controller memproses logika (validasi, simpan ke database lewat Model).
4. Controller mengembalikan View (Blade) yang dirender menjadi HTML.

---

## 2. Peta File Penting

| File / Folder | Isi & fungsi |
|---|---|
| `routes/web.php` | Semua daftar URL aplikasi dan middleware-nya |
| `bootstrap/app.php` | Pendaftaran alias middleware `role` dan `admin` |
| `app/Http/Middleware/RoleMiddleware.php` | Pengecek hak akses berdasarkan role |
| `app/Models/User.php` | Model pengguna + relasi + helper role |
| `app/Models/Report.php` | Model laporan + relasi + filter + sorting + label |
| `app/Models/Claim.php` | Model klaim barang |
| `app/Models/HandoverTransaction.php` | Model serah terima barang |
| `app/Models/Category.php`, `Location.php` | Model data master |
| `app/Http/Controllers/AuthController.php` | Login, register, logout |
| `app/Http/Controllers/ReportController.php` | CRUD laporan + filter/sort + upload foto |
| `app/Http/Controllers/ClaimController.php` | Klaim + approve/reject (transaksi) |
| `app/Http/Controllers/HandoverTransactionController.php` | Serah terima (transaksi) + bukti cetak + QR |
| `app/Http/Controllers/ExportController.php` | Export laporan ke Excel |
| `app/Exports/ReportsExport.php` | Definisi kolom file Excel |
| `app/Http/Controllers/AdminController.php` | Kelola & verifikasi laporan |
| `app/Http/Controllers/VerificationController.php` | Halaman verifikasi laporan pending |
| `app/Http/Controllers/CategoryController.php` | CRUD kategori (data master) |
| `app/Http/Controllers/LocationController.php` | CRUD lokasi (data master) |
| `app/Http/Controllers/UserController.php` | CRUD pengguna (khusus admin) |
| `app/Http/Controllers/DashboardController.php` | Statistik ringkasan dashboard |
| `app/Http/Controllers/LandingController.php` | Halaman beranda publik |
| `database/migrations/*` | Struktur tabel database |
| `database/seeders/DatabaseSeeder.php` | Data demo (akun, kategori, laporan) |
| `resources/views/*` | Semua tampilan Blade |
| `resources/views/layouts/app.blade.php` | Layout utama (sidebar, topbar, alert) |
| `resources/views/components/icon.blade.php` | Komponen ikon SVG |
| `public/css/findit.css` | Seluruh desain tampilan (design system) |
| `tests/Feature/FindItSmokeTest.php` | Pengujian otomatis fitur utama |

---

## 3. Database dan Relasi Tabel

### 3.1 Tabel utama

**users** (pengguna)
- `id`, `name`, `email`, `password`
- `role` → `admin` / `guru` / `siswa`
- `nis_nip` (unik), `class_name`
- `timestamps`

**categories** (kategori barang) dan **locations** (lokasi)
- `id`, `name`, `description`, `timestamps`

**reports** (laporan barang)
- `id`, `user_id` (pelapor), `type` (`lost`/`found`), `title`, `description`
- `category_id`, `location_id`, `event_date`, `photo`, `contact`
- `status` (`pending`/`approved`/`rejected`/`resolved`), `admin_note`

**claims** (klaim barang)
- `id`, `report_id`, `user_id` (pengklaim), `message`, `admin_note`
- `status` (`pending`/`approved`/`rejected`/`completed`)

**handover_transactions** (serah terima)
- `id`, `claim_id` (**unik**), `admin_id`, `receiver_name`, `handover_date`, `proof_image`, `notes`

### 3.2 Relasi antar tabel (syarat no. 5)

```
users 1 ──── N reports        (satu user punya banyak laporan)
users 1 ──── N claims         (satu user punya banyak klaim)
users 1 ──── N handover_transactions (sebagai admin pencatat)

categories 1 ──── N reports
locations  1 ──── N reports

reports 1 ──── N claims
claims  1 ──── 1 handover_transactions
```

Di kode, relasi ditulis di Model:

```php
// User.php
public function reports(): HasMany { return $this->hasMany(Report::class); }
public function claims(): HasMany  { return $this->hasMany(Claim::class); }

// Report.php
public function user(): BelongsTo     { return $this->belongsTo(User::class); }
public function category(): BelongsTo { return $this->belongsTo(Category::class); }
public function claims(): HasMany     { return $this->hasMany(Claim::class); }

// Claim.php
public function report(): BelongsTo            { return $this->belongsTo(Report::class); }
public function handoverTransaction(): HasOne  { return $this->hasOne(HandoverTransaction::class); }
```

**Cara menjelaskan:** `belongsTo` = tabel ini menyimpan foreign key (milik siapa), `hasMany` = tabel lain yang menyimpan foreign key ke tabel ini (punya banyak), `hasOne` = hanya satu (satu klaim hanya punya satu serah terima).

### 3.3 Migrations

Migration adalah file PHP untuk membuat/mengubah struktur tabel, sehingga database bisa dibangun ulang dengan perintah `php artisan migrate` tanpa membuat tabel manual.

Migration penting yang ditambahkan/diperbaiki:

| Migration | Fungsi |
|---|---|
| `2026_12_02_000004_create_reports_table.php` | Menyesuaikan tabel `reports` lama ke desain baru + memindahkan data lama (`hilang`→`lost`, `published`→`approved`) |
| `2026_12_02_000005_fix_reports_legacy_columns.php` | Membuat kolom lama `item_name`/`item_photo` boleh kosong (sebelumnya NOT NULL dan membuat insert gagal) |
| `2026_12_02_000006_expand_claims_status.php` | Mengubah `claims.status` dari ENUM menjadi VARCHAR agar bisa menyimpan status `completed` |
| `2026_11_28_115121_add_school_data_to_users_table.php` | Menambah `role`, `nis_nip`, `class_name` |
| `..._create_claims_table.php` | Tabel klaim + foreign key ke reports & users |
| `..._create_handover_transactions_table.php` | Tabel serah terima, `claim_id` UNIQUE agar tidak dobel |

### 3.4 Seeder

`database/seeders/DatabaseSeeder.php` mengisi data awal dengan `firstOrCreate`, artinya **aman dijalankan berulang** (tidak menggandakan data). Isinya: 3 akun demo (admin/guru/siswa), 6 kategori, 6 lokasi, dan 8 laporan contoh.

---

## 4. Model (Eloquent ORM) — Syarat no. 4

Eloquent adalah ORM Laravel: tabel diwakili class, baris diwakili object.

Contoh paling sederhana:
```php
Report::create([...]);        // INSERT
Report::where('type','lost')->get(); // SELECT
$report->update([...]);       // UPDATE
$report->delete();            // DELETE
```

### 4.1 `$fillable` (mass assignment)
```php
protected $fillable = ['user_id','type','title',...];
```
Hanya kolom yang terdaftar yang boleh diisi massal dari input. Ini mencegah user nakal mengirim kolom sensitif (mis. `role`) lewat form.

### 4.2 `$casts`
```php
protected $casts = ['event_date' => 'date'];
```
Otomatis mengubah string database menjadi objek tanggal, sehingga bisa `->format()` / `->translatedFormat()`.

### 4.3 Scope untuk filter (syarat: Filter)
```php
public function scopeFilter(Builder $query, array $filters): Builder
{
    return $query
        ->when(filled($filters['type'] ?? null), fn ($q) => $q->where('type', $filters['type']))
        ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
        ->when(filled($filters['category'] ?? null), fn ($q) => $q->where('category_id', $filters['category']))
        ->when(filled($filters['location'] ?? null), fn ($q) => $q->where('location_id', $filters['location']))
        ->when(filled($filters['q'] ?? null), function (Builder $q) use ($filters) {
            $term = '%'.$filters['q'].'%';
            $q->where(fn ($w) => $w->where('title','like',$term)
                                ->orWhere('description','like',$term)
                                ->orWhere('contact','like',$term));
        });
}
```
`when()` hanya menambahkan kondisi jika nilainya ada. Jadi satu method bisa menangani banyak kombinasi filter. Dipakai di controller dengan `->filter($request->only([...]))`.

### 4.4 Scope untuk sorting (syarat: Sorting)
```php
public function scopeSorted(Builder $query, ?string $sort): Builder
{
    return match ($sort) {
        'oldest' => $query->oldest(),
        'title' => $query->orderBy('title'),
        'event_date' => $query->orderByDesc('event_date'),
        'event_date_asc' => $query->orderBy('event_date'),
        default => $query->latest(),
    };
}
```
Memakai `match` + whitelist. **Kenapa whitelist?** Karena nama kolom sorting tidak boleh langsung diambil dari input user (bisa jadi SQL injection). Hanya nilai yang sudah ditentukan yang diterima.

### 4.5 Scope `visible`
```php
public function scopeVisible(Builder $query): Builder
{
    return $query->whereIn('status', ['approved', 'resolved']);
}
```
Laporan yang belum diverifikasi (`pending`) atau ditolak tidak boleh tampil ke siswa lain.

### 4.6 Accessor (kolom virtual)
```php
public function getPhotoUrlAttribute(): ?string
{
    return $this->photo ? asset('storage/'.$this->photo) : null;
}

public function getTypeLabelAttribute(): string
{
    return self::TYPE_LABELS[$this->normalizedType()] ?? ...;
}
```
Bisa dipanggil di Blade sebagai `$report->photo_url`, `$report->type_label`, `$report->status_label`.

### 4.7 `booted()` — sinkronisasi kolom lama
```php
static::creating(function (self $report) {
    if (blank($report->item_name)) {
        $report->item_name = $report->title;
    }
});
```
Tabel lama masih punya kolom `item_name` yang wajib diisi. Hook ini otomatis mengisinya dari `title` setiap kali laporan baru dibuat, tanpa mengubah form.

### 4.8 Helper role di `User`
```php
public function isAdmin(): bool { return $this->role === 'admin'; }
public function isStaff(): bool { return in_array($this->role, ['admin','guru'], true); }
public function getRoleLabelAttribute(): string { ... }
public function getInitialsAttribute(): string { ... } // untuk avatar "DS"
```

---

## 5. Routing dan Middleware — Syarat no. 2

### 5.1 Isi `routes/web.php`

```php
Route::get('/', LandingController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', ...)->name('login');
    Route::post('/login', ...);
    Route::get('/register', ...)->name('register');
    Route::post('/register', ...);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('reports', ReportController::class)->only([...]);

    Route::middleware('role:admin,guru')->prefix('admin')->name('admin.')->group(function () {
        // kelola laporan, verifikasi, kategori, lokasi, klaim, serah terima, export
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show','create']);
    });
});
```

Penjelasan:
- `guest` → hanya untuk yang **belum** login (halaman login/register).
- `auth` → wajib login.
- `role:admin,guru` → hanya admin dan guru.
- `role:admin` → khusus admin (manajemen pengguna).
- `prefix('admin')` → semua URL diawali `/admin`.
- `name('admin.')` → semua nama route diawali `admin.` (contoh `admin.reports.index`).
- `Route::resource` otomatis membuat 7 route CRUD standar (index/create/store/show/edit/update/destroy).

### 5.2 `RoleMiddleware`

```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = $request->user();

    abort_unless($user !== null, 401);

    if (! in_array($user->role, $roles, true)) {
        abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
    }

    return $next($request);
}
```

Cara kerja:
1. Ambil user yang sedang login.
2. Kalau belum login → 401.
3. Kalau role tidak ada di daftar yang diizinkan → **403 Forbidden**.
4. Kalau boleh → lanjut ke controller (`$next($request)`).

`string ...$roles` adalah variadic parameter: `role:admin,guru` akan masuk sebagai `['admin','guru']`.

### 5.3 Pendaftaran alias middleware

`bootstrap/app.php`:
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'admin' => \App\Http\Middleware\AdminMiddleware::class,
        'role'  => \App\Http\Middleware\RoleMiddleware::class,
    ]);
})
```
Alias membuat middleware bisa dipanggil singkat dengan `'role'`, bukan nama class panjang.

**Pembuktian saat presentasi:** login sebagai siswa, buka `/admin/laporan` → muncul halaman 403. Login sebagai guru/admin → berhasil.

---

## 6. Autentikasi (Login & Register) — Syarat no. 1

`app/Http/Controllers/AuthController.php`

### 6.1 Login
```php
$credentials = $request->validate([
    'email' => ['required','email'],
    'password' => ['required'],
]);

if (! Auth::attempt($credentials, $request->boolean('remember'))) {
    return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
}

$request->session()->regenerate();
return redirect()->intended(route('dashboard'));
```
- `Auth::attempt()` mencocokkan email + password (password dicek dengan hash).
- `session()->regenerate()` mencegah **session fixation**.
- `intended()` mengembalikan user ke halaman yang tadi ingin dibuka sebelum login.

### 6.2 Register
```php
$data = $request->validate([
    'name' => ['required','string','max:80'],
    'email' => ['required','email','max:120','unique:users,email'],
    'nis_nip' => ['nullable','string','max:30','unique:users,nis_nip'],
    'class_name' => ['nullable','string','max:50'],
    'role' => ['required', Rule::in(['siswa','guru'])],
    'password' => ['required','string','min:8','confirmed'],
]);

$data['role'] = $data['role'] === 'guru' ? 'guru' : 'siswa';
$user = User::create($data);
Auth::login($user);
```
- Validasi `unique:users,email` mencegah email ganda.
- `confirmed` memastikan `password_confirmation` sama.
- **Penting:** role saat register hanya boleh `siswa` atau `guru`. Role `admin` **tidak boleh** dibuat lewat form publik — ini keputusan keamanan.
- Password otomatis di-hash oleh cast di model User:
```php
protected function casts(): array {
    return ['password' => 'hashed', ...];
}
```

### 6.3 Logout
```php
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();
```

---

## 7. Penjelasan Controller per Fitur

### 7.1 `ReportController` — CRUD + Filter + Sorting + Upload

**`index()`** — daftar laporan
```php
$query = Report::with(['category','location','user'])->latest();

if ($request->boolean('mine')) {
    $query->where('user_id', $user->id);       // tab "Laporan Saya"
} elseif (! $user->isStaff()) {
    $query->visible();                          // siswa hanya lihat yang approved/resolved
}

$query->filter($request->only(['type','category','location','q']))
      ->sorted($request->input('sort'));

return view('reports.index', [
    'reports' => $query->paginate(9)->withQueryString(),
    ...
]);
```
- `with()` = eager loading relasi, mencegah **N+1 query**.
- `withQueryString()` = saat pindah halaman pagination, filter tetap terbawa.

**`store()`** — simpan laporan
```php
$data = $this->validated($request);
if ($request->hasFile('photo')) {
    $data['photo'] = $request->file('photo')->store('reports', 'public');
}
$data['user_id'] = $request->user()->id;
$data['status'] = $request->user()->isStaff() ? 'approved' : 'pending';
Report::create($data);
```
- Foto disimpan ke `storage/app/public/reports`, lalu diakses lewat symlink `public/storage`.
- Laporan siswa otomatis `pending` (harus diverifikasi), laporan guru/admin langsung `approved`.

**`show()`** — detail + aturan akses
```php
abort_unless(
    in_array($report->normalizedStatus(), ['approved','resolved']) ||
    $isOwner || $user->isStaff(),
    404
);
 ...
'canClaim' => ! $isOwner
    && $report->normalizedStatus() === 'approved'
    && ! $report->claims->where('user_id', $user->id)->whereIn('status',['pending','approved'])->count(),
```
- Laporan `pending`/`rejected` hanya bisa dilihat pemilik atau staff.
- Tombol klaim disembunyikan kalau: laporan milik sendiri, status belum approved, atau sudah pernah klaim.

**`edit/update/destroy/resolve`** memakai `authorizeManage()`:
```php
abort_unless($report->user_id === $request->user()->id || $request->user()->isStaff(), 403);
```
Jadi hanya pemilik atau staff yang boleh mengubah/menghapus.

Saat update foto, foto lama dihapus dulu (`Storage::disk('public')->delete(...)`) agar tidak menumpuk file sampah.

**Validasi** (`validated()`):
```php
'type' => 'required|in:lost,found',
'title' => 'required|string|max:120',
'category_id' => 'required|exists:categories,id',
'location_id' => 'required|exists:locations,id',
'event_date' => 'required|date|before_or_equal:today',
'photo' => 'nullable|image|max:3072',
```
`exists` memastikan ID kategori/lokasi benar-benar ada di database.

---

### 7.2 `ClaimController` — Klaim Barang

**`store()`** (siswa mengajukan klaim)
```php
abort_if($report->user_id === $user->id, 403);           // tidak bisa klaim laporan sendiri
abort_unless($report->normalizedStatus() === 'approved', 403); // hanya laporan aktif
$request->validate(['message' => ['required','string','max:500']]);

$already = $report->claims()->where('user_id',$user->id)
    ->whereIn('status',['pending','approved'])->exists();
if ($already) return back()->with('success', 'Klaim kamu sudah dikirim.');

$report->claims()->create(['user_id'=>$user->id,'message'=>..., 'status'=>'pending']);
```

**`approve()`** — ini **transaksi 3 tabel** (syarat no. 6), dijelaskan detail di bagian 8.

**`reject()`** — menolak klaim + menyimpan alasan (`admin_note`).

**`index()`** — daftar klaim untuk admin/guru, bisa difilter status dan dicari berdasarkan judul barang/nama pengklaim memakai `whereHas`:
```php
$q->whereHas('report', fn ($r) => $r->where('title','like',$term))
  ->orWhereHas('user', fn ($u) => $u->where('name','like',$term));
```

---

### 7.3 `HandoverTransactionController` — Serah Terima

**`store()`** — mencatat serah terima + **transaksi 3 tabel** + validasi:
```php
$claim = Claim::with('report')->findOrFail($data['claim_id']);
abort_unless($claim->status === 'approved', 403);
abort_if($claim->handoverTransaction()->exists(), 403); // tidak boleh dobel
```
Setelah transaksi selesai, user diarahkan ke halaman bukti serah terima:
```php
return redirect()->route('admin.handovers.receipt', $handover);
```

**`receipt()`** — menampilkan bukti serah terima yang siap dicetak:
```php
$qr = QrCode::format('svg')->size(150)->margin(1)
    ->generate(route('reports.show', $handover->claim->report));

return view('handovers.receipt', [
    'handover' => $handover,
    'qr' => $qr,
]);
```
- `QrCode` membuat QR berisi URL detail laporan.
- `view()` merender `handovers/receipt.blade.php` menjadi halaman HTML.
- Halaman punya tombol **Cetak / Simpan PDF** yang memanggil `window.print()` bawaan browser.
- Jadi bukti tetap bisa disimpan sebagai PDF, tetapi tanpa package dompdf.

**`destroy()`** — membatalkan serah terima, juga memakai transaksi (hapus handover + kembalikan status klaim & laporan).

**`index()`** — daftar serah terima + hanya menampilkan klaim `approved` yang **belum** punya handover:
```php
Claim::where('status','approved')
    ->whereDoesntHave('handoverTransaction')
    ->get();
```

---

### 7.4 Export Excel — Syarat no. 7

**`ExportController`**
```php
public function reportsExcel(Request $request) {
    $query = $this->query($request)->with(['user','category','location']);
    return Excel::download(new ReportsExport($query), 'laporan-findit-....xlsx');
}

private function query(Request $request) {
    return Report::query()
        ->filter($request->only(['type','status','category','location','q']))
        ->sorted($request->input('sort'));
}
```
Kelebihan: **filter dan sorting yang sedang aktif juga ikut ter-export**, karena `query()` memakai scope yang sama dengan halaman daftar.

**`ReportsExport`** mengimplementasikan interface dari Maatwebsite:
- `FromQuery` → sumber data berupa query (hemat memori, dibaca per chunk).
- `WithHeadings` → baris judul kolom.
- `WithMapping` → mengubah setiap baris model menjadi array kolom.
- `ShouldAutoSize` → lebar kolom otomatis.
- `WithTitle` → nama sheet.

```php
public function map(mixed $report): array {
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
}
```

---

### 7.5 Data Master — Kategori & Lokasi — Syarat no. 3

`CategoryController` dan `LocationController` sengaja memakai **satu view yang sama** (`admin/master.blade.php`) agar tidak duplikasi kode.

Controller mengirim parameter:
```php
return view('admin.master', [
    'title' => 'Kategori',
    'subtitle' => 'Kelompokkan barang agar mudah dicari.',
    'icon' => 'tag',
    'items' => Category::withCount('reports')->orderBy('name')->get(),
    'base' => 'admin.categories',  // dipakai untuk route store/update/destroy
    'label' => 'kategori',
    'editing' => $category,        // hanya saat edit
]);
```

Di view, route dibentuk dinamis:
```blade
{{ $editing ? route($base.'.update', $editing) : route($base.'.store') }}
```

Validasi update mengabaikan ID sendiri:
```php
'unique:categories,name,'.$category->id
```
Artinya nama boleh tetap sama saat edit, tapi tidak boleh sama dengan kategori lain.

`withCount('reports')` menampilkan jumlah laporan per kategori tanpa query tambahan berulang.

---

### 7.6 `UserController` — Manajemen Pengguna (khusus admin)

- `index()`: filter role, pencarian nama/email, sorting, pagination, plus `withCount(['reports','claims'])`.
- `store()`: validasi + `User::create()` (password otomatis di-hash oleh cast).
- `update()`: password opsional — kalau kosong, kolom password tidak diubah:
```php
if (blank($data['password'] ?? null)) {
    unset($data['password']);
}
```
- `destroy()`: admin **tidak boleh menghapus akunnya sendiri**:
```php
abort_if($request->user()->id === $user->id, 403);
```

---

### 7.7 `DashboardController` — Statistik Ringkasan

```php
$visible = Report::visible();
$lostCount = (clone $visible)->where('type','lost')->count();
$foundCount = (clone $visible)->where('type','found')->count();
$resolvedCount = Report::where('status','resolved')->count();

$pendingCount = $user->isStaff() ? Report::where('status','pending')->count() : 0;
$pendingClaims = $user->isStaff() ? Claim::where('status','pending')->count() : 0;
```
- `clone` dipakai karena query builder bersifat mutable; clone mencegah query pertama “mengotori” query berikutnya.
- Siswa melihat statistik umum + jumlah laporan sendiri; staff melihat tambahan jumlah pending.
- Dashboard sengaja tidak memakai grafik; cukup kartu statistik, notifikasi antrean, dan daftar laporan terbaru.

---

### 7.8 Controller lain

- **`LandingController`** (`__invoke`): kalau sudah login → redirect dashboard; kalau belum → tampilkan landing dengan statistik publik + 3 laporan terbaru.
- **`AdminController`**: daftar semua laporan + filter/sort + approve/reject.
- **`VerificationController`**: khusus laporan `pending`, approve/reject dengan catatan.

---

## 8. Transaksi Database 2+ Tabel — Syarat no. 6

Transaksi (`DB::transaction`) menjamin **semua perintah berhasil, atau semua dibatalkan (rollback)**. Kalau satu gagal, database tidak setengah-setengah.

### 8.1 Approve klaim — 3 tabel sekaligus

```php
DB::transaction(function () use ($claim) {
    // 1. claims: setujui klaim terpilih
    $claim->update(['status' => 'approved', 'admin_note' => null]);

    // 2. claims: tolak klaim lain pada laporan yang sama
    Claim::where('report_id', $claim->report_id)
        ->where('id', '!=', $claim->id)
        ->where('status', 'pending')
        ->update(['status' => 'rejected', 'admin_note' => 'Barang sudah diklaim oleh pengguna lain.']);

    // 3. reports: tandai laporan selesai
    $claim->report->update(['status' => 'resolved']);
});
```

**Kenapa harus transaksi?** Karena satu aksi admin mengubah beberapa tabel. Kalau langkah 3 gagal, langkah 1 & 2 harus ikut dibatalkan supaya data tidak inkonsisten (misalnya klaim sudah approved tapi laporan masih aktif).

### 8.2 Serah terima — 3 tabel sekaligus

```php
$handover = DB::transaction(function () use ($data, $claim, $request) {
    // 1. INSERT handover_transactions
    $handover = HandoverTransaction::create([...]);

    // 2. UPDATE claims -> completed
    $claim->update(['status' => 'completed']);

    // 3. UPDATE reports -> resolved
    $claim->report->update(['status' => 'resolved']);

    return $handover;
});
```

**Alur status lengkap:**
```
reports:  pending → approved → resolved
claims:   pending → approved → completed
```

---

## 9. Tampilan (Blade, Layout, CSS)

### 9.1 Blade inheritance
Hampir semua halaman diawali:
```blade
@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan aktivitas FindIt hari ini.')

@section('content')
    ...
@endsection
```
`layouts/app.blade.php` menyediakan kerangka: sidebar, topbar, alert sukses/error, lalu `@yield('content')` diisi oleh halaman anak.

Ada juga `@section('actions')` untuk tombol di kanan topbar.

### 9.2 Layout sadar role
Di layout:
```php
$me = auth()->user();
$pendingCount = $me->isStaff() ? Report::where('status','pending')->count() : 0;
```
Menu “Panel Admin/Guru”, “Verifikasi”, “Klaim”, “Serah Terima”, “Data Master”, dan “Pengguna” hanya dirender untuk role yang berhak. Ini **lapisan tampilan**; pengamanan sebenarnya tetap di middleware/controller.

### 9.3 Komponen ikon
`resources/views/components/icon.blade.php` berisi kumpulan path SVG. Dipakai dengan:
```blade
<x-icon name="search" :size="18" />
```
Tujuannya agar tidak perlu library ikon eksternal dan ukuran/warna konsisten.

### 9.4 CSS
Seluruh gaya ada di `public/css/findit.css` (tanpa build tool seperti Vite). Isinya:
- variabel warna (`--blue-600`, `--navy-900`, dll.),
- komponen: tombol, input, card, tabel, badge, sidebar, topbar, pagination, landing page,
- media query responsif (tablet & HP),
- tampilan dibuat sederhana (warna datar, sudut kecil, tanpa animasi) agar mudah dijelaskan.

Beberapa kelas penting: `.stats`, `.panel`, `.table`, `.filters`, `.claim-grid`, `.qr-panel`, `.landing-hero`, dan varian responsifnya.

---

## 10. QR Code

Dipakai di **dua tempat**:

1. **Detail laporan** (`reports/show.blade.php`) — QR berisi URL laporan:
```blade
{!! QrCode::format('svg')->size(190)->margin(1)
    ->generate(route('reports.show', $report)) !!}
```
2. **Halaman bukti serah terima** — QR dibuat di controller lalu ditampilkan di halaman cetak `handovers/receipt.blade.php`.

Manfaat: QR bisa ditempel di papan pengumuman; siapa pun yang scan langsung dibawa ke halaman laporan.

---

## 11. Keamanan yang Diterapkan

| Aspek | Implementasi |
|---|---|
| Password | Di-hash (bcrypt) lewat cast `'password' => 'hashed'` |
| CSRF | Setiap form punya `@csrf`; form edit/hapus memakai `@method('PUT'/'DELETE')` |
| Hak akses | Middleware `role` + pengecekan kepemilikan di controller (`authorizeManage`) |
| Validasi input | `$request->validate()` di semua form |
| Mass assignment | `$fillable` di setiap model |
| SQL injection | Eloquent query builder + whitelist sorting |
| Upload file | `image|max:3072` + disimpan di storage, bukan folder publik langsung |
| Data ganda | `unique` pada email, NIS/NIP, nama kategori, `claim_id` handover |
| Hapus akun sendiri | Dicegah dengan `abort_if` |
| Session | `regenerate()` setelah login, `invalidate()` saat logout |

---

## 12. Bug yang Diperbaiki (bisa diceritakan ke guru)

1. **`reports.item_name` NOT NULL membuat semua laporan baru gagal disimpan**
   → migration `000005` membuat kolom lama nullable, plus hook `creating()` mengisi otomatis dari `title`.

2. **Enum `claims.status` tidak bisa menyimpan `completed`**
   → migration `000006` mengubahnya menjadi VARCHAR.

3. **Fatal error `ReportsExport::query()` tidak kompatibel**
   → signature disesuaikan dengan interface Maatwebsite (`Builder|EloquentBuilder|Relation`).

4. **Route `handovers.receipt` tidak ada**
   → diperbaiki menjadi `admin.handovers.receipt`.

5. **Nama folder view `Auth` vs `auth`**
   → di Windows tidak masalah, tetapi di Linux (server) case-sensitive dan bisa error. Diubah menjadi `auth`.

6. **Library PDF & grafik dihapus agar ruang lingkup lebih sederhana**
   → export memakai Excel saja, dan package tambahan hanya QR code. Bukti serah terima tetap bisa dicetak lewat browser.

7. **Migration harus kompatibel MySQL & SQLite**
   → ada percabangan `if ($driver === 'mysql') ... else ...`, karena testing memakai SQLite.

8. **View lama yang sudah tidak dipakai**
   → dihapus agar tidak ada route/kelas yang salah dan membingungkan.

---

## 13. Pengujian

File: `tests/Feature/FindItSmokeTest.php` (9 test) + `tests/Feature/ExampleTest.php`.

Yang diuji:
1. Halaman publik (`/`, `/login`, `/register`) merender 200.
2. Middleware role: siswa ditolak (403) dari area admin, guru/admin boleh.
3. Semua halaman staff merender 200.
4. Siswa bisa membuat laporan, dan `item_name` terisi otomatis.
5. Sorting laporan (`oldest` dan `title`) menghasilkan urutan yang benar.
6. Menghapus kategori/lokasi tidak menghapus laporan (foreign key `nullOnDelete`).
7. Alur klaim → approve → serah terima → halaman bukti ber-QR berhasil.
8. Export Excel mengembalikan file yang benar.

Menjalankan:
```bash
php artisan test
```
Hasil: **10 test lulus, 40 assertion**.

Testing memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak mengotori database MySQL asli.

---

## 14. Cara Menjalankan Proyek

```bash
# 1. Install dependency (kalau belum)
composer install

# 2. Siapkan .env (copy dari .env.example), atur koneksi database
#    lalu:
php artisan key:generate

# 3. Buat tabel
php artisan migrate

# 4. Isi data demo
php artisan db:seed

# 5. Link folder storage (agar foto bisa diakses)
php artisan storage:link

# 6. Jalankan
php artisan serve
```
Buka `http://127.0.0.1:8000`.

**Akun demo:**

| Role | Email | Password |
|---|---|---|
| Admin | `admin@findit.test` | `password` |
| Guru | `guru@findit.test` | `password` |
| Siswa | `siswa@findit.test` | `password` |

---

## 15. Skenario Demo Saat Presentasi (7–10 menit)

**Persiapan:** jalankan `php artisan serve`, buka browser, siapkan dua jendela (mode biasa + incognito) untuk pindah akun dengan cepat.

1. **Landing page** — jelaskan: “Ini halaman publik, menampilkan statistik dan laporan terbaru. Ada tombol masuk/daftar.”
2. **Login sebagai siswa** (`siswa@findit.test`)
   - Tunjukkan dashboard: kartu statistik dan daftar laporan terbaru.
   - Klik **Buat Laporan** → isi jenis “Hilang”, judul, kategori, lokasi, tanggal, foto → simpan.
   - Jelaskan: “Laporan siswa masuk sebagai `pending` dan belum tampil ke umum.”
3. **Login sebagai admin** (`admin@findit.test`)
   - Buka **Verifikasi** → setujui laporan tadi.
   - Jelaskan: “Setelah approved, laporan tampil untuk semua siswa.”
4. **Login sebagai siswa lain** (incognito, mis. `guru@findit.test` atau akun siswa kedua)
   - Buka detail laporan → klik **Klaim** → isi alasan.
5. **Admin → Klaim Barang** → setujui klaim.
   - Jelaskan transaksi: “Satu klik mengubah 3 tabel: klaim jadi approved, klaim lain otomatis ditolak, laporan jadi resolved.”
6. **Admin → Serah Terima** → pilih klaim → isi nama penerima & tanggal → simpan.
   - Halaman bukti terbuka, ada **QR code**, dan tombol **Cetak / Simpan PDF**.
   - Jelaskan transaksi: “Insert handover, update klaim jadi completed, update laporan jadi resolved.”
7. **Export** — buka Kelola Laporan → klik **Excel**. Jelaskan filter dan sorting aktif ikut terbawa.
8. **Data Master** — tambah/edit/hapus kategori atau lokasi.
9. **Manajemen Pengguna** (khusus admin) — tambah user, ubah role, hapus.
10. **Tunjukkan database** (opsional, phpMyAdmin) — buktikan relasi foreign key antar tabel.

---

## 16. Kemungkinan Pertanyaan Guru + Jawaban Singkat

**T: Kenapa pakai Laravel?**
J: Laravel menyediakan routing, ORM, validasi, autentikasi, middleware, migration, dan keamanan (CSRF) secara terintegrasi, sehingga pengembangan lebih cepat dan terstruktur dengan pola MVC.

**T: Apa itu MVC?**
J: Model mengelola data/database, View mengatur tampilan, Controller menghubungkan keduanya dan berisi logika.

**T: Apa itu Eloquent ORM?**
J: Cara Laravel mengakses database lewat object/class, bukan query SQL manual. Contoh `Report::create()` = INSERT, `$report->update()` = UPDATE.

**T: Bedanya `hasMany` dan `belongsTo`?**
J: `hasMany` dipakai di tabel yang “punya banyak” anak (User punya banyak Report). `belongsTo` dipakai di tabel anak yang menyimpan foreign key (Report milik satu User).

**T: Apa itu migration?**
J: File untuk mendefinisikan struktur tabel dalam kode, sehingga database bisa dibuat/diubah secara konsisten dan bisa diulang di komputer lain.

**T: Kenapa perlu middleware?**
J: Untuk memfilter request sebelum masuk controller. Contoh: siswa tidak boleh membuka halaman admin. Middleware mengembalikan 403 sebelum controller dijalankan.

**T: Bagaimana jika siswa mencoba membuka URL admin langsung?**
J: Tetap ditolak, karena pengecekan ada di server (middleware), bukan hanya menyembunyikan menu di tampilan.

**T: Apa itu CSRF token?**
J: Token unik di setiap form untuk memastikan form dikirim dari aplikasi sendiri, bukan dari situs lain (mencegah serangan CSRF).

**T: Kenapa password tidak disimpan apa adanya?**
J: Password di-hash dengan bcrypt. Hash bersifat satu arah, jadi meskipun database bocor, password asli tidak bisa dibaca.

**T: Apa fungsi `DB::transaction`?**
J: Menjamin beberapa operasi database dijalankan sebagai satu kesatuan. Kalau satu gagal, semuanya dibatalkan (rollback) agar data tetap konsisten.

**T: Di mana transaksi 2+ tabelnya?**
J: (1) Approve klaim: `claims` + `claims` lain + `reports`. (2) Serah terima: `handover_transactions` + `claims` + `reports`.

**T: Apa itu seeder?**
J: File untuk mengisi data awal/demo secara otomatis, misalnya akun admin, kategori, dan contoh laporan.

**T: Bagaimana cara export Excel?**
J: Memakai Maatwebsite Excel dengan class `ReportsExport` yang menentukan query, judul kolom, dan mapping data. Query-nya memakai scope filter/sorting yang sama dengan halaman daftar, jadi isi file selalu sesuai filter aktif.

**T: Kenapa sorting memakai `match`/whitelist?**
J: Nama kolom tidak boleh langsung berasal dari input user. Dengan whitelist, hanya kolom yang kita izinkan yang bisa dipakai untuk sorting.

**T: Apa itu eager loading `with()`?**
J: Mengambil data relasi sekaligus dalam sedikit query, menghindari masalah N+1 (query berulang di dalam loop).

**T: Bagaimana QR code dibuat?**
J: Memakai package `simple-qrcode`: `QrCode::format('svg')->size(190)->generate($url)`. Hasilnya SVG yang ditampilkan di detail laporan dan di halaman bukti serah terima.

**T: Kenapa tidak ada grafik?**
J: Supaya ruang lingkup tetap sederhana dan mudah dijelaskan. Dashboard tetap menampilkan statistik dalam bentuk kartu angka, dan package tambahan yang dipakai hanya QR code.

**T: Apa yang kamu perbaiki dari proyek ini?**
J: (Sebutkan 3–4 poin dari bagian 12, terutama bug `item_name`, enum status klaim, signature export, dan nama route bukti serah terima.)

---

## 17. Kalimat Pembuka & Penutup Presentasi

**Pembuka:**
> “Assalamualaikum/teman-teman, saya akan mempresentasikan FindIt, website lost & found sekolah. Aplikasi ini dibuat dengan Laravel dan MySQL, memakai pola MVC. Fiturnya meliputi login multi-role, CRUD laporan dengan filter dan sorting, relasi antar tabel, transaksi database, export Excel, serta QR code sebagai package tambahan.”

**Penutup:**
> “Kesimpulannya, FindIt membantu siswa melaporkan dan menemukan barang hilang dengan alur yang jelas: lapor → verifikasi → klaim → serah terima. Dari sisi teknis, proyek ini menerapkan MVC, ORM Eloquent, middleware role, relasi tabel, transaksi database, export Excel, dan QR code. Terima kasih.”

---

## 18. Ringkasan Satu Layar (untuk dihafal)

- **Laravel + MVC**: route → middleware → controller → model → view.
- **3 role**: admin, guru, siswa; dibatasi `RoleMiddleware`.
- **5 tabel inti**: users, categories, locations, reports, claims, handover_transactions.
- **Relasi**: user→reports, report→claims, claim→handover, category/location→reports.
- **Filter & sorting**: scope `filter()` dan `sorted()` di model Report.
- **Transaksi**: approve klaim (3 tabel) dan serah terima (3 tabel).
- **Export**: Maatwebsite Excel (satu-satunya format export).
- **Tambahan**: QR code (simple-qrcode) sebagai satu-satunya package tambahan.
- **Keamanan**: hash password, CSRF, validasi, otorisasi, whitelist sorting.
- **Pengujian**: 10 test otomatis lulus.
