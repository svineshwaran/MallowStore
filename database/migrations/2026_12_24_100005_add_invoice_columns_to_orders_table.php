<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Repair legacy `orders` tables that were missing base columns.
            if (! Schema::hasColumn('orders', 'customer_id')) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('customers')
                    ->restrictOnDelete();
            }

            if (! Schema::hasColumn('orders', 'order_number')) {
                $table->string('order_number')->unique()->after('customer_id');
            }

            if (! Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('order_number');
            }

            if (! Schema::hasColumn('orders', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0)->after('subtotal');
            }

            if (! Schema::hasColumn('orders', 'grand_total')) {
                $table->decimal('grand_total', 12, 2)->default(0)->after('tax_amount');
            }

            if (! Schema::hasColumn('orders', 'status')) {
                $table->string('status', 30)->default('completed')->after('grand_total');
            }

            // New billing & invoice columns.
            if (! Schema::hasColumn('orders', 'invoice_date')) {
                $table->date('invoice_date')->nullable()->index()->after('order_number');
            }

            if (! Schema::hasColumn('orders', 'discount_type')) {
                $table->string('discount_type', 20)->nullable()->after('subtotal');
            }

            if (! Schema::hasColumn('orders', 'discount_value')) {
                $table->decimal('discount_value', 12, 2)->default(0)->after('discount_type');
            }

            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_value');
            }

            if (! Schema::hasColumn('orders', 'amount_paid')) {
                $table->decimal('amount_paid', 12, 2)->default(0)->after('grand_total');
            }

            if (! Schema::hasColumn('orders', 'balance_due')) {
                $table->decimal('balance_due', 12, 2)->default(0)->after('amount_paid');
            }

            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 30)->nullable()->after('balance_due');
            }

            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('paid')->index()->after('payment_method');
            }

            if (! Schema::hasColumn('orders', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }

            if (! Schema::hasColumn('orders', 'business_profile_snapshot')) {
                $table->json('business_profile_snapshot')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('orders', 'invoice_date') ? 'invoice_date' : null,
                Schema::hasColumn('orders', 'discount_type') ? 'discount_type' : null,
                Schema::hasColumn('orders', 'discount_value') ? 'discount_value' : null,
                Schema::hasColumn('orders', 'discount_amount') ? 'discount_amount' : null,
                Schema::hasColumn('orders', 'amount_paid') ? 'amount_paid' : null,
                Schema::hasColumn('orders', 'balance_due') ? 'balance_due' : null,
                Schema::hasColumn('orders', 'payment_method') ? 'payment_method' : null,
                Schema::hasColumn('orders', 'payment_status') ? 'payment_status' : null,
                Schema::hasColumn('orders', 'notes') ? 'notes' : null,
                Schema::hasColumn('orders', 'business_profile_snapshot') ? 'business_profile_snapshot' : null,
            ]);

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
