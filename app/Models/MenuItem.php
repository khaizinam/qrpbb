<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'menu_id',
    'name',
    'price',
    'is_available',
    'sort_order',
])]
class MenuItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the parent menu.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Get order items referencing this menu item.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Parse newline-separated "Name | Price" bulk text into validated item rows.
     *
     * @return list<array{name: string, price: int}>
     */
    public static function parseBulkText(?string $rawText, string $errorField = 'bulk_items'): array
    {
        $raw = trim((string) $rawText);
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $parsed = [];

        foreach ($lines as $index => $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            $parts = explode('|', $trimmed, 2);
            if (count($parts) < 2) {
                throw ValidationException::withMessages([
                    $errorField => 'Dòng ' . ($index + 1) . ' chưa đúng định dạng "Tên món | Giá": ' . $trimmed,
                ]);
            }

            $name = trim($parts[0]);
            $priceDigits = preg_replace('/[^\d]/', '', trim($parts[1])) ?? '';

            if ($name === '' || $priceDigits === '') {
                throw ValidationException::withMessages([
                    $errorField => 'Dòng ' . ($index + 1) . ' thiếu tên món hoặc giá VND hợp lệ: ' . $trimmed,
                ]);
            }

            $parsed[] = [
                'name' => mb_substr($name, 0, 200),
                'price' => (int) $priceDigits,
            ];
        }

        return $parsed;
    }
}
