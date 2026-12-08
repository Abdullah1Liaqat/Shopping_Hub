<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Discount extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'is_active',
        'campaign_name',
        'description',
        'minimum_subtotal',
        'audience',
        'starts_at',
        'expires_at',
        'user_id',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'is_active' => 'boolean',
        'minimum_subtotal' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'user_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Discount $discount): void {
            $discount->code = Str::upper(trim($discount->code));
        });
    }

    public static function findByCode(string $code, bool $lockForUpdate = false): ?self
    {
        $query = static::query()
            ->whereRaw('LOWER(code) = ?', [Str::lower(trim($code))]);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function isUsable(?User $user = null, ?float $subtotal = null): bool
    {
        $value = (float) $this->value;

        if (! $this->is_active
            || ($this->starts_at && $this->starts_at->isFuture())
            || ($this->expires_at && ! $this->expires_at->isFuture())
            || ($this->user_id !== null && $this->user_id !== $user?->id)
            || ($subtotal !== null && $subtotal < (float) $this->minimum_subtotal)
            || ! in_array($this->audience, ['everyone', 'new_customers', 'signup'], true)
            || ! match ($this->type) {
                'percentage' => $value > 0 && $value <= 100,
                'fixed' => $value > 0,
                default => false,
            }) {
            return false;
        }

        if ($this->audience === 'new_customers') {
            if (! $user || Order::where('user_id', $user->id)->exists()) {
                return false;
            }
        }

        if ($this->audience === 'signup'
            && (! $user || $this->user_id !== $user->id || $this->redemptions()->exists())) {
            return false;
        }

        return true;
    }

    public function amountFor(float $subtotal, ?User $user = null): float
    {
        if (! $this->isUsable($user, $subtotal) || $subtotal <= 0) {
            return 0;
        }

        if ($this->type === 'percentage') {
            return round($subtotal * (float) $this->value / 100, 2);
        }

        return round(min((float) $this->value, $subtotal), 2);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(DiscountRedemption::class);
    }
}
