<?php

namespace App\Http\Controllers;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\ReconciliationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReconcileController extends Controller
{
    public function __construct(
        protected ReconciliationService $reconciliationService,
    ) {}

    /**
     * Show aggregated items, orders with customer notes, SePay logs, and multi-bill reconciliation.
     */
    public function show(Request $request, Menu $menu): View
    {
        $this->authorize('view', $menu);

        $bills = $menu->groupBills()
            ->orderByDesc('bill_date')
            ->orderByDesc('id')
            ->get();

        if ($bills->isEmpty()) {
            $bills = collect([$this->reconciliationService->ensureActiveBill($menu)]);
        }

        $requestedBillId = (int) $request->query('bill_id', 0);
        $selectedBill = $requestedBillId > 0
            ? ($bills->firstWhere('id', $requestedBillId) ?? $bills->first())
            : ($bills->firstWhere('status', GroupBill::STATUS_OPEN) ?? $bills->first());

        $selectedBill = $this->reconciliationService->syncGroupBill($selectedBill);

        $officialOrders = Order::query()
            ->where('menu_id', $menu->id)
            ->where('group_bill_id', $selectedBill->id)
            ->whereIn('payment_status', Order::OFFICIAL_STATUSES)
            ->with('items')
            ->orderByDesc('id')
            ->get();

        $draftOrders = Order::query()
            ->where('menu_id', $menu->id)
            ->where('group_bill_id', $selectedBill->id)
            ->where('payment_status', Order::STATUS_AWAITING_PAYMENT)
            ->with('items')
            ->orderByDesc('id')
            ->get();

        $itemSummary = [];
        foreach ($officialOrders as $order) {
            foreach ($order->items as $item) {
                $key = $item->item_name_snapshot . '|' . $item->unit_price_snapshot;
                if (! isset($itemSummary[$key])) {
                    $itemSummary[$key] = [
                        'name' => $item->item_name_snapshot,
                        'unit_price' => (int) $item->unit_price_snapshot,
                        'total_qty' => 0,
                        'paid_qty' => 0,
                        'unpaid_qty' => 0,
                        'total_amount' => 0,
                    ];
                }
                $itemSummary[$key]['total_qty'] += (int) $item->quantity;
                $itemSummary[$key]['total_amount'] += (int) $item->line_total;
                if ($item->payment_status === 'paid') {
                    $itemSummary[$key]['paid_qty'] += (int) $item->quantity;
                } else {
                    $itemSummary[$key]['unpaid_qty'] += (int) $item->quantity;
                }
            }
        }

        $unmatchedTransactions = PaymentTransaction::query()
            ->where('user_id', $menu->user_id)
            ->where('match_status', PaymentTransaction::MATCH_UNMATCHED)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $matchableOrders = Order::query()
            ->where('menu_id', $menu->id)
            ->where('group_bill_id', $selectedBill->id)
            ->whereIn('payment_status', [
                Order::STATUS_AWAITING_PAYMENT,
                Order::STATUS_PENDING_CONFIRMATION,
                Order::STATUS_MISMATCH,
                Order::STATUS_UNPAID,
            ])
            ->orderByDesc('id')
            ->get();

        return view('menus.reconcile', [
            'menu' => $menu,
            'bills' => $bills,
            'selectedBill' => $selectedBill,
            'officialOrders' => $officialOrders,
            'draftOrders' => $draftOrders,
            'itemSummary' => array_values($itemSummary),
            'unmatchedTransactions' => $unmatchedTransactions,
            'matchableOrders' => $matchableOrders,
            'todayDate' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Manually update an order's payment status & paid amount, syncing items and GroupBill.
     */
    public function updatePayment(Request $request, Menu $menu, Order $order): RedirectResponse
    {
        $this->authorize('update', $menu);
        abort_unless($order->menu_id === $menu->id, 404);

        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending_confirmation,confirmed,mismatch,unpaid,cancelled'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'reconcile_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $paidAmount = $validated['paid_amount'] ?? null;
        if ($validated['payment_status'] === Order::STATUS_CONFIRMED && $paidAmount === null) {
            $paidAmount = (int) $order->total_amount;
        }

        $this->reconciliationService->applyOrderPaymentStatus(
            order: $order,
            status: $validated['payment_status'],
            paidAmount: $paidAmount !== null ? (int) $paidAmount : null,
            reconcileNote: $validated['reconcile_note'] ?? $order->reconcile_note,
        );

        return redirect()->route('menus.reconcile', [
            'menu' => $menu,
            'bill_id' => $order->group_bill_id,
        ])->with('success', 'Đã cập nhật trạng thái đơn ' . $order->order_code . '.');
    }

    /**
     * Delete an unpaid draft order (awaiting_payment) from the bill.
     */
    public function destroyDraft(Menu $menu, Order $order): RedirectResponse
    {
        $this->authorize('update', $menu);
        abort_unless($order->menu_id === $menu->id, 404);

        if ($order->payment_status !== Order::STATUS_AWAITING_PAYMENT) {
            return redirect()->route('menus.reconcile', [
                'menu' => $menu,
                'bill_id' => $order->group_bill_id,
            ])->withErrors(['order' => 'Chỉ có thể xóa đơn nháp chưa thanh toán.']);
        }

        $billId = $order->group_bill_id;
        $orderCode = $order->order_code;

        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        return redirect()->route('menus.reconcile', [
            'menu' => $menu,
            'bill_id' => $billId,
        ])->with('success', 'Đã xóa đơn nháp ' . $orderCode . '.');
    }

    /**
     * Manually match an unmatched SePay transaction to an order on this menu.
     */
    public function matchTransaction(Request $request, Menu $menu, PaymentTransaction $transaction): RedirectResponse
    {
        $this->authorize('update', $menu);
        abort_unless($transaction->user_id === $menu->user_id, 403);

        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::query()
            ->where('menu_id', $menu->id)
            ->findOrFail($validated['order_id']);

        DB::transaction(function () use ($transaction, $order) {
            $paidAmount = (int) $transaction->transfer_amount;
            $status = $paidAmount >= (int) $order->total_amount
                ? Order::STATUS_CONFIRMED
                : Order::STATUS_MISMATCH;

            $this->reconciliationService->applyOrderPaymentStatus(
                order: $order,
                status: $status,
                paidAmount: $paidAmount,
                paymentMethod: 'sepay_webhook',
                transferReference: $transaction->reference_code ?: (string) $transaction->sepay_id,
            );

            $transaction->update([
                'matched_order_id' => $order->id,
                'match_status' => $status === Order::STATUS_CONFIRMED
                    ? PaymentTransaction::MATCH_PAID
                    : PaymentTransaction::MATCH_MISMATCH,
            ]);
        });

        return redirect()->route('menus.reconcile', [
            'menu' => $menu,
            'bill_id' => $order->group_bill_id,
        ])->with('success', 'Đã ghép giao dịch SePay #' . $transaction->sepay_id . ' vào đơn ' . $order->order_code . '.');
    }

    /**
     * Save or close/export a specific GroupBill on this menu (no file/image upload allowed).
     */
    public function upsertGroupBill(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        if (! empty($request->allFiles())) {
            return back()->withErrors(['bill' => 'Hệ thống không cho phép tải lên tệp hoặc hình ảnh.']);
        }

        $validated = $request->validate([
            'bill_id' => ['required', 'integer', 'exists:group_bills,id'],
            'title' => ['required', 'string', 'max:200'],
            'bill_date' => ['required', 'date'],
            'actual_bill_amount' => ['required', 'integer', 'min:0'],
            'extra_fee' => ['nullable', 'integer', 'min:0'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'bill_reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'in:save,export_close'],
        ], [
            'actual_bill_amount.required' => 'Vui lòng nhập tổng hóa đơn thực tế từ quán.',
        ]);

        $bill = GroupBill::query()
            ->where('menu_id', $menu->id)
            ->findOrFail($validated['bill_id']);

        $billData = [
            'title' => trim($validated['title']),
            'bill_date' => $validated['bill_date'],
            'actual_bill_amount' => (int) $validated['actual_bill_amount'],
            'extra_fee' => (int) ($validated['extra_fee'] ?? 0),
            'discount_amount' => (int) ($validated['discount_amount'] ?? 0),
            'bill_reference' => ($validated['bill_reference'] ?? null) ?: null,
            'note' => $validated['note'] ?? null,
        ];

        $isExportClose = ($validated['action'] ?? 'save') === 'export_close';
        if ($isExportClose) {
            $billData['status'] = GroupBill::STATUS_CLOSED;
            $billData['closed_at'] = now();
        }

        DB::transaction(function () use ($bill, $billData, $isExportClose, $menu) {
            $bill->update($billData);
            $this->reconciliationService->syncGroupBill($bill);

            if ($isExportClose) {
                $menu->update([
                    'is_open' => false,
                    'closed_at' => now(),
                ]);
            }
        });

        $message = $isExportClose
            ? 'Đã đóng menu và xuất bill "' . $bill->title . '"! Bạn có thể Clone menu hoặc Mở bill mới để dùng lại menu.'
            : 'Đã lưu thông tin đối soát cho bill "' . $bill->title . '".';

        return redirect()->route('menus.reconcile', [
            'menu' => $menu,
            'bill_id' => $bill->id,
        ])->with('success', $message);
    }
}
