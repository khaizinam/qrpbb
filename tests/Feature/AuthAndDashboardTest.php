<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_home_and_dashboard_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_register_with_username_password_and_repass(): void
    {
        $response = $this->post('/register', [
            'username' => 'khaizinam',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('username', 'khaizinam')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'sepay_payment_prefix' => 'QR',
        ]);
    }

    public function test_register_fails_when_repass_does_not_match(): void
    {
        $response = $this->from('/register')->post('/register', [
            'username' => 'testuser',
            'password' => 'secret123',
            'password_confirmation' => 'different123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_login_view_dashboard_with_logout_button_and_logout(): void
    {
        $user = User::create([
            'name' => 'khachhang01',
            'username' => 'khachhang01',
            'password' => 'mypassword',
        ]);

        $loginResponse = $this->post('/login', [
            'username' => 'khachhang01',
            'password' => 'mypassword',
        ]);

        $loginResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $dashboardResponse = $this->get('/dashboard');
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('khachhang01');
        $dashboardResponse->assertSee(route('logout'), false);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'demo01',
            'username' => 'demo01',
            'password' => 'correctpass',
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'demo01',
            'password' => 'wrongpass',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['username']);
        $this->assertGuest();
    }
}
