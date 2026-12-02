# Product Requirements Document (PRD)
## FindIt — Platform Barang Hilang & Temuan Sekolah

| Item | Keterangan |
|---|---|
| Nama Produk | FindIt |
| Jenis Dokumen | Product Requirements Document (PRD) |
| Versi | 1.0 |
| Tanggal | 2 Desember 2026 |
| Disusun oleh | ____________________ |
| Status | Final (untuk penilaian tugas) |
| Teknologi | Laravel 13, PHP 8.3, MySQL, Blade, Maatwebsite Excel, Simple QrCode |

---

## 1. Ringkasan Produk

**FindIt** adalah aplikasi web untuk mengelola barang hilang dan barang temuan di lingkungan sekolah. Siswa dan guru dapat melaporkan barang yang hilang atau ditemukan, mencari laporan, mengajukan klaim, dan menerima bukti serah terima resmi. Admin dan guru memverifikasi laporan serta mencatat proses serah terima.

Produk ini menggantikan cara manual (papan pengumuman, grup chat, buku catatan) yang membuat informasi barang hilang mudah tenggelam, tidak terpusat, dan sulit dipertanggungjawabkan.

---

## 2. Latar Belakang & Masalah

### Kondisi saat ini
- Informasi barang hilang/temuan tersebar di grup WhatsApp, papan pengumuman, dan mulut ke mulut.
- Tidak ada data terpusat tentang barang yang sudah ditemukan atau dikembalikan.
- Klaim barang rawan salah orang karena tidak ada verifikasi dan bukti serah terima.
- Rekap laporan untuk sekolah masih manual.

### Masalah utama
1. **Informasi tidak terpusat** — laporan cepat hilang tertimpa chat lain.
2. **Tidak ada verifikasi** — laporan palsu atau tidak jelas sulit disaring.
3. **Tidak ada bukti serah terima** — rawan sengketa kepemilikan.
4. **Tidak ada rekap** — sekolah sulit melihat tren barang hilang/temuan.

### Peluang
Website sekolah dapat menjadi kanal resmi yang terverifikasi, mudah diakses, dan menghasilkan data yang bisa dipertanggungjawabkan.

---

## 3. Tujuan & Sasaran

### Tujuan produk
1. Menyediakan satu tempat terpusat untuk melaporkan dan mencari barang hilang/temuan.
2. Memastikan setiap laporan diverifikasi sebelum tampil ke publik.
3. Menyediakan alur klaim dan serah terima yang tercatat serta memiliki bukti serah terima ber-QR.
4. Memberikan rekap dan ekspor data untuk kebutuhan sekolah.

### Sasaran terukur
- Pengguna dapat membuat laporan dalam < 2 menit.
- 100% laporan baru berstatus `pending` sampai diverifikasi.
- Setiap serah terima menghasilkan bukti ber-QR yang dapat dicetak.
- Data laporan dapat diekspor ke Excel sesuai filter aktif.
- Tidak ada error saat alur utama dijalankan (dibuktikan dengan pengujian otomatis).

---

## 4. Pengguna & Peran

### 4.1 Persona

**Siswa**
- Sering kehilangan barang (botol, tas, buku, elektronik).
- Ingin melaporkan cepat dan mencari barangnya.
- Tidak perlu memahami istilah teknis.

**Guru**
- Membantu mengelola laporan dan verifikasi.
- Menjadi petugas yang mencatat serah terima.
- Membutuhkan rekap dan ekspor data.

**Admin**
- Mengelola seluruh sistem.
- Mengatur data master (kategori, lokasi) dan akun pengguna.
- Bertanggung jawab atas kualitas data.

### 4.2 Matriks Hak Akses

| Fitur | Siswa | Guru | Admin |
|---|---|---|---|
| Landing page publik | ✔ | ✔ | ✔ |
| Registrasi & login | ✔ | ✔ | ✔ |
| Dashboard statistik | ✔ | ✔ | ✔ |
| Buat laporan | ✔ | ✔ | ✔ |
| Lihat laporan aktif | ✔ | ✔ | ✔ |
| Lihat laporan sendiri (semua status) | ✔ | ✔ | ✔ |
| Edit/hapus laporan sendiri | ✔ | ✔ | ✔ |
| Verifikasi laporan (approve/reject) | ✖ | ✔ | ✔ |
| Klaim barang milik orang lain | ✔ | ✔ | ✔ |
| Setujui/tolak klaim | ✖ | ✔ | ✔ |
| Catat serah terima + bukti ber-QR | ✖ | ✔ | ✔ |
| CRUD kategori & lokasi | ✖ | ✔ | ✔ |
| Export Excel | ✖ | ✔ | ✔ |
| CRUD pengguna | ✖ | ✖ | ✔ |

