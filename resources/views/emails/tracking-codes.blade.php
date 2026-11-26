<x-mail::message>
    # Your tracking codes

    @foreach ($orders as $order)
        - **{{ $order->tracking_code }}**, placed {{ $order->created_at->format('d M Y') }}, status: {{ $order->status }}
    @endforeach

    <x-mail::button :url="url('/track')">
        Track an order
    </x-mail::button>
</x-mail::message>