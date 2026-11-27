<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Categories/Index', [
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $parent = $data['parent_id'] ? Category::find($data['parent_id']) : null;

        if ($parent?->parent_id) {
            return back()->with('error', 'Categories can only go two levels deep.');
        }

        $base = Str::slug(($parent ? $parent->name . ' ' : '') . $data['name']);
        $slug = $base;
        $i = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        Category::create($data + ['slug' => $slug]);

        return back()->with('success', 'Category added');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $category->update($data);

        return back()->with('success', 'Category renamed');
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Delete its sub-categories first.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted');
    }
}