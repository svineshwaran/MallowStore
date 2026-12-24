<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guarded so fresh databases create the full table while existing
        // databases with a legacy `orders` table are safely extended by
        // 2026_12_24_100005_add_invoice_columns_to_orders_table.php.
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();

                $table->foreignId('customer_id')
                    ->nullable()
                    ->constrained('customers')
                    ->restrictOnDelete();

                $table->string('order_number')->unique();

                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('grand_total', 12, 2)->default(0);

                $table->string('status', 30)->default('completed');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