---

## 5. Ruang Lingkup

### 5.1 Termasuk (In Scope)
- Autentikasi: registrasi, login, logout, pembatasan role.
- Manajemen laporan: CRUD, upload foto, filter, pencarian, sorting, pagination.
- Verifikasi laporan oleh guru/admin.
- Klaim barang dan persetujuan/penolakan klaim.
- Serah terima barang + bukti ber-QR yang dapat dicetak.
- Data master: kategori dan lokasi.
- Manajemen pengguna oleh admin.
- Dashboard statistik ringkasan.
- Export laporan ke Excel.
- Halaman publik (landing page).

### 5.2 Tidak Termasuk (Out of Scope)
- Reset password via email / verifikasi email.
- Edit profil dan ganti foto profil.
- Notifikasi real-time, email, atau WhatsApp otomatis.
- Chat antar pengguna.
- Aplikasi mobile native.
- Multi-sekolah / multi-tenant.
- Pembayaran atau fitur komersial.
- Audit log rinci setiap perubahan data.

---

## 6. Alur Pengguna Utama

### 6.1 Siswa melaporkan barang hilang
1. Siswa membuka website dan memilih **Daftar** atau **Masuk**.
2. Setelah login, siswa membuka **Buat Laporan**.
3. Siswa memilih jenis (Hilang/Ditemukan), mengisi nama barang, ciri-ciri, kategori, lokasi, tanggal, kontak, dan foto (opsional).
4. Sistem menyimpan laporan dengan status `pending`.
5. Siswa melihat pesan bahwa laporan menunggu verifikasi.

### 6.2 Guru/Admin memverifikasi laporan
1. Staff membuka menu **Verifikasi**.
2. Staff meninjau detail laporan.
3. Staff memilih **Setujui** (status `approved`) atau **Tolak** dengan alasan (status `rejected`).
4. Laporan `approved` tampil di daftar publik.

### 6.3 Siswa mengklaim barang
1. Siswa membuka detail laporan `approved`.
2. Siswa menekan **Klaim** dan menulis alasan/ciri khusus.
3. Sistem menyimpan klaim `pending`.
4. Sistem mencegah klaim ganda dan klaim laporan sendiri.

### 6.4 Staff memproses klaim
1. Staff membuka **Klaim Barang**.
2. Staff menyetujui salah satu klaim.
3. Sistem otomatis menolak klaim lain pada laporan yang sama dan menandai laporan `resolved`.

### 6.5 Staff mencatat serah terima
1. Staff membuka **Serah Terima**.
2. Staff memilih klaim yang sudah `approved`.
3. Staff mengisi nama penerima, tanggal, catatan, dan foto bukti (opsional).
4. Sistem menyimpan transaksi, mengubah klaim menjadi `completed`, dan laporan menjadi `resolved`.
5. Sistem membuka halaman bukti serah terima ber-QR yang siap dicetak.

### 6.6 Staff mengekspor laporan
1. Staff membuka **Kelola Laporan** dan mengatur filter/sorting.
2. Staff menekan **Excel**.
3. Sistem mengunduh file sesuai filter yang sedang aktif.

---

## 7. Kebutuhan Fungsional

Prioritas: **Wajib** = harus ada, **Sebaiknya** = menambah nilai.

### FR-01 — Registrasi, Login, dan Logout
- **Aktor:** pengunjung, semua pengguna.
- **Deskripsi:** Pengguna dapat mendaftar sebagai siswa/guru, masuk, dan keluar.
- **Aturan:**
  - Email wajib unik dan valid.
  - Password minimal 8 karakter dan harus dikonfirmasi.
  - NIS/NIP opsional dan unik jika diisi.
  - Role saat registrasi hanya `siswa` atau `guru` (admin tidak bisa didaftarkan publik).
  - Password disimpan dalam bentuk hash.
- **Kriteria penerimaan:**
  - Registrasi valid langsung login dan diarahkan ke dashboard.
  - Email/password salah menampilkan pesan error.
  - Logout menghapus sesi dan kembali ke halaman login.
- **Prioritas:** Wajib.

### FR-02 — Multi-Role dan Pembatasan Akses
- **Aktor:** sistem.
- **Deskripsi:** Sistem membedakan hak akses `admin`, `guru`, dan `siswa` melalui middleware.
- **Aturan:**
  - Area `/admin/*` hanya untuk `admin` dan `guru`, kecuali manajemen pengguna hanya `admin`.
  - Siswa yang mengakses URL admin mendapat **403 Forbidden**.
