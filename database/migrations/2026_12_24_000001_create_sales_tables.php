<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('selling_price',15,2)->default(0);
            $t->unsignedInteger('tax_basis_points')->default(0);
            $t->string('barcode',80)->nullable();
            $t->boolean('active')->default(true);
            $t->unique(['user_id','barcode']);
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name',160); $t->string('email')->nullable(); $t->string('address',255)->nullable(); $t->timestamps();
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('invoice_number',40)->unique(); $t->bigInteger('subtotal_cents');
            $t->bigInteger('tax_cents'); $t->bigInteger('total_cents'); $t->timestamps();
        });
        Schema::create('sale_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity',15,3); $t->decimal('returned_quantity',15,3)->default(0);
            $t->bigInteger('unit_price_cents'); $t->bigInteger('unit_cost_cents');
            $t->unsignedInteger('tax_basis_points'); $t->bigInteger('net_cents'); $t->bigInteger('tax_cents'); $t->timestamps();
        });
        Schema::create('sale_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->string('method',24); $t->bigInteger('amount_cents'); $t->timestamps();
        });
        Schema::create('sale_returns', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_line_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity',15,3); $t->bigInteger('credit_cents'); $t->timestamps();
        });
        Schema::create('sale_refunds', function (Blueprint $t) {
            $t->id(); $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->string('method',24); $t->bigInteger('amount_cents'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['sale_refunds','sale_returns','sale_payments','sale_lines','sales','customers'] as $table) Schema::dropIfExists($table);
        Schema::table('products', function (Blueprint $t) {
            $t->dropUnique(['user_id','barcode']); $t->dropColumn(['selling_price','tax_basis_points','barcode','active']);
        });
    }
};
