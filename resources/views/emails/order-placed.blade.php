@php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp
<x-mail::message>
# Thank you, {{ $order->name }}!

Your order has been placed. Your tracking code is:

**{{ $order->tracking_code }}**

<x-mail::button :url="route('orders.show', $order)">
Track your order
</x-mail::button>

@foreach ($order->items as $item)
- {{ $item->name }} × {{ $item->quantity }} — Rs. {{ $fmt($item->price * $item->quantity) }}
@endforeach

@if ((float) $order->discount_amount > 0)
Discount ({{ $order->discount_code }}): -Rs. {{ $fmt($order->discount_amount) }}
@endif

Delivery: {{ $order->delivery_fee > 0 ? 'Rs. ' . $fmt($order->delivery_fee) : 'Free' }}

**Total: Rs. {{ $fmt($order->total) }}** (cash on delivery)

Keep this email so you can track your order anytime.
</x-mail::message>
