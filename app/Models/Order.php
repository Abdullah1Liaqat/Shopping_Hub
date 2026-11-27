<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    protected $fillable = ['user_id', 'name', 'email', 'phone', 'address', 'tracking_code', 'total', 'status'];

    public function getRouteKeyName(): string
    {
        return 'tracking_code';
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cancel(bool $allowDispatched = false): bool
    {
        return DB::transaction(function () use ($allowDispatched) {
            $order = static::with('items')->lockForUpdate()->find($this->id);

            $allowed = $allowDispatched ? ['pending', 'dispatched'] : ['pending'];

            if (!in_array($order->status, $allowed, true)) {
                return false;
            }

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);

            return true;
        });
    }
}
