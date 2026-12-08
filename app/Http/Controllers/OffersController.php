<?php

namespace App\Http\Controllers;

use App\Services\Cart;
use App\Services\ShopOffers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OffersController extends Controller
{
    public function index(Request $request, Cart $cart, ShopOffers $shopOffers): Response
    {
        $items = $cart->publicItems();
        $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);
        $discount = $cart->discount();
        $discountIsUsable = $discount?->isUsable($request->user(), $subtotal) ?? false;
        $discountAmount = $discountIsUsable ? $discount->amountFor($subtotal, $request->user()) : 0;
        $offers = $shopOffers->activeCampaigns($request->user());

        $bestOffer = $subtotal > 0
            ? $offers
                ->filter(fn ($offer) => $subtotal >= (float) $offer->minimum_subtotal)
                ->sortByDesc(fn ($offer) => $offer->amountFor($subtotal, $request->user()))
                ->first()
            : null;

        return Inertia::render('Offers/Index', [
            'offers' => $offers->map(fn ($offer) => [
                'id' => $offer->id,
                'code' => $offer->code,
                'campaign_name' => $offer->campaign_name,
                'description' => $offer->description,
                'type' => $offer->type,
                'value' => (float) $offer->value,
                'minimum_subtotal' => (float) $offer->minimum_subtotal,
                'expires_at' => $offer->expires_at,
                'locked' => $subtotal < (float) $offer->minimum_subtotal,
                'remaining' => max(0, round((float) $offer->minimum_subtotal - $subtotal, 2)),
            ]),
            'bestOfferId' => $bestOffer?->id,
            'cart' => [
                'itemCount' => $cart->count(),
                'subtotal' => $subtotal,
                'discountAmount' => $discountAmount,
                'total' => round($subtotal - $discountAmount, 2),
                'discount' => $discountIsUsable ? [
                    'code' => $discount->code,
                    'type' => $discount->type,
                    'value' => (float) $discount->value,
                ] : null,
                'discountCode' => $cart->discountCode(),
                'discountError' => $cart->discountCode() && ! $discountIsUsable
                    ? 'This discount code is no longer available or your cart no longer meets its minimum. Remove it to continue.'
                    : null,
            ],
        ]);
    }
}
