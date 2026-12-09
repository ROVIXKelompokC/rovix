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
 * Sprint 2 (Tipa): SCRUM-70 & SCRUM-74 - Update & Delete Master Kategori Kerusakan Jalan.
 */
class CategorySprint2Test extends TestCase
{
    use RefreshDatabase;

    private District $district;
    private ReportCategory $category;
    private ReportCategory $otherCategory;
    private User $admin;
    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = District::create([
            'name' => 'Kecamatan Tebet',
            'city_code' => 'JKS-02',
        ]);

        $this->category = ReportCategory::create([
            'category_name' => 'Jalan Berlubang Dalam',
            'severity_level' => 5,
        ]);

        $this->otherCategory = ReportCategory::create([
            'category_name' => 'Retak Rambut Aspal',
            'severity_level' => 2,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Dinas PU',
            'email' => 'admin.category@rovix.id',
            'phone_number' => '08110000020',
            'role' => 'admin',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga.category@rovix.id',
            'phone_number' => '08120000020',
            'role' => 'warga',
            'district_id' => $this->district->id,
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_admin_can_open_prefilled_category_edit_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.categories.edit', $this->otherCategory->id))
            ->assertOk()
            ->assertSee('Retak Rambut Aspal', false);
    }

    public function test_admin_can_update_category_name_and_severity_level(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $this->otherCategory->id), [
                'category_name' => 'Retak Buaya & Ambles',
                'severity_level' => 4,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('report_categories', [
            'id' => $this->otherCategory->id,
            'category_name' => 'Retak Buaya & Ambles',
            'severity_level' => 4,
        ]);
    }

    public function test_update_category_validates_unique_name_and_severity_range(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $this->otherCategory->id), [
                'category_name' => 'Jalan Berlubang Dalam',
                'severity_level' => 7,
            ])
            ->assertSessionHasErrors(['category_name', 'severity_level']);

        // Keeping own category_name is allowed
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $this->otherCategory->id), [
                'category_name' => 'Retak Rambut Aspal',
                'severity_level' => 3,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_delete_unused_category(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $this->otherCategory->id))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('report_categories', ['id' => $this->otherCategory->id]);
    }

    public function test_admin_cannot_delete_category_used_by_reports(): void
    {
        Report::create([
            'user_id' => $this->warga->id,
            'category_id' => $this->category->id,
            'district_id' => $this->district->id,
            'ticket_code' => 'RVX-2026-7001',
            'description' => 'Laporan yang memakai kategori jalan berlubang dalam.',
            'photo_url' => 'reports/sample.jpg',
            'latitude' => -6.2297,
            'longitude' => 106.8500,
            'ai_validation' => true,
            'ai_confidence' => 95.0,
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $this->category->id))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('report_categories', ['id' => $this->category->id]);
    }

    public function test_non_admin_cannot_update_or_delete_category(): void
    {
        $this->actingAs($this->warga)
            ->get(route('admin.categories.edit', $this->otherCategory->id))
            ->assertForbidden();

        $this->actingAs($this->warga)
            ->put(route('admin.categories.update', $this->otherCategory->id), [
                'category_name' => 'Kategori Ilegal',
                'severity_level' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($this->warga)
            ->delete(route('admin.categories.destroy', $this->otherCategory->id))
            ->assertForbidden();
    }
}
