<x-mail::message>
    # Hi {{ $order->name }},

    @if ($order->status === 'confirmed')
        Your order **{{ $order->tracking_code }}** is confirmed and will be dispatched soon.
    @elseif ($order->status === 'dispatched')
        Good news! Your order **{{ $order->tracking_code }}** has been dispatched and is on its way to you.
    @elseif ($order->status === 'delivered')
        Your order **{{ $order->tracking_code }}** has been delivered. Thank you for shopping with us!
    @elseif ($order->closed_reason === 'no_confirmation')
        We couldn't reach you to confirm your order **{{ $order->tracking_code }}**, so it has been cancelled. You're
        welcome to place it again anytime.
    @else
        Your order **{{ $order->tracking_code }}** has been cancelled. If you didn't ask for this, please contact us.
    @endif
    @if ($order->status === 'dispatched' && $order->courier_tracking)
        Courier: **{{ $order->courier?->name ?: 'Courier' }}**, tracking number: **{{ $order->courier_tracking }}**
    @endif
    <x-mail::button :url="route('orders.show', $order)">
        View your order
    </x-mail::button>
</x-mail::message>