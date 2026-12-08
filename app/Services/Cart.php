<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Arr;

class Cart
{
    private const KEY = 'cart';

    private const DISCOUNT_KEY = 'cart_discount';

    public function all(): array
    {
        return session(self::KEY, []); // [product_id => quantity]
    }

    public function add(Product $product, int $qty = 1): string
    {
        if ($product->stock <= 0) {
            return 'soldout';
        }

        $cart = $this->all();
        $current = $cart[$product->id] ?? 0;

        if ($current >= $product->stock) {
            return 'maxed';
        }

        $cart[$product->id] = min($current + $qty, $product->stock);
        session([self::KEY => $cart]);

        return 'added';
    }

    public function update(Product $product, int $qty): void
    {
        $cart = $this->all();

        if ($qty <= 0) {
            unset($cart[$product->id]);
        } elseif ($product->stock > 0) {
            $cart[$product->id] = min($qty, $product->stock);
        }

        session([self::KEY => $cart]);

        if (empty($cart)) {
            $this->removeDiscount();
        }
    }

    public function remove(Product $product): void
    {
        $cart = $this->all();
        unset($cart[$product->id]);
        session([self::KEY => $cart]);

        if (empty($cart)) {
            $this->removeDiscount();
        }
    }

    public function applyDiscount(Discount $discount): void
    {
        session([self::DISCOUNT_KEY => $discount->code]);
    }

    public function removeDiscount(): void
    {
        session()->forget(self::DISCOUNT_KEY);
    }

    public function discountCode(): ?string
    {
        $code = session(self::DISCOUNT_KEY);

        return is_string($code) ? $code : null;
    }

    public function discount(): ?Discount
    {
        $code = $this->discountCode();

        return $code === null ? null : Discount::findByCode($code);
    }

    public function discountAmount(?float $subtotal = null, ?User $user = null): float
    {
        return $this->discount()?->amountFor($subtotal ?? $this->total(), $user) ?? 0;
    }

    /**
     * Cart lines for server-side use. Includes weight_class (needed for delivery
     * charges), so use publicItems() for anything sent to a page.
     */
    public function items(): array
    {
        $cart = $this->all();
        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $lines = [];
        $changed = false;

        foreach ($cart as $id => $qty) {
            $product = $products->get($id);

            if (! $product) {
                unset($cart[$id]);
                $changed = true;

                continue;
            }

            $available = $product->stock > 0;
            $adjusted = false;

            if ($available && $qty > $product->stock) {
                $qty = $product->stock;
                $cart[$id] = $qty;
                $adjusted = true;
                $changed = true;
            }

            $lines[] = [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image,
                'price' => (float) $product->price,
                'quantity' => $qty,
                'stock' => $product->stock,
                'available' => $available,
                'adjusted' => $adjusted,
                'subtotal' => $available ? round($product->price * $qty, 2) : 0,
                'weight_class' => $product->weight_class,
            ];
        }

        if ($changed) {
            session([self::KEY => $cart]);

            if (empty($cart)) {
                $this->removeDiscount();
            }
        }

        return $lines;
    }

    /** Same lines without internal fields, safe to send to a page. */
    public function publicItems(): array
    {
        return array_map(fn ($line) => Arr::except($line, ['weight_class']), $this->items());
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->items(), 'subtotal')), 2);
    }

    public function count(): int
    {
        $cart = $this->all();

        if (! $cart) {
            return 0;
        }

        $stocks = Product::whereIn('id', array_keys($cart))->pluck('stock', 'id');
        $count = 0;

        foreach ($cart as $id => $qty) {
            $stock = (int) ($stocks[$id] ?? 0);

            if ($stock > 0) {
                $count += min($qty, $stock);
            }
        }

        return $count;
    }

    public function clear(): void
    {
        session()->forget([self::KEY, self::DISCOUNT_KEY]);
    }
}
