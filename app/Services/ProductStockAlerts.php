<?php

namespace App\Services;

use App\Mail\ProductStockAlert;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ProductStockAlerts
{
    public function sync(Product $product): void
    {
        $state = match (true) {
            $product->stock <= 0 => 'out_of_stock',
            $product->low_stock_threshold > 0 && $product->stock <= $product->low_stock_threshold => 'low_stock',
            default => null,
        };

        if ($state === $product->stock_alert_state) {
            return;
        }

        if ($state === null) {
            $product->forceFill(['stock_alert_state' => null])->save();

            return;
        }

        $adminEmail = config('shop.admin_email');

        if (! $adminEmail) {
            Log::warning('Product stock alert was not queued because shop.admin_email is not configured.', [
                'product_id' => $product->id,
                'alert_type' => $state,
            ]);

            return;
        }

        try {
            Mail::to($adminEmail)->queue(new ProductStockAlert(
                productName: $product->name,
                alertType: $state,
                stock: (int) $product->stock,
                threshold: (int) $product->low_stock_threshold,
            ));
        } catch (QueryException $exception) {
            report($exception);

            return;
        }

        $product->forceFill(['stock_alert_state' => $state])->save();
    }
}
