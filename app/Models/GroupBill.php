<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'menu_id',
    'title',
    'bill_date',
    'status',
    'actual_bill_amount',
    'extra_fee',
    'discount_amount',
    'final_bill_amount',
    'total_ordered_amount',
    'total_confirmed_amount',
    'discrepancy_amount',
    'bill_reference',
    'bill_image_path',
    'note',
    'closed_at',
    'last_reconciled_at',
])]
class GroupBill extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'actual_bill_amount' => 'integer',
            'extra_fee' => 'integer',
            'discount_amount' => 'integer',
            'final_bill_amount' => 'integer',
            'total_ordered_amount' => 'integer',
            'total_confirmed_amount' => 'integer',
            'discrepancy_amount' => 'integer',
            'closed_at' => 'datetime',
            'last_reconciled_at' => 'datetime',
        ];
    }

    /**
     * Get the menu this bill belongs to.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Get all orders assigned to this bill round.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check whether this bill has been closed/exported.
     */
    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }
}
