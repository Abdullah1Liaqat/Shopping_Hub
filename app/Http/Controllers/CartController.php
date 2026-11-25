<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;

class CartController extends Controller
{
    public function store(Product $product, Cart $cart)
    {
        $cart->add($product);

        return back();
    }
}