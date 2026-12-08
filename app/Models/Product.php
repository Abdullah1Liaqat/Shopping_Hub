<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Appends(['is_low_stock'])]
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'image', 'stock',
        'category_id', 'cost_price', 'weight_class', 'low_stock_threshold',
    ];

    // Never sent to public pages. Admin controllers call makeVisible() when they need them.
    protected $hidden = ['cost_price', 'weight_class', 'low_stock_threshold', 'stock_alert_state'];

    protected $casts = ['low_stock_threshold' => 'integer'];

    protected function isLowStock(): Attribute
    {
        return Attribute::get(fn (): bool => $this->stock > 0
            && $this->low_stock_threshold > 0
            && $this->stock <= $this->low_stock_threshold);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
