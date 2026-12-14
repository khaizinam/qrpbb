<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'title',
    'menu_date',
    'description',
    'share_token',
    'bank_code',
    'bank_account_number',
    'bank_account_name',
    'is_open',
    'is_starred',
    'opens_at',
    'closes_at',
    'closed_at',
])]
class Menu extends Model
{
    public const STATE_OPEN = 'open';
    public const STATE_SCHEDULED = 'scheduled';
    public const STATE_EXPIRED = 'expired';
    public const STATE_CLOSED = 'closed';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menu_date' => 'date',
            'is_open' => 'boolean',
            'is_starred' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Get the owner of this menu.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all food/drink items in this menu ordered by sort order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get all orders placed against this menu.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get all billing/reconciliation rounds for this menu (1 menu -> N bills).
     */
    public function groupBills(): HasMany
    {
        return $this->hasMany(GroupBill::class)->orderByDesc('bill_date')->orderByDesc('id');
    }

    /**
     * Get the current open bill (if any) or the latest bill for this menu.
     */
    public function latestGroupBill(): HasOne
    {
        return $this->hasOne(GroupBill::class)->latestOfMany();
    }

    /**
     * Resolve the active open bill for taking new orders, or null if none is open.
     */
    public function activeBill(): ?GroupBill
    {
        return $this->groupBills()
            ->where('status', 'open')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Evaluate the real-time availability state considering manual toggle and opens_at/closes_at schedule.
     */
    public function availabilityState(?CarbonInterface $at = null): string
    {
        if (! $this->is_open) {
            return self::STATE_CLOSED;
        }

        $now = $at ?? now();

        if ($this->opens_at && $now->lt($this->opens_at)) {
            return self::STATE_SCHEDULED;
        }

        if ($this->closes_at && $now->gte($this->closes_at)) {
            return self::STATE_EXPIRED;
        }

        return self::STATE_OPEN;
    }

    /**
     * Determine whether guests can currently place or edit orders on this menu.
     */
    public function isCurrentlyOpen(?CarbonInterface $at = null): bool
    {
        return $this->availabilityState($at) === self::STATE_OPEN;
    }

    /**
     * Human-readable Vietnamese status label for UI badges.
     */
    public function availabilityLabel(?CarbonInterface $at = null): string
    {
        return match ($this->availabilityState($at)) {
            self::STATE_OPEN => 'Đang mở',
            self::STATE_SCHEDULED => 'Chờ tự mở (' . $this->opens_at->format('d/m H:i') . ')',
            self::STATE_EXPIRED => 'Đã tự khóa (' . $this->closes_at->format('d/m H:i') . ')',
            default => 'Đã đóng',
        };
    }

    /**
     * Explanation shown to guests when the menu is not currently accepting orders.
     */
    public function unavailableMessage(?CarbonInterface $at = null): string
    {
        return match ($this->availabilityState($at)) {
            self::STATE_SCHEDULED => 'Menu chưa đến giờ mở đặt món (tự động mở lúc ' . $this->opens_at->format('d/m/Y H:i') . ').',
            self::STATE_EXPIRED => 'Menu đã hết giờ nhận đơn (tự động khóa lúc ' . $this->closes_at->format('d/m/Y H:i') . ').',
            default => 'Menu này đã đóng nhận đơn. Bạn không thể đặt thêm hoặc sửa đơn.',
        };
    }
}
