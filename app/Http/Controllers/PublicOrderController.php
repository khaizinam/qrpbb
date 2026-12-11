<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    public const GUEST_COOKIE_NAME = 'guest_token';

    public function __construct(
        protected ReconciliationService $reconciliationService,
    ) {}

    /**
     * Resolve or issue a guest_token cookie for anonymous browser identification.
     */
    protected function resolveGuestToken(Request $request): string
    {
        $token = (string) $request->cookie(self::GUEST_COOKIE_NAME, '');
        if ($token === '' || strlen($token) < 20) {
            $token = Str::random(40);
            Cookie::queue(Cookie::make(
                self::GUEST_COOKIE_NAME,
                $token,
                60 * 24 * 30,
                '/',
                null,
                null,
                true,
                false,
                'Lax'
            ));
        }

        return $token;
    }

    /**
     * Show public guest menu page + device order history + optional editing draft.
     */
    public function show(Request $request, string $shareToken): View
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()
            ->where('share_token', $shareToken)
            ->with(['items', 'user.setting'])
            ->firstOrFail();

        $activeBill = $menu->activeBill();

        $deviceOrders = Order::query()
            ->where('menu_id', $menu->id)
            ->where('guest_token', $guestToken)
            ->where('payment_status', '!=', Order::STATUS_CANCELLED)
            ->with('items')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $editingOrder = null;
        $editCode = (string) $request->query('edit', '');
        if ($editCode !== '' && $menu->isCurrentlyOpen()) {
            $editingOrder = Order::query()
                ->where('menu_id', $menu->id)
                ->where('order_code', $editCode)
                ->where('guest_token', $guestToken)
                ->where('payment_status', Order::STATUS_AWAITING_PAYMENT)
                ->with('items')
                ->first();
        }

        $lookupCode = trim((string) $request->query('lookup', ''));
        $lookupOrder = null;
        if ($lookupCode !== '') {
            $lookupOrder = Order::query()
                ->where('menu_id', $menu->id)
                ->where('order_code', strtoupper($lookupCode))
                ->with('items')
                ->first();
        }

        return view('public.menu', [
            'menu' => $menu,
            'activeBill' => $activeBill,
            'deviceOrders' => $deviceOrders,
            'editingOrder' => $editingOrder,
            'lookupCode' => $lookupCode,
            'lookupOrder' => $lookupOrder,
        ]);
    }

    /**
     * Save or update a draft order (awaiting_payment) with server-side pricing and customer note.
     */
    public function saveDraft(Request $request, string $shareToken): RedirectResponse
    {
        $guestToken = $this->resolveGuestToken($request);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'editing_order_code' => ['nullable', 'string', 'max:32'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'item_notes' => ['nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:255'],
        ], [
            'customer_name.required' => 'Vui lòng nhập tên của bạn để quán/nhóm dễ chia món.',
            'quantities.required' => 'Vui lòng chọn ít nhất 1 món.',
        ]);

        $result = DB::transaction(function () use ($shareToken, $guestToken, $validated) {
            $menu = Menu::query()
                ->where('share_token', $shareToken)
                ->with('user.setting')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $menu->isCurrentlyOpen()) {
                return ['error' => $menu->unavailableMessage()];
            }

            $menuItems = $menu->items()
                ->where('is_available', true)
                ->get()
                ->keyBy('id');

            $selectedLines = [];
            $totalAmount = 0;

            foreach ($validated['quantities'] as $itemId => $qty) {
                $qtyInt = (int) $qty;
                if ($qtyInt <= 0) {
                    continue;
                }

                $menuItem = $menuItems->get((int) $itemId);
                if (! $menuItem) {
                    continue;
                }

                $lineTotal = (int) $menuItem->price * $qtyInt;
                $totalAmount += $lineTotal;

                $itemNote = trim((string) ($validated['item_notes'][$itemId] ?? ''));

                $selectedLines[] = [
                    'menu_item_id' => $menuItem->id,
                    'item_name_snapshot' => $menuItem->name,
                    'unit_price_snapshot' => (int) $menuItem->price,
                    'quantity' => $qtyInt,
                    'line_total' => $lineTotal,
                    'payment_status' => OrderItem::STATUS_AWAITING_PAYMENT,
                    'note' => $itemNote !== '' ? $itemNote : null,
                ];
            }

            if (empty($selectedLines)) {
                return ['error' => 'Vui lòng chọn ít nhất 1 món còn hàng với số lượng >= 1.'];
            }

            $activeBill = $this->reconciliationService->ensureActiveBill($menu);
            $customerName = trim($validated['customer_name']);
            $orderNote = trim((string) ($validated['note'] ?? ''));
            $orderNote = $orderNote !== '' ? $orderNote : null;

            $editingCode = trim((string) ($validated['editing_order_code'] ?? ''));
            $order = null;

            if ($editingCode !== '') {
                $order = Order::query()
                    ->where('menu_id', $menu->id)
                    ->where('order_code', $editingCode)
                    ->where('guest_token', $guestToken)
                    ->where('payment_status', Order::STATUS_AWAITING_PAYMENT)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    return ['error' => 'Không tìm thấy đơn tạm hợp lệ để cập nhật trên thiết bị này.'];
                }

                $order->update([
                    'group_bill_id' => $activeBill->id,
                    'customer_name' => $customerName,
                    'note' => $orderNote,
                    'total_amount' => $totalAmount,
                    'expires_at' => now()->addMinutes(60),
                ]);

                $order->items()->delete();
            } else {
                $prefix = $menu->user?->setting?->sepay_payment_prefix ?? 'QR';
                $order = Order::create([
                    'menu_id' => $menu->id,
                    'group_bill_id' => $activeBill->id,
                    'order_code' => $this->reconciliationService->generateUniqueOrderCode($prefix),
                    'guest_token' => $guestToken,
                    'customer_name' => $customerName,
                    'note' => $orderNote,
                    'total_amount' => $totalAmount,
                    'payment_status' => Order::STATUS_AWAITING_PAYMENT,
                    'payment_method' => 'sepay_qr',
                    'expires_at' => now()->addMinutes(60),
                ]);
            }

            $order->items()->createMany($selectedLines);

            return ['order' => $order, 'menu' => $menu];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['order' => $result['error']])->withInput();
        }

        return redirect()->route('public.menu.orders.pay', [
            'shareToken' => $shareToken,
            'orderCode' => $result['order']->order_code,
        ])->with('success', 'Đã lưu tạm đơn ' . $result['order']->order_code . '. Vui lòng chọn hình thức thanh toán.');
    }

    /**
     * Show payment screen (VietQR + manual confirmation + polling) for a draft/pending order.
     */
    public function showPayment(Request $request, string $shareToken, string $orderCode): View|RedirectResponse
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()
            ->where('share_token', $shareToken)
            ->with('user.setting')
            ->firstOrFail();

        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->with('items')
            ->firstOrFail();

        if ($order->payment_status === Order::STATUS_AWAITING_PAYMENT && $order->guest_token !== $guestToken) {
            abort(403, 'Bạn không có quyền truy cập đơn lưu tạm của thiết bị khác.');
        }

        if (in_array($order->payment_status, [Order::STATUS_CONFIRMED, Order::STATUS_CANCELLED], true)) {
            return redirect()->route('public.menu.orders.show', [
                'shareToken' => $shareToken,
                'orderCode' => $order->order_code,
            ]);
        }

        $setting = $menu->user?->setting;
        $isSepayReady = (bool) ($setting?->isSepayConfigured());
        $bankCode = $setting?->default_bank_code ?: $menu->bank_code;
        $bankAccount = $setting?->default_bank_account_number ?: $menu->bank_account_number;
        $bankOwner = $setting?->default_bank_account_name ?: $menu->bank_account_name;

        $vietQrUrl = null;
        if ($isSepayReady && $bankCode && $bankAccount && $bankOwner) {
            $vietQrUrl = 'https://qr.sepay.vn/img?' . http_build_query([
                'acc' => $bankAccount,
                'bank' => $bankCode,
                'amount' => $order->total_amount,
                'des' => $order->order_code,
                'template' => 'compact',
            ]);
        }

        return view('public.pay', [
            'menu' => $menu,
            'order' => $order,
            'bankCode' => $bankCode,
            'bankAccount' => $bankAccount,
            'bankOwner' => $bankOwner,
            'vietQrUrl' => $vietQrUrl,
            'isSepayReady' => $isSepayReady,
            'sepayEnabled' => $isSepayReady && (bool) ($setting?->sepay_enabled ?? false),
            'isOwnerGuest' => $order->guest_token === $guestToken,
        ]);
    }

    /**
     * Handle manual transfer confirmation by guest (no file/image upload allowed).
     */
    public function manualConfirm(Request $request, string $shareToken, string $orderCode): RedirectResponse
    {
        if (! empty($request->allFiles())) {
            return back()->withErrors(['order' => 'Hệ thống không cho phép tải lên tệp hoặc hình ảnh.']);
        }

        $guestToken = $this->resolveGuestToken($request);

        $validated = $request->validate([
            'transfer_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $menu = Menu::query()->where('share_token', $shareToken)->firstOrFail();
        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if ($order->guest_token !== $guestToken) {
            abort(403, 'Bạn không có quyền xác nhận đơn của thiết bị khác.');
        }

        if (! $menu->isCurrentlyOpen()) {
            return back()->withErrors(['order' => $menu->unavailableMessage()]);
        }

        if ($order->payment_status === Order::STATUS_CONFIRMED) {
            return redirect()->route('public.menu.orders.show', [
                'shareToken' => $shareToken,
                'orderCode' => $order->order_code,
            ]);
        }

        if ($order->payment_status !== Order::STATUS_AWAITING_PAYMENT) {
            return back()->withErrors(['order' => 'Đơn hàng này không còn ở trạng thái chờ thanh toán.']);
        }

        $this->reconciliationService->applyOrderPaymentStatus(
            order: $order,
            status: Order::STATUS_PENDING_CONFIRMATION,
            paymentMethod: 'manual',
            transferReference: $validated['transfer_reference'] ?? null,
        );

        return redirect()->route('public.menu.orders.show', [
            'shareToken' => $shareToken,
            'orderCode' => $order->order_code,
        ])->with('success', 'Đã gửi xác nhận chuyển khoản! Chủ menu sẽ đối soát và xác nhận đơn của bạn.');
    }

    /**
     * Cancel a guest's own draft order (awaiting_payment -> cancelled).
     */
    public function cancelDraft(Request $request, string $shareToken, string $orderCode): RedirectResponse
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()->where('share_token', $shareToken)->firstOrFail();
        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if ($order->guest_token !== $guestToken) {
            abort(403, 'Bạn không có quyền hủy đơn tạm của thiết bị khác.');
        }

        if ($order->payment_status !== Order::STATUS_AWAITING_PAYMENT) {
            return back()->withErrors(['order' => 'Chỉ có thể hủy đơn đang ở trạng thái lưu tạm.']);
        }

        $this->reconciliationService->applyOrderPaymentStatus(
            order: $order,
            status: Order::STATUS_CANCELLED,
        );

        return redirect()->route('public.menu.show', ['shareToken' => $shareToken])
            ->with('success', 'Đã hủy đơn tạm ' . $order->order_code . '.');
    }

    /**
     * Lightweight JSON polling endpoint for payment status.
     */
    public function pollStatus(string $shareToken, string $orderCode): JsonResponse
    {
        $menu = Menu::query()->where('share_token', $shareToken)->firstOrFail();
        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return response()->json([
            'order_code' => $order->order_code,
            'payment_status' => $order->payment_status,
            'status_label' => $order->statusLabel(),
            'total_amount' => (int) $order->total_amount,
            'paid_amount' => $order->paid_amount !== null ? (int) $order->paid_amount : null,
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
        ]);
    }

    /**
     * Show public order detail / completion page.
     */
    public function showOrder(Request $request, string $shareToken, string $orderCode): View
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()->where('share_token', $shareToken)->firstOrFail();
        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->with('items')
            ->firstOrFail();

        return view('public.order-status', [
            'menu' => $menu,
            'order' => $order,
            'isOwnerGuest' => $order->guest_token === $guestToken,
        ]);
    }
}
