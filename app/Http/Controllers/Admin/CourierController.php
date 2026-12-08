<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourierController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Couriers/Index', [
            'couriers' => Courier::withCount([
                'orders as open_orders_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'dispatched']),
            ])->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Couriers/Form', ['courier' => null]);
    }

    public function store(Request $request)
    {
        Courier::create($this->validated($request));

        return redirect()->route('admin.couriers.index')->with('success', 'Courier added');
    }

    public function edit(Courier $courier)
    {
        return Inertia::render('Admin/Couriers/Form', ['courier' => $courier]);
    }

    public function update(Request $request, Courier $courier)
    {
        $courier->update($this->validated($request));

        return redirect()->route('admin.couriers.index')->with('success', 'Courier updated');
    }

    public function destroy(Courier $courier)
    {
        $courier->delete();

        return back()->with('success', 'Courier deleted');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
