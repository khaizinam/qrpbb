<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'menu_id',
    'group_bill_id',
    'order_code',
    'guest_token',
    'customer_name',
    'note',
    'total_amount',
    'payment_status',
    'payment_method',
    'paid_amount',
    'transfer_reference',
    'receipt_image_path',
    'reconcile_note',
    'expires_at',
    'confirmed_at',
])]
class Order extends Model
{
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_MISMATCH = 'mismatch';
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_CANCELLED = 'cancelled';

    public const OFFICIAL_STATUSES = [
        self::STATUS_PENDING_CONFIRMATION,
        self::STATUS_CONFIRMED,
        self::STATUS_MISMATCH,
        self::STATUS_UNPAID,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the menu for this order.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Get the bill round this order belongs to.
     */
    public function groupBill(): BelongsTo
    {
        return $this->belongsTo(GroupBill::class);
    }

    /**
     * Get the line items in this order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get matched SePay transactions for this order.
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'matched_order_id');
    }

    /**
     * Human-readable Vietnamese badge label for payment_status.
     */
    public function statusLabel(): string
    {
        return match ($this->payment_status) {
            self::STATUS_AWAITING_PAYMENT => 'Chờ thanh toán (tạm)',
            self::STATUS_PENDING_CONFIRMATION => 'Chờ duyệt CK',
            self::STATUS_CONFIRMED => 'Đã thanh toán',
            self::STATUS_MISMATCH => 'Lệch số tiền',
            self::STATUS_UNPAID => 'Chưa thanh toán',
            self::STATUS_CANCELLED => 'Đã hủy',
            default => $this->payment_status,
        };
    }

    /**
     * Generate a deterministic HMAC token for sharing this order's checkout link safely across devices.
     */
    public function checkoutShareToken(): string
    {
        return substr(hash_hmac(
            'sha256',
            'checkout:' . $this->menu_id . ':' . $this->id . ':' . $this->order_code,
            (string) config('app.key')
        ), 0, 24);
    }

    /**
     * Verify a provided checkout share token against this order.
     */
    public function hasValidCheckoutShareToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return hash_equals($this->checkoutShareToken(), $token);
    }

    /**
     * Build the shareable checkout URL for this order on the given menu.
     */
    public function checkoutShareUrl(Menu $menu): string
    {
        return route('public.menu.orders.pay', [
            'shareToken' => $menu->share_token,
            'orderCode' => $this->order_code,
            'share' => $this->checkoutShareToken(),
        ]);
    }
}
