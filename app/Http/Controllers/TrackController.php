<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TrackController extends Controller
{
    public function create()
    {
        return Inertia::render('Track/Index');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['tracking_code' => 'required|string|max:20']);

        $order = Order::where('tracking_code', strtoupper(trim($data['tracking_code'])))->first();

        if (!$order) {
            return back()->withErrors(['tracking_code' => 'No order found with that code.']);
        }

        return redirect()->route('orders.show', $order);
    }
}