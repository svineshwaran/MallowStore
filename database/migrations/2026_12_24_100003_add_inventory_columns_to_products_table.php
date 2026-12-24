<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('product_categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('products', 'purchase_price')) {
                $table->decimal('purchase_price', 12, 2)->default(0)->after('code');
            }

            if (! Schema::hasColumn('products', 'opening_stock')) {
                $table->unsignedInteger('opening_stock')->default(0)->after('tax_percentage');
            }

            if (! Schema::hasColumn('products', 'low_stock_threshold')) {
                $table->unsignedInteger('low_stock_threshold')->default(10)->after('stock_on_hand');
            }

            if (! Schema::hasColumn('products', 'unit_of_measure')) {
                $table->string('unit_of_measure', 30)->default('pcs')->after('low_stock_threshold');
            }

            if (! Schema::hasColumn('products', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('unit_of_measure');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }

            $columns = array_filter([
                Schema::hasColumn('products', 'purchase_price') ? 'purchase_price' : null,
                Schema::hasColumn('products', 'opening_stock') ? 'opening_stock' : null,
                Schema::hasColumn('products', 'low_stock_threshold') ? 'low_stock_threshold' : null,
                Schema::hasColumn('products', 'unit_of_measure') ? 'unit_of_measure' : null,
                Schema::hasColumn('products', 'is_active') ? 'is_active' : null,
            ]);

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
