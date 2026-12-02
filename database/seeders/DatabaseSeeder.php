<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@findit.test'],
            [
                'name' => 'Admin FindIt',
                'password' => 'password',
                'role' => 'admin',
                'nis_nip' => 'ADM001',
            ]
        );

        $guru = User::firstOrCreate(
            ['email' => 'guru@findit.test'],
            [
                'name' => 'Bu Rina (Guru)',
                'password' => 'password',
                'role' => 'guru',
                'nis_nip' => '1987654321',
            ]
        );

        $siswa = User::firstOrCreate(
            ['email' => 'siswa@findit.test'],
            [
                'name' => 'Dewi Siswa',
                'password' => 'password',
                'role' => 'siswa',
                'nis_nip' => '2024001',
                'class_name' => 'XI RPL 1',
            ]
        );

        $categories = collect([
            ['name' => 'Tas & Ransel', 'description' => 'Tas sekolah, ransel, dan sejenisnya.'],
            ['name' => 'Elektronik', 'description' => 'HP, charger, earphone, dan perangkat elektronik.'],
            ['name' => 'Alat Tulis', 'description' => 'Buku, pulpen, penggaris, dan alat belajar.'],
            ['name' => 'Botol & Tempat Makan', 'description' => 'Botol minum, tumbler, dan kotak makan.'],
            ['name' => 'Aksesori', 'description' => 'Jam tangan, gelang, topi, dan aksesori lain.'],
            ['name' => 'Lainnya', 'description' => 'Barang lain yang tidak masuk kategori di atas.'],
        ])->map(fn ($data) => Category::firstOrCreate(['name' => $data['name']], $data));

        $locations = collect([
            ['name' => 'Ruang Kelas', 'description' => 'Seluruh ruang kelas.'],
            ['name' => 'Kantin', 'description' => 'Area kantin dan sekitarnya.'],
            ['name' => 'Perpustakaan', 'description' => 'Ruang baca dan perpustakaan.'],
            ['name' => 'Lapangan', 'description' => 'Lapangan upacara dan olahraga.'],
            ['name' => 'Toilet', 'description' => 'Area toilet sekolah.'],
            ['name' => 'Parkiran', 'description' => 'Area parkir siswa dan guru.'],
        ])->map(fn ($data) => Location::firstOrCreate(['name' => $data['name']], $data));

        if (Report::count() < 8) {
            $samples = [
                ['lost', 'Tas ransel hitam Eiger', 'Tas berisi buku dan laptop, ada gantungan kunci biru.', 0, 1],
                ['found', 'Botol minum biru', 'Ditemukan di meja kantin setelah jam istirahat.', 3, 3],
                ['found', 'Earphone putih', 'Earphone kabel putih ditemukan di perpustakaan.', 1, 2],
                ['lost', 'Jam tangan hitam', 'Jam tangan digital merek Casio, tali hitam.', 4, 0],
                ['found', 'Buku catatan merah', 'Buku catatan dengan nama di halaman depan.', 2, 2],
                ['lost', 'Kalkulator scientific', 'Kalkulator merek Casio fx-991, ada stiker bintang.', 2, 0],
                ['found', 'Dompet coklat', 'Dompet berisi kartu pelajar atas nama pemilik.', 5, 5],
                ['lost', 'Topi sekolah', 'Topi abu-abu dengan badge kelas XII.', 4, 3],
            ];

            foreach ($samples as $i => [$type, $title, $description, $cat, $loc]) {
                Report::firstOrCreate(
                    ['title' => $title],
                    [
                        'user_id' => $i % 3 === 0 ? $siswa->id : ($i % 3 === 1 ? $guru->id : $admin->id),
                        'type' => $type,
                        'description' => $description,
                        'category_id' => $categories[$cat]->id,
                        'location_id' => $locations[$loc]->id,
                        'event_date' => now()->subDays($i * 9)->toDateString(),
                        'status' => $i % 4 === 0 ? 'pending' : ($i % 4 === 1 ? 'resolved' : 'approved'),
                        'contact' => '0812-3456-789'.$i,
                        'created_at' => now()->subMonths(5 - intdiv($i, 2))->subDays($i),
                        'updated_at' => now()->subMonths(5 - intdiv($i, 2))->subDays($i),
                    ]
                );
            }
        }
    }
}
