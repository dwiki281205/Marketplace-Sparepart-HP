<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_dashboard_route_redirects_by_role(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('home'));
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_home_shares_authenticated_user_data_and_clears_after_logout(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin RePart',
            'email' => 'admin@repart.test',
            'role' => 'admin',
        ]);

        // Saat guest: auth.user = null
        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->where('auth.user', null)
            );

        // Saat login: auth.user membawa id, name, email, role
        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->where('auth.user.id', $admin->id)
                ->where('auth.user.name', 'Admin RePart')
                ->where('auth.user.email', 'admin@repart.test')
                ->where('auth.user.role', 'admin')
            );

        // Setelah logout: redirect ke / dengan auth.user = null
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->where('auth.user', null)
            );
    }
}
