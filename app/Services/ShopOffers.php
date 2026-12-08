<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ShopOffers
{
    /**
     * @return Collection<int, Discount>
     */
    public function activeCampaigns(?User $user): Collection
    {
        $audiences = ['everyone'];

        if ($user && ! Order::where('user_id', $user->id)->exists()) {
            $audiences[] = 'new_customers';
        }

        return Discount::query()
            ->where('is_active', true)
            ->whereNull('user_id')
            ->whereNotNull('campaign_name')
            ->whereNotNull('expires_at')
            ->whereIn('audience', $audiences)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('expires_at')
            ->get([
                'id',
                'code',
                'campaign_name',
                'description',
                'type',
                'value',
                'minimum_subtotal',
                'expires_at',
            ]);
    }
}
