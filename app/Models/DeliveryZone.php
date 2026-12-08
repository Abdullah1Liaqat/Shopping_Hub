<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = ['name', 'base_fee', 'extra_kg_fee', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function cities()
    {
        return $this->hasMany(DeliveryCity::class)->orderBy('name');
    }
}
