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

    public function test_public_registration_is_disabled_and_login_hides_register_link(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'username' => 'spammer01',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Đăng ký ngay')
            ->assertSee('Liên hệ zalo')
            ->assertSee('0846141788')
            ->assertSee('để yêu cầu đăng ký')
            ->assertDontSee('/register');
    }

    public function test_artisan_createuser_command_creates_user_with_settings_and_allows_login(): void
    {
        $this->artisan('createuser', [
            'username' => 'khaizinam',
            'password' => 'secret123',
        ])
            ->expectsOutputToContain('Đã tạo tài khoản thành công!')
            ->assertSuccessful();

        $user = User::where('username', 'khaizinam')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'sepay_payment_prefix' => 'QR',
        ]);

        $this->post('/login', [
            'username' => 'khaizinam',
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_artisan_createuser_command_validates_duplicate_username_and_short_password(): void
    {
        $this->artisan('createuser', [
            'username' => 'validuser',
            'password' => '12345',
        ])->assertFailed();

        $this->artisan('createuser', [
            'username' => 'invalid user!',
            'password' => 'secret123',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 0);

        $this->artisan('createuser', [
            'username' => 'admin01',
            'password' => 'secret123',
        ])->assertSuccessful();

        $this->artisan('createuser', [
            'username' => 'admin01',
            'password' => 'otherpass123',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 1);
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

    public function test_ip_is_blocked_for_one_hour_after_three_failed_login_attempts(): void
    {
        $user = User::create([
            'name' => 'demo02',
            'username' => 'demo02',
            'password' => 'correctpass',
        ]);

        $blockedIp = ['REMOTE_ADDR' => '203.0.113.10'];
        $otherIp = ['REMOTE_ADDR' => '203.0.113.20'];

        // 3 consecutive failed attempts from the same IP
        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables($blockedIp)
                ->from('/login')
                ->post('/login', [
                    'username' => 'demo02',
                    'password' => 'wrongpass',
                ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['username']);
            $this->assertGuest();
        }

        // 4th attempt from the blocked IP is rejected EVEN with the correct password
        $this->withServerVariables($blockedIp)
            ->from('/login')
            ->post('/login', [
                'username' => 'demo02',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username']);
        $this->assertGuest();

        // Login page shows block notice for the blocked IP
        $this->withServerVariables($blockedIp)
            ->get('/login')
            ->assertOk()
            ->assertSee('IP của bạn đã bị khóa tạm thời');

        // Another IP is NOT blocked and can log in normally
        $this->withServerVariables($otherIp)
            ->post('/login', [
                'username' => 'demo02',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Still blocked at 59 minutes
        $this->travel(59)->minutes();
        $this->withServerVariables($blockedIp)
            ->post('/login', [
                'username' => 'demo02',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username']);
        $this->assertGuest();

        // Automatically unblocked after 1 hour (61 minutes total)
        $this->travel(2)->minutes();
        $this->withServerVariables($blockedIp)
            ->post('/login', [
                'username' => 'demo02',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_resets_failed_attempt_counter_for_ip(): void
    {
        $user = User::create([
            'name' => 'demo03',
            'username' => 'demo03',
            'password' => 'correctpass',
        ]);

        $ip = ['REMOTE_ADDR' => '198.51.100.5'];

        // 2 failed attempts (not yet blocked)
        for ($i = 1; $i <= 2; $i++) {
            $this->withServerVariables($ip)
                ->from('/login')
                ->post('/login', [
                    'username' => 'demo03',
                    'password' => 'wrongpass',
                ])
                ->assertSessionHasErrors(['username']);
        }

        // 3rd attempt succeeds and resets counter
        $this->withServerVariables($ip)
            ->post('/login', [
                'username' => 'demo03',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Next 2 failed attempts should NOT trigger a block because counter was reset
        for ($i = 1; $i <= 2; $i++) {
            $this->withServerVariables($ip)
                ->from('/login')
                ->post('/login', [
                    'username' => 'demo03',
                    'password' => 'wrongpass',
                ])
                ->assertSessionHasErrors(['username']);
        }

        $this->withServerVariables($ip)
            ->post('/login', [
                'username' => 'demo03',
                'password' => 'correctpass',
            ])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