- **Kriteria penerimaan:**
  - Menu yang tidak berhak tidak ditampilkan.
  - Akses langsung via URL tetap ditolak di server.
- **Prioritas:** Wajib.

### FR-03 — CRUD Laporan
- **Aktor:** semua pengguna untuk laporan sendiri; staff untuk semua laporan.
- **Deskripsi:** Pengguna dapat membuat, melihat, mengubah, dan menghapus laporan.
- **Aturan:**
  - Field wajib: jenis, nama barang, kategori, lokasi, tanggal kejadian.
  - Tanggal tidak boleh melebihi hari ini.
  - Foto opsional, maksimal 3 MB, format gambar.
  - Laporan siswa dibuat dengan status `pending`; laporan staff langsung `approved`.
  - Hanya pemilik atau staff yang boleh mengubah/menghapus.
  - Foto lama dihapus saat diganti.
- **Kriteria penerimaan:**
  - Laporan muncul di daftar setelah disimpan.
  - Laporan `pending`/`rejected` hanya terlihat oleh pemilik dan staff.
  - User lain mendapat 403 saat mencoba mengedit laporan orang lain.
- **Prioritas:** Wajib.

### FR-04 — Pencarian, Filter, Sorting, dan Pagination
- **Aktor:** semua pengguna.
- **Deskripsi:** Daftar laporan dapat dicari dan diurutkan.
- **Aturan:**
  - Filter: jenis, kategori, lokasi, kata kunci (judul/deskripsi/kontak).
  - Sorting: terbaru, terlama, nama A–Z, tanggal kejadian.
  - Sorting memakai whitelist (tidak menerima nama kolom langsung dari user).
  - Pagination mempertahankan query filter.
- **Kriteria penerimaan:**
  - Kombinasi filter menghasilkan data yang sesuai.
  - Pindah halaman tidak menghilangkan filter.
- **Prioritas:** Wajib.

### FR-05 — Verifikasi Laporan
- **Aktor:** guru, admin.
- **Deskripsi:** Staff menyetujui atau menolak laporan baru.
- **Aturan:**
  - Hanya laporan `pending` yang ditampilkan di halaman verifikasi.
  - Penolakan dapat disertai catatan.
  - Laporan `approved` tampil untuk umum; `rejected` tidak.
- **Kriteria penerimaan:**
  - Setelah disetujui, laporan muncul di daftar publik.
  - Setelah ditolak, laporan tidak muncul untuk pengguna lain.
- **Prioritas:** Wajib.

### FR-06 — Klaim Barang
- **Aktor:** siswa, guru, admin (pengklaim); staff (pemroses).
- **Deskripsi:** Pengguna mengajukan klaim atas laporan yang ditemukan.
- **Aturan:**
  - Hanya laporan `approved` yang dapat diklaim.
  - Tidak boleh mengklaim laporan sendiri.
  - Satu pengguna hanya boleh punya satu klaim aktif per laporan.
  - Staff dapat menyetujui atau menolak klaim.
  - Persetujuan klaim otomatis menolak klaim lain dan menandai laporan `resolved` dalam satu transaksi.
- **Kriteria penerimaan:**
  - Klaim ganda ditolak dengan pesan.
  - Setelah disetujui, status laporan menjadi `resolved`.
- **Prioritas:** Wajib.

### FR-07 — Serah Terima dan Bukti Ber-QR
- **Aktor:** guru, admin.
- **Deskripsi:** Staff mencatat penyerahan barang kepada pemilik.
- **Aturan:**
  - Hanya klaim `approved` yang bisa diproses.
  - Satu klaim hanya boleh memiliki satu serah terima (unik).
  - Penyimpanan mengubah 3 tabel sekaligus: `handover_transactions` (insert), `claims` (`completed`), `reports` (`resolved`).
  - Sistem menampilkan halaman bukti berisi data serah terima dan QR code menuju laporan.
  - Halaman bukti memiliki tombol cetak/simpan PDF bawaan browser.
  - Pembatalan serah terima mengembalikan status klaim dan laporan.
- **Kriteria penerimaan:**
  - Setelah disimpan, halaman bukti terbuka dan siap dicetak.
  - QR dapat dipindai dan mengarah ke halaman laporan.
  - Data ketiga tabel konsisten.
- **Prioritas:** Wajib.

