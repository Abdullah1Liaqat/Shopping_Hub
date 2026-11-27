<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Models\Category;

class ProductController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Products/Index', [
            'products' => Product::latest()->paginate(20),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Products/Form', ['product' => null, 'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $product = Product::create($data + [
            'slug' => $this->uniqueSlug($data['name']),
            'image' => $this->storeFile($request->file('image')),
        ]);

        $this->syncExtras($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product added');
    }

    public function edit(Product $product)
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => $product->load('images'),
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $data['image'] = $this->storeFile($request->file('image'));
        }

        $product->update($data);
        $this->syncExtras($request, $product);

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

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => [$product?->image ? 'nullable' : 'required', 'image', 'max:2048'],
            'extra_1' => 'nullable|image|max:2048',
            'extra_2' => 'nullable|image|max:2048',
            'category_id' => 'required|exists:categories,id',
        ]);

        return Arr::only($data, ['name', 'description', 'price', 'stock', 'category_id']);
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
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function storeFile(UploadedFile $file): string
    {
        return '/storage/' . $file->store('products', 'public');
    }

    private function deleteImage(?string $image): void
    {
        if ($image && str_starts_with($image, '/storage/')) {
            Storage::disk('public')->delete(Str::after($image, '/storage/'));
        }
    }
}