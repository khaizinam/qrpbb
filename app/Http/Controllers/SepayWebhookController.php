<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\UserSetting;
use App\Services\ReconciliationService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SepayWebhookController extends Controller
{
    public function __construct(
        protected ReconciliationService $reconciliationService,
    ) {}

    /**
     * Handle incoming SePay webhook notifications (JSON POST).
     */
    public function handle(Request $request, string $webhookToken): JsonResponse
    {
        $setting = UserSetting::query()
            ->where('sepay_webhook_token', $webhookToken)
            ->first();

        if (! $setting || ! $setting->sepay_enabled || empty($setting->sepay_api_key)) {
            return response()->json(['success' => false, 'message' => 'Webhook disabled or invalid'], 403);
        }

        if (! $this->isAuthorized($request, (string) $setting->sepay_api_key)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $sepayId = isset($payload['id']) ? (int) $payload['id'] : 0;
        if ($sepayId <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid sepay id'], 422);
        }

        if (PaymentTransaction::where('sepay_id', $sepayId)->exists()) {
            return response()->json(['success' => true, 'message' => 'Already processed'], 200);
        }

        $transferType = strtolower(trim((string) ($payload['transferType'] ?? '')));
        $transferAmount = max(0, (int) ($payload['transferAmount'] ?? 0));
        $content = (string) ($payload['content'] ?? '');
        $code = isset($payload['code']) && trim((string) $payload['code']) !== '' ? trim((string) $payload['code']) : null;
        $accountNumber = trim((string) ($payload['accountNumber'] ?? ''));
        $subAccount = isset($payload['subAccount']) && trim((string) $payload['subAccount']) !== '' ? trim((string) $payload['subAccount']) : null;
        $accumulated = isset($payload['accumulated']) && is_numeric($payload['accumulated'])
            ? max(0, (int) $payload['accumulated'])
            : null;
        $referenceCode = isset($payload['referenceCode']) && trim((string) $payload['referenceCode']) !== ''
            ? trim((string) $payload['referenceCode'])
            : null;

        $txDate = null;
        if (! empty($payload['transactionDate'])) {
            try {
                $txDate = Carbon::parse((string) $payload['transactionDate']);
            } catch (\Throwable) {
                $txDate = null;
            }
        }

        try {
            return DB::transaction(function () use (
                $setting,
                $payload,
                $sepayId,
                $transferType,
                $transferAmount,
                $content,
                $code,
                $accountNumber,
                $subAccount,
                $accumulated,
                $referenceCode,
                $txDate,
            ) {
                $transaction = PaymentTransaction::create([
                    'user_id' => $setting->user_id,
                    'sepay_id' => $sepayId,
                    'gateway' => (string) ($payload['gateway'] ?? 'unknown'),
                    'account_number' => $accountNumber,
                    'sub_account' => $subAccount,
                    'code' => $code,
                    'content' => $content,
                    'transfer_type' => $transferType,
                    'transfer_amount' => $transferAmount,
                    'accumulated' => $accumulated,
                    'reference_code' => $referenceCode,
                    'transaction_date' => $txDate,
                    'match_status' => PaymentTransaction::MATCH_UNMATCHED,
                    'raw_payload' => $payload,
                ]);

                if ($transferType !== 'in') {
                    $transaction->update(['match_status' => PaymentTransaction::MATCH_IGNORED_OUTGOING]);

                    return response()->json(['success' => true, 'status' => 'ignored_outgoing'], 200);
                }

                if ($transferAmount <= 0) {
                    return response()->json(['success' => true, 'status' => 'unmatched_zero_amount'], 200);
                }

                if (! empty($setting->sepay_account_number) && $accountNumber !== $setting->sepay_account_number) {
                    return response()->json(['success' => true, 'status' => 'unmatched_account'], 200);
                }

                if (! empty($setting->sepay_sub_account) && $subAccount !== $setting->sepay_sub_account) {
                    return response()->json(['success' => true, 'status' => 'unmatched_sub_account'], 200);
                }

                $order = $this->findMatchingOrder($setting->user_id, $content, $code);
                if (! $order) {
                    return response()->json(['success' => true, 'status' => 'unmatched'], 200);
                }

                $order = Order::query()
                    ->whereKey($order->id)
                    ->with(['menu', 'groupBill'])
                    ->lockForUpdate()
                    ->first() ?? $order;

                if (! $setting->sepay_auto_confirm) {
                    $transaction->update([
                        'matched_order_id' => $order->id,
                        'match_status' => PaymentTransaction::MATCH_UNMATCHED,
                    ]);

                    return response()->json(['success' => true, 'status' => 'auto_confirm_disabled'], 200);
                }

                $menu = $order->menu;
                $lateNote = ! $menu->isCurrentlyOpen() ? 'Khách CK sau khi đóng menu' : $order->reconcile_note;

                $existingPaid = in_array($order->payment_status, [Order::STATUS_CONFIRMED, Order::STATUS_MISMATCH], true)
                    ? (int) ($order->paid_amount ?? 0)
                    : 0;
                $cumulativePaid = $existingPaid + $transferAmount;

                $status = ($order->payment_status === Order::STATUS_CONFIRMED || $cumulativePaid >= (int) $order->total_amount)
                    ? Order::STATUS_CONFIRMED
                    : Order::STATUS_MISMATCH;

                $this->reconciliationService->applyOrderPaymentStatus(
                    order: $order,
                    status: $status,
                    paidAmount: $cumulativePaid,
                    paymentMethod: 'sepay_webhook',
                    transferReference: $transaction->reference_code ?: (string) $sepayId,
                    reconcileNote: $lateNote,
                );

                $transaction->update([
                    'matched_order_id' => $order->id,
                    'match_status' => $status === Order::STATUS_CONFIRMED
                        ? PaymentTransaction::MATCH_PAID
                        : PaymentTransaction::MATCH_MISMATCH,
                ]);

                return response()->json([
                    'success' => true,
                    'order_code' => $order->order_code,
                    'match_status' => $transaction->match_status,
                ], 200);
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['success' => true, 'message' => 'Already processed'], 200);
        }
    }

    /**
     * Validate Authorization header sent by SePay (supports "Apikey <key>", "Bearer <key>", or raw "<key>").
     */
    protected function isAuthorized(Request $request, string $configuredKey): bool
    {
        $configuredKey = trim($configuredKey);
        $authHeader = trim((string) $request->header('Authorization', ''));

        if ($configuredKey === '' || $authHeader === '') {
            return false;
        }

        if (hash_equals($configuredKey, $authHeader)) {
            return true;
        }

        if (preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', $authHeader, $matches)) {
            $providedKey = trim($matches[1]);
            if ($providedKey !== '' && hash_equals($configuredKey, $providedKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find an order belonging to the webhook owner by matching order_code from transfer content
     * (primary, e.g. "DH123456", "MBVCB.123.DH123456.CT", "DH 123456", "NGUYENVANADH123456"),
     * with SePay's optional extracted `code` field as a fallback.
     */
    protected function findMatchingOrder(int $userId, string $content, ?string $code = null): ?Order
    {
        $baseQuery = fn () => Order::query()
            ->select(['id', 'order_code'])
            ->whereHas('menu', fn ($q) => $q->where('user_id', $userId))
            ->where('payment_status', '!=', Order::STATUS_CANCELLED);

        $prioritizeUnconfirmed = fn ($query) => $query
            ->orderByRaw('CASE WHEN payment_status = ? THEN 1 ELSE 0 END', [Order::STATUS_CONFIRMED])
            ->orderByDesc('id');

        $normalizedContent = Str::upper(Str::ascii(trim($content), 'vi'));

        // 1. Primary: match whole alphanumeric tokens directly from transfer `content`
        if ($normalizedContent !== '') {
            if (preg_match_all('/[A-Z0-9]+/', $normalizedContent, $matches)) {
                $candidates = array_values(array_unique(array_filter(
                    $matches[0],
                    static fn (string $token): bool => strlen($token) >= 4 && strlen($token) <= 32
                )));

                if (! empty($candidates)) {
                    $matched = $prioritizeUnconfirmed($baseQuery()->whereIn('order_code', $candidates))->first();
                    if ($matched) {
                        return $matched;
                    }
                }
            }

            // 2. Fallback on `content`: handles concatenated bank memos (e.g. "NGUYENVANADH123456CHUYENTIEN")
            //    or separators typed inside order_code (e.g. "DH 123456", "DH-123456")
            $compactContent = preg_replace('/[^A-Z0-9]/', '', $normalizedContent) ?? '';
            $recentOrders = $prioritizeUnconfirmed($baseQuery())
                ->limit(200)
                ->get();

            foreach ($recentOrders as $candidate) {
                $orderCode = strtoupper((string) $candidate->order_code);
                if ($orderCode !== '' && str_contains($normalizedContent, $orderCode)) {
                    return $candidate;
                }
            }

            if ($compactContent !== '' && $compactContent !== $normalizedContent) {
                foreach ($recentOrders as $candidate) {
                    $orderCode = strtoupper((string) $candidate->order_code);
                    if ($orderCode !== '' && str_contains($compactContent, $orderCode)) {
                        return $candidate;
                    }
                }
            }
        }

        // 3. Secondary fallback: SePay's optional auto-parsed `code` field
        if ($code !== null && $code !== '') {
            $normalizedCode = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($code, 'vi'))) ?? '';
            if ($normalizedCode !== '') {
                $direct = $prioritizeUnconfirmed($baseQuery()->where('order_code', $normalizedCode))->first();
                if ($direct) {
                    return $direct;
                }
            }
        }

        return null;
    }
}
