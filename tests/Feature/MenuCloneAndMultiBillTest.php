<?php

namespace Tests\Feature;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\UserSetting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuCloneAndMultiBillTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser(): User
    {
        $user = User::create([
            'name' => 'host01',
            'username' => 'host01',
            'password' => 'secret123',
        ]);

        UserSetting::create([
            'user_id' => $user->id,
            'sepay_enabled' => true,
            'sepay_webhook_token' => Str::random(40),
            'sepay_api_key' => 'test-sepay-secret',
            'sepay_payment_prefix' => 'QR',
            'default_bank_code' => 'MB',
            'default_bank_account_number' => '0123456789',
            'default_bank_account_name' => 'NGUYEN VAN A',
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_user_can_create_menu_with_pure_name_and_vnd_price_items(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->post('/menus', [
            'title' => 'Cơm trưa thứ 6',
            'menu_date' => '2026-12-11',
            'description' => 'Chốt đơn 11h15',
            'items' => [
                ['name' => 'Cơm sườn', 'price' => 45000],
                ['name' => 'Trà đá', 'price' => 5000],
            ],
        ]);

        $menu = Menu::where('user_id', $user->id)->first();
        $this->assertNotNull($menu);
        $response->assertRedirect(route('menus.edit', $menu));

        $this->assertDatabaseHas('menu_items', [
            'menu_id' => $menu->id,
            'name' => 'Cơm sườn',
            'price' => 45000,
        ]);
        $this->assertDatabaseHas('menu_items', [
            'menu_id' => $menu->id,
            'name' => 'Trà đá',
            'price' => 5000,
        ]);
        $this->assertDatabaseHas('group_bills', [
            'menu_id' => $menu->id,
            'title' => 'Cơm trưa thứ 6',
            'status' => 'open',
        ]);
    }

    public function test_user_can_create_and_append_items_using_bulk_pipe_separated_text(): void
    {
        $user = $this->createAuthenticatedUser();

        $this->post('/menus', [
            'title' => 'Cơm trưa text + form',
            'menu_date' => '2026-12-11',
            'items' => [
                ['name' => 'Canh chua', 'price' => 15000],
            ],
            'bulk_items' => "Cơm tấm | 30000\nCơm sườn trứng | 35.000",
        ])->assertRedirect();

        $menu = Menu::where('user_id', $user->id)->where('title', 'Cơm trưa text + form')->first();
        $this->assertNotNull($menu);
        $this->assertCount(3, $menu->items);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'name' => 'Canh chua', 'price' => 15000]);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'name' => 'Cơm tấm', 'price' => 30000]);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'name' => 'Cơm sườn trứng', 'price' => 35000]);

        // Also append bulk items on menus.edit
        $this->post(route('menus.items.bulk', $menu), [
            'bulk_items' => "Trà đá | 5000\nKhăn lạnh | 2000",
        ])->assertRedirect(route('menus.edit', $menu));

        $this->assertCount(5, $menu->fresh()->items);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'name' => 'Trà đá', 'price' => 5000]);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'name' => 'Khăn lạnh', 'price' => 2000]);
    }

    public function test_closed_and_exported_menu_shows_clone_button_and_can_be_cloned_with_new_title_and_date(): void
    {
        $user = $this->createAuthenticatedUser();

        $menu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Bún đậu hôm qua',
            'menu_date' => '2026-12-10',
            'share_token' => 'bundau1234',
            'is_open' => true,
        ]);

        $item1 = $menu->items()->create(['name' => 'Bún đậu đầy đủ', 'price' => 55000, 'sort_order' => 1]);
        $item2 = $menu->items()->create(['name' => 'Trà tắc', 'price' => 15000, 'sort_order' => 2]);

        $bill = GroupBill::create([
            'menu_id' => $menu->id,
            'title' => 'Bún đậu 10/12',
            'bill_date' => '2026-12-10',
            'status' => 'open',
        ]);

        $order = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRTEST01',
            'customer_name' => 'Khách cũ',
            'note' => 'Không mắm tôm',
            'total_amount' => 55000,
            'paid_amount' => 55000,
            'payment_status' => Order::STATUS_CONFIRMED,
        ]);
        $order->items()->create([
            'menu_item_id' => $item1->id,
            'item_name_snapshot' => $item1->name,
            'unit_price_snapshot' => $item1->price,
            'quantity' => 1,
            'line_total' => 55000,
            'payment_status' => 'paid',
        ]);

        // Export & close menu
        $exportResponse = $this->put(route('menus.group-bill.update', $menu), [
            'bill_id' => $bill->id,
            'title' => 'Bún đậu 10/12 (Chốt)',
            'bill_date' => '2026-12-10',
            'actual_bill_amount' => 55000,
            'extra_fee' => 0,
            'discount_amount' => 0,
            'action' => 'export_close',
        ]);

        $exportResponse->assertRedirect(route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill->id]));
        $menu->refresh();
        $bill->refresh();
        $this->assertFalse($menu->is_open);
        $this->assertTrue($bill->isClosed());

        // Reconcile & Dashboard show Clone Menu button
        $this->get(route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill->id]))
            ->assertOk()
            ->assertSee('Clone Menu');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Clone Menu');

        // Clone menu with new title & date
        $cloneResponse = $this->post(route('menus.clone', $menu), [
            'title' => 'Bún đậu hôm nay',
            'menu_date' => '2026-12-11',
        ]);

        $clonedMenu = Menu::where('title', 'Bún đậu hôm nay')->first();
        $this->assertNotNull($clonedMenu);
        $this->assertNotEquals($menu->id, $clonedMenu->id);
        $this->assertNotEquals($menu->share_token, $clonedMenu->share_token);
        $this->assertTrue($clonedMenu->is_open);
        $this->assertSame('2026-12-11', $clonedMenu->menu_date->toDateString());
        $cloneResponse->assertRedirect(route('menus.edit', $clonedMenu));

        // All items copied, no old orders copied
        $this->assertCount(2, $clonedMenu->items);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $clonedMenu->id, 'name' => 'Bún đậu đầy đủ', 'price' => 55000]);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $clonedMenu->id, 'name' => 'Trà tắc', 'price' => 15000]);
        $this->assertCount(0, $clonedMenu->orders);
    }

    public function test_one_menu_can_be_reused_across_multiple_independent_bills(): void
    {
        $user = $this->createAuthenticatedUser();

        $menu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Cà phê sáng team',
            'menu_date' => '2026-12-10',
            'share_token' => 'caphe9999',
            'is_open' => true,
        ]);
        $coffee = $menu->items()->create(['name' => 'Bạc xỉu', 'price' => 30000, 'sort_order' => 1]);

        $bill1 = GroupBill::create([
            'menu_id' => $menu->id,
            'title' => 'Cà phê 10/12',
            'bill_date' => '2026-12-10',
            'status' => 'open',
        ]);

        $order1 = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill1->id,
            'order_code' => 'QRBILL01',
            'customer_name' => 'An',
            'total_amount' => 30000,
            'paid_amount' => 30000,
            'payment_status' => Order::STATUS_CONFIRMED,
        ]);
        $order1->items()->create([
            'menu_item_id' => $coffee->id,
            'item_name_snapshot' => $coffee->name,
            'unit_price_snapshot' => $coffee->price,
            'quantity' => 1,
            'line_total' => 30000,
            'payment_status' => 'paid',
        ]);

        // Open a new bill on the SAME menu for the next day
        $newBillResponse = $this->post(route('menus.new-bill', $menu), [
            'title' => 'Cà phê 11/12',
            'bill_date' => '2026-12-11',
        ]);

        $bill1->refresh();
        $this->assertTrue($bill1->isClosed());

        $bill2 = $menu->groupBills()->where('title', 'Cà phê 11/12')->first();
        $this->assertNotNull($bill2);
        $this->assertFalse($bill2->isClosed());
        $newBillResponse->assertRedirect(route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill2->id]));

        // Guest places a new order on the same share_token; it attaches to bill2
        $this->post(route('public.menu.draft', $menu->share_token), [
            'customer_name' => 'Bình',
            'note' => 'Ít ngọt',
            'quantities' => [$coffee->id => 2],
        ])->assertRedirect();

        $order2 = Order::where('customer_name', 'Bình')->first();
        $this->assertNotNull($order2);
        $this->assertSame($bill2->id, $order2->group_bill_id);
        $this->assertSame('Ít ngọt', $order2->note);
        $this->assertSame(2, $menu->groupBills()->count());
    }

    public function test_menu_inherits_bank_from_sepay_settings_and_enforces_auto_open_and_close_schedule(): void
    {
        $user = $this->createAuthenticatedUser();

        // Create page has no bank fields, and has opens_at / closes_at schedule fields
        $this->get(route('menus.create'))
            ->assertOk()
            ->assertDontSee('name="bank_account_number"', false)
            ->assertSee('name="opens_at"', false)
            ->assertSee('name="closes_at"', false);

        Carbon::setTestNow(Carbon::parse('2026-12-11 09:00:00'));

        // Reject closes_at before opens_at
        $this->from(route('menus.create'))
            ->post('/menus', [
                'title' => 'Lịch lỗi',
                'menu_date' => '2026-12-11',
                'opens_at' => '2026-12-11 11:00',
                'closes_at' => '2026-12-11 10:00',
            ])
            ->assertRedirect(route('menus.create'))
            ->assertSessionHasErrors(['closes_at']);

        // Create scheduled menu: opens 10:00, closes 11:30
        $this->post('/menus', [
            'title' => 'Cơm trưa hẹn giờ',
            'menu_date' => '2026-12-11',
            'opens_at' => '2026-12-11 10:00',
            'closes_at' => '2026-12-11 11:30',
            'bulk_items' => "Cơm tấm | 30000",
        ])->assertRedirect();

        $menu = Menu::where('title', 'Cơm trưa hẹn giờ')->with('items')->firstOrFail();
        $item = $menu->items->first();

        // Inherited bank info from user_settings automatically
        $this->assertSame('MB', $menu->bank_code);
        $this->assertSame('0123456789', $menu->bank_account_number);
        $this->assertSame('NGUYEN VAN A', $menu->bank_account_name);

        // At 09:30 -> scheduled (cannot order yet)
        Carbon::setTestNow(Carbon::parse('2026-12-11 09:30:00'));
        $this->assertSame(Menu::STATE_SCHEDULED, $menu->availabilityState());
        $this->assertFalse($menu->isCurrentlyOpen());
        $this->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('Chờ tự mở');
        $this->post(route('public.menu.draft', $menu->share_token), [
            'customer_name' => 'Khách sớm',
            'quantities' => [$item->id => 1],
        ])->assertSessionHasErrors(['order']);

        // At 10:15 -> automatically open (can order!)
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:15:00'));
        $this->assertSame(Menu::STATE_OPEN, $menu->availabilityState());
        $this->assertTrue($menu->isCurrentlyOpen());
        $this->post(route('public.menu.draft', $menu->share_token), [
            'customer_name' => 'Khách đúng giờ',
            'note' => 'Thêm nước mắm',
            'quantities' => [$item->id => 1],
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['customer_name' => 'Khách đúng giờ', 'note' => 'Thêm nước mắm']);

        // At 11:31 -> automatically locked (blocked!)
        Carbon::setTestNow(Carbon::parse('2026-12-11 11:31:00'));
        $this->assertSame(Menu::STATE_EXPIRED, $menu->availabilityState());
        $this->assertFalse($menu->isCurrentlyOpen());
        $this->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('Đã tự khóa');
        $this->post(route('public.menu.draft', $menu->share_token), [
            'customer_name' => 'Khách trễ',
            'quantities' => [$item->id => 1],
        ])->assertSessionHasErrors(['order']);

        Carbon::setTestNow();
    }

    public function test_user_must_complete_sepay_settings_before_creating_menu_and_showing_qr_on_checkout(): void
    {
        $user = User::create([
            'name' => 'newuser',
            'username' => 'newuser',
            'password' => 'secret123',
        ]);

        $setting = UserSetting::create([
            'user_id' => $user->id,
            'sepay_webhook_token' => Str::random(40),
            'sepay_payment_prefix' => 'QR',
        ]);

        $this->actingAs($user);

        // Settings page shows callback URL and only the 5 fields
        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertSee(route('webhooks.sepay', ['webhookToken' => $setting->sepay_webhook_token]))
            ->assertSee('name="sepay_api_key"', false)
            ->assertSee('name="default_bank_code"', false)
            ->assertSee('name="default_bank_account_number"', false)
            ->assertSee('name="default_bank_account_name"', false)
            ->assertSee('name="sepay_payment_prefix"', false)
            ->assertDontSee('name="sepay_sub_account"', false)
            ->assertDontSee('name="access_password"', false);

        // Cannot access menus/create or store before completing SePay settings
        $this->get(route('menus.create'))
            ->assertRedirect(route('settings.edit'));
        $this->post('/menus', [
            'title' => 'Menu chưa cài SePay',
            'menu_date' => '2026-12-11',
        ])->assertRedirect(route('settings.edit'));
        $this->assertDatabaseCount('menus', 0);

        // Complete the 5 required SePay fields
        $this->put(route('settings.update'), [
            'sepay_api_key' => 'my-secret-key-123',
            'default_bank_code' => 'Vietcombank',
            'default_bank_account_number' => '9988776655',
            'default_bank_account_name' => 'TRAN VAN B',
            'sepay_payment_prefix' => 'ORD',
        ])->assertRedirect(route('settings.edit'));

        // Now can create menu
        $this->get(route('menus.create'))->assertOk();
        $this->post('/menus', [
            'title' => 'Menu đã cài SePay',
            'menu_date' => '2026-12-11',
            'bulk_items' => "Phở bò | 45000",
        ])->assertRedirect();

        $menu = Menu::where('title', 'Menu đã cài SePay')->with('items')->firstOrFail();
        $item = $menu->items->first();

        // Guest places draft order -> Checkout page shows QR with configured SePay bank & prefix
        $cookie = 'guest-browser-token-12345678901234567890';
        $this->withCookie('guest_token', $cookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Lan',
                'quantities' => [$item->id => 1],
            ])->assertRedirect();

        $order = Order::where('customer_name', 'Lan')->firstOrFail();
        $this->assertStringStartsWith('ORD', $order->order_code);

        $this->withCookie('guest_token', $cookie)
            ->get(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertSee('https://qr.sepay.vn/img', false)
            ->assertSee('9988776655')
            ->assertSee('Vietcombank');
    }

    public function test_settings_account_name_is_normalized_to_uppercase_without_diacritics(): void
    {
        $user = $this->createAuthenticatedUser();

        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('normalizeAccountName', false)
            ->assertSee("addEventListener('keyup'", false)
            ->assertSee('id="bank-select-search"', false)
            ->assertSee('MBBank - Ngân hàng TMCP Quân đội')
            ->assertSee('Vietcombank - Ngân hàng TMCP Ngoại Thương Việt Nam')
            ->assertSee('OCB - Ngân hàng TMCP Phương Đông');

        // Reject bank codes not in the supported bank list
        $this->from(route('settings.edit'))
            ->put(route('settings.update'), [
                'default_bank_code' => 'INVALID_BANK',
                'default_bank_account_number' => '0123456789',
                'default_bank_account_name' => 'Nguyễn Văn Đạt',
                'sepay_payment_prefix' => 'qr',
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors(['default_bank_code']);

        // Accept valid bank code from list and normalize account name
        $this->put(route('settings.update'), [
            'default_bank_code' => 'MBBank',
            'default_bank_account_number' => '0123456789',
            'default_bank_account_name' => '  Nguyễn Văn Đạt  ',
            'sepay_payment_prefix' => 'qr',
        ])->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'default_bank_code' => 'MBBank',
            'default_bank_account_name' => 'NGUYEN VAN DAT',
            'sepay_payment_prefix' => 'QR',
        ]);
    }

    public function test_callback_webhook_url_is_unique_per_user_and_cannot_be_changed(): void
    {
        $user1 = $this->createAuthenticatedUser();
        $token1 = $user1->setting->sepay_webhook_token;

        // Settings page shows callback URL, masked secret key with eye/random/copy controls, and no rotate button/form
        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertSee(route('webhooks.sepay', ['webhookToken' => $token1]))
            ->assertSee('value="test-sepay-secret"', false)
            ->assertSee('type="password"', false)
            ->assertSee('id="toggle-sepay-api-key"', false)
            ->assertSee('id="random-sepay-api-key"', false)
            ->assertSee('id="copy-sepay-api-key"', false)
            ->assertDontSee('Đổi Link mới')
            ->assertDontSee('rotate-webhook');

        // Direct rotate endpoint does not exist
        $this->post('/settings/rotate-webhook')->assertNotFound();

        // Model prevents changing an existing webhook token
        $user1->setting->update(['sepay_webhook_token' => 'attempted-override-token']);
        $this->assertSame($token1, $user1->setting->fresh()->sepay_webhook_token);

        // Second user gets a distinct unique webhook token
        $user2 = User::create([
            'name' => 'host02',
            'username' => 'host02',
            'password' => 'secret123',
        ]);
        $setting2 = UserSetting::create([
            'user_id' => $user2->id,
            'sepay_payment_prefix' => 'QR',
        ]);

        $this->assertNotEmpty($setting2->sepay_webhook_token);
        $this->assertNotSame($token1, $setting2->sepay_webhook_token);
    }

    public function test_update_menu_updates_all_edited_items_in_one_request_and_ignores_other_menu_items(): void
    {
        $user = $this->createAuthenticatedUser();

        $menu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Menu 20 món',
            'menu_date' => '2026-12-14',
            'share_token' => 'menu-bulk-edit-20',
            'is_open' => true,
        ]);

        $otherMenu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Menu khác',
            'menu_date' => '2026-12-14',
            'share_token' => 'other-menu-safe',
            'is_open' => true,
        ]);

        $otherItem = MenuItem::create([
            'menu_id' => $otherMenu->id,
            'name' => 'Món menu khác',
            'price' => 50000,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $items = [];
        for ($i = 1; $i <= 20; $i++) {
            $items[] = MenuItem::create([
                'menu_id' => $menu->id,
                'name' => 'Món gốc ' . $i,
                'price' => 20000 + ($i * 1000),
                'is_available' => true,
                'sort_order' => $i,
            ]);
        }

        // 1. Edit page binds all item fields to the single menu-update-form
        $this->get(route('menus.edit', $menu))
            ->assertOk()
            ->assertSee('id="menu-update-form"', false)
            ->assertSee('form="menu-update-form"', false)
            ->assertSee('name="items[' . $items[0]->id . '][name]"', false)
            ->assertSee('name="items[' . $items[19]->id . '][price]"', false)
            ->assertSee('Cập nhật Menu &amp; Tất cả món', false);

        // 2. Submitting menu update saves metadata + all 20 edited items in one request (and ignores foreign item ID)
        $itemsPayload = [];
        foreach ($items as $idx => $item) {
            $num = $idx + 1;
            $itemsPayload[$item->id] = [
                'name' => 'Món đã sửa ' . $num,
                'price' => 30000 + ($num * 1000),
                'is_available' => $num % 2 === 0 ? '0' : '1',
            ];
        }
        $itemsPayload[$otherItem->id] = [
            'name' => 'Hacked item name',
            'price' => 1,
            'is_available' => '0',
        ];

        $this->put(route('menus.update', $menu), [
            'title' => 'Menu 20 món (Đã cập nhật)',
            'menu_date' => '2026-12-15',
            'description' => 'Cập nhật hàng loạt',
            'is_starred' => '1',
            'items' => $itemsPayload,
        ])->assertRedirect(route('menus.edit', $menu))
            ->assertSessionHas('success', 'Đã cập nhật thông tin menu và 20 món.');

        $menu->refresh();
        $this->assertSame('Menu 20 món (Đã cập nhật)', $menu->title);
        $this->assertTrue($menu->is_starred);

        foreach ($items as $idx => $item) {
            $num = $idx + 1;
            $fresh = $item->fresh();
            $this->assertSame('Món đã sửa ' . $num, $fresh->name);
            $this->assertSame(30000 + ($num * 1000), (int) $fresh->price);
            $this->assertSame($num % 2 !== 0, (bool) $fresh->is_available);
        }

        // Item from another menu must remain untouched
        $otherFresh = $otherItem->fresh();
        $this->assertSame('Món menu khác', $otherFresh->name);
        $this->assertSame(50000, (int) $otherFresh->price);
        $this->assertTrue((bool) $otherFresh->is_available);
    }
}
