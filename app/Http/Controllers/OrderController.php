<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function show(Order $order)
    {
        return Inertia::render('Orders/Show', [
            'order' => $order->load('items'),
        ]);
    }
}