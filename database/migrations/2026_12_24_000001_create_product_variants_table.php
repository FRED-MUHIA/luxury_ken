<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('size', 40);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'size']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('size', 40)->nullable()->after('sku');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('size');
        });

        Schema::dropIfExists('product_variants');
    }
};
