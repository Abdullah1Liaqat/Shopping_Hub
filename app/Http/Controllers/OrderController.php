<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Mail\OrderStatusChanged;
use Illuminate\Support\Facades\Mail;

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

    public function cancel(Order $order)
    {
        if (!$order->cancel()) {
            return back()->with('error', 'This order can no longer be cancelled.');
        }

        $order->refresh();

        try {
            Mail::to($order->email)->send(new OrderStatusChanged($order));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Order cancelled');
    }
}