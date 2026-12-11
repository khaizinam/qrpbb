<?php

namespace App\Services;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReconciliationService
{
    /**
     * Find an open GroupBill for the menu or create one if none exists.
     */
    public function ensureActiveBill(Menu $menu): GroupBill
    {
        $openBill = $menu->groupBills()
            ->where('status', GroupBill::STATUS_OPEN)
            ->orderByDesc('id')
            ->first();

        if ($openBill) {
            return $openBill;
        }

        $billCount = $menu->groupBills()->count() + 1;
        $billDate = $menu->menu_date ?? Carbon::today();

        return GroupBill::create([
            'menu_id' => $menu->id,
            'title' => $billCount === 1
                ? $menu->title
                : $menu->title . ' (Đợt ' . $billCount . ')',
            'bill_date' => $billDate->toDateString(),
            'status' => GroupBill::STATUS_OPEN,
        ]);
    }

    /**
     * Recalculate totals and discrepancy on a specific GroupBill from its official orders.
     */
    public function syncGroupBill(GroupBill $bill): GroupBill
    {
        $officialOrders = Order::query()
            ->where('group_bill_id', $bill->id)
            ->whereIn('payment_status', Order::OFFICIAL_STATUSES)
            ->get(['total_amount', 'paid_amount', 'payment_status']);

        $totalOrdered = 0;
        $totalConfirmed = 0;

        foreach ($officialOrders as $order) {
            $totalOrdered += (int) $order->total_amount;

            if ($order->payment_status === Order::STATUS_CONFIRMED) {
                $totalConfirmed += (int) ($order->paid_amount ?? $order->total_amount);
            } elseif ($order->payment_status === Order::STATUS_MISMATCH) {
                $totalConfirmed += (int) ($order->paid_amount ?? 0);
            }
        }

        $finalBill = max(
            0,
            (int) $bill->actual_bill_amount + (int) $bill->extra_fee - (int) $bill->discount_amount
        );

        $bill->update([
            'final_bill_amount' => $finalBill,
            'total_ordered_amount' => $totalOrdered,
            'total_confirmed_amount' => $totalConfirmed,
            'discrepancy_amount' => $totalConfirmed - $finalBill,
            'last_reconciled_at' => now(),
        ]);

        return $bill->fresh();
    }

    /**
     * Update an order's payment_status, synchronize its order_items, and refresh its GroupBill.
     */
    public function applyOrderPaymentStatus(
        Order $order,
        string $status,
        ?int $paidAmount = null,
        ?string $paymentMethod = null,
        ?string $transferReference = null,
        ?string $reconcileNote = null,
    ): Order {
        return DB::transaction(function () use (
            $order,
            $status,
            $paidAmount,
            $paymentMethod,
            $transferReference,
            $reconcileNote,
        ) {
            $now = now();

            $updateData = [
                'payment_status' => $status,
            ];

            if ($paidAmount !== null) {
                $updateData['paid_amount'] = $paidAmount;
            } elseif ($status === Order::STATUS_CONFIRMED && $order->paid_amount === null) {
                $updateData['paid_amount'] = $order->total_amount;
            }

            if ($paymentMethod !== null) {
                $updateData['payment_method'] = $paymentMethod;
            }

            if ($transferReference !== null) {
                $updateData['transfer_reference'] = $transferReference;
            }

            if ($reconcileNote !== null) {
                $updateData['reconcile_note'] = $reconcileNote;
            }

            if ($status === Order::STATUS_CONFIRMED) {
                $updateData['confirmed_at'] = $order->confirmed_at ?? $now;
            }

            $order->update($updateData);

            $itemStatus = match ($status) {
                Order::STATUS_CONFIRMED => OrderItem::STATUS_PAID,
                Order::STATUS_PENDING_CONFIRMATION => OrderItem::STATUS_PENDING_CONFIRMATION,
                Order::STATUS_MISMATCH => OrderItem::STATUS_MISMATCH,
                Order::STATUS_UNPAID => OrderItem::STATUS_UNPAID,
                Order::STATUS_CANCELLED => OrderItem::STATUS_CANCELLED,
                default => OrderItem::STATUS_AWAITING_PAYMENT,
            };

            $order->items()->update([
                'payment_status' => $itemStatus,
                'paid_at' => $itemStatus === OrderItem::STATUS_PAID ? $now : null,
            ]);

            if ($order->groupBill) {
                $this->syncGroupBill($order->groupBill);
            }

            return $order->fresh(['items', 'groupBill']);
        });
    }

