<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Inertia\Inertia;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Orders/Index', [
            'orders' => Order::where('user_id', $request->user()->id)
                ->latest()
                ->get(['id', 'tracking_code', 'total', 'status', 'created_at']),
        ]);
    }
    public function show(Order $order)
    {
        return Inertia::render('Orders/Show', [
            'order' => $order->load('items'),
        ]);
    }
}