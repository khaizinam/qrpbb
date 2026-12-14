<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuBankTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithSepay(string $username, string $bankAccount = '0123456789'): User
    {
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'password' => 'secret123',
        ]);

        UserSetting::create([
            'user_id' => $user->id,
            'sepay_enabled' => true,
            'sepay_webhook_token' => Str::random(40),
            'sepay_api_key' => 'secret-' . $username,
            'sepay_payment_prefix' => 'QR',
            'default_bank_code' => 'MB',
            'default_bank_account_number' => $bankAccount,
            'default_bank_account_name' => Str::upper($username),
        ]);

        return $user;
    }

    private function createMenuWithItems(
        User $owner,
        string $title,
        bool $isStarred,
        int $itemCount = 3,
    ): Menu {
        $menu = Menu::create([
            'user_id' => $owner->id,
            'title' => $title,
            'menu_date' => '2026-12-12',
            'share_token' => Str::lower(Str::random(10)),
            'bank_code' => 'VCB',
            'bank_account_number' => '9999999999',
            'bank_account_name' => 'OWNER BANK',
            'is_open' => true,
            'is_starred' => $isStarred,
        ]);

        $now = now();
        $rows = [];
        for ($i = 1; $i <= $itemCount; $i++) {
            $rows[] = [
                'menu_id' => $menu->id,
                'name' => $title . ' - Món #' . $i,
                'price' => 25000 + (($i % 5) * 5000),
                'is_available' => true,
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        MenuItem::insert($rows);

        return $menu;
    }

    public function test_owner_can_toggle_star_and_other_user_is_forbidden(): void
    {
        $owner = $this->createUserWithSepay('alice');
        $other = $this->createUserWithSepay('bob');
        $menu = $this->createMenuWithItems($owner, 'Highlands Coffee', false, 5);

        $this->actingAs($owner)
            ->post(route('menus.toggle-star', $menu))
            ->assertRedirect();
        $this->assertTrue($menu->fresh()->is_starred);

        $this->actingAs($owner)
            ->post(route('menus.toggle-star', $menu))
            ->assertRedirect();
        $this->assertFalse($menu->fresh()->is_starred);

        $this->actingAs($other)
            ->post(route('menus.toggle-star', $menu))
            ->assertForbidden();
    }

    public function test_menu_bank_only_shows_starred_menus_and_searches_by_title(): void
    {
        $alice = $this->createUserWithSepay('alice_tea');
        $bob = $this->createUserWithSepay('bob_buyer');

        $starredNgoGia = $this->createMenuWithItems($alice, 'Hồng Trà Ngô Gia Full', true, 200);
        $starredHighlands = $this->createMenuWithItems($alice, 'Highlands Coffee', true, 45);
        $unstarredSecret = $this->createMenuWithItems($alice, 'Menu Riêng Tư Không Sao', false, 10);
        $bobsOwnStarred = $this->createMenuWithItems($bob, 'Cơm đậu phụ sốt cà', true, 12);

        // /menus/create renders all starred templates (including own starred) with username & item count
        $this->actingAs($bob)
            ->get(route('menus.create'))
            ->assertOk()
            ->assertSee('Ngân hàng Menu mẫu')
            ->assertSee('Hồng Trà Ngô Gia Full')
            ->assertSee('@alice_tea')
            ->assertSee('200 món')
            ->assertSee('Highlands Coffee')
            ->assertSee('45 món')
            ->assertSee('Cơm đậu phụ sốt cà')
            ->assertSee('@bob_buyer')
            ->assertDontSee('Menu Riêng Tư Không Sao');

        // JSON search endpoint searches by menus.title and never leaks bank info or share token
        $searchResponse = $this->actingAs($bob)
            ->getJson(route('menus.bank', ['q' => 'Ngô Gia']));

        $searchResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $starredNgoGia->id)
            ->assertJsonPath('data.0.title', 'Hồng Trà Ngô Gia Full')
            ->assertJsonPath('data.0.creator_username', 'alice_tea')
            ->assertJsonPath('data.0.items_count', 200)
            ->assertJsonMissingPath('data.0.share_token')
            ->assertJsonMissingPath('data.0.bank_account_number');

        // Searching with d matches đ in menus.title
        $this->actingAs($bob)
            ->getJson(route('menus.bank', ['q' => 'dậu phụ']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bobsOwnStarred->id)
            ->assertJsonPath('data.0.is_own', true);

        // Preview endpoint works for starred menus (other or own), 404 for unstarred
        $this->actingAs($bob)
            ->getJson(route('menus.bank.items', $starredHighlands))
            ->assertOk()
            ->assertJsonPath('title', 'Highlands Coffee')
            ->assertJsonPath('creator_username', 'alice_tea')
            ->assertJsonPath('items_count', 45)
            ->assertJsonCount(45, 'items');

        $this->actingAs($bob)
            ->getJson(route('menus.bank.items', $bobsOwnStarred))
            ->assertOk()
            ->assertJsonPath('title', 'Cơm đậu phụ sốt cà');

        $this->actingAs($bob)
            ->getJson(route('menus.bank.items', $unstarredSecret))
            ->assertNotFound();
    }

    public function test_user_can_create_new_menu_by_cloning_200_items_from_starred_template(): void
    {
        $alice = $this->createUserWithSepay('alice_owner', '1111111111');
        $bob = $this->createUserWithSepay('bob_cloner', '2222222222');

        $template = $this->createMenuWithItems($alice, 'Hồng Trà Ngô Gia', true, 200);

        $response = $this->actingAs($bob)
            ->post(route('menus.store'), [
                'title' => 'Ngô Gia Chiều Thứ 6',
                'menu_date' => '2026-12-12',
                'template_menu_id' => $template->id,
                'items' => [
                    ['name' => 'Topping Trân Châu Thêm', 'price' => 10000],
                ],
            ]);

        $newMenu = Menu::where('user_id', $bob->id)->first();
        $this->assertNotNull($newMenu);
        $response->assertRedirect(route('menus.edit', $newMenu));

        // 200 cloned items + 1 manual item = 201 items
        $this->assertSame(201, $newMenu->items()->count());
        $this->assertDatabaseHas('menu_items', [
            'menu_id' => $newMenu->id,
            'name' => 'Hồng Trà Ngô Gia - Món #200',
        ]);
        $this->assertDatabaseHas('menu_items', [
            'menu_id' => $newMenu->id,
            'name' => 'Topping Trân Châu Thêm',
            'price' => 10000,
        ]);

        // Must use Bob's own bank settings, NOT Alice's, and default is_starred=false
        $this->assertSame('2222222222', $newMenu->bank_account_number);
        $this->assertSame('BOB_CLONER', $newMenu->bank_account_name);
        $this->assertFalse($newMenu->is_starred);
        $this->assertNotSame($template->share_token, $newMenu->share_token);
    }

    public function test_user_cannot_clone_unstarred_menu_via_template_menu_id(): void
    {
        $alice = $this->createUserWithSepay('alice');
        $bob = $this->createUserWithSepay('bob');

        $unstarred = $this->createMenuWithItems($alice, 'Unstarred Menu', false, 5);
        $bobsOwnUnstarred = $this->createMenuWithItems($bob, 'Bob Own Unstarred', false, 5);

        $this->actingAs($bob)
            ->post(route('menus.store'), [
                'title' => 'Trying To Steal',
                'menu_date' => '2026-12-12',
                'template_menu_id' => $unstarred->id,
            ])
            ->assertSessionHasErrors('template_menu_id');

        $this->actingAs($bob)
            ->post(route('menus.store'), [
                'title' => 'Using Own Unstarred',
                'menu_date' => '2026-12-12',
                'template_menu_id' => $bobsOwnUnstarred->id,
            ])
            ->assertSessionHasErrors('template_menu_id');

        $this->assertSame(1, Menu::where('user_id', $bob->id)->count());
    }

    public function test_dedicated_menu_bank_page_lists_starred_menus_searches_and_links_to_clone_in_create(): void
    {
        $alice = $this->createUserWithSepay('alice_shop');
        $bob = $this->createUserWithSepay('bob_user');

        $ngoGia = $this->createMenuWithItems($alice, 'Hồng Trà Ngô Gia', true, 120);
        $highlands = $this->createMenuWithItems($alice, 'Highlands Đá Xay', true, 30);
        $unstarred = $this->createMenuWithItems($alice, 'Menu Riêng Tư', false, 15);

        // Sidebar link & dedicated bank page
        $this->actingAs($bob)
            ->get(route('menu-bank.index'))
            ->assertOk()
            ->assertSee('Ngân hàng Menu')
            ->assertSee('Hồng Trà Ngô Gia')
            ->assertSee('@alice_shop')
            ->assertSee('120 món')
            ->assertSee('Highlands Đá Xay')
            ->assertSee('30 món')
            ->assertSee('Clone menu')
            ->assertSee(route('menus.create', ['template_menu_id' => $ngoGia->id]), false)
            ->assertDontSee('Menu Riêng Tư');

        // Search LIKE on dedicated page (including D matching Đ)
        $this->actingAs($bob)
            ->get(route('menu-bank.index', ['q' => 'Dá Xay']))
            ->assertOk()
            ->assertSee('Highlands Đá Xay')
            ->assertDontSee('Hồng Trà Ngô Gia');

        // Clicking Clone menu opens /menus/create?template_menu_id=... with template pre-selected
        $this->actingAs($bob)
            ->get(route('menus.create', ['template_menu_id' => $ngoGia->id]))
            ->assertOk()
            ->assertSee('value="' . $ngoGia->id . '"', false)
            ->assertSee('value="Hồng Trà Ngô Gia"', false)
            ->assertSee('Đã chọn mẫu')
            ->assertSee('@alice_shop');

        // Unstarred template_menu_id query param is ignored cleanly
        $this->actingAs($bob)
            ->get(route('menus.create', ['template_menu_id' => $unstarred->id]))
            ->assertOk()
            ->assertDontSee('value="Menu Riêng Tư"', false);
    }
}
