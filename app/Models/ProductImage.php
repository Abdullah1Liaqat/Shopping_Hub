<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'position'];

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }
}
