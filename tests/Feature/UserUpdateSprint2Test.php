<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sprint 2 (Angel): SCRUM-114 - Edit data profil, peran hak akses (RBAC), dan zona wilayah tugas pengguna.
 */
class UserUpdateSprint2Test extends TestCase
{
    use RefreshDatabase;

    private District $districtA;
    private District $districtB;
    private User $admin;
    private User $targetUser;
    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->districtA = District::create([
            'name' => 'Kecamatan Coblong',
            'city_code' => 'BDG-01',
        ]);

        $this->districtB = District::create([
            'name' => 'Kecamatan Sukajadi',
            'city_code' => 'BDG-02',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Dinas PU',
            'email' => 'admin.dinas@rovix.id',
            'phone_number' => '08110000001',
            'role' => 'admin',
            'district_id' => $this->districtA->id,
            'password' => Hash::make('password123'),
        ]);

        $this->targetUser = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@rovix.id',
            'phone_number' => '081234567890',
            'role' => 'warga',
            'district_id' => $this->districtA->id,
            'password' => Hash::make('rahasia123'),
        ]);

        $this->otherUser = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti.rahma@rovix.id',
            'phone_number' => '081298765432',
            'role' => 'petugas',
            'district_id' => $this->districtB->id,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_admin_can_open_edit_form_prefilled_with_existing_user_data(): void
    {
        $editUrl = route('admin.users.edit', $this->targetUser);

        // Tombol Edit di halaman index & detail harus mengarah ke halaman edit
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($editUrl, false);

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $this->targetUser))
            ->assertOk()
            ->assertSee($editUrl, false);

        // Form edit terisi otomatis dengan data lama
        $response = $this->actingAs($this->admin)->get($editUrl);

        $response->assertOk()
            ->assertSee('value="Budi Santoso"', false)
            ->assertSee('value="budi.santoso@rovix.id"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('value="warga" selected', false)
            ->assertSee('value="' . $this->districtA->id . '" selected', false)
            ->assertSee('BDG-01 - Kecamatan Coblong')
            ->assertSee('BDG-02 - Kecamatan Sukajadi');
    }

    public function test_non_admin_and_guest_cannot_access_edit_or_update_user(): void
    {
        $editUrl = route('admin.users.edit', $this->targetUser);
        $updateUrl = route('admin.users.update', $this->targetUser);

        $this->get($editUrl)->assertRedirect(route('login'));
        $this->put($updateUrl, [])->assertRedirect(route('login'));
        $this->patch($updateUrl, [])->assertRedirect(route('login'));

        foreach ([$this->targetUser, $this->otherUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get($editUrl)->assertForbidden();
            $this->actingAs($nonAdmin)->put($updateUrl, [
                'name' => 'Perubahan Ilegal',
                'email' => $this->targetUser->email,
                'phone_number' => '0899999999',
                'role' => 'admin',
            ])->assertForbidden();
            $this->actingAs($nonAdmin)->patch($updateUrl, [
                'name' => 'Perubahan Ilegal',
                'email' => $this->targetUser->email,
                'phone_number' => '0899999999',
                'role' => 'admin',
            ])->assertForbidden();
        }
    }

    public function test_admin_can_update_user_profile_role_and_district_via_put_with_timestamp_and_notification(): void
    {
        $oldUpdatedAt = now()->subDays(3);
        User::where('id', $this->targetUser->id)->update(['updated_at' => $oldUpdatedAt]);
        $this->targetUser->refresh();

        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->targetUser), [
            'name' => 'Budi Santoso Baru',
            'email' => 'budi.baru@rovix.id',
            'phone_number' => '085611223344',
            'role' => 'petugas',
            'district_id' => $this->districtB->id,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->targetUser->refresh();

        $this->assertSame('Budi Santoso Baru', $this->targetUser->name);
        $this->assertSame('budi.baru@rovix.id', $this->targetUser->email);
        $this->assertSame('085611223344', $this->targetUser->phone_number);
        $this->assertSame('petugas', $this->targetUser->role);
        $this->assertSame($this->districtB->id, $this->targetUser->district_id);
        $this->assertTrue($this->targetUser->updated_at->greaterThan($oldUpdatedAt));

        // Perubahan hak akses langsung berlaku di sistem
        $this->actingAs($this->targetUser)
            ->get(route('petugas.dashboard'))
            ->assertOk();
    }

    public function test_admin_can_update_user_via_patch_and_clear_district_and_change_access_immediately(): void
    {
        $secondAdmin = User::create([
            'name' => 'Admin Wilayah',
            'email' => 'admin.wilayah@rovix.id',
            'phone_number' => '081122334455',
            'role' => 'admin',
            'district_id' => $this->districtA->id,
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.users.update', $secondAdmin), [
            'name' => 'Mantan Admin',
            'email' => 'mantan.admin@rovix.id',
            'phone_number' => '081199887766',
            'role' => 'warga',
            'district_id' => '',
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $secondAdmin->refresh();

        $this->assertSame('Mantan Admin', $secondAdmin->name);
        $this->assertSame('warga', $secondAdmin->role);
        $this->assertNull($secondAdmin->district_id);

        // Hak akses admin yang dicabut langsung ditolak oleh middleware RBAC
        $this->actingAs($secondAdmin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_validation_rejects_empty_required_fields(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.users.edit', $this->targetUser))
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => '',
                'email' => '',
                'phone_number' => '',
                'role' => '',
            ]);

        $response->assertRedirect(route('admin.users.edit', $this->targetUser))
            ->assertSessionHasErrors(['name', 'email', 'phone_number', 'role']);

        $this->targetUser->refresh();
        $this->assertSame('Budi Santoso', $this->targetUser->name);
        $this->assertSame('budi.santoso@rovix.id', $this->targetUser->email);
    }

    public function test_validation_rejects_conflicting_email_but_allows_keeping_own_email(): void
    {
        // Email bentrok dengan akun lain (otherUser) harus ditolak
        $conflictResponse = $this->actingAs($this->admin)
            ->from(route('admin.users.edit', $this->targetUser))
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Santoso',
                'email' => $this->otherUser->email,
                'phone_number' => '081234567890',
                'role' => 'petugas',
                'district_id' => $this->districtB->id,
            ]);

        $conflictResponse->assertRedirect(route('admin.users.edit', $this->targetUser))
            ->assertSessionHasErrors(['email']);

        $this->targetUser->refresh();
        $this->assertSame('budi.santoso@rovix.id', $this->targetUser->email);
        $this->assertSame('warga', $this->targetUser->role);

        // Menggunakan email sendiri tanpa diubah harus berhasil
        $sameEmailResponse = $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Santoso Tetap',
                'email' => $this->targetUser->email,
                'phone_number' => '081234567899',
                'role' => 'petugas',
                'district_id' => $this->districtB->id,
            ]);

        $sameEmailResponse->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->targetUser->refresh();
        $this->assertSame('Budi Santoso Tetap', $this->targetUser->name);
        $this->assertSame('petugas', $this->targetUser->role);
        $this->assertSame($this->districtB->id, $this->targetUser->district_id);
    }

    public function test_validation_rejects_invalid_role_and_district(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.users.edit', $this->targetUser))
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Santoso',
                'email' => $this->targetUser->email,
                'phone_number' => '081234567890',
                'role' => 'superadmin',
                'district_id' => 999999,
            ]);

        $response->assertRedirect(route('admin.users.edit', $this->targetUser))
            ->assertSessionHasErrors(['role', 'district_id']);
    }

    public function test_optional_password_keeps_old_password_when_blank_and_updates_when_provided(): void
    {
        // Kosongkan kata sandi -> kata sandi lama tetap berlaku
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Tanpa Ganti Password',
                'email' => $this->targetUser->email,
                'phone_number' => '081234567890',
                'role' => 'warga',
                'district_id' => $this->districtA->id,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->targetUser->refresh();
        $this->assertTrue(Hash::check('rahasia123', $this->targetUser->password));

        // Konfirmasi kata sandi tidak cocok -> ditolak
        $this->actingAs($this->admin)
            ->from(route('admin.users.edit', $this->targetUser))
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Ganti Password',
                'email' => $this->targetUser->email,
                'phone_number' => '081234567890',
                'role' => 'warga',
                'district_id' => $this->districtA->id,
                'password' => 'barubaru123',
                'password_confirmation' => 'tidakcocok',
            ])
            ->assertSessionHasErrors(['password']);

        // Kata sandi baru + konfirmasi cocok -> tersimpan
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->targetUser), [
                'name' => 'Budi Ganti Password',
                'email' => $this->targetUser->email,
                'phone_number' => '081234567890',
                'role' => 'warga',
                'district_id' => $this->districtA->id,
                'password' => 'barubaru123',
                'password_confirmation' => 'barubaru123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->targetUser->refresh();
        $this->assertTrue(Hash::check('barubaru123', $this->targetUser->password));
    }
}
