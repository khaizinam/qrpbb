<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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
     * Ensure each user gets a unique, immutable SePay webhook token.
     */
    protected static function booted(): void
    {
        static::creating(function (UserSetting $setting) {
            if (empty($setting->sepay_webhook_token)) {
                $setting->sepay_webhook_token = static::generateUniqueWebhookToken();
            }
        });

        static::updating(function (UserSetting $setting) {
            $originalToken = $setting->getOriginal('sepay_webhook_token');
            if (! empty($originalToken) && $setting->isDirty('sepay_webhook_token')) {
                $setting->sepay_webhook_token = $originalToken;
            }
        });
    }

    /**
     * Generate a guaranteed-unique webhook token for a user.
     */
    public static function generateUniqueWebhookToken(): string
    {
        do {
            $token = Str::random(40);
        } while (static::where('sepay_webhook_token', $token)->exists());

        return $token;
    }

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
