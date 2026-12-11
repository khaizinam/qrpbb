<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\UserSetting;
use App\Services\ReconciliationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $authHeader = (string) $request->header('Authorization', '');
        if (! str_starts_with($authHeader, 'Apikey ')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $providedKey = trim(substr($authHeader, 7));
        if (! hash_equals((string) $setting->sepay_api_key, $providedKey)) {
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

        $transferType = (string) ($payload['transferType'] ?? '');
        $transferAmount = (int) ($payload['transferAmount'] ?? 0);
        $content = (string) ($payload['content'] ?? '');
        $code = isset($payload['code']) && $payload['code'] !== '' ? (string) $payload['code'] : null;
        $accountNumber = (string) ($payload['accountNumber'] ?? '');
        $subAccount = isset($payload['subAccount']) && $payload['subAccount'] !== '' ? (string) $payload['subAccount'] : null;

        $txDate = null;
        if (! empty($payload['transactionDate'])) {
            try {
                $txDate = Carbon::parse((string) $payload['transactionDate']);
            } catch (\Throwable) {
                $txDate = null;
            }
        }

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
                'transfer_amount' => max(0, $transferAmount),
                'accumulated' => isset($payload['accumulated']) ? (int) $payload['accumulated'] : null,
                'reference_code' => isset($payload['referenceCode']) ? (string) $payload['referenceCode'] : null,
                'transaction_date' => $txDate,
                'match_status' => PaymentTransaction::MATCH_UNMATCHED,
                'raw_payload' => $payload,
            ]);

            if ($transferType !== 'in') {
                $transaction->update(['match_status' => PaymentTransaction::MATCH_IGNORED_OUTGOING]);

                return response()->json(['success' => true, 'status' => 'ignored_outgoing'], 200);
            }

            if (! empty($setting->sepay_account_number) && $accountNumber !== $setting->sepay_account_number) {
                return response()->json(['success' => true, 'status' => 'unmatched_account'], 200);
            }

            if (! empty($setting->sepay_sub_account) && $subAccount !== $setting->sepay_sub_account) {
                return response()->json(['success' => true, 'status' => 'unmatched_sub_account'], 200);
            }

            $order = $this->findMatchingOrder($setting->user_id, $code, $content);
            if (! $order) {
                return response()->json(['success' => true, 'status' => 'unmatched'], 200);
            }

            if (! $setting->sepay_auto_confirm) {
                $transaction->update([
                    'matched_order_id' => $order->id,
                    'match_status' => PaymentTransaction::MATCH_UNMATCHED,
                ]);

                return response()->json(['success' => true, 'status' => 'auto_confirm_disabled'], 200);
            }

            $menu = $order->menu;
            $lateNote = ! $menu->isCurrentlyOpen() ? 'Khách CK sau khi đóng menu' : $order->reconcile_note;
            $status = $transferAmount >= (int) $order->total_amount
                ? Order::STATUS_CONFIRMED
                : Order::STATUS_MISMATCH;

            $this->reconciliationService->applyOrderPaymentStatus(
                order: $order,
                status: $status,
                paidAmount: $transferAmount,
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
    }

    /**
     * Find an order belonging to the webhook owner by SePay extracted code or transfer content.
     */
    protected function findMatchingOrder(int $userId, ?string $code, string $content): ?Order
    {
        $baseQuery = fn () => Order::query()
            ->whereHas('menu', fn ($q) => $q->where('user_id', $userId))
            ->where('payment_status', '!=', Order::STATUS_CANCELLED)
            ->with(['menu', 'groupBill']);

        if ($code !== null && $code !== '') {
            $direct = $baseQuery()->where('order_code', strtoupper($code))->first();
            if ($direct) {
                return $direct;
            }
        }

        if (preg_match_all('/[A-Z0-9]{4,20}/i', $content, $matches)) {
            $candidates = array_unique(array_map('strtoupper', $matches[0]));
            if (! empty($candidates)) {
                return $baseQuery()->whereIn('order_code', $candidates)->first();
            }
        }

        return null;
    }
}
