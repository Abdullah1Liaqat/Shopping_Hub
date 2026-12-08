<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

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
        $order->load('items:id,order_id,name,price,quantity', 'courier:id,name');

        // Only what the customer page needs. No cost data, reasons, notes or courier phone.
        return Inertia::render('Orders/Show', [
            'order' => $order->only([
                'id', 'tracking_code', 'name', 'email', 'phone', 'address',
                'total', 'status', 'courier_tracking', 'delivery_fee',
                'discount_code', 'discount_amount',
            ]) + [
                'courier_name' => $order->courier?->name,
                'items' => $order->items,
            ],
        ]);
    }

    public function cancel(Order $order)
    {
        if (! $order->cancel('customer_cancelled')) {
            return back()->with('error', 'This order can no longer be cancelled.');
        }

        $order->refresh();

        try {
            Mail::to($order->email)->queue(new OrderStatusChanged($order));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Order cancelled');
    }
}