### FR-08 — Data Master (Kategori & Lokasi)
- **Aktor:** guru, admin.
- **Deskripsi:** Staff mengelola daftar kategori dan lokasi.
- **Aturan:**
  - Nama wajib unik.
  - Keterangan opsional.
  - Data master yang masih dipakai laporan tidak boleh menyebabkan error saat dihapus (foreign key `nullOnDelete`).
- **Kriteria penerimaan:**
  - Tambah/edit/hapus berhasil.
  - Validasi unik menolak nama ganda.
- **Prioritas:** Wajib.

### FR-09 — Manajemen Pengguna
- **Aktor:** admin.
- **Deskripsi:** Admin mengelola akun pengguna.
- **Aturan:**
  - Admin dapat menambah, mengubah, dan menghapus pengguna.
  - Role dapat dipilih: admin/guru/siswa.
  - Password opsional saat edit (kosong = tidak diubah).
  - Admin tidak boleh menghapus akun sendiri.
  - Email dan NIS/NIP unik.
- **Kriteria penerimaan:**
  - Perubahan role langsung berlaku saat login berikutnya.
  - Penghapusan akun sendiri ditolak.
- **Prioritas:** Wajib.

### FR-10 — Dashboard Statistik
- **Aktor:** semua pengguna.
- **Deskripsi:** Dashboard menampilkan ringkasan aktivitas.
- **Aturan:**
  - Statistik: barang hilang, ditemukan, sudah kembali, dan (staff) menunggu verifikasi.
  - Siswa melihat jumlah laporan sendiri; staff melihat antrean verifikasi/klaim.
  - Dashboard juga menampilkan daftar laporan terbaru.
- **Kriteria penerimaan:**
  - Angka sesuai data di database.
  - Halaman tampil tanpa error.
- **Prioritas:** Wajib.

### FR-11 — Export Excel
- **Aktor:** guru, admin.
- **Deskripsi:** Staff mengunduh rekap laporan.
- **Aturan:**
  - Export mengikuti filter dan sorting yang aktif.
  - Excel memiliki judul kolom dan data yang rapi.
- **Kriteria penerimaan:**
  - File terunduh dengan ekstensi dan isi yang benar.
  - Jumlah baris sesuai hasil filter.
- **Prioritas:** Wajib.

### FR-12 — Halaman Publik (Landing)
- **Aktor:** pengunjung.
- **Deskripsi:** Halaman awal menampilkan penjelasan produk, statistik, dan laporan terbaru.
- **Aturan:**
  - Hanya menampilkan laporan `approved`/`resolved`.
  - Pengguna yang sudah login diarahkan ke dashboard.
- **Kriteria penerimaan:**
  - Halaman dapat diakses tanpa login.
  - Tombol Masuk/Daftar berfungsi.
- **Prioritas:** Sebaiknya.

### FR-13 — QR Code pada Detail Laporan
- **Aktor:** semua pengguna.
- **Deskripsi:** Detail laporan menampilkan QR code berisi URL laporan.
- **Kriteria penerimaan:** QR dapat dipindai dan membuka laporan yang sama.
- **Prioritas:** Sebaiknya.

---

## 8. Kebutuhan Non-Fungsional

### 8.1 Keamanan
- Password di-hash (bcrypt).
- Semua form memakai CSRF token.
- Otorisasi dicek di server (middleware + pengecekan kepemilikan).
- Input divalidasi; sorting memakai whitelist.
- Upload dibatasi tipe gambar dan ukuran 3 MB.
- Admin tidak dapat menghapus akun sendiri.

### 8.2 Kinerja
- Daftar data memakai pagination (9–15 baris per halaman).
- Relasi dimuat dengan eager loading (`with`) untuk menghindari N+1 query.
- Export Excel membaca data per chunk.

### 8.3 Usability
- Bahasa antarmuka: Indonesia.
- Navigasi konsisten (sidebar + topbar).
- Pesan sukses/error ditampilkan jelas.
- Tampilan responsif untuk desktop, tablet, dan HP.

### 8.4 Kompatibilitas
- Browser modern (Chrome, Edge, Firefox).
- Server: PHP 8.3, MySQL 8.
- Pengujian otomatis memakai SQLite in-memory.

### 8.5 Maintainability
- Pola MVC, controller tipis, logika query di model (scope).
- Migration untuk struktur database.
- Seeder untuk data demo.
- Pengujian fitur utama tersedia.

---

## 9. Model Data & Relasi

### 9.1 Tabel

