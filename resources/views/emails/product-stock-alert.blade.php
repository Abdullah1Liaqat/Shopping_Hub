<x-mail::message>
# {{ $alertType === 'out_of_stock' ? 'Product out of stock' : 'Product stock is low' }}

**Product:** {{ $productName }}

**Current stock:** {{ $stock }}

@if ($alertType === 'low_stock')
**Low-stock threshold:** {{ $threshold }}
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
