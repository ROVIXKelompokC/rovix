<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_rejects_email_without_tld_and_non_numeric_phone_and_short_password(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Warga Uji',
            'email' => 'warga@localhost',
            'phone_number' => 'abc123',
            'password' => '12345',
            'password_confirmation' => '12345',
        ]);

        $response->assertSessionHasErrors(['email', 'phone_number', 'password']);
    }

    public function test_register_accepts_valid_domain_email_and_indonesian_phone(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Warga Valid',
            'email' => 'warga.valid@gmail.com',
            'phone_number' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('warga.dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'warga.valid@gmail.com']);
    }
}
