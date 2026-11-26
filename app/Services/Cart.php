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

    public function update(Product $product, int $qty): void
    {
        $cart = $this->all();

        if ($qty <= 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = min($qty, $product->stock);
        }

        session([self::KEY => $cart]);
    }

    public function remove(Product $product): void
    {
        $cart = $this->all();
        unset($cart[$product->id]);
        session([self::KEY => $cart]);
    }

    public function items(): array
    {
        $products = Product::whereIn('id', array_keys($this->all()))->get()->keyBy('id');
        $lines = [];

        foreach ($this->all() as $id => $qty) {
            $product = $products->get($id);

            if (!$product) {
                continue;
            }

            $lines[] = [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image,
                'price' => (float) $product->price,
                'quantity' => $qty,
                'stock' => $product->stock,
                'subtotal' => round($product->price * $qty, 2),
            ];
        }

        return $lines;
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->items(), 'subtotal')), 2);
    }

    public function count(): int
    {
        return array_sum($this->all());
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }
}