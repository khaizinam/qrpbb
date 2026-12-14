<?php

namespace Tests\Feature;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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
            ->assertSee('30% đường, không đá')
            ->assertDontSee('sepay_webhook')
            ->assertDontSee('Mã CK:')
            ->assertDontSee('FT2634512345');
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

        // Manual confirm endpoint is removed & backend explicitly rejects any uploaded file
        $fakeTrojan = UploadedFile::fake()->create('trojan.php', 10);

        $this->withCookie('guest_token', $guestCookie)
            ->post('/m/' . $menu->share_token . '/orders/' . $order->order_code . '/manual-confirm', [
                'transfer_reference' => 'CK123',
                'receipt_image' => $fakeTrojan,
            ])
            ->assertNotFound();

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

    public function test_guest_name_is_remembered_and_payment_page_uses_manual_check_button_with_no_auto_refresh(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        $guestCookie = 'guest-remember-name-token-1234567890123456';

        // 1. Submitting a draft saves guest name to both session and cookie
        $draftRes = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Minh Anh Dev',
                'quantities' => [$item->id => 1],
            ]);

        $order = Order::where('customer_name', 'Minh Anh Dev')->firstOrFail();

        $draftRes->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->assertSessionHas('guest_customer_name', 'Minh Anh Dev')
            ->assertCookie('guest_customer_name', 'Minh Anh Dev');

        // 2. Re-opening public menu pre-fills the saved name from session and renders quick item search input
        $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('value="Minh Anh Dev"', false)
            ->assertSee('id="menu-item-search"', false)
            ->assertSee('id="menu-item-search-clear"', false)
            ->assertSee('id="menu-item-search-empty"', false)
            ->assertSee('data-item-name="' . $item->name . '"', false)
            ->assertSee('filterMenuItems()', false);

        // 3. Even with a fresh session (cookie only), public menu still pre-fills the saved name
        $this->flushSession();
        $this->withCookies([
            'guest_token' => 'fresh-device-token-9999999999999999999999',
            'guest_customer_name' => 'Minh Anh Dev',
        ])->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('value="Minh Anh Dev"', false);

        // 4. Payment page removes auto-refresh (setInterval), adds "Tôi đã chuyển khoản" manual check, QR download, and full-height flex layout
        $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertDontSee('Cách 2')
            ->assertDontSee('Xác nhận đã chuyển khoản thủ công')
            ->assertDontSee('manual-confirm')
            ->assertSee('id="download-qr-btn"', false)
            ->assertSee('Tải ảnh mã QR')
            ->assertSee(route('public.menu.orders.qr-download', [$menu->share_token, $order->order_code]), false)
            ->assertDontSee('id="polling-hint"', false)
            ->assertDontSee('Hệ thống đang tự động')
            ->assertDontSee('setInterval', false)
            ->assertSee('id="check-payment-btn"', false)
            ->assertSee('Tôi đã chuyển khoản')
            ->assertSee('Kiểm tra lại chuyển khoản')
            ->assertSee('flex min-h-screen flex-col', false)
            ->assertSee('min-h-[calc(100vh-80px)]', false);

        // 5. QR download endpoint proxies VietQR PNG as attachment and enforces guest ownership when unsigned
        Http::fake([
            'https://qr.sepay.vn/img*' => Http::response('FAKE_PNG_BINARY', 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $this->withCookie('guest_token', 'other-guest-token-99999999999999999999')
            ->get(route('public.menu.orders.qr-download', [$menu->share_token, $order->order_code]))
            ->assertForbidden();

        $downloadRes = $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.orders.qr-download', [$menu->share_token, $order->order_code]));

        $downloadRes->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="VietQR-' . $order->order_code . '.png"');

        $this->assertSame('FAKE_PNG_BINARY', $downloadRes->getContent());
    }

    public function test_mobile_and_safari_iphone_qr_save_modal_signed_download_and_inline_image_mode(): void
    {
        [$user, $setting, $menu, $item] = $this->seedMenuWithWebhook();

        $guestCookie = 'ios-safari-guest-token-12345678901234';
        $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Khách iPhone',
                'quantities' => [$item->id => 1],
            ])->assertRedirect();

        $order = Order::where('customer_name', 'Khách iPhone')->firstOrFail();

        $signedDownloadUrl = route('public.menu.orders.qr-download', [
            'shareToken' => $menu->share_token,
            'orderCode' => $order->order_code,
            'share' => $order->checkoutShareToken(),
        ]);
        $signedInlineUrl = route('public.menu.orders.qr-download', [
            'shareToken' => $menu->share_token,
            'orderCode' => $order->order_code,
            'share' => $order->checkoutShareToken(),
            'inline' => 1,
        ]);

        // 1. Payment page renders a single unified QR download button plus the mobile/iPhone fallback modal & signed URLs
        $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.orders.pay', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertSee('id="download-qr-btn"', false)
            ->assertSee('handleQrDownload(event)', false)
            ->assertDontSee('id="mobile-save-qr-btn"', false)
            ->assertSee('id="mobile-qr-modal"', false)
            ->assertSee('id="mobile-qr-share-btn"', false)
            ->assertSee('id="mobile-qr-open-tab-btn"', false)
            ->assertSee('id="mobile-qr-direct-download-btn"', false)
            ->assertSee($signedDownloadUrl, false)
            ->assertSee('inline=1', false);

        Http::fake([
            'https://qr.sepay.vn/img*' => Http::sequence()
                ->push('MOBILE_PNG_BYTES', 200, ['Content-Type' => 'image/png'])
                ->push('MOBILE_PNG_BYTES', 200, ['Content-Type' => 'image/png'])
                ->push('', 503)
                ->push('', 503),
        ]);

        // 2. Signed download URL works without cookies (Android DownloadManager / mobile handoff)
        $attachmentRes = $this->get($signedDownloadUrl);
        $attachmentRes->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="VietQR-' . $order->order_code . '.png"')
            ->assertHeader('Content-Length', (string) strlen('MOBILE_PNG_BYTES'))
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('max-age=300', (string) $attachmentRes->headers->get('Cache-Control'));
        $this->assertSame('MOBILE_PNG_BYTES', $attachmentRes->getContent());

        // 3. Inline mode serves Content-Disposition: inline for iOS Safari long-press / new tab / Web Share prefetch
        $inlineRes = $this->get($signedInlineUrl);
        $inlineRes->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename="VietQR-' . $order->order_code . '.png"')
            ->assertHeader('Content-Length', (string) strlen('MOBILE_PNG_BYTES'))
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('MOBILE_PNG_BYTES', $inlineRes->getContent());

        // 4. Inline/AJAX request returns 502 instead of HTML redirect when upstream QR fails
        $this->get($signedInlineUrl)->assertStatus(502);
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get($signedDownloadUrl)
            ->assertStatus(502);
    }

    public function test_draft_orders_appear_in_bill_with_shareable_checkout_link_and_order_delete_is_disabled(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        $originalGuestCookie = 'guest-draft-owner-12345678901234567890';
        $this->withCookie('guest_token', $originalGuestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Khách Nháp',
                'note' => 'Ít đường giúp mình',
                'quantities' => [$item->id => 2],
            ])->assertRedirect();

        $draft = Order::where('customer_name', 'Khách Nháp')->firstOrFail();
        $shareUrl = $draft->checkoutShareUrl($menu);

        // 1. Reconcile bill page displays the unpaid draft order with share link and NO delete action, without counting toward official total
        $this->actingAs($user)
            ->get(route('menus.reconcile', $menu))
            ->assertOk()
            ->assertSee('Đơn nháp chưa thanh toán (1)')
            ->assertSee($draft->order_code)
            ->assertSee('Khách Nháp')
            ->assertSee('Ít đường giúp mình')
            ->assertSee('Copy link checkout')
            ->assertDontSee('Xóa đơn nháp')
            ->assertSee($shareUrl, false);

        $this->assertSame(0, $bill->fresh()->total_ordered_amount);

        // 2. Another unauthenticated device/guest CANNOT open unsigned checkout link, but CAN open & download QR via shared checkout link
        auth()->logout();
        $otherGuestCookie = 'another-device-token-99999999999999999';

        $this->withCookie('guest_token', $otherGuestCookie)
            ->get(route('public.menu.orders.pay', [$menu->share_token, $draft->order_code]))
            ->assertForbidden();

        $this->withCookie('guest_token', $otherGuestCookie)
            ->get(route('public.menu.orders.pay', [
                'shareToken' => $menu->share_token,
                'orderCode' => $draft->order_code,
                'share' => 'invalid-token',
            ]))
            ->assertForbidden();

        $this->withCookie('guest_token', $otherGuestCookie)
            ->get($shareUrl)
            ->assertOk()
            ->assertSee($draft->order_code)
            ->assertSee('Tôi đã chuyển khoản')
            ->assertDontSee('Hủy đơn tạm')
            ->assertDontSee('Sửa lại món / ghi chú');

        Http::fake([
            'https://qr.sepay.vn/img*' => Http::response('SHARED_QR_PNG', 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $this->withCookie('guest_token', $otherGuestCookie)
            ->get(route('public.menu.orders.qr-download', [
                'shareToken' => $menu->share_token,
                'orderCode' => $draft->order_code,
                'share' => $draft->checkoutShareToken(),
            ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Another device still cannot cancel the draft even if it has the checkout link
        $this->withCookie('guest_token', $otherGuestCookie)
            ->post(route('public.menu.orders.cancel', [$menu->share_token, $draft->order_code]))
            ->assertForbidden();

        // 3. Direct DELETE endpoint for orders in a bill is disabled so owner cannot permanently lose order data
        $this->actingAs($user)
            ->delete('/menus/' . $menu->id . '/orders/' . $draft->id)
            ->assertNotFound();

        $this->assertDatabaseHas('orders', ['id' => $draft->id]);
        $this->assertDatabaseHas('order_items', ['order_id' => $draft->id]);

        // 4. Even if an order is marked cancelled, it stays visible under "Đơn đã hủy" in the bill so owner can always find and restore it
        $confirmedOrder = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRPAID99',
            'guest_token' => 'paid-guest-token-12345678901234567890',
            'customer_name' => 'Khách Đã Trả',
            'total_amount' => 35000,
            'paid_amount' => 35000,
            'payment_status' => Order::STATUS_CONFIRMED,
        ]);

        $this->actingAs($user)
            ->patch(route('menus.orders.payment', [$menu, $confirmedOrder]), [
                'payment_status' => Order::STATUS_CANCELLED,
                'paid_amount' => 0,
            ])
            ->assertRedirect(route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill->id]));

        $this->actingAs($user)
            ->get(route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill->id]))
            ->assertOk()
            ->assertSee('Đơn đã hủy (1)')
            ->assertSee($confirmedOrder->order_code)
            ->assertSee('Khách Đã Trả')
            ->assertSee('Khôi phục: Đã thanh toán');

        $this->assertSame(0, $bill->fresh()->total_ordered_amount);
    }

    public function test_sepay_webhook_matches_official_payload_auth_headers_concatenated_content_and_split_payments(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();
        $setting->update(['sepay_account_number' => null]);

        // 1. Missing or wrong Authorization header -> 401
        $this->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 92700,
        ])->assertUnauthorized();

        $this->withHeaders([
            'Authorization' => 'Apikey wrong-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 92700,
        ])->assertUnauthorized();

        // 2. Exact SePay docs payload with raw Authorization header (unmatched transfer)
        $docsPayload = [
            'id' => 92704,
            'gateway' => 'Vietcombank',
            'transactionDate' => '2024-07-02 11:08:33',
            'accountNumber' => '1017588888',
            'subAccount' => '',
            'code' => null,
            'content' => 'NGUYEN VAN A chuyen tien',
            'transferType' => 'in',
            'transferAmount' => 10000,
            'accumulated' => 105010000,
            'referenceCode' => 'FT24012345678',
        ];

        $this->withHeaders([
            'Authorization' => 'test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), $docsPayload)
            ->assertOk()
            ->assertJson(['success' => true, 'status' => 'unmatched']);

        $this->assertDatabaseHas('payment_transactions', [
            'sepay_id' => 92704,
            'gateway' => 'Vietcombank',
            'account_number' => '1017588888',
            'sub_account' => null,
            'code' => null,
            'transfer_type' => 'in',
            'transfer_amount' => 10000,
            'accumulated' => 105010000,
            'reference_code' => 'FT24012345678',
            'match_status' => 'unmatched',
        ]);

        // 3. Duplicate sepay_id retry -> idempotent 200
        $this->withHeaders([
            'Authorization' => 'apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), $docsPayload)
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Already processed']);

        // 4. Create an order (35,000 VND) and test concatenated content + split payment + non-downgrade
        $this->withCookie('guest_token', 'guest-split-token-12345678901234567890')
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Khách CK 2 lần',
                'quantities' => [$item->id => 1],
            ])->assertRedirect();

        $order = Order::where('customer_name', 'Khách CK 2 lần')->firstOrFail();

        // First partial transfer (20,000) with code=null and concatenated content
        $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 92705,
            'gateway' => 'Vietcombank',
            'transactionDate' => '2024-07-02 11:10:00',
            'accountNumber' => '1017588888',
            'subAccount' => '',
            'code' => null,
            'content' => 'NGUYENVANA' . $order->order_code . 'CHUYENTIEN',
            'transferType' => 'in',
            'transferAmount' => 20000,
            'accumulated' => 105030000,
            'referenceCode' => 'FT24012345679',
        ])->assertOk()->assertJson([
            'success' => true,
            'order_code' => $order->order_code,
            'match_status' => 'matched_mismatch',
        ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_MISMATCH, $order->payment_status);
        $this->assertSame(20000, $order->paid_amount);

        // Second partial transfer (15,000) completes cumulative 35,000 -> confirmed
        $this->withHeaders([
            'Authorization' => 'Bearer test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 92706,
            'gateway' => 'Vietcombank',
            'transactionDate' => '2024-07-02 11:12:00',
            'accountNumber' => '1017588888',
            'subAccount' => '',
            'code' => null,
            'content' => 'Bo sung ' . $order->order_code,
            'transferType' => 'in',
            'transferAmount' => 15000,
            'accumulated' => 105045000,
            'referenceCode' => 'FT24012345680',
        ])->assertOk()->assertJson([
            'success' => true,
            'order_code' => $order->order_code,
            'match_status' => 'matched_paid',
        ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->payment_status);
        $this->assertSame(35000, $order->paid_amount);

        // Extra small transfer after confirmed must NEVER downgrade order back to mismatch
        $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 92707,
            'gateway' => 'Vietcombank',
            'transactionDate' => '2024-07-02 11:15:00',
            'accountNumber' => '1017588888',
            'subAccount' => '',
            'code' => null,
            'content' => $order->order_code,
            'transferType' => 'in',
            'transferAmount' => 5000,
            'accumulated' => 105050000,
            'referenceCode' => 'FT24012345681',
        ])->assertOk()->assertJson([
            'success' => true,
            'order_code' => $order->order_code,
            'match_status' => 'matched_paid',
        ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->payment_status);
        $this->assertSame(40000, $order->paid_amount);
    }

    public function test_sepay_webhook_matches_order_code_directly_from_transfer_content_variants(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();
        $setting->update([
            'sepay_payment_prefix' => 'DH',
            'sepay_account_number' => null,
        ]);

        // Order 1: Bank memo wrapping order_code with dots (code=null)
        $order1 = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'DH123456',
            'guest_token' => 'guest-content-token-11111111111111111111',
            'customer_name' => 'Khách 1',
            'total_amount' => 35000,
            'payment_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_method' => 'sepay_qr',
        ]);

        $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 93001,
            'gateway' => 'Vietcombank',
            'transactionDate' => '2026-12-11 12:00:00',
            'accountNumber' => '0123456789',
            'code' => null,
            'content' => 'MBVCB.6123456789.012345.DH123456.CT tu 0123456789 NGUYEN VAN A',
            'transferType' => 'in',
            'transferAmount' => 35000,
            'referenceCode' => 'FT2612110001',
        ])->assertOk()->assertJson([
            'success' => true,
            'order_code' => 'DH123456',
            'match_status' => 'matched_paid',
        ]);

        $this->assertSame(Order::STATUS_CONFIRMED, $order1->fresh()->payment_status);

        // Order 2: Customer types order_code with space/hyphen & Vietnamese Telex typo (code=null)
        $order2 = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'DH654321',
            'guest_token' => 'guest-content-token-22222222222222222222',
            'customer_name' => 'Khách 2',
            'total_amount' => 35000,
            'payment_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_method' => 'sepay_qr',
        ]);

        $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-api-key',
        ])->postJson(route('webhooks.sepay', $setting->sepay_webhook_token), [
            'id' => 93002,
            'gateway' => 'MBBank',
            'transactionDate' => '2026-12-11 12:05:00',
            'accountNumber' => '0123456789',
            'code' => 'UNRELATED99',
            'content' => 'Chuyển khoản đơn đh-654321',
            'transferType' => 'in',
            'transferAmount' => 35000,
            'referenceCode' => 'FT2612110002',
        ])->assertOk()->assertJson([
            'success' => true,
            'order_code' => 'DH654321',
            'match_status' => 'matched_paid',
        ]);

        $this->assertSame(Order::STATUS_CONFIRMED, $order2->fresh()->payment_status);
    }

    public function test_double_submit_with_same_submission_token_creates_only_one_order(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        $guestCookie = 'guest-double-click-token-1234567890123456';

        // 1. Public menu renders submission_token and frontend submit guard
        $pageResponse = $this->withCookie('guest_token', $guestCookie)
            ->get(route('public.menu.show', $menu->share_token));

        $pageResponse->assertOk()
            ->assertSee('name="submission_token"', false)
            ->assertSee('id="guest-order-submit-btn"', false)
            ->assertSee('isSubmittingOrder', false)
            ->assertSee('pageshow', false);

        preg_match('/name="submission_token"[^>]*value="([^"]+)"/', $pageResponse->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Expected hidden submission_token input on public menu page.');
        $submissionToken = $matches[1];

        // 2. Rapid double-submit with identical submission_token creates only ONE order
        $payload = [
            'submission_token' => $submissionToken,
            'customer_name' => 'Minh Anh',
            'note' => 'Ít đá',
            'quantities' => [$item->id => 2],
        ];

        $firstResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $secondResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $this->assertSame(1, Order::count());
        $order = Order::firstOrFail();
        $this->assertCount(1, $order->items);
        $this->assertSame(70000, $order->total_amount);

        $expectedPayUrl = route('public.menu.orders.pay', [$menu->share_token, $order->order_code]);
        $firstResponse->assertRedirect($expectedPayUrl);
        $secondResponse->assertRedirect($expectedPayUrl);

        // 3. Another guest with the same submission_token must NOT receive the first guest's order
        $otherGuestCookie = 'other-guest-token-98765432109876543210';
        $otherResponse = $this->withCookie('guest_token', $otherGuestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $this->assertSame(2, Order::count());
        $otherOrder = Order::where('guest_token', $otherGuestCookie)->firstOrFail();
        $this->assertNotSame($order->order_code, $otherOrder->order_code);
        $otherResponse->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $otherOrder->order_code]));

        // 4. Fresh submission_token from a new page load allows intentional second order for the same guest
        $thirdResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'submission_token' => (string) Str::uuid(),
                'customer_name' => 'Minh Anh',
                'note' => 'Ít đá',
                'quantities' => [$item->id => 2],
            ]);

        $this->assertSame(3, Order::count());
        $newestOrder = Order::orderByDesc('id')->firstOrFail();
        $this->assertNotSame($order->order_code, $newestOrder->order_code);
        $thirdResponse->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $newestOrder->order_code]));

        // 5. If the original order is cancelled, reusing its submission_token creates a new order
        $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.orders.cancel', [$menu->share_token, $order->order_code]))
            ->assertRedirect();

        $afterCancelResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $this->assertSame(4, Order::count());
        $recreatedOrder = Order::orderByDesc('id')->firstOrFail();
        $this->assertNotSame($order->order_code, $recreatedOrder->order_code);
        $afterCancelResponse->assertRedirect(route('public.menu.orders.pay', [$menu->share_token, $recreatedOrder->order_code]));
    }

    public function test_rapid_duplicate_submit_without_submission_token_is_also_deduplicated(): void
    {
        [$user, $setting, $menu, $item, $bill] = $this->seedMenuWithWebhook();

        $guestCookie = 'guest-no-token-double-submit-1234567890';
        $payload = [
            'customer_name' => 'Khách Bấm Nhanh',
            'note' => 'Không đường',
            'quantities' => [$item->id => 1],
        ];

        $firstResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $secondResponse = $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), $payload);

        $this->assertSame(1, Order::count());
        $order = Order::firstOrFail();

        $expectedPayUrl = route('public.menu.orders.pay', [$menu->share_token, $order->order_code]);
        $firstResponse->assertRedirect($expectedPayUrl);
        $secondResponse->assertRedirect($expectedPayUrl);

        // Different quantity/note creates a separate order even within the window
        $this->withCookie('guest_token', $guestCookie)
            ->post(route('public.menu.draft', $menu->share_token), [
                'customer_name' => 'Khách Bấm Nhanh',
                'note' => '50% đường',
                'quantities' => [$item->id => 2],
            ])
            ->assertRedirect();

        $this->assertSame(2, Order::count());
    }

    public function test_guest_menu_404_renders_custom_production_page_instead_of_laravel_system_404(): void
    {
        [$user, $setting, $menu] = $this->seedMenuWithWebhook();

        // 1. Nonexistent menu share token returns branded guest 404 page
        $this->get('/m/non-existent-menu-token-xyz')
            ->assertNotFound()
            ->assertViewIs('public.404')
            ->assertSee('Menu không tồn tại hoặc đã bị xóa')
            ->assertSee('404 &bull; Không tìm thấy', false)
            ->assertSee('Group Order QR')
            ->assertDontSee('qr.khaizinam.io.vn')
            ->assertDontSee('Laravel + MySQL (Docker)')
            ->assertDontSee('Not Found');

        // 2. Nonexistent order on an existing menu returns branded guest 404 with link back to menu
        $this->get(route('public.menu.orders.pay', [$menu->share_token, 'QRNOTFOUND']))
            ->assertNotFound()
            ->assertViewIs('public.404')
            ->assertSee('Không tìm thấy đơn hàng')
            ->assertSee('Quay lại menu ' . $menu->title)
            ->assertSee(route('public.menu.show', $menu->share_token), false);

        $this->get(route('public.menu.orders.show', [$menu->share_token, 'QRNOTFOUND']))
            ->assertNotFound()
            ->assertViewIs('public.404')
            ->assertSee('Không tìm thấy đơn hàng')
            ->assertSee(route('public.menu.show', $menu->share_token), false);

        // 3. Unknown sub-route under /m/* also returns branded guest 404 page
        $this->get('/m/' . $menu->share_token . '/unknown-sub-route')
            ->assertNotFound()
            ->assertViewIs('public.404')
            ->assertSee('Menu không tồn tại hoặc đã bị xóa');

        // 4. JSON status polling endpoint still returns JSON 404 (not HTML)
        $this->getJson(route('public.menu.orders.status', [$menu->share_token, 'QRNOTFOUND']))
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
