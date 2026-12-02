# FindIt — Laravel (Lost & Found Sekolah)

Aplikasi web barang hilang & temuan sekolah. Dibangun dengan **Laravel 13, PHP 8.3, MySQL 8, Blade, dan CSS sendiri** (tanpa Tailwind/Vite/npm).

## Dokumen proyek

| Dokumen | Isi |
|---|---|
| [`PRD.md`](PRD.md) | Product Requirements Document: masalah, peran, kebutuhan fungsional/non-fungsional, kriteria keberhasilan |
| [`ORM_TO_QUERY.md`](ORM_TO_QUERY.md) | Pemetaan Eloquent ORM ke SQL, contoh bindings, eager loading, transaksi, dan cara demo query |
| [`PENJELASAN_KODE.md`](PENJELASAN_KODE.md) | Penjelasan kode per bagian + skenario demo + tanya jawab |

## Cara menjalankan

```bash
composer install
cp .env.example .env      # sesuaikan DB_DATABASE/DB_USERNAME/DB_PASSWORD
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka http://127.0.0.1:8000

## Akun demo

| Peran | Email              | Password |
|-------|--------------------|----------|
| Admin | admin@findit.test  | password |
| Guru  | guru@findit.test   | password |
| Siswa | siswa@findit.test  | password |

## Fitur

- **Autentikasi** — register, login, logout, password di-hash, validasi.
- **Multi-role + middleware** — `admin`, `guru`, `siswa`; area admin dijaga `role:admin,guru` dan `role:admin`.
- **Dashboard** — kartu statistik, notifikasi antrean, dan laporan terbaru.
- **Laporan** — CRUD, upload foto, filter jenis/kategori/lokasi, pencarian, sorting (whitelist), pagination.
- **Verifikasi** — guru/admin menyetujui atau menolak laporan baru.
- **Klaim** — siswa mengajukan klaim; staff menyetujui/menolak. Persetujuan memakai transaksi 3 operasi.
- **Serah terima** — pencatatan + halaman bukti ber-QR yang bisa dicetak; transaksi melibatkan 3 tabel.
- **Data master** — CRUD kategori dan lokasi (guru/admin).
- **Manajemen pengguna** — khusus admin, dengan proteksi hapus akun sendiri.
- **Export** — Excel (Maatwebsite), mengikuti filter dan sorting aktif.
- **Landing page publik** — statistik dan laporan terbaru.
- **Responsif** — sidebar menjadi menu geser di layar kecil.

## Struktur penting

```
app/Http/Controllers/       Auth, Dashboard, Report, Verification, Category, Location,
                            Claim, HandoverTransaction, Export, User, Landing
app/Http/Middleware/        RoleMiddleware.php
app/Models/                 User, Report, Category, Location, Claim, HandoverTransaction
app/Exports/                ReportsExport.php
database/migrations/        users, categories, locations, reports, claims, handover_transactions
database/seeders/           DatabaseSeeder (akun demo, kategori, lokasi, laporan)
resources/views/            layouts, auth, dashboard, reports, admin, claims, handovers
public/css/findit.css       seluruh desain
routes/web.php              peta route + middleware role
tests/Feature/              pengujian alur utama
```

## Pengujian

```bash
php artisan test
```

## Catatan

- Tampilan memakai font sistem (Arial/Helvetica) dan warna datar; tidak bergantung pada Google Fonts.
- Foto disimpan di `storage/app/public` dan diakses lewat `public/storage`.
- Bukti serah terima berupa halaman HTML siap cetak; tombol **Cetak / Simpan PDF** memakai fitur print browser, tanpa package PDF tambahan.
