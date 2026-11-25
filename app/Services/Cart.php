<?php

namespace App\Services;

use App\Models\Product;

class Cart
{
    private const KEY = 'cart';

    public function all(): array
    {
        return session(self::KEY, []); // [product_id => quantity]
    }

    public function add(Product $product, int $qty = 1): void
    {
        if ($product->stock <= 0) {
            return;
        }

        $cart = $this->all();
        $cart[$product->id] = min(($cart[$product->id] ?? 0) + $qty, $product->stock);
        session([self::KEY => $cart]);
    }

    public function count(): int
    {
        return array_sum($this->all());
    }
}