| Tabel | Kolom penting |
|---|---|
| `users` | id, name, email, password, role, nis_nip, class_name |
| `categories` | id, name, description |
| `locations` | id, name, description |
| `reports` | id, user_id, type, title, description, category_id, location_id, event_date, photo, contact, status, admin_note |
| `claims` | id, report_id, user_id, message, admin_note, status |
| `handover_transactions` | id, claim_id (unik), admin_id, receiver_name, handover_date, proof_image, notes |

### 9.2 Relasi

```
users 1 ─── N reports
users 1 ─── N claims
users 1 ─── N handover_transactions (admin_id)

categories 1 ─── N reports
locations  1 ─── N reports

reports 1 ─── N claims
claims  1 ─── 1 handover_transactions
```

### 9.3 Aturan Status

| Entitas | Alur status |
|---|---|
| Laporan | `pending` → `approved` → `resolved`; `pending` → `rejected` |
| Klaim | `pending` → `approved` → `completed`; `pending` → `rejected` |

---

## 10. Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Database | MySQL 8 |
| Frontend | Blade, CSS sendiri, JavaScript minimal |
| Excel | maatwebsite/excel |
| QR | simplesoftwareio/simple-qrcode (package tambahan) |
| Testing | PHPUnit / Laravel Test |

---

## 11. Kriteria Keberhasilan

1. Semua kebutuhan **Wajib** berfungsi tanpa error.
2. Pengujian otomatis lulus (10 test, 40 assertion).
3. Alur utama berhasil diuji di MySQL: lapor → verifikasi → klaim → serah terima → bukti ber-QR.
4. Export Excel menghasilkan file yang valid.
5. Siswa tidak dapat mengakses area admin.
6. Data pada tiga tabel tetap konsisten setelah transaksi.
7. Tampilan dapat digunakan di desktop dan HP.

---

## 12. Asumsi, Risiko, dan Batasan

### Asumsi
- Pengguna memiliki akses internet dan browser modern.
- Sekolah memiliki penanggung jawab (guru/admin) yang memverifikasi laporan.
- Barang disimpan di tempat yang disepakati sekolah.

### Risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Laporan palsu | Klaim salah orang | Verifikasi staff + bukti ciri barang |
| Klaim ganda | Sengketa | Validasi klaim aktif + transaksi |
| Data master dihapus | Laporan kehilangan kategori | Foreign key `nullOnDelete` |
| Foto besar | Storage penuh | Batas 3 MB + hapus foto lama |
| Server mati | Layanan berhenti | Backup database rutin |

### Batasan
- Tidak ada notifikasi otomatis.
- Tidak ada reset password mandiri.
- Satu instalasi untuk satu sekolah.

---

## 13. Pemetaan ke Syarat Tugas

| No | Syarat | Implementasi |
|---|---|---|
| 1 | Login (register) | `AuthController`, halaman login/register |
| 2 | Multi-role + middleware | `RoleMiddleware`, route group `role:admin,guru` dan `role:admin` |
| 3 | CRUD data master | `CategoryController`, `LocationController` |
| 4 | ORM CRUD + Filter + Sorting | `ReportController`, scope `filter()` dan `sorted()` |
| 5 | Relasi tabel | `belongsTo`, `hasMany`, `hasOne` di model |
| 6 | Transaksi 2+ tabel | Approve klaim & serah terima (`DB::transaction`) |
| 7 | Export Excel | `ExportController`, `ReportsExport` |
| 8 | Paket tambahan | QR Code (`simplesoftwareio/simple-qrcode`) |

---

## 14. Lampiran — Daftar Halaman

| Halaman | URL | Akses |
|---|---|---|
| Landing | `/` | Publik |
| Login | `/login` | Publik (guest) |
| Register | `/register` | Publik (guest) |
| Dashboard | `/dashboard` | Login |
| Daftar laporan | `/reports` | Login |
| Buat laporan | `/reports/create` | Login |
| Detail laporan | `/reports/{id}` | Login (sesuai aturan) |
| Edit laporan | `/reports/{id}/edit` | Pemilik/staff |
| Kelola laporan | `/admin/laporan` | Guru/admin |
| Verifikasi | `/admin/verifikasi` | Guru/admin |
| Kategori | `/admin/kategori` | Guru/admin |
| Lokasi | `/admin/lokasi` | Guru/admin |
| Klaim | `/admin/klaim` | Guru/admin |
| Serah terima | `/admin/serah-terima` | Guru/admin |
| Pengguna | `/admin/users` | Admin |
| Bukti serah terima | `/admin/serah-terima/{id}/bukti` | Guru/admin |
| Export Excel | `/admin/export/laporan/excel` | Guru/admin |
