<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function create(Cart $cart)
    {
        if (empty($cart->all())) {
            return redirect('/shop');
        }

        return Inertia::render('Checkout/Index', [
            'items' => $cart->items(),
            'total' => $cart->total(),
        ]);
    }

    public function store(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:1000',
        ]);

        if (empty($cart->all())) {
            return redirect('/shop');
        }

        $order = DB::transaction(function () use ($data, $cart, $request) {
            $order = Order::create($data + [
                'user_id' => $request->user()?->id,
                'tracking_code' => Str::upper(Str::random(8)),
                'total' => 0,
            ]);

            $total = 0;

            foreach ($cart->all() as $id => $qty) {
                $product = Product::lockForUpdate()->find($id);

                if (!$product || $product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => 'Not enough stock for ' . ($product->name ?? 'an item') . '.',
                    ]);
                }

                $product->decrement('stock', $qty);

                $order->items()->create([
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $qty,
                ]);

                $total += $product->price * $qty;
            }

            $order->update(['total' => round($total, 2)]);

            return $order;
        });

        $cart->clear();

        return redirect()->route('orders.show', $order);
    }
}