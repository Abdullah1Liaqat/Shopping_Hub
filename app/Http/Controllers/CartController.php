<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    public function index(Request $request, Cart $cart)
    {
        $items = $cart->publicItems();
        $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);
        $discount = $cart->discount();
        $discountIsUsable = $discount?->isUsable($request->user(), $subtotal) ?? false;
        $discountAmount = $discountIsUsable ? $discount->amountFor($subtotal, $request->user()) : 0;

        return Inertia::render('Cart/Index', [
            'items' => $items,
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
        ]);
    }

    public function store(Product $product, Cart $cart)
    {
        return match ($cart->add($product)) {
            'added' => back()->with('success', 'Added to cart'),
            'maxed' => back()->with('error', $product->stock === 1
                ? 'Only 1 is available and it is already in your cart'
                : "All {$product->stock} available units are already in your cart"),
            default => back()->with('error', 'This product is sold out'),
        };
    }

    public function update(Request $request, Product $product, Cart $cart)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0']);

        $cart->update($product, $data['quantity']);

        return back();
    }

    public function destroy(Product $product, Cart $cart)
    {
        $cart->remove($product);

        return back()->with('success', 'Item removed from cart');
    }
}
