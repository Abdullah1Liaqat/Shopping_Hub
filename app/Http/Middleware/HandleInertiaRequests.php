<?php

namespace App\Http\Middleware;

use App\Models\Order;
use App\Models\WishlistItem;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            'cartCount' => fn () => app(Cart::class)->count(),
            'shopFlash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'signupCoupon' => function () use ($request, $user): ?array {
                $coupon = $request->session()->get('signupCoupon');

                if (! $user || ! is_array($coupon) || ($coupon['userId'] ?? null) !== $user->id) {
                    return null;
                }

                return Arr::except($coupon, ['userId']);
            },
            'isAdmin' => fn () => (bool) $request->user()?->is_admin,
            'pendingOrders' => fn () => $request->user()?->is_admin
                ? Order::where('status', 'pending')->count()
                : 0,
            'cartQuantities' => fn () => (object) app(Cart::class)->all(),
            'wishlistIds' => fn () => $request->user()
                ? WishlistItem::where('user_id', $request->user()->id)->pluck('product_id')
                : [],
        ];
    }
}
