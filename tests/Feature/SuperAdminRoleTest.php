<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminRoleTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $username, ?int $role = null): User
    {
        $attributes = [
            'name' => $username,
            'username' => $username,
            'password' => 'secret123',
        ];

        if ($role !== null) {
            $attributes['role'] = $role;
        }

        return User::create($attributes)->fresh();
    }

    public function test_default_user_role_is_1_and_cannot_access_superadmin_pages(): void
    {
        $regularUser = $this->createUser('member01');

        $this->assertSame(User::ROLE_USER, $regularUser->role);
        $this->assertFalse($regularUser->isSuperAdmin());

        // Sidebar hides Superadmin section for regular users
        $this->actingAs($regularUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Quản trị Superadmin')
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('admin.menus.index'), false);

        // Direct access to admin routes returns 403 Forbidden
        $this->actingAs($regularUser)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->get(route('admin.menus.index'))
            ->assertForbidden();
    }

    public function test_superadmin_sees_sidebar_links_and_can_view_all_users_and_all_menus(): void
    {
        $admin = $this->createUser('admin', User::ROLE_SUPERADMIN);
        $alice = $this->createUser('alice01', User::ROLE_USER);
        $bob = $this->createUser('bob02', User::ROLE_USER);

        Menu::create([
            'user_id' => $alice->id,
            'title' => 'Cơm trưa Alice',
            'menu_date' => '2026-12-12',
            'share_token' => Str::lower(Str::random(10)),
            'is_open' => true,
            'is_starred' => true,
        ]);

        Menu::create([
            'user_id' => $bob->id,
            'title' => 'Trà sữa Bob',
            'menu_date' => '2026-12-12',
            'share_token' => Str::lower(Str::random(10)),
            'is_open' => false,
            'is_starred' => false,
        ]);

        $this->assertTrue($admin->isSuperAdmin());

        // Sidebar shows Superadmin links
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Quản trị Superadmin')
            ->assertSee('Quản lý User')
            ->assertSee('Quản lý toàn bộ Menu')
            ->assertSee(route('admin.users.index'), false)
            ->assertSee(route('admin.menus.index'), false);

        // Admin Users page lists all users and supports role filter
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('@admin')
            ->assertSee('@alice01')
            ->assertSee('@bob02')
            ->assertSee('Superadmin (0)')
            ->assertSee('User (1)');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => '0']))
            ->assertOk()
            ->assertSee('@admin')
            ->assertDontSee('@alice01');

        // Admin Menus page lists all menus from all users and supports filtering
        $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('Cơm trưa Alice')
            ->assertSee('@alice01')
            ->assertSee('Trà sữa Bob')
            ->assertSee('@bob02');

        $this->actingAs($admin)
            ->get(route('admin.menus.index', ['status' => 'starred']))
            ->assertOk()
            ->assertSee('Cơm trưa Alice')
            ->assertDontSee('Trà sữa Bob');
    }

    public function test_createuser_command_supports_default_user_role_and_superadmin_option(): void
    {
        $this->artisan('createuser', [
            'username' => 'normal01',
            'password' => 'secret123',
        ])->assertSuccessful();

        $this->artisan('createuser', [
            'username' => 'root01',
            'password' => 'secret123',
            '--superadmin' => true,
        ])->assertSuccessful();

        $this->assertSame(User::ROLE_USER, User::where('username', 'normal01')->value('role'));
        $this->assertSame(User::ROLE_SUPERADMIN, User::where('username', 'root01')->value('role'));
    }

    public function test_superadmin_can_quick_create_user_change_password_and_freeze_or_unfreeze(): void
    {
        $admin = $this->createUser('admin', User::ROLE_SUPERADMIN);
        $regularUser = $this->createUser('regular01', User::ROLE_USER);

        // Regular user is forbidden from user management actions
        $this->actingAs($regularUser)
            ->post(route('admin.users.store'), [
                'username' => 'hacker01',
                'password' => 'secret123',
                'role' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->patch(route('admin.users.password', $admin), [
                'password' => 'hacked123',
                'password_confirmation' => 'hacked123',
            ])
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->post(route('admin.users.toggle-freeze', $admin))
            ->assertForbidden();

        // 1. Superadmin quick-creates a user
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'username' => 'staff01',
                'name' => 'Nhân viên 01',
                'password' => 'initial123',
                'role' => User::ROLE_USER,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $staff = User::where('username', 'staff01')->first();
        $this->assertNotNull($staff);
        $this->assertSame('Nhân viên 01', $staff->name);
        $this->assertSame(User::ROLE_USER, $staff->role);
        $this->assertFalse($staff->isFrozen());
        $this->assertDatabaseHas('user_settings', [
            'user_id' => $staff->id,
            'sepay_payment_prefix' => 'QR',
        ]);

        // 2. Superadmin updates staff's password
        $this->actingAs($admin)
            ->patch(route('admin.users.password', $staff), [
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        // 3. Superadmin cannot freeze own account
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-freeze', $admin))
            ->assertSessionHas('error');
        $this->assertFalse($admin->fresh()->isFrozen());

        // 4. Superadmin freezes staff01
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-freeze', $staff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertTrue($staff->fresh()->isFrozen());

        // Frozen user cannot log in even with their new password
        $this->post('/logout');
        $this->from('/login')
            ->post('/login', [
                'username' => 'staff01',
                'password' => 'newpass456',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username']);
        $this->assertGuest();

        // Already-authenticated frozen user is kicked out immediately by EnsureUserNotFrozen
        $this->actingAs($staff->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 5. Superadmin unfreezes staff01
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-freeze', $staff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertFalse($staff->fresh()->isFrozen());

        // Unfrozen staff01 can now log in with the new password
        $this->post('/logout');
        $this->post('/login', [
            'username' => 'staff01',
            'password' => 'newpass456',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($staff);
    }
}