    /**
     * Reuse an existing menu by closing any open bill and creating a fresh open GroupBill.
     *
     * @param  array{title: string, bill_date: string, note?: ?string}  $data
     */
    public function reopenMenuWithNewBill(Menu $menu, array $data): GroupBill
    {
        return DB::transaction(function () use ($menu, $data) {
            $menu->groupBills()
                ->where('status', GroupBill::STATUS_OPEN)
                ->update([
                    'status' => GroupBill::STATUS_CLOSED,
                    'closed_at' => now(),
                ]);

            $menu->update([
                'menu_date' => $data['bill_date'],
                'is_open' => true,
                'opens_at' => $data['opens_at'] ?? null,
                'closes_at' => $data['closes_at'] ?? null,
                'closed_at' => null,
            ]);

            return GroupBill::create([
                'menu_id' => $menu->id,
                'title' => $data['title'],
                'bill_date' => $data['bill_date'],
                'status' => GroupBill::STATUS_OPEN,
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    /**
     * Clone a menu and all of its items into a new menu with custom title and date.
     *
     * @param  array{title: string, menu_date: string, description?: ?string}  $data
     */
    public function cloneMenu(Menu $sourceMenu, array $data): Menu
    {
        return DB::transaction(function () use ($sourceMenu, $data) {
            $newMenu = Menu::create([
                'user_id' => $sourceMenu->user_id,
                'title' => $data['title'],
                'menu_date' => $data['menu_date'],
                'description' => array_key_exists('description', $data)
                    ? $data['description']
                    : $sourceMenu->description,
                'share_token' => $this->generateUniqueShareToken(),
                'bank_code' => $sourceMenu->bank_code,
                'bank_account_number' => $sourceMenu->bank_account_number,
                'bank_account_name' => $sourceMenu->bank_account_name,
                'is_open' => true,
                'opens_at' => $data['opens_at'] ?? null,
                'closes_at' => $data['closes_at'] ?? null,
                'closed_at' => null,
            ]);

            $sourceMenu->loadMissing('items');
            foreach ($sourceMenu->items as $index => $item) {
                $newMenu->items()->create([
                    'name' => $item->name,
                    'price' => $item->price,
                    'is_available' => $item->is_available,
                    'sort_order' => $item->sort_order ?: ($index + 1),
                ]);
            }

            GroupBill::create([
                'menu_id' => $newMenu->id,
                'title' => $newMenu->title,
                'bill_date' => $newMenu->menu_date->toDateString(),
                'status' => GroupBill::STATUS_OPEN,
            ]);

            return $newMenu->load(['items', 'groupBills']);
        });
    }

    /**
     * Generate a URL-safe unique share token for /m/{shareToken}.
     */
    public function generateUniqueShareToken(): string
    {
        do {
            $token = Str::lower(Str::random(10));
        } while (Menu::where('share_token', $token)->exists());

        return $token;
    }

    /**
     * Generate a compact alphanumeric order code (e.g. QR7K9M2P) without hyphens.
     */
    public function generateUniqueOrderCode(string $prefix = 'QR'): string
    {
        $cleanPrefix = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: 'QR');
        $cleanPrefix = substr($cleanPrefix, 0, 10);

        do {
            $suffix = Str::upper(Str::random(6));
            $code = $cleanPrefix . $suffix;
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
