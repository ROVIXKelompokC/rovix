<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 2 (Guntur): SCRUM-78 & SCRUM-82 - Update & Delete Master Wilayah Kecamatan.
 */
class DistrictSprint2Test extends TestCase
{
    use RefreshDatabase;

    private District $district;
    private District $otherDistrict;
    private User $admin;
    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = District::create([
            'name' => 'Kecamatan Jagakarsa',
            'city_code' => 'JKS-01',
        ]);

        $this->otherDistrict = District::create([
            'name' => 'Kecamatan Pancoran',
            'city_code' => 'JKS-03',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Dinas PU',
            'email' => 'admin.district@rovix.id',
            'phone_number' => '08110000010',
            'role' => 'admin',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.district@rovix.id',
            'phone_number' => '08120000010',
            'role' => 'warga',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_admin_can_open_prefilled_district_edit_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.districts.edit', $this->otherDistrict->id))
            ->assertOk()
            ->assertSee('Kecamatan Pancoran', false)
            ->assertSee('JKS-03', false);
    }

    public function test_admin_can_update_district_name_and_city_code(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.districts.update', $this->otherDistrict->id), [
                'name' => 'Kecamatan Pancoran Selatan',
                'city_code' => 'jks-09',
            ])
            ->assertRedirect(route('admin.districts.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('districts', [
            'id' => $this->otherDistrict->id,
            'name' => 'Kecamatan Pancoran Selatan',
            'city_code' => 'JKS-09',
        ]);
    }

    public function test_update_district_validates_required_and_unique_city_code(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.districts.update', $this->otherDistrict->id), [
                'name' => '',
                'city_code' => 'JKS-01',
            ])
            ->assertSessionHasErrors(['name', 'city_code']);

        // Keeping own city_code is allowed
        $this->actingAs($this->admin)
            ->put(route('admin.districts.update', $this->otherDistrict->id), [
                'name' => 'Kecamatan Pancoran Baru',
                'city_code' => 'JKS-03',
            ])
            ->assertRedirect(route('admin.districts.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_delete_unused_district(): void
    {
        $unused = District::create([
            'name' => 'Kecamatan Kosong',
            'city_code' => 'JKS-99',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.districts.destroy', $unused->id))
            ->assertRedirect(route('admin.districts.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('districts', ['id' => $unused->id]);
    }

    public function test_admin_cannot_delete_district_with_users_or_reports(): void
    {
        $category = ReportCategory::create([
            'category_name' => 'Lubang Jalan',
            'severity_level' => 4,
        ]);

        Report::create([
            'user_id' => $this->warga->id,
            'category_id' => $category->id,
            'district_id' => $this->otherDistrict->id,
            'ticket_code' => 'RVX-2026-7801',
            'description' => 'Laporan di Pancoran yang menahan penghapusan wilayah.',
            'photo_url' => 'reports/sample.jpg',
            'latitude' => -6.2500,
            'longitude' => 106.8400,
            'ai_validation' => true,
            'ai_confidence' => 92.5,
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.districts.destroy', $this->otherDistrict->id))
            ->assertRedirect(route('admin.districts.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('districts', ['id' => $this->otherDistrict->id]);
    }

    public function test_non_admin_cannot_update_or_delete_district(): void
    {
        $this->actingAs($this->warga)
            ->get(route('admin.districts.edit', $this->otherDistrict->id))
            ->assertForbidden();

        $this->actingAs($this->warga)
            ->put(route('admin.districts.update', $this->otherDistrict->id), [
                'name' => 'Diubah Warga',
                'city_code' => 'WRG-01',
            ])
            ->assertForbidden();

        $this->actingAs($this->warga)
            ->delete(route('admin.districts.destroy', $this->otherDistrict->id))
            ->assertForbidden();
    }
}
