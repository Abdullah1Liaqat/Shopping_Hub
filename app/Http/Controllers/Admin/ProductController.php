<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Delivery;
use App\Services\ProductStockAlerts;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Products/Index', [
            'products' => Product::with('category')->latest()->paginate(20),
        ]);
    }

    public function create(Delivery $delivery)
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'categories' => $this->categories(),
            'weightClasses' => $delivery->classOptions(),
        ]);
    }

    public function store(Request $request, ProductStockAlerts $stockAlerts)
    {
        $data = $this->validated($request);

        $product = Product::create($data + [
            'slug' => $this->uniqueSlug($data['name']),
            'image' => $this->storeFile($request->file('image')),
        ]);

        $this->syncExtras($request, $product);
        $stockAlerts->sync($product);

        return redirect()->route('admin.products.index')->with('success', 'Product added');
    }

    public function edit(Product $product, Delivery $delivery)
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => $product->load('images')->makeVisible([
                'cost_price', 'weight_class', 'low_stock_threshold',
            ]),
            'categories' => $this->categories(),
            'weightClasses' => $delivery->classOptions(),
        ]);
    }

    public function update(Request $request, Product $product, ProductStockAlerts $stockAlerts)
    {
        $data = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $data['image'] = $this->storeFile($request->file('image'));
        }

        $product->update($data);
        $this->syncExtras($request, $product);
        $stockAlerts->sync($product);

        return redirect()->route('admin.products.index')->with('success', 'Product updated');
    }

    public function destroy(Product $product)
    {
        foreach ($product->images as $extra) {
            $this->deleteImage($extra->path);
        }

        $this->deleteImage($product->image);
        $product->delete();

        return back()->with('success', 'Product deleted');
    }

    private function categories()
    {
        return Category::whereNull('parent_id')->with('children')->orderBy('name')->get();
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'sometimes|required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'cost_price' => 'nullable|numeric|min:0',
            'weight_class' => ['required', Rule::in(array_keys(Delivery::WEIGHT_CLASSES))],
            'image' => [$product?->image ? 'nullable' : 'required', 'image', 'max:2048'],
            'extra_1' => 'nullable|image|max:2048',
            'extra_2' => 'nullable|image|max:2048',
        ]);

        return Arr::only($data, [
            'name', 'description', 'price', 'stock', 'low_stock_threshold',
            'category_id', 'cost_price', 'weight_class',
        ]);
    }

    private function syncExtras(Request $request, Product $product): void
    {
        foreach ([1, 2] as $slot) {
            $existing = $product->images()->where('position', $slot)->first();

            if ($request->hasFile("extra_{$slot}")) {
                $path = $this->storeFile($request->file("extra_{$slot}"));

                if ($existing) {
                    $this->deleteImage($existing->path);
                    $existing->update(['path' => $path]);
                } else {
                    $product->images()->create(['path' => $path, 'position' => $slot]);
                }
            } elseif ($existing && $request->boolean("remove_extra_{$slot}")) {
                $this->deleteImage($existing->path);
                $existing->delete();
            }
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function storeFile(UploadedFile $file): string
    {
        return '/storage/'.$file->store('products', 'public');
    }

    private function deleteImage(?string $image): void
    {
        if ($image && str_starts_with($image, '/storage/')) {
            Storage::disk('public')->delete(Str::after($image, '/storage/'));
        }
    }
}
