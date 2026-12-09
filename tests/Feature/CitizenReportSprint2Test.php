<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CitizenReportSprint2Test extends TestCase
{
    use RefreshDatabase;

    protected User $warga;
    protected User $otherWarga;
    protected District $districtOld;
    protected District $districtNew;
    protected ReportCategory $categoryOld;
    protected ReportCategory $categoryNew;

    protected function setUp(): void
    {
        parent::setUp();

        $this->districtOld = District::create([
            'name' => 'Kecamatan Jagakarsa',
            'city_code' => 'JKS-01',
        ]);

        $this->districtNew = District::create([
            'name' => 'Kecamatan Pasar Minggu',
            'city_code' => 'JKS-02',
        ]);

        $this->categoryOld = ReportCategory::create([
            'category_name' => 'Retak Buaya & Trotoar Rusak',
            'severity_level' => 3,
        ]);

        $this->categoryNew = ReportCategory::create([
            'category_name' => 'Jalan Berlubang Dalam (Pothole)',
            'severity_level' => 5,
        ]);

        $this->warga = User::create([
            'district_id' => $this->districtOld->id,
            'name' => 'Dodo Warga Pelapor',
            'email' => 'dodo.warga@rovix.id',
            'phone_number' => '081311112222',
            'password' => bcrypt('password'),
            'role' => 'warga',
        ]);

        $this->otherWarga = User::create([
            'district_id' => $this->districtNew->id,
            'name' => 'Warga Lain',
            'email' => 'warga.lain@rovix.id',
            'phone_number' => '081333334444',
            'password' => bcrypt('password'),
            'role' => 'warga',
        ]);
    }

    protected function makeReport(array $overrides = []): Report
    {
        return Report::create(array_merge([
            'user_id' => $this->warga->id,
            'category_id' => $this->categoryOld->id,
            'district_id' => $this->districtOld->id,
            'ticket_code' => 'RVX-2026-' . random_int(1000, 9999),
            'description' => 'Lubang jalan dekat patokan minimarket Stasiun Tanjung Barat.',
            'photo_url' => 'reports/old-photo.jpg',
            'latitude' => -6.30720000,
            'longitude' => 106.83980000,
            'ai_validation' => true,
            'ai_confidence' => 94.25,
            'status' => 'submitted',
        ], $overrides));
    }

    public function test_warga_can_open_prefilled_edit_form_for_own_submitted_report(): void
    {
        $report = $this->makeReport([
            'ticket_code' => 'RVX-2026-5401',
            'description' => 'Aspal retak parah patokan depan Apotek Kimia Farma Lenteng Agung.',
            'latitude' => -6.31234567,
            'longitude' => 106.84123456,
        ]);

        $response = $this->actingAs($this->warga)
            ->get("/warga/reports/{$report->id}/edit");

        $response->assertOk();
        $response->assertViewIs('warga.reports.edit');
        $response->assertSee('RVX-2026-5401');
        $response->assertSee('Aspal retak parah patokan depan Apotek Kimia Farma Lenteng Agung.');
        $response->assertSee('-6.31234567');
        $response->assertSee('106.84123456');
        $response->assertViewHas('report', fn (Report $viewReport) => $viewReport->id === $report->id);
    }

    public function test_warga_can_update_submitted_report_data_and_records_updated_at_and_audit_log(): void
    {
        $initialTime = Carbon::parse('2026-12-01 09:00:00');
        Carbon::setTestNow($initialTime);

        $report = $this->makeReport([
            'ticket_code' => 'RVX-2026-5402',
        ]);

        $updateTime = Carbon::parse('2026-12-02 14:30:00');
        Carbon::setTestNow($updateTime);

        $response = $this->actingAs($this->warga)
            ->put("/warga/reports/{$report->id}", [
                'category_id' => $this->categoryNew->id,
                'district_id' => $this->districtNew->id,
                'description' => 'Perbaikan info: Lubang sedalam 15cm tepat di depan Halte Pasar Minggu arah selatan.',
                'latitude' => -6.28550000,
                'longitude' => 106.84420000,
            ]);

        $response->assertRedirect(route('warga.reports.show', $report->id));
        $response->assertSessionHas('success');

        $report->refresh();
        $this->assertSame($this->categoryNew->id, $report->category_id);
        $this->assertSame($this->districtNew->id, $report->district_id);
        $this->assertSame(
            'Perbaikan info: Lubang sedalam 15cm tepat di depan Halte Pasar Minggu arah selatan.',
            $report->description
        );
        $this->assertEqualsWithDelta(-6.28550000, $report->latitude, 0.000001);
        $this->assertEqualsWithDelta(106.84420000, $report->longitude, 0.000001);
        $this->assertSame('reports/old-photo.jpg', $report->photo_url);
        $this->assertSame('submitted', $report->status);
        $this->assertTrue($report->updated_at->greaterThan($initialTime));
        $this->assertSame('2026-12-02 14:30:00', $report->updated_at->format('Y-m-d H:i:s'));

        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $report->id,
            'user_id' => $this->warga->id,
            'action_name' => 'PERUBAHAN_LAPORAN_WARGA',
            'previous_status' => 'submitted',
            'new_status' => 'submitted',
        ]);

        Carbon::setTestNow();
    }

    public function test_warga_can_replace_photo_when_updating_submitted_report(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('reports/old-photo.jpg', 'old-binary');

        $report = $this->makeReport([
            'photo_url' => 'reports/old-photo.jpg',
        ]);

        $newPhoto = UploadedFile::fake()->image('lubang_jalan_baru.jpg', 640, 480);

        $response = $this->actingAs($this->warga)
            ->put("/warga/reports/{$report->id}", [
                'photo' => $newPhoto,
                'category_id' => $this->categoryNew->id,
                'district_id' => $this->districtOld->id,
                'description' => 'Foto diperbarui agar lubang jalan di tikungan lebih jelas terlihat.',
                'latitude' => -6.30720000,
                'longitude' => 106.83980000,
            ]);

        $response->assertRedirect(route('warga.reports.show', $report->id));

        $report->refresh();
        $this->assertNotSame('reports/old-photo.jpg', $report->photo_url);
        Storage::disk('public')->assertExists($report->photo_url);
        $this->assertGreaterThan(0, $report->ai_confidence);
    }

    public function test_warga_cannot_edit_or_update_report_when_status_is_not_submitted(): void
    {
        foreach (['verified', 'in_progress', 'resolved', 'rejected'] as $lockedStatus) {
            $report = $this->makeReport([
                'status' => $lockedStatus,
                'description' => "Deskripsi awal terkunci status {$lockedStatus}.",
            ]);

            $this->actingAs($this->warga)
                ->get("/warga/reports/{$report->id}/edit")
                ->assertRedirect(route('warga.reports.show', $report->id))
                ->assertSessionHas('error');

            $this->actingAs($this->warga)
                ->put("/warga/reports/{$report->id}", [
                    'category_id' => $this->categoryNew->id,
                    'district_id' => $this->districtNew->id,
                    'description' => 'Mencoba ubah laporan yang sudah diverifikasi admin.',
                    'latitude' => -6.29000000,
                    'longitude' => 106.85000000,
                ])
                ->assertRedirect(route('warga.reports.show', $report->id))
                ->assertSessionHas('error');

            $this->assertSame(
                "Deskripsi awal terkunci status {$lockedStatus}.",
                $report->fresh()->description
            );
        }
    }

    public function test_other_warga_cannot_edit_or_update_someone_elses_submitted_report(): void
    {
        $report = $this->makeReport([
            'description' => 'Laporan asli milik Dodo yang tidak boleh diubah orang lain.',
        ]);

        $this->actingAs($this->otherWarga)
            ->get("/warga/reports/{$report->id}/edit")
            ->assertForbidden();

        $this->actingAs($this->otherWarga)
            ->put("/warga/reports/{$report->id}", [
                'category_id' => $this->categoryNew->id,
                'district_id' => $this->districtNew->id,
                'description' => 'Percobaan sabotase deskripsi oleh akun warga lain.',
                'latitude' => -6.28000000,
                'longitude' => 106.82000000,
            ])
            ->assertForbidden();

        $this->assertSame(
            'Laporan asli milik Dodo yang tidak boleh diubah orang lain.',
            $report->fresh()->description
        );
    }

    public function test_update_submitted_report_validates_inputs(): void
    {
        $report = $this->makeReport();

        $this->actingAs($this->warga)
            ->from("/warga/reports/{$report->id}/edit")
            ->put("/warga/reports/{$report->id}", [
                'category_id' => 9999,
                'district_id' => 9999,
                'description' => 'pendek',
                'latitude' => 123,
                'longitude' => 456,
            ])
            ->assertRedirect("/warga/reports/{$report->id}/edit")
            ->assertSessionHasErrors([
                'category_id',
                'district_id',
                'description',
                'latitude',
                'longitude',
            ]);
    }

    public function test_edit_and_cancel_actions_only_appear_inside_detail_page_for_submitted_reports(): void
    {
        $submitted = $this->makeReport([
            'ticket_code' => 'RVX-2026-5801',
            'status' => 'submitted',
        ]);

        $verified = $this->makeReport([
            'ticket_code' => 'RVX-2026-5802',
            'status' => 'verified',
        ]);

        // Halaman daftar riwayat & dashboard warga tidak menampilkan tombol Edit/Batalkan di luar
        $this->actingAs($this->warga)
            ->get(route('warga.reports.index'))
            ->assertOk()
            ->assertDontSee('id="cancelReportModal"', false)
            ->assertDontSee("openCancelReportModal(", false)
            ->assertDontSee(route('warga.reports.edit', $submitted->id), false);

        $this->actingAs($this->warga)
            ->get(route('warga.dashboard'))
            ->assertOk()
            ->assertDontSee('id="cancelReportModal"', false)
            ->assertDontSee("openCancelReportModal(", false)
            ->assertDontSee(route('warga.reports.edit', $submitted->id), false);

        // Halaman Lihat Detail Tiket menampilkan Edit & Batalkan khusus untuk status submitted
        $this->actingAs($this->warga)
            ->get(route('warga.reports.show', $submitted->id))
            ->assertOk()
            ->assertSee('id="cancelReportModal"', false)
            ->assertSee("openCancelReportModal({$submitted->id},", false)
            ->assertSee(route('warga.reports.edit', $submitted->id), false);

        $this->actingAs($this->warga)
            ->get(route('warga.reports.show', $verified->id))
            ->assertOk()
            ->assertDontSee("openCancelReportModal({$verified->id},", false)
            ->assertDontSee(route('warga.reports.edit', $verified->id), false);
    }

    public function test_warga_can_soft_delete_own_submitted_report_and_it_disappears_from_active_history(): void
    {
        $submitted = $this->makeReport([
            'ticket_code' => 'RVX-2026-5803',
            'description' => 'Laporan salah kirim titik koordinat yang ingin dibatalkan warga.',
            'status' => 'submitted',
        ]);

        $activeVerified = $this->makeReport([
            'ticket_code' => 'RVX-2026-5804',
            'description' => 'Laporan aktif yang sudah diverifikasi dinas.',
            'status' => 'verified',
        ]);

        $response = $this->actingAs($this->warga)
            ->delete("/warga/reports/{$submitted->id}");

        $response->assertRedirect(route('warga.reports.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('reports', [
            'id' => $submitted->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'report_id' => $submitted->id,
            'user_id' => $this->warga->id,
            'action_name' => 'PEMBATALAN_LAPORAN_WARGA',
            'previous_status' => 'submitted',
            'new_status' => 'cancelled',
        ]);

        // Request pertama menampilkan flash sukses namun kartu laporan sudah hilang dari koleksi aktif
        $indexResponse = $this->actingAs($this->warga)
            ->get(route('warga.reports.index'));

        $indexResponse->assertOk();
        $indexResponse->assertDontSee('Laporan salah kirim titik koordinat yang ingin dibatalkan warga.');
        $indexResponse->assertSee('RVX-2026-5804');
        $indexResponse->assertViewHas('reports', fn ($paginator) => ! $paginator->getCollection()->contains('id', $submitted->id));
        $indexResponse->assertViewHas('stats', function (array $stats) {
            return $stats['total'] === 1 && $stats['submitted'] === 0;
        });

        // Request berikutnya setelah flash session habis benar-benar bersih dari kode tiket yang dihapus
        $this->actingAs($this->warga)
            ->get(route('warga.reports.index'))
            ->assertOk()
            ->assertDontSee('RVX-2026-5803')
            ->assertSee('RVX-2026-5804');

        $this->actingAs($this->warga)
            ->get(route('warga.dashboard'))
            ->assertOk()
            ->assertDontSee('RVX-2026-5803')
            ->assertSee('RVX-2026-5804');

        $this->actingAs($this->warga)
            ->get(route('warga.reports.show', $submitted->id))
            ->assertNotFound();
    }

    public function test_warga_cannot_delete_own_report_when_status_is_not_submitted(): void
    {
        foreach (['verified', 'in_progress', 'resolved', 'rejected'] as $lockedStatus) {
            $report = $this->makeReport([
                'status' => $lockedStatus,
            ]);

            $this->actingAs($this->warga)
                ->delete("/warga/reports/{$report->id}")
                ->assertRedirect(route('warga.reports.show', $report->id))
                ->assertSessionHas('error');

            $this->assertNotSoftDeleted('reports', [
                'id' => $report->id,
            ]);
        }
    }

    public function test_other_warga_cannot_delete_someone_elses_submitted_report(): void
    {
        $report = $this->makeReport([
            'status' => 'submitted',
        ]);

        $this->actingAs($this->otherWarga)
            ->delete("/warga/reports/{$report->id}")
            ->assertForbidden();

        $this->assertNotSoftDeleted('reports', [
            'id' => $report->id,
        ]);
    }

    public function test_edit_and_show_pages_display_30m_proximity_alert_when_another_active_report_is_nearby(): void
    {
        $nearbyActive = $this->makeReport([
            'user_id' => $this->otherWarga->id,
            'ticket_code' => 'RVX-2026-NEAR1',
            'status' => 'verified',
            'latitude' => -6.30720000,
            'longitude' => 106.83980000,
        ]);

        $farActive = $this->makeReport([
            'user_id' => $this->otherWarga->id,
            'ticket_code' => 'RVX-2026-FAR99',
            'status' => 'verified',
            'latitude' => -6.32500000,
            'longitude' => 106.86000000,
        ]);

        // Sekitar ~10.5 meter dari $nearbyActive (< 30m FR-04)
        $myReport = $this->makeReport([
            'user_id' => $this->warga->id,
            'ticket_code' => 'RVX-2026-MY54',
            'status' => 'submitted',
            'latitude' => -6.30728000,
            'longitude' => 106.83985000,
        ]);

        $editResponse = $this->actingAs($this->warga)
            ->get(route('warga.reports.edit', $myReport->id));

        $editResponse->assertOk();
        $editResponse->assertViewHas('nearbyReports', function ($collection) use ($nearbyActive, $farActive, $myReport) {
            return $collection !== null
                && $collection->contains('id', $nearbyActive->id)
                && ! $collection->contains('id', $farActive->id)
                && ! $collection->contains('id', $myReport->id);
        });
        $editResponse->assertSee('Peringatan Kedekatan Lokasi (Radius 30m)');
        $editResponse->assertSee('RVX-2026-NEAR1');

        $showResponse = $this->actingAs($this->warga)
            ->get(route('warga.reports.show', $myReport->id));

        $showResponse->assertOk();
        $showResponse->assertViewHas('nearbyReports', fn ($collection) => $collection->contains('id', $nearbyActive->id));
        $showResponse->assertSee('RVX-2026-NEAR1');
    }

    public function test_store_generates_unique_ticket_code_when_latest_report_is_soft_deleted(): void
    {
        Storage::fake('public');
        $year = date('Y');

        $first = $this->makeReport(['ticket_code' => "RVX-{$year}-0001"]);
        $second = $this->makeReport(['ticket_code' => "RVX-{$year}-0002"]);
        $second->delete();

        $response = $this->actingAs($this->warga)
            ->post(route('warga.reports.store'), [
                'photo' => UploadedFile::fake()->image('jalan.jpg', 640, 480),
                'category_id' => $this->categoryNew->id,
                'district_id' => $this->districtNew->id,
                'latitude' => -6.28950000,
                'longitude' => 106.84020000,
                'description' => 'Lubang jalan cukup dalam di dekat persimpangan utama.',
            ]);

        $created = Report::where('user_id', $this->warga->id)
            ->where('id', '>', $second->id)
            ->first();

        $this->assertNotNull($created);
        $this->assertNotSame($second->ticket_code, $created->ticket_code);
        $this->assertNotSame($first->ticket_code, $created->ticket_code);
        $response->assertRedirect(route('warga.reports.show', $created->id));
    }
}
