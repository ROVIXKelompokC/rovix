<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Rating;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 2 (Naswa): SCRUM-94 & SCRUM-98 - Update & Delete Rating & Ulasan Kepuasan Warga.
 */
class RatingSprint2Test extends TestCase
{
    use RefreshDatabase;

    private User $warga;
    private User $otherWarga;
    private User $admin;
    private Rating $rating;

    protected function setUp(): void
    {
        parent::setUp();

        $district = District::create([
            'name' => 'Kecamatan Pasar Minggu',
            'city_code' => 'JKS-04',
        ]);

        $category = ReportCategory::create([
            'category_name' => 'Jalan Berlubang',
            'severity_level' => 4,
        ]);

        $this->warga = User::create([
            'name' => 'Rizky Pratama',
            'email' => 'warga.rating@rovix.id',
            'phone_number' => '08120000030',
            'role' => 'warga',
            'district_id' => $district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->otherWarga = User::create([
            'name' => 'Warga Lain',
            'email' => 'other.rating@rovix.id',
            'phone_number' => '08120000031',
            'role' => 'warga',
            'district_id' => $district->id,
            'password' => Hash::make('password123'),
        ]);

        $this->admin = User::create([
            'name' => 'Admin Dinas PU',
            'email' => 'admin.rating@rovix.id',
            'phone_number' => '08110000030',
            'role' => 'admin',
            'district_id' => $district->id,
            'password' => Hash::make('password123'),
        ]);

        $report = Report::create([
            'user_id' => $this->warga->id,
            'category_id' => $category->id,
            'district_id' => $district->id,
            'ticket_code' => 'RVX-2026-9401',
            'description' => 'Perbaikan jalan di Pasar Minggu sudah selesai ditangani.',
            'photo_url' => 'reports/sample.jpg',
            'latitude' => -6.2800,
            'longitude' => 106.8400,
            'ai_validation' => true,
            'ai_confidence' => 94.0,
            'status' => 'resolved',
        ]);

        $this->rating = Rating::create([
            'report_id' => $report->id,
            'user_id' => $this->warga->id,
            'score' => 4,
            'review_text' => 'Perbaikan cukup rapi dan cepat.',
            'created_at' => now(),
        ]);
    }

    public function test_owner_warga_can_open_prefilled_rating_edit_form(): void
    {
        $this->actingAs($this->warga)
            ->get(route('warga.ratings.edit', $this->rating->id))
            ->assertOk()
            ->assertSee('Perbaikan cukup rapi dan cepat.', false)
            ->assertSee('RVX-2026-9401', false);
    }

    public function test_owner_warga_can_update_rating_score_and_review_text(): void
    {
        $this->actingAs($this->warga)
            ->put(route('warga.ratings.update', $this->rating->id), [
                'score' => 5,
                'review_text' => 'Sangat memuaskan, aspal kembali mulus!',
            ])
            ->assertRedirect(route('warga.ratings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ratings', [
            'id' => $this->rating->id,
            'score' => 5,
            'review_text' => 'Sangat memuaskan, aspal kembali mulus!',
        ]);
    }

    public function test_update_rating_validates_score_between_1_and_5(): void
    {
        $this->actingAs($this->warga)
            ->put(route('warga.ratings.update', $this->rating->id), [
                'score' => 6,
                'review_text' => 'Skor di luar batas.',
            ])
            ->assertSessionHasErrors(['score']);

        $this->assertDatabaseHas('ratings', [
            'id' => $this->rating->id,
            'score' => 4,
        ]);
    }

    public function test_other_warga_or_admin_cannot_edit_or_update_rating(): void
    {
        $this->actingAs($this->otherWarga)
            ->get(route('warga.ratings.edit', $this->rating->id))
            ->assertForbidden();

        $this->actingAs($this->otherWarga)
            ->put(route('warga.ratings.update', $this->rating->id), [
                'score' => 1,
                'review_text' => 'Diubah warga lain.',
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->put(route('warga.ratings.update', $this->rating->id), [
                'score' => 1,
                'review_text' => 'Diubah admin.',
            ])
            ->assertForbidden();
    }

    public function test_owner_warga_can_delete_own_rating(): void
    {
        $this->actingAs($this->warga)
            ->delete(route('warga.ratings.destroy', $this->rating->id))
            ->assertRedirect(route('warga.ratings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('ratings', ['id' => $this->rating->id]);
    }

    public function test_other_warga_or_admin_cannot_delete_rating(): void
    {
        $this->actingAs($this->otherWarga)
            ->delete(route('warga.ratings.destroy', $this->rating->id))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('warga.ratings.destroy', $this->rating->id))
            ->assertForbidden();

        $this->assertDatabaseHas('ratings', ['id' => $this->rating->id]);
    }
}
