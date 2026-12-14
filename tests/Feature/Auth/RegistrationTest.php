<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'user',
        ]);
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    public function test_new_users_can_register_with_optional_location(): void
    {
        $response = $this->post('/register', [
            'name' => 'Toko Padang Parts',
            'email' => 'padang@example.com',
            'location' => 'Padang Timur / Kec. Kuranji',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'padang@example.com',
            'location' => 'Padang Timur / Kec. Kuranji',
            'role' => 'user',
        ]);
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');
    }

    public function test_registration_ignores_role_input_and_always_sets_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'sneaky@example.com',
            'role' => 'user',
        ]);
        $response->assertRedirect(route('login'));
    }
}
