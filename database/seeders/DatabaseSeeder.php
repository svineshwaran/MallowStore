<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Business Profile (idempotent)
        if (! BusinessProfile::exists()) {
            BusinessProfile::create([
                'business_name' => 'MallowStore Retail',
                'owner_name' => 'Store Admin',
                'mobile' => '9876543210',
                'email' => 'billing@mallowstore.local',
                'address' => '123 Main Road, Anna Nagar',
                'gst_number' => null,
                'state' => 'Tamil Nadu',
                'city' => 'Chennai',
                'pincode' => '600040',
                'invoice_prefix' => 'INV',
                'invoice_footer_text' => 'Thank you for shopping with us! Goods once sold will be exchanged within 7 days with original bill.',
                'currency_code' => 'INR',
                'currency_symbol' => '₹',
                'default_low_stock_threshold' => 10,
            ]);
        }

        // 2. 5 Categories + 100 Realistic Retail Products (idempotent by SKU code)
        $this->call(Product100Seeder::class);

        // 3. Realistic Sample Customers (idempotent by email)
        $sampleCustomers = [
            ['name' => 'Arun Kumar', 'email' => 'arun.kumar@example.com', 'mobile' => '9840011223', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pincode' => '600001', 'gst_number' => null],
            ['name' => 'Priya Selvam', 'email' => 'priya.selvam@example.com', 'mobile' => '9840022334', 'city' => 'Coimbatore', 'state' => 'Tamil Nadu', 'pincode' => '641001', 'gst_number' => null],
            ['name' => 'Karthik Enterprises', 'email' => 'accounts@karthikent.example.com', 'mobile' => '9840033445', 'city' => 'Madurai', 'state' => 'Tamil Nadu', 'pincode' => '625001', 'gst_number' => '33AABCK1234F1Z5'],
            ['name' => 'Divya Nair', 'email' => 'divya.nair@example.com', 'mobile' => '9840044556', 'city' => 'Salem', 'state' => 'Tamil Nadu', 'pincode' => '636001', 'gst_number' => null],
            ['name' => 'Suresh Traders', 'email' => 'suresh.traders@example.com', 'mobile' => '9840055667', 'city' => 'Trichy', 'state' => 'Tamil Nadu', 'pincode' => '620001', 'gst_number' => '33AADCS5678G1Z2'],
            ['name' => 'Walk-in Customer', 'email' => 'walkin@mallowstore.local', 'mobile' => null, 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pincode' => null, 'gst_number' => null],
        ];

        foreach ($sampleCustomers as $customer) {
            Customer::firstOrCreate(
                ['email' => $customer['email']],
                array_merge($customer, ['is_active' => true])
            );
        }
    }
}
