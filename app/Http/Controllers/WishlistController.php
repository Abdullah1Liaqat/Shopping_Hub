<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $ids = WishlistItem::where('user_id', $request->user()->id)->pluck('product_id');

        return Inertia::render('Wishlist/Index', [
            'products' => Product::whereIn('id', $ids)->latest()->get(['id', 'name', 'slug', 'price', 'image', 'stock']),
        ]);
    }

    public function set(Request $request, Product $product)
    {
        $data = $request->validate(['saved' => 'required|boolean']);

        if ($data['saved']) {
            WishlistItem::firstOrCreate([
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
            ]);

            return back()->with('success', 'Saved to wishlist');
        }

        WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('success', 'Removed from wishlist');
    }
}
