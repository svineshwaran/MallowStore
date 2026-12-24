<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->string('product_name')->nullable();
                $table->string('product_code', 50)->nullable();
                $table->string('unit_of_measure', 30)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('purchase_price', 12, 2)->default(0);
                $table->decimal('tax_percentage', 5, 2)->default(0);
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->timestamps();

                $table->index(['order_id', 'product_id']);
            });

            return;
        }

        // Repair any missing base columns on legacy `order_items` tables first,
        // without fragile `->after(...)` clauses that fail if an earlier column is absent.
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'order_id')) {
                $table->foreignId('order_id')
                    ->nullable()
                    ->constrained('orders')
                    ->cascadeOnDelete();
            }

            if (! Schema::hasColumn('order_items', 'product_id')) {
                $table->foreignId('product_id')
                    ->nullable()
                    ->constrained('products')
                    ->restrictOnDelete();
            }

            if (! Schema::hasColumn('order_items', 'product_name')) {
                $table->string('product_name')->nullable();
            }

            if (! Schema::hasColumn('order_items', 'product_code')) {
                $table->string('product_code', 50)->nullable();
            }

            if (! Schema::hasColumn('order_items', 'unit_of_measure')) {
                $table->string('unit_of_measure', 30)->nullable();
            }

            if (! Schema::hasColumn('order_items', 'quantity')) {
                $table->unsignedInteger('quantity')->default(1);
            }

            if (! Schema::hasColumn('order_items', 'unit_price')) {
                $table->decimal('unit_price', 12, 2)->default(0);
            }

            // Snapshot of cost price at sale time so profit reports stay accurate
            // even when a product's purchase price changes later.
            if (! Schema::hasColumn('order_items', 'purchase_price')) {
                $table->decimal('purchase_price', 12, 2)->default(0);
            }

            if (! Schema::hasColumn('order_items', 'tax_percentage')) {
                $table->decimal('tax_percentage', 5, 2)->default(0);
            }

            if (! Schema::hasColumn('order_items', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0);
            }

            if (! Schema::hasColumn('order_items', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0);
            }

            if (! Schema::hasColumn('order_items', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0);
            }

            if (! Schema::hasColumn('order_items', 'total')) {
                $table->decimal('total', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        Schema::table('order_items', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('order_items', 'product_name') ? 'product_name' : null,
                Schema::hasColumn('order_items', 'product_code') ? 'product_code' : null,
                Schema::hasColumn('order_items', 'unit_of_measure') ? 'unit_of_measure' : null,
                Schema::hasColumn('order_items', 'purchase_price') ? 'purchase_price' : null,
                Schema::hasColumn('order_items', 'discount_amount') ? 'discount_amount' : null,
            ]);

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
