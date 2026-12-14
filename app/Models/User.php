<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'is_frozen'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 0;

    public const ROLE_USER = 1;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => 'integer',
            'is_frozen' => 'boolean',
        ];
    }

    /**
     * Determine whether this user account is frozen.
     */
    public function isFrozen(): bool
    {
        return (bool) $this->is_frozen;
    }

    /**
     * Determine whether this user is a Superadmin (role = 0).
     */
    public function isSuperAdmin(): bool
    {
        return (int) $this->role === self::ROLE_SUPERADMIN;
    }

    /**
     * Human-readable role label.
     */
    public function roleLabel(): string
    {
        return $this->isSuperAdmin() ? 'Superadmin' : 'User';
    }

    /**
     * Get the user's configuration and SePay settings.
     */
    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * Get all menus created by this user.
     */
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    /**
     * Get all SePay transactions received by this user.
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
