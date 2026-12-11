<?php

namespace Tests\Feature;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestOrderAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function seedMenuWithWebhook(): array
    {
        $user = User::create([
            'name' => 'shop01',
            'username' => 'shop01',
            'password' => 'secret123',
        ]);

        $setting = UserSetting::create([
            'user_id' => $user->id,
            'sepay_enabled' => true,
            'sepay_webhook_token' => Str::random(40),
            'sepay_api_key' => 'test-sepay-api-key',
            'sepay_account_number' => '0123456789',
            'sepay_payment_prefix' => 'QR',
            'sepay_auto_confirm' => true,
            'default_bank_code' => 'MB',
            'default_bank_account_number' => '0123456789',
            'default_bank_account_name' => 'SHOP TEST',
        ]);

        $menu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Trà sữa chiều',
            'menu_date' => '2026-12-11',
            'share_token' => 'trasuachieu',
            'bank_code' => 'MB',
            'bank_account_number' => '0123456789',
            'bank_account_name' => 'SHOP TEST',
            'is_open' => true,
        ]);

        $item = $menu->items()->create([
            'name' => 'Trà sữa ô long',
            'price' => 35000,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $bill = GroupBill::create([
            'menu_id' => $menu->id,
            'title' => 'Trà sữa chiều',
            'bill_date' => '2026-12-11',
            'status' => 'open',
        ]);

        return [$user, $setting, $menu, $item, $bill];
    }

    public function test_guest_can_create_and_edit_draft_order_with_note_and_complete_via_sepay_webhook(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        // 1. Open menu & save draft with note
        $this->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('Ghi chú cho đơn hàng');

        $draftResponse = $this->withCookie('guest_token', 'guest-browser-token-12345678901234567890')
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Minh Anh',
                'note' => '50% đường, ít đá',
                'quantities' => [$item->id => 1],
            ]);

        $order = Order::where('customer_name', 'Minh Anh')->first();
        $this->assertNotNull($order);
        $this->assertSame('50% đường, ít đá', $order->note);
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->payment_status);
        $this->assertSame(35000, $order->total_amount);

        $draftResponse->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]));

        // Draft order must NOT count toward GroupBill ordered total yet
        $this->actingAs($user)
            ->get(route('menus.reconcile', $menu))
            ->assertOk();
        $bill->refresh();
        $this->assertSame(0, $bill->total_ordered_amount);

        // 2. Edit the same draft (quantity -> 2, updated note) -> keeps same order_code
        $this->withCookie('guest_token', 'guest-browser-token-12345678901234567890')
            ->post(route('public.menu.draft', $menu->share_token), [
                'editing_order_code' => $order->order_code,
                'customer_name' => 'Minh Anh',
                'note' => '30% đường, không đá',
                'quantities' => [$item->id => 2],
            ])
            ->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]));

        $order->refresh();
        $this->assertSame(1, Order::count());
        $this->assertSame(70000, $order->total_amount);
        $this->assertSame('30% đường, không đá', $order->note);

        // 3. Another guest cannot access or cancel this draft
        $this->withCookie('guest_token', 'other-browser-token-99999999999999999999')
            ->post(route('public.menu.orders.cancel', [$menu->share_token, $order->order_code]))
            ->assertForbidden();

        // 4. SePay Webhook completes the order & updates GroupBill
        $webhookResponse = $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 987654321,
            'gateway' => 'MBBank',
            'transactionDate' => '2026-12-11 14:30:00',
            'accountNumber' => '0123456789',
            'code' => $order->order_code,
            'content' => 'Thanh toan ' . $order->order_code,
            'transferType' => 'in',
            'transferAmount' => 70000,
            'referenceCode' => 'FT2634512345',
        ]);

        $webhookResponse->assertOk()->assertJson([
            'success' => true,
            'order_code' => $order->order_code,
            'match_status' => 'matched_paid',
        ]);

        $order->refresh();
        $bill->refresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->payment_status);
        $this->assertSame(70000, $order->paid_amount);
        $this->assertSame(70000, $bill->total_ordered_amount);
        $this->assertSame(70000, $bill->total_confirmed_amount);

        // 5. Polling status returns confirmed & Reconcile page shows guest note
        $this->getJson(route('public.menu.orders.status', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertJson(['payment_status' => 'confirmed']);

        $this->actingAs($user)
            ->get(route('menus.reconcile', $menu))
            ->assertOk()
            ->assertSee('30% đường, không đá');
    }

    public function test_system_disables_all_image_and_file_upload_forms_and_rejects_uploaded_files(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        $guestCookie = 'guest-browser-token-12345678901234567890';
        $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Test Security',
                'quantities' => [$item->id => 1],
            ])->assertRedirect();

        $order = Order::where('customer_name', 'Test Security')->firstOrFail();

        // Payment and reconcile forms must not render file upload inputs
        $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertDontSee('type="file"', false)
            ->assertDontSee('multipart/form-data', false);

        $this->actingAs($user)
            ->get(route('menus.reconcile', $menu))
            ->assertOk()
            ->assertDontSee('type="file"', false)
            ->assertDontSee('multipart/form-data', false);

        // Backend explicitly rejects any uploaded file
        $fakeTrojan = UploadedFile::fake()->create('trojan.php', 10);

        $this->withCookie('guest_token', $guestCookie)
            ->from(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->post(route('public.menu.orders.manual', [$menu->share_token, $order->order_code]), [
                'transfer_reference' => 'CK123',
                'receipt_image' => $fakeTrojan,
            ])
            ->assertSessionHasErrors(['order']);

        $this->actingAs($user)
            ->from(route('menus.reconcile', $menu))
            ->put(route('menus.group-bill.update', $menu), [
                'bill_id' => $bill->id,
                'title' => 'Bill test',
                'bill_date' => '2026-12-11',
                'actual_bill_amount' => 35000,
                'bill_image' => $fakeTrojan,
            ])
            ->assertSessionHasErrors(['bill']);
    }
}
