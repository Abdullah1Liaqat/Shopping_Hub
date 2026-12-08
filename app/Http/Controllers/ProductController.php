<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ShopOffers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request, ShopOffers $shopOffers): Response
    {
        $filters = $request->validate([
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'availability' => ['sometimes', 'array'],
            'availability.*' => ['string', Rule::in(['in_stock', 'low_stock'])],
            'sort' => ['nullable', Rule::in(['featured', 'price_low', 'price_high'])],
        ]);
        $search = trim((string) $request->query('search', ''));
        $category = $request->query('category')
            ? Category::where('slug', $request->query('category'))->firstOrFail()
            : null;

        $priceBounds = Product::query()
            ->selectRaw('MIN(price) AS min_price, MAX(price) AS max_price')
            ->first();
        $minimumPrice = (float) ($priceBounds?->min_price ?? 0);
        $maximumPrice = (float) ($priceBounds?->max_price ?? 0);
        $selectedMinimum = (float) ($filters['min_price'] ?? $minimumPrice);
        $selectedMaximum = (float) ($filters['max_price'] ?? $maximumPrice);
        $availability = array_values(array_unique($filters['availability'] ?? []));

        $productQuery = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($category, function ($query) use ($category) {
                $ids = $category->children()->pluck('id')->push($category->id);
                $query->whereIn('category_id', $ids);
            })
            ->whereBetween('price', [$selectedMinimum, $selectedMaximum])
            ->when($availability !== [], function ($query) use ($availability) {
                $query->where(function ($query) use ($availability) {
                    if (in_array('in_stock', $availability, true)) {
                        $query->orWhere(function ($query) {
                            $query->where('stock', '>', 0)
                                ->where(function ($query) {
                                    $query->where('low_stock_threshold', '<=', 0)
                                        ->orWhereColumn('stock', '>', 'low_stock_threshold');
                                });
                        });
                    }

                    if (in_array('low_stock', $availability, true)) {
                        $query->orWhere(function ($query) {
                            $query->where('stock', '>', 0)
                                ->where('low_stock_threshold', '>', 0)
                                ->whereColumn('stock', '<=', 'low_stock_threshold');
                        });
                    }
                });
            });

        match ($filters['sort'] ?? 'featured') {
            'price_low' => $productQuery->orderBy('price'),
            'price_high' => $productQuery->orderByDesc('price'),
            default => $productQuery->latest(),
        };

        $products = $productQuery
            ->paginate(12)
            ->withQueryString();

        $categories = Category::whereNull('parent_id')
            ->withCount('products')
            ->with(['children' => fn ($query) => $query->withCount('products')->has('products')->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn ($c) => $c->products_count > 0 || $c->children->isNotEmpty())
            ->values();

        $offers = $shopOffers->activeCampaigns($request->user());

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $category?->slug,
            'search' => $search,
            'offers' => $offers,
            'priceBounds' => [
                'min' => $minimumPrice,
                'max' => $maximumPrice,
            ],
            'filters' => [
                'minPrice' => $selectedMinimum,
                'maxPrice' => $selectedMaximum,
                'availability' => $availability,
                'sort' => $filters['sort'] ?? 'featured',
            ],
        ]);
    }

    public function show(Product $product)
    {
        return Inertia::render('Products/Show', [
            'product' => $product->load('images'),
        ]);
    }
}
