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
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('brand');
            $table->enum('category', ['engine', 'brakes', 'suspension', 'electrical', 'filters', 'fluids', 'tires', 'body', 'other']);
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity_in_stock')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parts');
    }
};
