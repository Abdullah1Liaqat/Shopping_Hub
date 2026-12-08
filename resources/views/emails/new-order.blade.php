@php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp
<x-mail::message>
# New order {{ $order->tracking_code }}

**{{ $order->name }}**, {{ $order->phone }}, {{ $order->email }}

{{ $order->city }}: {{ $order->address }}

@foreach ($order->items as $item)
- {{ $item->name }} × {{ $item->quantity }} — Rs. {{ $fmt($item->price * $item->quantity) }}
@endforeach

@if ((float) $order->discount_amount > 0)
Discount ({{ $order->discount_code }}): -Rs. {{ $fmt($order->discount_amount) }}
@endif

Delivery charged: Rs. {{ $fmt($order->delivery_fee) }} (zone: {{ $order->delivery_zone ?? 'none' }}, {{ $fmt($order->weight_kg) }} kg, courier estimate Rs. {{ $fmt($order->delivery_estimate) }})

**Total: Rs. {{ $fmt($order->total) }}** (cash on delivery)

<x-mail::button :url="route('admin.orders.show', $order)">
Open in admin
</x-mail::button>
</x-mail::message>
