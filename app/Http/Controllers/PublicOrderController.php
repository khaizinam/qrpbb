<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    public const GUEST_COOKIE_NAME = 'guest_token';
    public const GUEST_NAME_COOKIE = 'guest_customer_name';
    public const GUEST_NAME_SESSION = 'guest_customer_name';
    public const SUBMISSION_TOKEN_TTL_MINUTES = 30;
    public const DUPLICATE_WINDOW_SECONDS = 10;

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
     * Persist guest's customer name in both session and a long-lived cookie.
     */
    protected function rememberGuestName(Request $request, string $customerName): void
    {
        $cleanName = trim($customerName);
        if ($cleanName === '') {
            return;
        }

        $request->session()->put(self::GUEST_NAME_SESSION, $cleanName);

        Cookie::queue(Cookie::make(
            self::GUEST_NAME_COOKIE,
            $cleanName,
            60 * 24 * 90,
            '/',
            null,
            null,
            true,
            false,
            'Lax'
        ));
    }

    /**
     * Resolve previously entered guest name from session, cookie, or latest device order.
     */
    protected function resolveSavedGuestName(Request $request, ?string $fallbackName = null): string
    {
        $fromSession = trim((string) $request->session()->get(self::GUEST_NAME_SESSION, ''));
        if ($fromSession !== '') {
            return $fromSession;
        }

        $fromCookie = trim((string) $request->cookie(self::GUEST_NAME_COOKIE, ''));
        if ($fromCookie !== '') {
            $request->session()->put(self::GUEST_NAME_SESSION, $fromCookie);

            return $fromCookie;
        }

        return trim((string) $fallbackName);
    }

    /**
     * Build the VietQR image URL for a menu order when SePay settings are complete.
     */
    protected function buildVietQrUrl(Menu $menu, Order $order): ?string
    {
        $setting = $menu->user?->setting;
        $isSepayReady = (bool) ($setting?->isSepayConfigured());
        $bankCode = $setting?->default_bank_code ?: $menu->bank_code;
        $bankAccount = $setting?->default_bank_account_number ?: $menu->bank_account_number;
        $bankOwner = $setting?->default_bank_account_name ?: $menu->bank_account_name;

        if (! $isSepayReady || ! $bankCode || ! $bankAccount || ! $bankOwner) {
            return null;
        }

        return 'https://qr.sepay.vn/img?' . http_build_query([
            'acc' => $bankAccount,
            'bank' => $bankCode,
            'amount' => $order->total_amount,
            'des' => $order->order_code,
            'template' => 'compact',
        ]);
    }

    /**
     * Render a branded production-ready 404 page for public guest menu routes.
     */
    protected function guestNotFoundResponse(?Menu $menu = null, ?string $title = null, ?string $message = null): Response
    {
        return response()->view('public.404', [
            'menu' => $menu,
            'title' => $title,
            'message' => $message,
        ], 404);
    }

    /**
     * Show public guest menu page + device order history + optional editing draft.
     */
    public function show(Request $request, string $shareToken): View|Response
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()
            ->where('share_token', $shareToken)
            ->with(['items', 'user.setting'])
            ->first();

        if (! $menu) {
            return $this->guestNotFoundResponse();
        }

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

        $savedGuestName = $this->resolveSavedGuestName($request, $deviceOrders->first()?->customer_name);

        return view('public.menu', [
            'menu' => $menu,
            'activeBill' => $activeBill,
            'deviceOrders' => $deviceOrders,
            'editingOrder' => $editingOrder,
            'lookupCode' => $lookupCode,
            'lookupOrder' => $lookupOrder,
            'savedGuestName' => $savedGuestName,
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    /**
     * Build the cache key tracking a single checkout form submission token for idempotency.
     */
    protected function submissionCacheKey(int $menuId, string $guestToken, string $submissionToken): string
    {
        return 'public_order_submission:' . $menuId . ':' . hash('sha256', $guestToken . '|' . $submissionToken);
    }

    /**
     * Normalize selected order lines into a deterministic signature for duplicate-draft comparison.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array{menu_item_id: int, quantity: int, note: ?string}>
     */
    protected function normalizeOrderLinesSignature(array $lines): array
    {
        $normalized = array_map(static function (array $line): array {
            $note = isset($line['note']) ? trim((string) $line['note']) : '';

            return [
                'menu_item_id' => (int) ($line['menu_item_id'] ?? 0),
                'quantity' => (int) ($line['quantity'] ?? 0),
                'note' => $note !== '' ? $note : null,
            ];
        }, $lines);

        usort($normalized, static function (array $a, array $b): int {
            return [$a['menu_item_id'], $a['quantity'], (string) $a['note']]
                <=> [$b['menu_item_id'], $b['quantity'], (string) $b['note']];
        });

        return $normalized;
    }

    /**
     * Find an identical unpaid draft created within the last few seconds by the same guest
     * (fallback deduplication when no submission_token is supplied).
     *
     * @param  array<int, array<string, mixed>>  $selectedLines
     */
    protected function findRecentDuplicateDraft(
        Menu $menu,
        int $activeBillId,
        string $guestToken,
        string $customerName,
        ?string $orderNote,
        int $totalAmount,
        array $selectedLines,
    ): ?Order {
        $expectedSignature = $this->normalizeOrderLinesSignature($selectedLines);

        $candidates = Order::query()
            ->where('menu_id', $menu->id)
            ->where('group_bill_id', $activeBillId)
            ->where('guest_token', $guestToken)
            ->where('payment_status', Order::STATUS_AWAITING_PAYMENT)
            ->where('customer_name', $customerName)
            ->where('total_amount', $totalAmount)
            ->when(
                $orderNote === null,
                static fn ($query) => $query->whereNull('note'),
                static fn ($query) => $query->where('note', $orderNote)
            )
            ->where('created_at', '>=', now()->subSeconds(self::DUPLICATE_WINDOW_SECONDS))
            ->with('items')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->limit(5)
            ->get();

        foreach ($candidates as $candidate) {
            $candidateLines = $candidate->items
                ->map(static fn (OrderItem $item): array => [
                    'menu_item_id' => (int) $item->menu_item_id,
                    'quantity' => (int) $item->quantity,
                    'note' => $item->note,
                ])
                ->all();

            if ($this->normalizeOrderLinesSignature($candidateLines) === $expectedSignature) {
                return $candidate;
            }
        }

        return null;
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
            'submission_token' => ['nullable', 'string', 'max:64'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:99'],
            'item_notes' => ['nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:255'],
        ], [
            'customer_name.required' => 'Vui lòng nhập tên của bạn để quán/nhóm dễ chia món.',
            'quantities.required' => 'Vui lòng chọn ít nhất 1 món.',
        ]);

        $submissionToken = trim((string) ($validated['submission_token'] ?? ''));

        $result = DB::transaction(function () use ($shareToken, $guestToken, $validated, $submissionToken) {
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
                $submissionCacheKey = $submissionToken !== ''
                    ? $this->submissionCacheKey($menu->id, $guestToken, $submissionToken)
                    : null;

                if ($submissionCacheKey !== null) {
                    $cachedOrderId = Cache::get($submissionCacheKey);
                    if ($cachedOrderId) {
                        $existingOrder = Order::query()
                            ->where('id', (int) $cachedOrderId)
                            ->where('menu_id', $menu->id)
                            ->where('guest_token', $guestToken)
                            ->where('payment_status', '!=', Order::STATUS_CANCELLED)
                            ->lockForUpdate()
                            ->first();

                        if ($existingOrder) {
                            return ['order' => $existingOrder, 'menu' => $menu, 'duplicate' => true];
                        }
                    }
                } else {
                    $recentDuplicate = $this->findRecentDuplicateDraft(
                        menu: $menu,
                        activeBillId: $activeBill->id,
                        guestToken: $guestToken,
                        customerName: $customerName,
                        orderNote: $orderNote,
                        totalAmount: $totalAmount,
                        selectedLines: $selectedLines,
                    );

                    if ($recentDuplicate) {
                        return ['order' => $recentDuplicate, 'menu' => $menu, 'duplicate' => true];
                    }
                }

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

                $order->items()->createMany($selectedLines);

                if ($submissionCacheKey !== null) {
                    Cache::put(
                        $submissionCacheKey,
                        $order->id,
                        now()->addMinutes(self::SUBMISSION_TOKEN_TTL_MINUTES)
                    );
                }

                return ['order' => $order, 'menu' => $menu];
            }

            $order->items()->createMany($selectedLines);

            return ['order' => $order, 'menu' => $menu];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['order' => $result['error']])->withInput();
        }

        $this->rememberGuestName($request, (string) $result['order']->customer_name);

        return redirect()->route('public.menu.orders.pay', [
            'shareToken' => $shareToken,
            'orderCode' => $result['order']->order_code,
        ])->with('success', 'Đã lưu tạm đơn ' . $result['order']->order_code . '. Vui lòng quét mã VietQR để thanh toán.');
    }

    /**
     * Determine whether the current visitor can view/download QR for a draft order payment page.
     */
    protected function canAccessDraftPayment(Request $request, Menu $menu, Order $order, string $guestToken): bool
    {
        if ($order->payment_status !== Order::STATUS_AWAITING_PAYMENT) {
            return true;
        }

        if ($order->guest_token === $guestToken) {
            return true;
        }

        if ($order->hasValidCheckoutShareToken((string) $request->query('share', ''))) {
            return true;
        }

        return Auth::check() && (int) Auth::id() === (int) $menu->user_id;
    }

    /**
     * Show payment screen (VietQR + manual payment status check) for a draft/pending order.
     */
    public function showPayment(Request $request, string $shareToken, string $orderCode): View|RedirectResponse|Response
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()
            ->where('share_token', $shareToken)
            ->with('user.setting')
            ->first();

        if (! $menu) {
            return $this->guestNotFoundResponse();
        }

        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->with('items')
            ->first();

        if (! $order) {
            return $this->guestNotFoundResponse(
                menu: $menu,
                title: 'Không tìm thấy đơn hàng',
                message: 'Đơn hàng này không tồn tại trong menu "' . $menu->title . '" hoặc đã bị xóa.',
            );
        }

        if (! $this->canAccessDraftPayment($request, $menu, $order, $guestToken)) {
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
        $bankDisplayName = $bankCode ? (string) config('banks.' . $bankCode, $bankCode) : null;
        $vietQrUrl = $this->buildVietQrUrl($menu, $order);
        $isOwnerGuest = $order->guest_token === $guestToken;

        $qrDownloadUrl = route('public.menu.orders.qr-download', [
            'shareToken' => $menu->share_token,
            'orderCode' => $order->order_code,
            'share' => $order->checkoutShareToken(),
        ]);

        $qrInlineUrl = route('public.menu.orders.qr-download', [
            'shareToken' => $menu->share_token,
            'orderCode' => $order->order_code,
            'share' => $order->checkoutShareToken(),
            'inline' => 1,
        ]);

        return view('public.pay', [
            'menu' => $menu,
            'order' => $order,
            'bankCode' => $bankCode,
            'bankDisplayName' => $bankDisplayName,
            'bankAccount' => $bankAccount,
            'bankOwner' => $bankOwner,
            'vietQrUrl' => $vietQrUrl,
            'qrDownloadUrl' => $qrDownloadUrl,
            'qrInlineUrl' => $qrInlineUrl,
            'isSepayReady' => $isSepayReady,
            'sepayEnabled' => $isSepayReady && (bool) ($setting?->sepay_enabled ?? false),
            'isOwnerGuest' => $isOwnerGuest,
        ]);
    }

    /**
     * Proxy-download (or inline-serve for mobile/iPhone Safari) the VietQR image as a same-origin file.
     */
    public function downloadQr(Request $request, string $shareToken, string $orderCode): Response|RedirectResponse
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()
            ->where('share_token', $shareToken)
            ->with('user.setting')
            ->firstOrFail();

        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if (! $this->canAccessDraftPayment($request, $menu, $order, $guestToken)) {
            abort(403, 'Bạn không có quyền truy cập đơn lưu tạm của thiết bị khác.');
        }

        $vietQrUrl = $this->buildVietQrUrl($menu, $order);
        if (! $vietQrUrl) {
            abort(404, 'Mã VietQR chưa sẵn sàng.');
        }

        $isInline = $request->boolean('inline');
        $isAsyncRequest = $isInline || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';

        try {
            $response = Http::timeout(10)->get($vietQrUrl);
        } catch (\Throwable) {
            if ($isAsyncRequest) {
                return response('Không thể tải ảnh mã QR lúc này. Vui lòng thử lại.', 502, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ]);
            }

            return back()->withErrors(['order' => 'Không thể tải ảnh mã QR lúc này. Vui lòng thử lại.']);
        }

        $body = $response->body();
        if (! $response->successful() || $body === '') {
            if ($isAsyncRequest) {
                return response('Không thể tải ảnh mã QR lúc này. Vui lòng thử lại.', 502, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ]);
            }

            return back()->withErrors(['order' => 'Không thể tải ảnh mã QR lúc này. Vui lòng thử lại.']);
        }

        $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type', 'image/png'))[0]));
        if (! str_starts_with($contentType, 'image/')) {
            $contentType = 'image/png';
        }

        $extension = match ($contentType) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => 'png',
        };

        $safeOrderCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $order->order_code) ?: 'QR';
        $disposition = $isInline ? 'inline' : 'attachment';

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => $disposition . '; filename="VietQR-' . $safeOrderCode . '.' . $extension . '"',
            'Content-Length' => (string) strlen($body),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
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
    public function showOrder(Request $request, string $shareToken, string $orderCode): View|Response
    {
        $guestToken = $this->resolveGuestToken($request);

        $menu = Menu::query()->where('share_token', $shareToken)->first();
        if (! $menu) {
            return $this->guestNotFoundResponse();
        }

        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->where('order_code', $orderCode)
            ->with('items')
            ->first();

        if (! $order) {
            return $this->guestNotFoundResponse(
                menu: $menu,
                title: 'Không tìm thấy đơn hàng',
                message: 'Đơn hàng này không tồn tại trong menu "' . $menu->title . '" hoặc đã bị xóa.',
            );
        }

        return view('public.order-status', [
            'menu' => $menu,
            'order' => $order,
            'isOwnerGuest' => $order->guest_token === $guestToken,
        ]);
    }
}
