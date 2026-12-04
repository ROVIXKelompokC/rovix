<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Sprint 2 (Ersa): SCRUM-86 (Update progres SPK) dan SCRUM-90 (Batalkan SPK, soft delete).
 */
class WorkOrderSprint2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $officer;
    private User $otherOfficer;
    private User $warga;
    private Report $report;
    private WorkOrder $workOrder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $district = District::create(['name' => 'Kecamatan Uji', 'city_code' => 'TST-01']);
        $category = ReportCategory::create(['category_name' => 'Lubang', 'severity_level' => 5]);

        $make = fn (string $name, string $email, string $role, string $phone) => User::create([
            'name' => $name, 'email' => $email, 'phone_number' => $phone, 'role' => $role,
            'district_id' => $district->id, 'password' => 'password',
        ]);

        $this->admin = $make('Admin', 'a@t.id', 'admin', '081');
        $this->officer = $make('Petugas Satu', 'p1@t.id', 'petugas', '082');
        $this->otherOfficer = $make('Petugas Dua', 'p2@t.id', 'petugas', '083');
        $this->warga = $make('Warga', 'w@t.id', 'warga', '084');

        // Laporan sudah in_progress karena SPK sudah terbit
        $this->report = Report::create([
            'user_id' => $this->warga->id, 'category_id' => $category->id, 'district_id' => $district->id,
            'ticket_code' => 'RVX-2026-9101', 'description' => 'Lubang besar di depan toko',
            'photo_url' => 'reports/test.jpg', 'latitude' => -6.3, 'longitude' => 106.8,
            'ai_validation' => true, 'ai_confidence' => 95, 'status' => 'in_progress',
        ]);

        $this->workOrder = WorkOrder::create([
            'report_id' => $this->report->id,
            'officer_id' => $this->officer->id,
            'spk_number' => 'SPK-PU-2026-910',
            'target_sla' => now()->addDays(3)->toDateString(),
            'work_status' => 'assigned',
            'repair_notes' => 'Tambal cold-mix',
        ]);
    }

    private function updateUrl(?WorkOrder $wo = null): string
    {
        return route('petugas.work-orders.update', $wo ?? $this->workOrder);
    }

    private function startWork(): void
    {
        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), ['work_status' => 'in_progress'])
            ->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------------------
    // SCRUM-86: UPDATE progres SPK oleh petugas
    // ------------------------------------------------------------------

    public function test_officer_can_start_work_assigned_to_in_progress(): void
    {
        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), ['work_status' => 'in_progress'])
            ->assertRedirect(route('petugas.work-orders.show', $this->workOrder))
            ->assertSessionHas('success');

        $this->assertSame('in_progress', $this->workOrder->fresh()->work_status);
        $this->assertSame('in_progress', $this->report->fresh()->status);
    }

    public function test_officer_can_complete_work_with_notes_and_after_photo(): void
    {
        $this->startWork();

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), [
                'work_status' => 'completed',
                'repair_notes' => 'Lubang ditambal dan dipadatkan.',
                'after_photo' => UploadedFile::fake()->image('after.jpg', 800, 600),
            ])
            ->assertRedirect(route('petugas.work-orders.show', $this->workOrder))
            ->assertSessionHas('success');

        $wo = $this->workOrder->fresh();
        $this->assertSame('completed', $wo->work_status);
        $this->assertNotNull($wo->resolved_at);
        $this->assertNotNull($wo->after_photo_url);
        Storage::disk('public')->assertExists($wo->after_photo_url);

        // Instruksi admin tidak hilang, catatan petugas ditambahkan di bawahnya
        $this->assertStringContainsString('Tambal cold-mix', $wo->repair_notes);
        $this->assertStringContainsString('Lubang ditambal dan dipadatkan.', $wo->repair_notes);

        // Laporan induk tersinkron menjadi resolved + tercatat di audit log
        $this->assertSame('resolved', $this->report->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $this->report->id,
            'action_name' => 'SPK_COMPLETED',
            'previous_status' => 'in_progress',
            'new_status' => 'resolved',
        ]);
    }

    public function test_completing_requires_notes_and_photo(): void
    {
        $this->startWork();

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), ['work_status' => 'completed'])
            ->assertSessionHasErrors(['repair_notes', 'after_photo']);

        $this->assertSame('in_progress', $this->workOrder->fresh()->work_status);
        $this->assertSame('in_progress', $this->report->fresh()->status);
    }

    public function test_completing_rejects_short_notes_wrong_type_and_big_file(): void
    {
        $this->startWork();

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), [
                'work_status' => 'completed',
                'repair_notes' => 'pendek',
                'after_photo' => UploadedFile::fake()->image('after.jpg'),
            ])->assertSessionHasErrors('repair_notes');

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), [
                'work_status' => 'completed',
                'repair_notes' => 'Catatan perbaikan yang cukup panjang.',
                'after_photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])->assertSessionHasErrors('after_photo');

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), [
                'work_status' => 'completed',
                'repair_notes' => 'Catatan perbaikan yang cukup panjang.',
                'after_photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ])->assertSessionHasErrors('after_photo');

        $this->assertSame('in_progress', $this->workOrder->fresh()->work_status);
    }

    public function test_status_cannot_skip_from_assigned_to_completed(): void
    {
        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), [
                'work_status' => 'completed',
                'repair_notes' => 'Langsung selesai tanpa mulai.',
                'after_photo' => UploadedFile::fake()->image('after.jpg'),
            ])->assertSessionHasErrors('work_status');

        $this->assertSame('assigned', $this->workOrder->fresh()->work_status);
    }

    public function test_completed_work_order_cannot_be_updated_again(): void
    {
        $this->startWork();
        $this->actingAs($this->officer)->patch($this->updateUrl(), [
            'work_status' => 'completed',
            'repair_notes' => 'Selesai ditambal rapi.',
            'after_photo' => UploadedFile::fake()->image('after.jpg'),
        ]);

        $this->actingAs($this->officer)
            ->patch($this->updateUrl(), ['work_status' => 'in_progress'])
            ->assertSessionHas('error');

        $this->assertSame('completed', $this->workOrder->fresh()->work_status);
    }

    public function test_officer_cannot_update_another_officers_work_order(): void
    {
        $this->actingAs($this->otherOfficer)
            ->patch($this->updateUrl(), ['work_status' => 'in_progress'])
            ->assertForbidden();

        $this->assertSame('assigned', $this->workOrder->fresh()->work_status);
    }

    public function test_warga_cannot_update_work_order(): void
    {
        $this->actingAs($this->warga)
            ->patch($this->updateUrl(), ['work_status' => 'in_progress'])
            ->assertForbidden();
    }

    public function test_officer_progress_pages_render(): void
    {
        $this->actingAs($this->officer)->get(route('petugas.work-orders.index'))
            ->assertOk()->assertSee('SPK-PU-2026-910')->assertSee('Mulai Kerjakan');

        $this->actingAs($this->otherOfficer)->get(route('petugas.work-orders.index'))
            ->assertOk()->assertDontSee('SPK-PU-2026-910');

        $this->actingAs($this->officer)->get(route('petugas.work-orders.show', $this->workOrder))
            ->assertOk()->assertSee('Mulai Pengerjaan');

        $this->startWork();

        $this->actingAs($this->officer)->get(route('petugas.work-orders.show', $this->workOrder))
            ->assertOk()->assertSee('Tandai Selesai');
    }

    // ------------------------------------------------------------------
    // SCRUM-90: DELETE / pembatalan SPK oleh admin
    // ------------------------------------------------------------------

    public function test_admin_can_cancel_assigned_work_order_and_report_returns_to_verified(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.work-orders.destroy', $this->workOrder))
            ->assertRedirect(route('admin.work-orders.index'))
            ->assertSessionHas('success');

        // Soft delete: baris tetap ada di database tapi tidak lagi terbaca sebagai SPK aktif
        $this->assertSoftDeleted('work_orders', ['id' => $this->workOrder->id]);
        $this->assertNull(WorkOrder::find($this->workOrder->id));
        $this->assertSame('verified', $this->report->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $this->report->id,
            'action_name' => 'SPK_CANCELLED',
            'previous_status' => 'in_progress',
            'new_status' => 'verified',
        ]);
    }

    public function test_admin_can_cancel_work_order_that_is_already_in_progress(): void
    {
        $this->startWork();

        $this->actingAs($this->admin)
            ->delete(route('admin.work-orders.destroy', $this->workOrder))
            ->assertRedirect(route('admin.work-orders.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('work_orders', ['id' => $this->workOrder->id]);
        $this->assertSame('verified', $this->report->fresh()->status);
    }

    public function test_cancelled_work_order_disappears_from_officer_active_list(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.work-orders.destroy', $this->workOrder));

        $this->actingAs($this->officer)->get(route('petugas.work-orders.index'))
            ->assertOk()->assertSee('SPK yang Perlu Diperbarui (0)', false);
    }

    public function test_cancelled_report_can_receive_a_new_spk(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.work-orders.destroy', $this->workOrder));

        $this->actingAs($this->admin)
            ->post(route('admin.work-orders.store'), [
                'spk_number' => 'SPK-PU-2026-911',
                'report_id' => $this->report->id,
                'officer_id' => $this->officer->id,
                'target_sla' => now()->addDays(4)->toDateString(),
                'repair_notes' => 'SPK pengganti',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('work_orders', ['spk_number' => 'SPK-PU-2026-911']);
    }

    public function test_cancelled_spk_number_can_be_reused(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.work-orders.destroy', $this->workOrder));

        $this->actingAs($this->admin)
            ->post(route('admin.work-orders.store'), [
                'spk_number' => 'SPK-PU-2026-910',
                'report_id' => $this->report->id,
                'officer_id' => $this->officer->id,
                'target_sla' => now()->addDays(4)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, WorkOrder::where('spk_number', 'SPK-PU-2026-910')->count());
    }

    public function test_cannot_cancel_completed_work_order(): void
    {
        $this->workOrder->update(['work_status' => 'completed']);

        $this->actingAs($this->admin)
            ->delete(route('admin.work-orders.destroy', $this->workOrder))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('work_orders', ['id' => $this->workOrder->id, 'deleted_at' => null]);
        $this->assertDatabaseMissing('audit_logs', ['action_name' => 'SPK_CANCELLED']);
    }

    public function test_only_admin_can_cancel_work_order(): void
    {
        $this->actingAs($this->officer)
            ->delete(route('admin.work-orders.destroy', $this->workOrder))
            ->assertForbidden();

        $this->actingAs($this->warga)
            ->delete(route('admin.work-orders.destroy', $this->workOrder))
            ->assertForbidden();

        $this->assertDatabaseHas('work_orders', ['id' => $this->workOrder->id, 'deleted_at' => null]);
    }

    public function test_cancel_button_hidden_only_for_completed_work_orders(): void
    {
        $this->actingAs($this->admin)->get(route('admin.work-orders.index'))
            ->assertOk()->assertSee('Batalkan');

        $this->actingAs($this->admin)->get(route('admin.work-orders.show', $this->workOrder))
            ->assertOk()->assertSee('Batalkan SPK');

        $this->workOrder->update(['work_status' => 'in_progress']);

        $this->actingAs($this->admin)->get(route('admin.work-orders.show', $this->workOrder))
            ->assertOk()->assertSee('Batalkan SPK');

        $this->workOrder->update(['work_status' => 'completed']);

        $this->actingAs($this->admin)->get(route('admin.work-orders.show', $this->workOrder))
            ->assertOk()->assertDontSee('Batalkan SPK');
    }
}
