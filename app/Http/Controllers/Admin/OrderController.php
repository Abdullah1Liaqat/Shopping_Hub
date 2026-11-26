<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Mail\OrderStatusChanged;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Orders/Index', [
            'orders' => Order::latest()->paginate(20),
        ]);
    }

    public function show(Order $order)
    {
        return Inertia::render('Admin/Orders/Show', [
            'order' => $order->load('items'),
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,dispatched,delivered',
        ]);

        $order->status = $data['status'];
        $changed = $order->isDirty('status');
        $order->save();

        if ($changed && $order->status !== 'pending') {
            try {
                Mail::to($order->email)->send(new OrderStatusChanged($order));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Order marked as ' . $order->status);
    }
}