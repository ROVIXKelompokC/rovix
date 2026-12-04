<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 2 (Angel): Hapus / nonaktifkan (soft delete) akun pengguna beserta dialog konfirmasi & proteksi relasi.
 */
class UserDeleteSprint2Test extends TestCase
{
    use RefreshDatabase;

    private District $district;
    private ReportCategory $category;
    private User $admin;
    private User $officer;
    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = District::create([
            'name' => 'Kecamatan Coblong',
            'city_code' => 'BDG-01',
        ]);

        $this->category = ReportCategory::create([
            'category_name' => 'Lubang Jalan',
            'severity_level' => 4,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Dinas PU',
            'email' => 'admin.dinas@rovix.id',
            'phone_number' => '08110000001',
            'role' => 'admin',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->officer = User::create([
            'name' => 'Petugas Regu A',
            'email' => 'petugas.a@rovix.id',
            'phone_number' => '08120000002',
            'role' => 'petugas',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.pelapor@rovix.id',
            'phone_number' => '08130000003',
            'role' => 'warga',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);
    }

    private function createWorkOrderForOfficer(User $officer, string $workStatus, bool $softDelete = false): WorkOrder
    {
        $report = Report::create([
            'user_id' => $this->warga->id,
            'category_id' => $this->category->id,
            'district_id' => $this->district->id,
            'ticket_code' => 'RVX-2026-' . random_int(1000, 9999),
            'description' => 'Kerusakan aspal untuk uji hapus petugas',
            'photo_url' => 'reports/sample.jpg',
            'latitude' => -6.8900,
            'longitude' => 107.6100,
            'ai_validation' => true,
            'ai_confidence' => 92.5,
            'status' => $workStatus === 'completed' ? 'resolved' : 'in_progress',
        ]);

        $workOrder = WorkOrder::create([
            'report_id' => $report->id,
            'officer_id' => $officer->id,
            'spk_number' => 'SPK-PU-2026-' . random_int(100, 999),
            'target_sla' => now()->addDays(2)->toDateString(),
            'work_status' => $workStatus,
        ]);

        if ($softDelete) {
            $workOrder->delete();
        }

        return $workOrder;
    }

    public function test_users_index_renders_delete_confirmation_modal_and_hides_self_delete_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee('id="deleteUserModal"', false)
            ->assertSee('Konfirmasi Hapus Akun Pengguna')
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('data-delete-url="' . route('admin.users.destroy', $this->officer) . '"', false)
            ->assertSee('data-delete-url="' . route('admin.users.destroy', $this->warga) . '"', false)
            ->assertDontSee('data-delete-url="' . route('admin.users.destroy', $this->admin) . '"', false);
    }

    public function test_guest_and_non_admin_cannot_delete_user(): void
    {
        $deleteUrl = route('admin.users.destroy', $this->warga);

        $this->delete($deleteUrl)->assertRedirect(route('login'));
        $this->actingAs($this->warga)->delete($deleteUrl)->assertForbidden();
        $this->actingAs($this->officer)->delete($deleteUrl)->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $this->warga->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->admin->id]);
    }

    public function test_officer_with_active_assigned_spk_cannot_be_deleted(): void
    {
        $this->createWorkOrderForOfficer($this->officer, 'assigned');

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->officer));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->officer->id]);
    }

    public function test_officer_with_active_in_progress_spk_cannot_be_deleted(): void
    {
        $this->createWorkOrderForOfficer($this->officer, 'in_progress');

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->officer));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->officer->id]);
    }

    public function test_officer_with_only_completed_or_cancelled_spk_can_be_soft_deleted(): void
    {
        $completedSpk = $this->createWorkOrderForOfficer($this->officer, 'completed');
        $this->createWorkOrderForOfficer($this->officer, 'assigned', true);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->officer));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $this->officer->id]);

        // Relasi historis SPK tetap dapat membaca nama petugas via withTrashed()
        $completedSpk->refresh();
        $this->assertNotNull($completedSpk->officer);
        $this->assertSame('Petugas Regu A', $completedSpk->officer->name);
    }

    public function test_soft_deleted_user_disappears_from_active_list_and_cannot_login(): void
    {
        // Buat laporan milik warga agar sekaligus memastikan relasi historis tetap aman
        $report = Report::create([
            'user_id' => $this->warga->id,
            'category_id' => $this->category->id,
            'district_id' => $this->district->id,
            'ticket_code' => 'RVX-2026-8801',
            'description' => 'Jalan bergelombang di Dago',
            'photo_url' => 'reports/sample.jpg',
            'latitude' => -6.8901,
            'longitude' => 107.6101,
            'ai_validation' => true,
            'ai_confidence' => 90.0,
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->warga));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        // Tersimpan sebagai soft delete (deleted_at terisi)
        $this->assertSoftDeleted('users', ['id' => $this->warga->id]);

        // Hilang dari daftar pengguna aktif
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('warga.pelapor@rovix.id')
            ->assertSee('petugas.a@rovix.id');

        // Relasi historis laporan tetap utuh
        $report->refresh();
        $this->assertNotNull($report->user);
        $this->assertSame('Warga Pelapor', $report->user->name);

        // Logout admin, lalu coba login dengan akun yang sudah dihapus -> harus ditolak
        $this->actingAs($this->admin)->post(route('logout'));

        $loginResponse = $this->from(route('login'))->post(route('login.submit'), [
            'email' => 'warga.pelapor@rovix.id',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
