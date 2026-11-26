<x-mail::message>
    # Hi {{ $order->name }},

    @if ($order->status === 'dispatched')
        Good news! Your order **{{ $order->tracking_code }}** has been dispatched and is on its way to you.
    @else
        Your order **{{ $order->tracking_code }}** has been delivered. Thank you for shopping with us!
    @endif

    <x-mail::button :url="route('orders.show', $order)">
        View your order
    </x-mail::button>
</x-mail::message>