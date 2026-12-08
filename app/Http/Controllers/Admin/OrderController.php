<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Courier;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    private const STATUSES = ['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled', 'returned'];

    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $orders = Order::query()
            ->when(
                in_array($status, self::STATUSES, true),
                fn ($q) => $q->where('status', $status),
            )
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('tracking_code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => ['status' => $status, 'q' => $search],
            'counts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $phone = preg_replace('/[\s\-]/', '', $order->phone);

        $others = Order::where('id', '!=', $order->id)
            ->whereRaw("REPLACE(REPLACE(phone, ' ', ''), '-', '') = ?", [$phone])
            ->get(['status', 'closed_reason']);

        $returned = $others->where('status', 'returned');

        $order->load('items', 'courier');
        $order->items->each->makeVisible(['cost_price']);

        return Inertia::render('Admin/Orders/Show', [
            'order' => $order,
            'couriers' => Courier::orderBy('name')->get(['id', 'name', 'phone']),
            'history' => [
                'delivered' => $others->where('status', 'delivered')->count(),
                'customer_returns' => $returned
                    ->filter(fn ($o) => ! in_array($o->closed_reason, Order::NOT_CUSTOMER_FAULT, true))
                    ->count(),
                'our_returns' => $returned
                    ->filter(fn ($o) => in_array($o->closed_reason, Order::NOT_CUSTOMER_FAULT, true))
                    ->count(),
                'no_response' => $others
                    ->where('status', 'cancelled')
                    ->where('closed_reason', 'no_confirmation')
                    ->count(),
            ],
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $status = $request->input('status');

        $rules = [
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'note' => 'nullable|string|max:1000',
        ];

        if (in_array($status, ['cancelled', 'returned'], true)) {
            $rules['reason'] = [
                'required',
                Rule::in($status === 'cancelled' ? Order::CANCEL_REASONS : Order::RETURN_REASONS),
            ];
            $rules['note'] = 'required_if:reason,other|nullable|string|max:1000';
        }

        $data = $request->validate($rules);

        if (in_array($order->status, ['cancelled', 'returned'], true)) {
            return back()->with('error', 'This order is closed and cannot be changed.');
        }

        $previous = $order->status;

        if ($data['status'] === 'cancelled') {
            if (! $order->cancel($data['reason'], $data['note'] ?? null)) {
                return back()->with('error', 'Only orders that have not been dispatched can be cancelled. Use Returned for a dispatched parcel.');
            }

            $order->refresh();
        } elseif ($data['status'] === 'returned') {
            if (! $order->markReturned($data['reason'], $data['note'] ?? null)) {
                return back()->with('error', 'Only dispatched orders can be marked as returned.');
            }

            $order->refresh();
        } else {
            $order->update(['status' => $data['status']]);
        }

        if ($order->status !== $previous && ! in_array($order->status, ['pending', 'returned'], true)) {
            try {
                Mail::to($order->email)->queue(new OrderStatusChanged($order));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Order marked as '.$order->status);
    }

    public function courier(Request $request, Order $order)
    {
        $data = $request->validate([
            'courier_id' => 'nullable|exists:couriers,id',
            'courier_tracking' => 'nullable|string|max:100',
        ]);

        // A different courier has not been sent the order yet
        if ((int) ($data['courier_id'] ?? 0) !== (int) $order->courier_id) {
            $data['courier_sent_at'] = null;
        }

        $order->update($data);

        return back()->with('success', 'Courier details saved');
    }

    public function markSent(Order $order)
    {
        if (! $order->courier_id) {
            return back()->with('error', 'Choose and save a courier first.');
        }

        $order->update(['courier_sent_at' => now()]);

        return back()->with('success', 'Marked as sent to the courier');
    }

    // Manual override of what the customer pays for delivery (before dispatch)
    public function delivery(Request $request, Order $order)
    {
        $data = $request->validate(['delivery_fee' => 'required|numeric|min:0']);

        if (! in_array($order->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', 'The delivery fee can only be changed before dispatch.');
        }

        $fee = round((float) $data['delivery_fee'], 2);
        $items = $order->items->sum(fn ($item) => $item->price * $item->quantity);

        $order->update([
            'delivery_fee' => $fee,
            'total' => round($items + $fee, 2),
        ]);

        return back()->with('success', 'Delivery fee updated');
    }
}
