<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartDiscountController extends Controller
{
    public function store(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        if (empty($cart->all())) {
            throw ValidationException::withMessages([
                'code' => 'Add an item to your cart before applying a discount code.',
            ]);
        }

        $discount = Discount::findByCode($data['code']);

        if (! $discount?->isUsable($request->user(), $cart->total())) {
            throw ValidationException::withMessages([
                'code' => 'This discount code is invalid or you do not meet its requirements.',
            ]);
        }

        $cart->applyDiscount($discount);

        return back()->with('success', 'Discount code applied.');
    }

    public function destroy(Cart $cart): RedirectResponse
    {
        $cart->removeDiscount();

        return back()->with('success', 'Discount code removed.');
    }
}
