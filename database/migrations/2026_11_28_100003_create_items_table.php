<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('alt_unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->bigInteger('alt_unit_factor_milli')->nullable();
            $table->string('name', 160);
            $table->string('sku', 40);
            $table->string('barcode', 64)->nullable();
            $table->string('hsn_code', 8)->nullable();
            $table->unsignedInteger('gst_rate_bp');
            $table->unsignedBigInteger('mrp_paise')->nullable();
            $table->unsignedBigInteger('sale_price_paise')->nullable();
            $table->unsignedBigInteger('trade_price_paise')->nullable();
            $table->unsignedBigInteger('cost_price_paise')->nullable();
            $table->bigInteger('stock_qty_milli')->default(0);
            $table->bigInteger('reorder_level_milli')->nullable();
            $table->boolean('track_serials')->default(false);
            $table->unsignedSmallInteger('warranty_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['business_id', 'sku']);
            $table->unique(['business_id', 'barcode']);
            $table->index(['business_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
