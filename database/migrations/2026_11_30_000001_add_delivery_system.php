<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('delivery_zones')) {
            Schema::create('delivery_zones', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->decimal('base_fee', 10, 2)->default(0);
                $table->decimal('extra_kg_fee', 10, 2)->default(0);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('delivery_cities')) {
            Schema::create('delivery_cities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_zone_id')->constrained()->cascadeOnDelete();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('products', 'weight_class')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('weight_class')->default('light');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'city')) {
                $table->string('city')->nullable();
            }

            if (! Schema::hasColumn('orders', 'delivery_zone')) {
                $table->string('delivery_zone')->nullable();
            }

            if (! Schema::hasColumn('orders', 'delivery_fee')) {
                $table->decimal('delivery_fee', 10, 2)->default(0);
            }

            if (! Schema::hasColumn('orders', 'delivery_estimate')) {
                $table->decimal('delivery_estimate', 10, 2)->default(0);
            }

            if (! Schema::hasColumn('orders', 'weight_kg')) {
                $table->decimal('weight_kg', 8, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = array_filter(
                ['city', 'delivery_zone', 'delivery_fee', 'delivery_estimate', 'weight_kg'],
                fn ($column) => Schema::hasColumn('orders', $column),
            );

            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        if (Schema::hasColumn('products', 'weight_class')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('weight_class');
            });
        }

        Schema::dropIfExists('delivery_cities');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('settings');
    }
};
