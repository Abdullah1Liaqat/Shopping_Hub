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
        Schema::table('discounts', function (Blueprint $table) {
            $table->string('campaign_name')->nullable();
            $table->text('description')->nullable();
            $table->decimal('minimum_subtotal', 10, 2)->default(0);
            $table->string('audience', 24)->default('everyone');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'campaign_name',
                'description',
                'minimum_subtotal',
                'audience',
                'starts_at',
                'expires_at',
            ]);
        });
    }
};
