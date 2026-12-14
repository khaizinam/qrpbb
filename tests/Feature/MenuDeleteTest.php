<?php

namespace Tests\Feature;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithSetting(string $username): User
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
            'sepay_api_key' => 'test-sepay-secret',
            'sepay_payment_prefix' => 'QR',
            'default_bank_code' => 'MB',
            'default_bank_account_number' => '0123456789',
            'default_bank_account_name' => 'NGUYEN VAN A',
        ]);

        return $user;
    }

    private function createMenuWithRelatedRecords(User $owner, string $title = 'Bún chả Hà Nội', bool $isStarred = false): array
    {
        $menu = Menu::create([
            'user_id' => $owner->id,
            'title' => $title,
            'menu_date' => '2026-12-12',
            'share_token' => Str::lower(Str::random(10)),
            'bank_code' => 'MB',
            'bank_account_number' => '0123456789',
            'bank_account_name' => 'NGUYEN VAN A',
            'is_open' => true,
            'is_starred' => $isStarred,
        ]);

        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'name' => 'Bún chả đặc biệt',
            'price' => 45000,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $bill = GroupBill::create([
            'menu_id' => $menu->id,
            'title' => $title,
            'bill_date' => '2026-12-12',
            'status' => GroupBill::STATUS_OPEN,
        ]);

        $order = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QR' . Str::upper(Str::random(6)),
            'customer_name' => 'Minh Anh',
            'total_amount' => 45000,
            'payment_status' => Order::STATUS_CONFIRMED,
            'payment_method' => 'sepay_qr',
            'paid_amount' => 45000,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item->id,
            'item_name_snapshot' => $item->name,
            'unit_price_snapshot' => $item->price,
            'quantity' => 1,
            'line_total' => 45000,
            'payment_status' => OrderItem::STATUS_PAID,
        ]);

        $transaction = PaymentTransaction::create([
            'user_id' => $owner->id,
            'matched_order_id' => $order->id,
            'sepay_id' => random_int(100000, 999999),
            'gateway' => 'MBBank',
            'account_number' => '0123456789',
            'content' => $order->order_code,
            'transfer_type' => 'in',
            'transfer_amount' => 45000,
            'match_status' => PaymentTransaction::MATCH_PAID,
            'raw_payload' => ['id' => 1],
        ]);

        return [$menu, $item, $bill, $order, $orderItem, $transaction];
    }

    public function test_dashboard_renders_delete_button_and_confirmation_modal(): void
    {
        $owner = $this->createUserWithSetting('host01');
        [$menu] = $this->createMenuWithRelatedRecords($owner, 'Phở bò tái');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Xóa menu')
            ->assertSee('delete-menu-modal', false)
            ->assertSee('Xác nhận xóa menu')
            ->assertSee('Xóa vĩnh viễn')
            ->assertSee(route('menus.destroy', $menu), false);
    }

    public function test_owner_can_permanently_delete_menu_and_related_records_from_database(): void
    {
        $owner = $this->createUserWithSetting('host01');
        [$menu, $item, $bill, $order, $orderItem, $transaction] = $this->createMenuWithRelatedRecords($owner, 'Bún bò Huế');

        $response = $this->actingAs($owner)
            ->delete(route('menus.destroy', $menu));

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
        $this->assertDatabaseMissing('menu_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('group_bills', ['id' => $bill->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['id' => $orderItem->id]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'matched_order_id' => null,
        ]);
    }

    public function test_other_user_cannot_delete_someone_elses_menu(): void
    {
        $owner = $this->createUserWithSetting('owner01');
        $otherUser = $this->createUserWithSetting('other02');
        [$menu] = $this->createMenuWithRelatedRecords($owner, 'Cơm tấm sườn');

        $this->actingAs($otherUser)
            ->delete(route('menus.destroy', $menu))
            ->assertForbidden();

        $this->assertDatabaseHas('menus', ['id' => $menu->id]);
    }

    public function test_guest_cannot_delete_menu(): void
    {
        $owner = $this->createUserWithSetting('owner01');
        [$menu] = $this->createMenuWithRelatedRecords($owner, 'Trà sữa chiều');

        $this->delete(route('menus.destroy', $menu))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('menus', ['id' => $menu->id]);
    }

    public function test_starred_menu_cannot_be_deleted_until_star_is_disabled(): void
    {
        $owner = $this->createUserWithSetting('starowner');
        [$menu, $item, $bill, $order, $orderItem, $transaction] = $this->createMenuWithRelatedRecords($owner, 'Cơm gà xối mỡ', true);

        // Dashboard disables the delete button for starred menus
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Menu đang gắn sao — vui lòng tắt gắn sao trước khi xóa vĩnh viễn')
            ->assertDontSee('data-delete-url="' . route('menus.destroy', $menu) . '"', false);

        // Direct DELETE request is rejected and keeps all records intact
        $this->actingAs($owner)
            ->delete(route('menus.destroy', $menu))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'is_starred' => true]);
        $this->assertDatabaseHas('menu_items', ['id' => $item->id]);
        $this->assertDatabaseHas('group_bills', ['id' => $bill->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('order_items', ['id' => $orderItem->id]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'matched_order_id' => $order->id,
        ]);

        // Unstar the menu first
        $this->actingAs($owner)
            ->post(route('menus.toggle-star', $menu))
            ->assertRedirect();

        $this->assertFalse($menu->fresh()->is_starred);

        // Now permanent deletion succeeds and cleans up child records
        $this->actingAs($owner)
            ->delete(route('menus.destroy', $menu))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
        $this->assertDatabaseMissing('menu_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('group_bills', ['id' => $bill->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['id' => $orderItem->id]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'matched_order_id' => null,
        ]);
    }

    public function test_delete_rolls_back_all_menu_and_child_data_when_an_error_occurs(): void
    {
        $owner = $this->createUserWithSetting('rollbackuser');
        [$menu, $item, $bill, $order, $orderItem, $transaction] = $this->createMenuWithRelatedRecords($owner, 'Lẩu thái hải sản');

        // Simulate a failure at the very last step (after child records are deleted inside the transaction)
        Menu::deleting(function () {
            throw new \RuntimeException('Simulated database error during menu delete');
        });

        try {
            $this->actingAs($owner)
                ->delete(route('menus.destroy', $menu))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        } finally {
            Menu::flushEventListeners();
        }

        // Verify the transaction rolled back every single change
        $this->assertDatabaseHas('menus', ['id' => $menu->id]);
        $this->assertDatabaseHas('menu_items', ['id' => $item->id]);
        $this->assertDatabaseHas('group_bills', ['id' => $bill->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('order_items', ['id' => $orderItem->id]);
        $this->assertDatabaseHas('payment_transactions', [
            'id' => $transaction->id,
            'matched_order_id' => $order->id,
        ]);
    }
}
