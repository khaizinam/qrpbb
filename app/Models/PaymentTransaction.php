<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'matched_order_id',
    'sepay_id',
    'gateway',
    'account_number',
    'sub_account',
    'code',
    'content',
    'transfer_type',
    'transfer_amount',
    'accumulated',
    'reference_code',
    'transaction_date',
    'match_status',
    'raw_payload',
])]
class PaymentTransaction extends Model
{
    public const MATCH_PAID = 'matched_paid';
    public const MATCH_MISMATCH = 'matched_mismatch';
    public const MATCH_UNMATCHED = 'unmatched';
    public const MATCH_IGNORED_OUTGOING = 'ignored_outgoing';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sepay_id' => 'integer',
            'transfer_amount' => 'integer',
            'accumulated' => 'integer',
            'transaction_date' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    /**
     * Get the user receiving this webhook transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the matched order if any.
     */
    public function matchedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'matched_order_id');
    }
}
