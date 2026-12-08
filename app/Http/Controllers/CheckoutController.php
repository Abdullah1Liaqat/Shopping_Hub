<?php

namespace App\Http\Controllers;

use App\Mail\NewOrder;
use App\Mail\OrderPlaced;
use App\Models\Discount;
use App\Models\DiscountRedemption;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Services\Delivery;
use App\Services\ProductStockAlerts;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    public function create(Request $request, Cart $cart, Delivery $delivery)
    {
        $items = $cart->items();

        if (empty($items)) {
            return redirect('/shop');
        }

        if (collect($items)->contains(fn ($line) => ! $line['available'])) {
            return redirect('/cart')->with('error', 'Some items in your cart are no longer available. Please review your cart.');
        }

        $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);
        $user = $request->user();
        $discount = $cart->discount();
        $discountIsUsable = $discount?->isUsable($user, $subtotal) ?? false;
        $discountAmount = $discountIsUsable ? $discount->amountFor($subtotal, $user) : 0;
        $cartTotal = round($subtotal - $discountAmount, 2);
        $city = trim((string) $request->query('city', $user?->city ?? ''));
        $signupDiscount = $user?->signupDiscount;
        $signupOffer = $signupDiscount?->isUsable($user)
            ? [
                'code' => $signupDiscount->code,
                'minimumSubtotal' => (float) $signupDiscount->minimum_subtotal,
                'expiresAt' => $signupDiscount->expires_at?->toIso8601String(),
            ]
            : null;

        return Inertia::render('Checkout/Index', [
            'items' => array_map(fn ($line) => Arr::except($line, ['weight_class']), $items),
            'subtotal' => $subtotal,
            'discountAmount' => $discountAmount,
            'discount' => $discountIsUsable ? [
                'code' => $discount->code,
                'amount' => $discountAmount,
            ] : null,
            'discountCode' => $cart->discountCode(),
            'discountError' => $cart->discountCode() && ! $discountIsUsable
                ? 'This discount code is no longer available or your order does not meet its requirements.'
                : null,
            'signupOffer' => $signupOffer,
            'total' => $cartTotal,
            'prefill' => [
                'name' => $user?->name ?? '',
                'email' => $user?->email ?? '',
                'phone' => $user?->phone ?? '',
                'city' => $user?->city ?? '',
                'address' => $user?->address ?? '',
            ],
            // City suggestions for the checkout form
            'cities' => fn () => $delivery->cityNames(),
            // Requested again (partial reload) whenever the customer changes the city.
            // Only the fee is sent; weight, zone and the courier tariff stay private.
            'quote' => fn () => $city === ''
                ? null
                : ['fee' => $delivery->quote($items, $cartTotal, $city)['fee']],
        ]);
    }

    public function store(Request $request, Cart $cart, Delivery $delivery, ProductStockAlerts $stockAlerts)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc,dns|max:255',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:100',
            'address' => 'required|string|max:1000',
        ]);

        if (empty($cart->all())) {
            return redirect('/shop');
        }

        $discountCode = $cart->discountCode();
        $checkout = DB::transaction(function () use ($data, $cart, $request, $delivery, $discountCode) {
            $discount = $discountCode === null ? null : Discount::findByCode($discountCode, true);
            $subtotal = 0;
            $cartLines = [];

            foreach ($cart->all() as $id => $qty) {
                $product = Product::lockForUpdate()->find($id);

                if (! $product || $product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => ($product->name ?? 'An item').' is no longer available in the quantity you chose. Please go back to your cart and review it.',
                    ]);
                }

                $cartLines[] = ['product' => $product, 'quantity' => $qty];
                $subtotal += $product->price * $qty;
            }

            if ($discountCode !== null && ! $discount?->isUsable($request->user(), $subtotal)) {
                throw ValidationException::withMessages([
                    'discount_code' => 'The discount code is invalid, expired, already used, or your order does not meet its requirements.',
                ]);
            }

            $discountAmount = $discount?->amountFor($subtotal, $request->user()) ?? 0;

            $order = Order::create([
                'user_id' => $request->user()?->id,
                'tracking_code' => Str::upper(Str::random(8)),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'city' => $data['city'],
                'address' => $data['address'],
                'total' => 0,
            ]);

            $lines = [];
            $stockProductIds = [];

            foreach ($cartLines as $cartLine) {
                /** @var Product $product */
                $product = $cartLine['product'];
                $quantity = $cartLine['quantity'];
                $product->decrement('stock', $quantity);
                $stockProductIds[] = $product->id;
                $order->items()->create([
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                    'cost_price' => $product->cost_price,
                ]);

                $lines[] = ['quantity' => $quantity, 'weight_class' => $product->weight_class];
            }

            $discountedSubtotal = round($subtotal - $discountAmount, 2);

            // The fee is always calculated here on the server, never taken from the browser
            $quote = $delivery->quote($lines, $discountedSubtotal, $data['city']);

            $order->update([
                'discount_code' => $discount?->code,
                'discount_amount' => $discountAmount,
                'delivery_zone' => $quote['zone'],
                'delivery_fee' => $quote['fee'],
                'delivery_estimate' => $quote['estimate'],
                'weight_kg' => $quote['weight'],
                'total' => round($discountedSubtotal + $quote['fee'], 2),
            ]);

            if ($discount) {
                DiscountRedemption::create([
                    'discount_id' => $discount->id,
                    'order_id' => $order->id,
                    'user_id' => $request->user()?->id,
                ]);
            }

            return ['order' => $order, 'stock_product_ids' => $stockProductIds];
        });
        $order = $checkout['order'];

        if ($request->user()) {
            $request->user()->forceFill([
                'phone' => $data['phone'],
                'city' => $data['city'],
                'address' => $data['address'],
            ])->save();
        }

        Product::whereIn('id', $checkout['stock_product_ids'])
            ->get()
            ->each(fn (Product $product) => $stockAlerts->sync($product));

        $cart->clear();

        try {
            Mail::to($order->email)->queue(new OrderPlaced($order->load('items')));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($adminEmail = config('shop.admin_email')) {
            try {
                Mail::to($adminEmail)->queue(new NewOrder($order->load('items')));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order placed! We emailed your tracking code.');
    }
}
