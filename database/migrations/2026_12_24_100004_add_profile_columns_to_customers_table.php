<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'mobile')) {
                $table->string('mobile', 20)->nullable()->index()->after('email');
            }

            if (! Schema::hasColumn('customers', 'address')) {
                $table->text('address')->nullable()->after('mobile');
            }

            if (! Schema::hasColumn('customers', 'city')) {
                $table->string('city', 100)->nullable()->after('address');
            }

            if (! Schema::hasColumn('customers', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
            }

            if (! Schema::hasColumn('customers', 'pincode')) {
                $table->string('pincode', 12)->nullable()->after('state');
            }

            if (! Schema::hasColumn('customers', 'gst_number')) {
                $table->string('gst_number', 20)->nullable()->after('pincode');
            }

            if (! Schema::hasColumn('customers', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('gst_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('customers', 'mobile') ? 'mobile' : null,
                Schema::hasColumn('customers', 'address') ? 'address' : null,
                Schema::hasColumn('customers', 'city') ? 'city' : null,
                Schema::hasColumn('customers', 'state') ? 'state' : null,
                Schema::hasColumn('customers', 'pincode') ? 'pincode' : null,
                Schema::hasColumn('customers', 'gst_number') ? 'gst_number' : null,
                Schema::hasColumn('customers', 'is_active') ? 'is_active' : null,
            ]);

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
