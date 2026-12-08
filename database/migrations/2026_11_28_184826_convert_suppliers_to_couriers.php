<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::rename('suppliers', 'couriers');

        Schema::table('couriers', function (Blueprint $table) {
            $table->dropColumn('email');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('courier');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('supplier_sent_at', 'courier_sent_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('courier_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('courier_sent_at', 'supplier_sent_at');
            $table->string('courier')->nullable();
        });

        Schema::table('couriers', function (Blueprint $table) {
            $table->string('email')->nullable();
        });

        Schema::rename('couriers', 'suppliers');

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
        });
    }
};
