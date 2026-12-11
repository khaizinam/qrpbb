<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'access_password_hash',
    'require_access_password',
    'default_bank_code',
    'default_bank_account_number',
    'default_bank_account_name',
    'sepay_enabled',
    'sepay_webhook_token',
    'sepay_api_key',
    'sepay_account_number',
    'sepay_sub_account',
    'sepay_payment_prefix',
    'sepay_auto_confirm',
])]
#[Hidden(['access_password_hash', 'sepay_api_key'])]
class UserSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'require_access_password' => 'boolean',
            'sepay_enabled' => 'boolean',
            'sepay_auto_confirm' => 'boolean',
            'sepay_api_key' => 'encrypted',
        ];
    }

    /**
     * Get the user that owns this setting record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine whether all 5 required SePay fields are configured.
     */
    public function isSepayConfigured(): bool
    {
        return ! empty($this->sepay_api_key)
            && ! empty($this->default_bank_code)
            && ! empty($this->default_bank_account_number)
            && ! empty($this->default_bank_account_name)
            && ! empty($this->sepay_payment_prefix);
    }
}
