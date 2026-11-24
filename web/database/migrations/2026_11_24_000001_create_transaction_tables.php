<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabel transaksi (milik Laravel). Lihat DATABASE_SCHEMA.md §3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->unsignedBigInteger('id')->primary();          // = Customer ID dataset
            $t->string('name', 120)->nullable();
            $t->string('email', 160)->nullable();
            $t->string('country', 80)->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('stock_code', 20)->unique();
            $t->string('description', 255)->index();
            $t->decimal('unit_price', 10, 2)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no', 20)->unique();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->dateTime('invoice_date')->index();
            $t->string('country', 80)->nullable();
            $t->boolean('is_cancelled')->default(false);
            $t->enum('source', ['dataset', 'web'])->default('dataset');
            $t->timestamps();
            $t->index(['customer_id', 'invoice_date']);
            $t->foreign('customer_id')->references('id')->on('customers');
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $t->string('stock_code', 20);
            $t->string('description', 255)->index();
            $t->integer('quantity');
            $t->decimal('unit_price', 10, 2);
            $t->decimal('line_total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
    }
};
