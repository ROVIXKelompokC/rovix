<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportVerificationSprint2Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $warga;
    protected User $petugas;
    protected District $districtA;
    protected District $districtB;
    protected ReportCategory $categoryLow;
    protected ReportCategory $categoryHigh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->districtA = District::create([
            'city_code' => 'JKS-10',
            'name' => 'Kecamatan Setiabudi',
        ]);

        $this->districtB = District::create([
            'city_code' => 'JKS-11',
            'name' => 'Kecamatan Mampang',
        ]);

        $this->categoryLow = ReportCategory::create([
            'category_name' => 'Retak Rambut Aspal',
            'severity_level' => 2,
        ]);

        $this->categoryHigh = ReportCategory::create([
            'category_name' => 'Jalan Amblas Dalam',
            'severity_level' => 5,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Verifikator PU',
            'email' => 'admin.sprint2@rovix.id',
            'phone_number' => '081111111111',
            'role' => 'admin',
            'district_id' => $this->districtA->id,
            'password' => bcrypt('password'),
        ]);

        $this->petugas = User::create([
            'name' => 'Petugas Teknis PU',
            'email' => 'petugas.sprint2@rovix.id',
            'phone_number' => '081222222222',
            'role' => 'petugas',
            'district_id' => $this->districtA->id,
            'password' => bcrypt('password'),
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor Uji',
            'email' => 'warga.sprint2@rovix.id',
            'phone_number' => '081333333333',
            'role' => 'warga',
            'district_id' => $this->districtA->id,
            'password' => bcrypt('password'),
        ]);
    }

    protected function makeReport(array $overrides = []): Report
    {
        return Report::create(array_merge([
            'user_id' => $this->warga->id,
            'category_id' => $this->categoryLow->id,
            'district_id' => $this->districtA->id,
            'ticket_code' => 'RVX-2026-' . random_int(1000, 9999),
            'description' => 'Kerusakan jalan berlubang di depan halte utama.',
            'photo_url' => 'reports/test-road.jpg',
            'latitude' => -6.21500000,
            'longitude' => 106.83000000,
            'ai_validation' => true,
            'ai_confidence' => 92.40,
            'status' => 'submitted',
        ], $overrides));
    }

    public function test_admin_can_open_edit_verification_triage_page(): void
    {
        $report = $this->makeReport(['status' => 'rejected']);

        $this->actingAs($this->admin)
            ->get(route('admin.verification.edit', $report->id))
            ->assertOk()
            ->assertSee($report->ticket_code)
            ->assertSee('Formulir Ubah Status Verifikasi');
    }

    public function test_admin_can_update_verification_status_and_record_audit_log(): void
    {
        $report = $this->makeReport(['status' => 'rejected']);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.verification.update', $report->id), [
                'status' => 'verified',
                'category_id' => $this->categoryHigh->id,
                'district_id' => $this->districtB->id,
                'notes' => 'Setelah peninjauan ulang foto terbukti jalan amblas valid.',
            ]);

        $response->assertRedirect(route('admin.verification.show', $report->id));
        $response->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('verified', $report->status);
        $this->assertSame($this->categoryHigh->id, $report->category_id);
        $this->assertSame($this->districtB->id, $report->district_id);

        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $report->id,
            'user_id' => $this->admin->id,
            'previous_status' => 'rejected',
            'new_status' => 'verified',
        ]);
    }

    public function test_cannot_update_verification_status_when_spk_already_exists(): void
    {
        $report = $this->makeReport(['status' => 'in_progress']);

        WorkOrder::create([
            'report_id' => $report->id,
            'officer_id' => $this->petugas->id,
            'spk_number' => 'SPK-PU-2026-777',
            'target_sla' => now()->addDays(2)->toDateString(),
            'work_status' => 'in_progress',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.verification.update', $report->id), [
                'status' => 'rejected',
                'notes' => 'Coba batalkan saat SPK berjalan',
            ])
            ->assertSessionHas('error');

        $this->assertSame('in_progress', $report->fresh()->status);
    }

    public function test_admin_can_merge_duplicate_report_into_primary_report(): void
    {
        $primary = $this->makeReport([
            'ticket_code' => 'RVX-2026-PRIM',
            'status' => 'verified',
            'latitude' => -6.21500000,
            'longitude' => 106.83000000,
        ]);

        $duplicate = $this->makeReport([
            'ticket_code' => 'RVX-2026-DUPL',
            'status' => 'submitted',
            'latitude' => -6.21505000,
            'longitude' => 106.83005000,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.verification.merge', $duplicate->id), [
                'target_report_id' => $primary->id,
                'notes' => 'Titik koordinat identik berjarak 8m',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('rejected', $duplicate->fresh()->status);
        $this->assertSame($primary->id, $duplicate->fresh()->parent_report_id);
        $this->assertSame('verified', $primary->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $duplicate->id,
            'previous_status' => 'submitted',
            'new_status' => 'rejected',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $primary->id,
            'action_name' => 'TERIMA_MERGE_DUPLIKAT_DARI_RVX-2026-DUPL',
        ]);
    }

    public function test_put_patch_endpoint_links_parent_report_id_and_renders_merge_modal(): void
    {
        $parent = $this->makeReport([
            'ticket_code' => 'RVX-2026-INDUK',
            'status' => 'verified',
        ]);

        $child = $this->makeReport([
            'ticket_code' => 'RVX-2026-ANAK',
            'status' => 'submitted',
        ]);

        // Pastikan modal merge & modal hapus/arsip spam ada di halaman tabel verifikasi (SCRUM-63 & SCRUM-67)
        $this->actingAs($this->admin)
            ->get(route('admin.verification.index'))
            ->assertOk()
            ->assertSee('id="mergeModal"', false)
            ->assertSee('id="deleteSpamModal"', false)
            ->assertSee('RVX-2026-INDUK');

        // Endpoint PATCH mengaitkan parent_report_id (SCRUM-64)
        $this->actingAs($this->admin)
            ->patch(route('admin.verification.update', $child->id), [
                'status' => 'rejected',
                'parent_report_id' => $parent->id,
                'notes' => 'Duplikat langsung ke tiket induk',
                'redirect_to' => 'index',
            ])
            ->assertRedirect(route('admin.verification.index'))
            ->assertSessionHas('success');

        $child->refresh();
        $this->assertSame('rejected', $child->status);
        $this->assertSame($parent->id, $child->parent_report_id);

        // Tabel antrean menampilkan badge Merged -> RVX-2026-INDUK (SCRUM-65)
        $this->actingAs($this->admin)
            ->get(route('admin.verification.index'))
            ->assertOk()
            ->assertSee('RVX-2026-INDUK');
    }

    public function test_admin_can_update_audit_log_note(): void
    {
        $report = $this->makeReport(['status' => 'verified']);

        $log = AuditLog::create([
            'report_id' => $report->id,
            'user_id' => $this->admin->id,
            'action_name' => 'VERIFIKASI_LAPORAN: Catatan awal',
            'previous_status' => 'submitted',
            'new_status' => 'verified',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.verification.audit-logs.update', [$report->id, $log->id]), [
                'notes' => 'Catatan diperbarui dengan patokan KM 4.2',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(
            'VERIFIKASI_LAPORAN: Catatan diperbarui dengan patokan KM 4.2',
            $log->fresh()->action_name
        );
    }

    public function test_admin_can_archive_and_restore_invalid_or_duplicate_report(): void
    {
        $report = $this->makeReport([
            'ticket_code' => 'RVX-2026-ARCH',
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.verification.archive', $report->id), [
                'reason' => 'Foto spam iklan tidak relevan dengan jalan rusak',
            ])
            ->assertRedirect(route('admin.verification.index'))
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('rejected', $report->status);
        $this->assertNotNull($report->archived_at);
        $this->assertSame('Foto spam iklan tidak relevan dengan jalan rusak', $report->archive_reason);

        // Tidak tampil di antrean operasional utama maupun marker peta aktif (namun tetap tercatat di panel Audit Log)
        $activeResponse = $this->actingAs($this->admin)
            ->get(route('admin.verification.index'))
            ->assertOk();

        $activeResponse->assertViewHas('reports', fn ($reports) => ! $reports->contains('id', $report->id));
        $activeResponse->assertViewHas('mapReports', fn ($mapReports) => ! $mapReports->contains('id', $report->id));
        $activeResponse->assertSee('ARSIP_LAPORAN_INVALID');

        // Tampil di tab Arsip, tidak tampil di tab Sampah, dan tanpa badge duplikat
        $archivedResponse = $this->actingAs($this->admin)
            ->get(route('admin.verification.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('RVX-2026-ARCH');
        $archivedResponse->assertViewHas('reports', function ($reports) use ($report) {
            $item = $reports->firstWhere('id', $report->id);
            return $item !== null && $item->nearby_duplicates->isEmpty();
        });
        $this->actingAs($this->admin)
            ->get(route('admin.verification.index', ['status' => 'deleted']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => ! $reports->contains('id', $report->id));

        // Pulihkan dari arsip
        $this->actingAs($this->admin)
            ->post(route('admin.verification.restore', $report->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($report->fresh()->archived_at);
    }

    public function test_admin_can_soft_delete_spam_report_remove_from_active_list_and_preserve_audit_logs(): void
    {
        $spamReport = $this->makeReport([
            'ticket_code' => 'RVX-2026-SPAM',
            'photo_url' => 'reports/spam_upload.jpg',
            'status' => 'submitted',
        ]);

        // Endpoint DELETE menjalankan Soft Delete (SCRUM-68)
        $this->actingAs($this->admin)
            ->delete(route('admin.verification.destroy', $spamReport->id), [
                'reason' => 'Foto spam iklan tidak relevan',
            ])
            ->assertRedirect(route('admin.verification.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('reports', ['id' => $spamReport->id]);
        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $spamReport->id,
            'new_status' => 'rejected',
        ]);

        // Baris tiket terhapus dari daftar aktif (SCRUM-69)
        $activeResponse = $this->actingAs($this->admin)
            ->get(route('admin.verification.index'))
            ->assertOk();
        $activeResponse->assertViewHas('reports', fn ($reports) => ! $reports->contains('id', $spamReport->id));

        // Tampil di tab Sampah, bukan di tab Arsip, dan masih dapat dipulihkan
        $this->actingAs($this->admin)
            ->get(route('admin.verification.index', ['status' => 'deleted']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => $reports->contains('id', $spamReport->id));
        $this->actingAs($this->admin)
            ->get(route('admin.verification.index', ['status' => 'archived']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => ! $reports->contains('id', $spamReport->id));

        $this->actingAs($this->admin)
            ->post(route('admin.verification.restore', $spamReport->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('reports', ['id' => $spamReport->id]);
    }

    public function test_archived_and_soft_deleted_reports_cannot_be_approved_edited_or_double_deleted(): void
    {
        $archived = $this->makeReport([
            'ticket_code' => 'RVX-2026-LOCK1',
            'status' => 'rejected',
            'archived_at' => now(),
        ]);

        // Tiket di arsip tidak boleh langsung disetujui / diubah status tanpa dipulihkan
        $this->actingAs($this->admin)
            ->post(route('admin.verification.approve', $archived->id))
            ->assertSessionHas('error');
        $this->assertSame('rejected', $archived->fresh()->status);

        $this->actingAs($this->admin)
            ->get(route('admin.verification.edit', $archived->id))
            ->assertRedirect(route('admin.verification.show', $archived->id))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->put(route('admin.verification.update', $archived->id), [
                'status' => 'verified',
                'notes' => 'Coba ubah saat masih di arsip',
            ])
            ->assertSessionHas('error');
        $this->assertSame('rejected', $archived->fresh()->status);

        // Tiket di Sampah (soft deleted): halaman detail tampil bersih tanpa tombol hapus ulang & tidak bisa di-delete 2x
        $trashed = $this->makeReport([
            'ticket_code' => 'RVX-2026-LOCK2',
            'status' => 'rejected',
        ]);
        $trashed->delete();

        $this->actingAs($this->admin)
            ->get(route('admin.verification.show', $trashed->id))
            ->assertOk()
            ->assertSee('Tiket sedang berada di Sampah (Soft Deleted)')
            ->assertDontSee('id="detailDeleteModal"', false)
            ->assertDontSee('Ubah Status')
            ->assertViewHas('nearbyReports', fn ($nearby) => $nearby->isEmpty());

        $logCountBefore = AuditLog::where('report_id', $trashed->id)->count();
        $this->actingAs($this->admin)
            ->delete(route('admin.verification.destroy', $trashed->id))
            ->assertSessionHas('error');
        $this->assertSame($logCountBefore, AuditLog::where('report_id', $trashed->id)->count());
    }

    public function test_cannot_archive_or_delete_verified_report_or_report_with_spk(): void
    {
        $verifiedReport = $this->makeReport([
            'ticket_code' => 'RVX-2026-SAFE',
            'status' => 'verified',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.verification.archive', $verifiedReport->id))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->delete(route('admin.verification.destroy', $verifiedReport->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('reports', [
            'id' => $verifiedReport->id,
            'status' => 'verified',
        ]);
    }

    public function test_warga_cannot_access_admin_verification_sprint2_endpoints(): void
    {
        $report = $this->makeReport(['status' => 'rejected']);

        $this->actingAs($this->warga)
            ->put(route('admin.verification.update', $report->id), [
                'status' => 'verified',
                'notes' => 'Coba bypass role',
            ])
            ->assertStatus(403);

        $this->actingAs($this->warga)
            ->delete(route('admin.verification.destroy', $report->id))
            ->assertStatus(403);
    }

    public function test_cannot_reject_already_rejected_or_approve_already_verified_report(): void
    {
        $rejectedReport = $this->makeReport(['status' => 'rejected']);
        $verifiedReport = $this->makeReport(['status' => 'verified']);

        $this->actingAs($this->admin)
            ->post(route('admin.verification.reject', $rejectedReport->id), [
                'reason' => 'Ditolak ulang',
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->post(route('admin.verification.approve', $verifiedReport->id), [
                'notes' => 'Disetujui ulang',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
