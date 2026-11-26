<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
