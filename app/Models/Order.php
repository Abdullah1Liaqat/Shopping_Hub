<?php

namespace App\Models;

use App\Services\ProductStockAlerts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'name', 'email', 'phone', 'address', 'city', 'tracking_code', 'total', 'status',
        'delivery_zone', 'delivery_fee', 'delivery_estimate', 'weight_kg',
        'closed_reason', 'closed_note',
        'courier_id', 'courier_tracking', 'courier_sent_at',
        'discount_code', 'discount_amount',
    ];

    protected $casts = [
        'courier_sent_at' => 'datetime',
        'discount_amount' => 'decimal:2',
    ];

    public const CANCEL_REASONS = ['no_confirmation', 'customer_cancelled', 'other'];

    public const RETURN_REASONS = [
        'refused', 'not_available', 'changed_mind', 'wrong_details',
        'faulty', 'false_claim', 'wrong_item', 'damaged_transit', 'other',
    ];

    // Returns that are NOT the customer's doing (they do not count against the phone number)
    public const NOT_CUSTOMER_FAULT = ['faulty', 'wrong_item', 'damaged_transit', 'other'];

    // Returned items that must not go back on sale
    public const NO_RESTOCK = ['faulty', 'damaged_transit'];

    public function getRouteKeyName(): string
    {
        return 'tracking_code';
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function cancel(string $reason, ?string $note = null): bool
    {
        return $this->closeAndRestock('cancelled', ['pending', 'confirmed'], $reason, $note, true);
    }

    public function markReturned(string $reason, ?string $note = null): bool
    {
        return $this->closeAndRestock(
            'returned',
            ['dispatched'],
            $reason,
            $note,
            ! in_array($reason, self::NO_RESTOCK, true),
        );
    }

    private function closeAndRestock(string $newStatus, array $allowedFrom, string $reason, ?string $note, bool $restock): bool
    {
        $closed = DB::transaction(function () use ($newStatus, $allowedFrom, $reason, $note, $restock) {
            $order = static::with('items')->lockForUpdate()->find($this->id);

            if (! in_array($order->status, $allowedFrom, true)) {
                return false;
            }

            if ($restock) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }

            $order->update([
                'status' => $newStatus,
                'closed_reason' => $reason,
                'closed_note' => $note,
            ]);

            return true;
        });

        if ($closed && $restock) {
            $productIds = $this->items()->whereNotNull('product_id')->pluck('product_id');
            $stockAlerts = app(ProductStockAlerts::class);

            Product::whereIn('id', $productIds)
                ->get()
                ->each(fn (Product $product) => $stockAlerts->sync($product));
        }

        return $closed;
    }
}
