<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('logo_path')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('gst_number', 20)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('pincode', 12)->nullable();
            $table->string('invoice_prefix', 20)->default('INV');
            $table->text('invoice_footer_text')->nullable();
            $table->string('currency_code', 10)->default('INR');
            $table->string('currency_symbol', 10)->default('₹');
            $table->unsignedInteger('default_low_stock_threshold')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_profiles');
    }
};
