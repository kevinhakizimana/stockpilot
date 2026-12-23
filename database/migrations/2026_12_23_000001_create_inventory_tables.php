<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 80);
            $table->string('name', 180);
            $table->string('category', 100)->default('General');
            $table->string('unit', 24)->default('unit');
            $table->decimal('reorder_point', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'sku']);
            $table->index(['user_id', 'name']);
        });

        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('code', 40);
            $table->string('address')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'code']);
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'location_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $table->foreignId('destination_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->string('type', 24);
            $table->decimal('quantity', 14, 3);
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->uuid('transfer_id')->nullable()->index();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
            $table->index(['location_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_locations');
        Schema::dropIfExists('products');
    }
};
