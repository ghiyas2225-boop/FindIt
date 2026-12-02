<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\HandoverTransaction;
use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FindItSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'siswa'): User
    {
        return User::create([
            'name' => ucfirst($role).' Test',
            'email' => $role.rand(1, 999999).'@findit.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function report(User $owner, string $status = 'approved'): Report
    {
        $category = Category::firstOrCreate(['name' => 'Elektronik']);
        $location = Location::firstOrCreate(['name' => 'Kantin']);

        return Report::create([
            'user_id' => $owner->id,
            'type' => 'found',
            'title' => 'Botol minum biru',
            'description' => 'Ditemukan di kantin',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'event_date' => now()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_role_middleware_blocks_students(): void
    {
        $this->actingAs($this->user('siswa'))->get('/admin/laporan')->assertForbidden();
        $this->actingAs($this->user('guru'))->get('/admin/laporan')->assertOk();
        $this->actingAs($this->user('admin'))->get('/admin/laporan')->assertOk();
    }

    public function test_staff_pages_render(): void
    {
        $admin = $this->user('admin');

        foreach ([
            '/dashboard',
            '/admin/laporan',
            '/admin/verifikasi',
            '/admin/kategori',
            '/admin/lokasi',
            '/admin/klaim',
            '/admin/serah-terima',
            '/admin/users',
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_student_can_create_a_report(): void
    {
        $student = $this->user('siswa');
        $category = Category::create(['name' => 'Tas']);
        $location = Location::create(['name' => 'Kelas']);

        $this->actingAs($student)->post('/reports', [
            'type' => 'lost',
            'title' => 'Tas hitam',
            'description' => 'Tas ransel',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'event_date' => now()->toDateString(),
        ])->assertRedirect('/reports');

        $this->assertDatabaseHas('reports', [
            'title' => 'Tas hitam',
            'item_name' => 'Tas hitam',
            'status' => 'pending',
        ]);
    }

    public function test_reports_list_can_sort_by_oldest_and_title(): void
    {
        $student = $this->user('siswa');
        $category = Category::create(['name' => 'Tas']);
        $location = Location::create(['name' => 'Kelas']);

        $first = Report::create([
            'user_id' => $student->id,
            'type' => 'lost',
            'title' => 'Alpha',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'event_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
        $first->forceFill(['created_at' => now()->subDays(2)])->save();

        $second = Report::create([
            'user_id' => $student->id,
            'type' => 'lost',
            'title' => 'Zebra',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'event_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
        $second->forceFill(['created_at' => now()->subDay()])->save();

        $this->actingAs($student)->get('/reports?sort=oldest')
            ->assertOk()
            ->assertSeeInOrder(['Alpha', 'Zebra']);

        $this->actingAs($student)->get('/reports?sort=title')
            ->assertOk()
            ->assertSeeInOrder(['Alpha', 'Zebra']);
    }

    public function test_deleting_master_data_keeps_reports(): void
    {
        $admin = $this->user('admin');
        $category = Category::create(['name' => 'Elektronik']);
        $location = Location::create(['name' => 'Kantin']);
        $report = $this->report($admin);

        $this->actingAs($admin)->delete("/admin/kategori/{$category->id}")->assertRedirect();
        $this->actingAs($admin)->delete("/admin/lokasi/{$location->id}")->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'category_id' => null,
            'location_id' => null,
        ]);
    }

    public function test_claim_and_handover_transaction_flow(): void
    {
        $owner = $this->user('siswa');
        $claimer = $this->user('siswa');
        $admin = $this->user('admin');
        $report = $this->report($owner);

        // 1. Klaim dibuat oleh siswa lain.
        $this->actingAs($claimer)->post("/reports/{$report->id}/claims", [
            'message' => 'Itu botol saya, ada stiker bintang.',
        ])->assertRedirect();

        $claim = Claim::firstOrFail();
        $this->assertSame('pending', $claim->status);

        // 2. Admin menyetujui klaim -> transaksi 3 tabel.
        $this->actingAs($admin)->post("/admin/klaim/{$claim->id}/setujui")->assertRedirect();

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertSame('resolved', $report->fresh()->status);

        // 3. Admin mencatat serah terima -> transaksi 3 tabel.
        $this->actingAs($admin)->post('/admin/serah-terima', [
            'claim_id' => $claim->id,
            'receiver_name' => 'Pemilik Botol',
            'handover_date' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertSame('completed', $claim->fresh()->status);
        $this->assertDatabaseCount('handover_transactions', 1);

        $handover = HandoverTransaction::firstOrFail();
        $this->actingAs($admin)->get("/admin/serah-terima/{$handover->id}/bukti")
            ->assertOk()
            ->assertSee('BUKTI SERAH TERIMA BARANG')
            ->assertSee('FND-'.str_pad((string) $handover->id, 5, '0', STR_PAD_LEFT));
    }

    public function test_reports_can_be_exported_to_excel(): void
    {
        $admin = $this->user('admin');
        $this->report($admin);

        $this->actingAs($admin)->get('/admin/export/laporan/excel')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
