<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return Inertia::render('Cart/Index', [
            'items' => $cart->items(),
            'total' => $cart->total(),
        ]);
    }

    public function store(Product $product, Cart $cart)
    {
        $cart->add($product);

        return back()->with('success', 'Added  to cart');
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