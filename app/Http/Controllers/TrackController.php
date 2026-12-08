<?php

namespace App\Http\Controllers;

use App\Mail\TrackingCodes;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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

        if (! $order) {
            return back()->withErrors(['tracking_code' => 'No order found with that code.']);
        }

        return redirect()->route('orders.show', $order);
    }

    public function resend(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'phone' => 'required|string|max:30',
        ]);

        $phone = preg_replace('/[\s\-]/', '', $data['phone']);

        $orders = Order::where('email', $data['email'])
            ->whereRaw("REPLACE(REPLACE(phone, ' ', ''), '-', '') = ?", [$phone])
            ->latest()
            ->take(5)
            ->get();

        if ($orders->isNotEmpty()) {
            try {
                Mail::to($data['email'])->queue(new TrackingCodes($orders));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back();
    }
}
