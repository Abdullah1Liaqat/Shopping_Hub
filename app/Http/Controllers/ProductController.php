<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use App\Models\Category;
use Illuminate\Http\Request;
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category')
            ? Category::where('slug', $request->query('category'))->firstOrFail()
            : null;

        $products = Product::query()
            ->when($category, function ($query) use ($category) {
                $ids = $category->children()->pluck('id')->push($category->id);
                $query->whereIn('category_id', $ids);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
            'activeCategory' => $category?->slug,
        ]);
    }

    public function show(Product $product)
    {
        return Inertia::render('Products/Show', [
            'product' => $product->load('images'),
        ]);
    }
}