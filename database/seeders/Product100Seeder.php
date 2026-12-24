<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Product100Seeder extends Seeder
{
    public function run(): void
    {
        $categoryNames = [
            'Electronics',
            'Accessories',
            'Stationery',
            'Groceries',
            'Personal Care',
        ];

        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[$name] = ProductCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }

        // 100 realistic retail products (20 per category), idempotent by SKU code.
        // Reuses the 12 core SKUs from earlier seed data so re-seeding never duplicates them.
        $products = [
            // Electronics (20)
            ['ELC-1001', 'Wireless Mouse', 'Electronics', 320, 599, 18, 35, 10, 'pcs'],
            ['ELC-1002', 'Mechanical Keyboard', 'Electronics', 1450, 2499, 18, 6, 10, 'pcs'],
            ['ELC-1003', 'USB-C Fast Charger 65W', 'Electronics', 650, 1199, 18, 22, 8, 'pcs'],
            ['ELC-1004', 'Bluetooth Earbuds Pro', 'Electronics', 950, 1799, 18, 18, 8, 'pcs'],
            ['ELC-1005', 'USB 3.0 Flash Drive 64GB', 'Electronics', 290, 499, 18, 45, 10, 'pcs'],
            ['ELC-1006', 'External SSD 500GB', 'Electronics', 2900, 4499, 18, 9, 5, 'pcs'],
            ['ELC-1007', 'HDMI 2.1 Cable 2m', 'Electronics', 180, 399, 18, 40, 10, 'pcs'],
            ['ELC-1008', 'Wi-Fi Dual Band Router', 'Electronics', 1100, 1899, 18, 14, 6, 'pcs'],
            ['ELC-1009', 'Full HD Webcam 1080p', 'Electronics', 820, 1499, 18, 7, 8, 'pcs'],
            ['ELC-1010', 'Portable Bluetooth Speaker', 'Electronics', 750, 1399, 18, 16, 6, 'pcs'],
            ['ELC-1011', 'Power Bank 20000mAh', 'Electronics', 980, 1699, 18, 20, 8, 'pcs'],
            ['ELC-1012', 'Smart LED Bulb 9W', 'Electronics', 110, 249, 12, 60, 15, 'pcs'],
            ['ELC-1013', 'Surge Protector 4-Socket', 'Electronics', 310, 599, 18, 24, 8, 'pcs'],
            ['ELC-1014', 'Wired Optical Mouse', 'Electronics', 130, 299, 18, 50, 12, 'pcs'],
            ['ELC-1015', 'USB-C Multiport Hub', 'Electronics', 680, 1299, 18, 11, 6, 'pcs'],
            ['ELC-1016', 'Desk LED Study Lamp', 'Electronics', 420, 799, 12, 19, 8, 'pcs'],
            ['ELC-1017', 'Digital Kitchen Scale', 'Electronics', 260, 499, 18, 15, 6, 'pcs'],
            ['ELC-1018', 'Extension Cord 5m', 'Electronics', 240, 449, 18, 28, 8, 'pcs'],
            ['ELC-1019', 'AA Alkaline Battery Pack (4)', 'Electronics', 75, 140, 18, 70, 20, 'pack'],
            ['ELC-1020', 'Gaming Headset RGB', 'Electronics', 1050, 1899, 18, 4, 8, 'pcs'],

            // Accessories (20)
            ['ACC-2001', 'Laptop Backpack 15.6"', 'Accessories', 780, 1499, 18, 4, 8, 'pcs'],
            ['ACC-2002', 'Stainless Water Bottle 1L', 'Accessories', 260, 499, 12, 28, 10, 'pcs'],
            ['ACC-2003', 'Aluminum Laptop Stand', 'Accessories', 480, 899, 18, 18, 8, 'pcs'],
            ['ACC-2004', 'Mouse Pad XL Gaming', 'Accessories', 170, 349, 18, 32, 10, 'pcs'],
            ['ACC-2005', 'Mobile Phone Holder Desk', 'Accessories', 110, 249, 18, 40, 10, 'pcs'],
            ['ACC-2006', 'Travel Cable Organizer Pouch', 'Accessories', 190, 399, 18, 25, 8, 'pcs'],
            ['ACC-2007', 'Tempered Glass Screen Guard', 'Accessories', 55, 199, 18, 80, 20, 'pcs'],
            ['ACC-2008', 'Type-C Braided Cable 1.5m', 'Accessories', 120, 299, 18, 55, 15, 'pcs'],
            ['ACC-2009', 'Laptop Sleeve 14"', 'Accessories', 310, 599, 18, 20, 8, 'pcs'],
            ['ACC-2010', 'Sunglasses UV400 Classic', 'Accessories', 280, 699, 18, 14, 6, 'pcs'],
            ['ACC-2011', 'Leather Wallet Bi-Fold', 'Accessories', 290, 649, 12, 22, 8, 'pcs'],
            ['ACC-2012', 'Compact Umbrella Auto', 'Accessories', 240, 499, 12, 17, 6, 'pcs'],
            ['ACC-2013', 'Insulated Lunch Box Set', 'Accessories', 390, 749, 12, 16, 8, 'pcs'],
            ['ACC-2014', 'Ceramic Coffee Mug 350ml', 'Accessories', 95, 199, 12, 36, 10, 'pcs'],
            ['ACC-2015', 'Keychain Carabiner Metal', 'Accessories', 45, 120, 18, 65, 15, 'pcs'],
            ['ACC-2016', 'Car Phone Mount Vent', 'Accessories', 165, 349, 18, 26, 8, 'pcs'],
            ['ACC-2017', 'Gym Duffel Bag 30L', 'Accessories', 520, 999, 18, 9, 6, 'pcs'],
            ['ACC-2018', 'Screen Cleaning Spray Kit', 'Accessories', 80, 179, 18, 42, 10, 'pcs'],
            ['ACC-2019', 'RFID Card Holder Slim', 'Accessories', 150, 329, 18, 29, 10, 'pcs'],
            ['ACC-2020', 'Travel Neck Pillow Memory Foam', 'Accessories', 270, 549, 12, 5, 8, 'pcs'],

            // Stationery (20)
            ['STN-3001', 'A4 Copier Paper 500 Sheets', 'Stationery', 215, 310, 12, 40, 12, 'pack'],
            ['STN-3002', 'Gel Pen Box (10 pcs)', 'Stationery', 65, 120, 12, 7, 10, 'box'],
            ['STN-3003', 'Hardcover Notebook A5', 'Stationery', 95, 180, 0, 50, 15, 'pcs'],
            ['STN-3004', 'Ballpoint Pen Pack Blue (20)', 'Stationery', 85, 150, 12, 60, 15, 'pack'],
            ['STN-3005', 'Whiteboard Marker Set (4)', 'Stationery', 70, 130, 18, 34, 10, 'pack'],
            ['STN-3006', 'Sticky Notes 3x3 Pad (5)', 'Stationery', 60, 115, 12, 48, 12, 'pack'],
            ['STN-3007', 'Stapler No.10 Heavy Duty', 'Stationery', 80, 155, 18, 26, 8, 'pcs'],
            ['STN-3008', 'Staple Pins Box No.10 (20)', 'Stationery', 90, 160, 18, 38, 10, 'box'],
            ['STN-3009', 'Highlighter Set Pastel (6)', 'Stationery', 110, 210, 18, 29, 10, 'pack'],
            ['STN-3010', 'Scientific Calculator FX', 'Stationery', 420, 699, 18, 14, 6, 'pcs'],
            ['STN-3011', 'Desk File Organizer 3-Tier', 'Stationery', 310, 549, 18, 12, 5, 'pcs'],
            ['STN-3012', 'Clear Tape Roll 24mm (6)', 'Stationery', 75, 140, 18, 44, 12, 'pack'],
            ['STN-3013', 'Correction Tape Roller', 'Stationery', 35, 70, 18, 52, 12, 'pcs'],
            ['STN-3014', 'Spiral Drawing Book A4', 'Stationery', 70, 135, 0, 35, 10, 'pcs'],
            ['STN-3015', 'Binder Clips Assorted (24)', 'Stationery', 45, 95, 18, 55, 12, 'box'],
            ['STN-3016', 'Permanent Marker Black (10)', 'Stationery', 115, 220, 18, 25, 8, 'box'],
            ['STN-3017', 'Pencil Box HB (10 pcs)', 'Stationery', 38, 70, 0, 64, 15, 'box'],
            ['STN-3018', 'Paper Cutter Utility Knife', 'Stationery', 40, 85, 18, 31, 10, 'pcs'],
            ['STN-3019', 'Laminating Pouch A4 (100)', 'Stationery', 290, 480, 18, 10, 5, 'pack'],
            ['STN-3020', 'Display Folder 20 Pocket', 'Stationery', 65, 125, 18, 3, 8, 'pcs'],

            // Groceries (20)
            ['GRC-4001', 'Basmati Rice 5kg', 'Groceries', 420, 580, 5, 18, 10, 'pack'],
            ['GRC-4002', 'Cold Pressed Coconut Oil 1L', 'Groceries', 280, 395, 5, 5, 10, 'ltr'],
            ['GRC-4003', 'Toor Dal Premium 1kg', 'Groceries', 125, 175, 0, 42, 12, 'kg'],
            ['GRC-4004', 'Sona Masoori Rice 10kg', 'Groceries', 510, 675, 5, 20, 8, 'pack'],
            ['GRC-4005', 'Wheat Atta Chakki 5kg', 'Groceries', 195, 265, 5, 36, 10, 'pack'],
            ['GRC-4006', 'Sunflower Cooking Oil 1L', 'Groceries', 120, 160, 5, 48, 15, 'ltr'],
            ['GRC-4007', 'Filter Coffee Powder 500g', 'Groceries', 220, 325, 5, 28, 10, 'pack'],
            ['GRC-4008', 'Assam Leaf Tea 500g', 'Groceries', 185, 270, 5, 30, 10, 'pack'],
            ['GRC-4009', 'Raw Organic Honey 500g', 'Groceries', 240, 360, 5, 19, 8, 'pcs'],
            ['GRC-4010', 'Crystal Sugar 1kg', 'Groceries', 40, 54, 5, 75, 20, 'kg'],
            ['GRC-4011', 'Rock Salt Himalayan 1kg', 'Groceries', 45, 85, 0, 50, 15, 'kg'],
            ['GRC-4012', 'Almonds California 500g', 'Groceries', 340, 495, 12, 14, 6, 'pack'],
            ['GRC-4013', 'Cashew Nuts W320 250g', 'Groceries', 210, 320, 12, 16, 6, 'pack'],
            ['GRC-4014', 'Turmeric Powder 200g', 'Groceries', 48, 82, 5, 45, 12, 'pack'],
            ['GRC-4015', 'Red Chilli Powder 200g', 'Groceries', 62, 105, 5, 40, 12, 'pack'],
            ['GRC-4016', 'Idli Rava 1kg', 'Groceries', 42, 62, 0, 55, 15, 'kg'],
            ['GRC-4017', 'Roasted Vermicelli 500g', 'Groceries', 40, 68, 5, 38, 10, 'pack'],
            ['GRC-4018', 'Groundnut Cold Pressed Oil 1L', 'Groceries', 215, 295, 5, 22, 8, 'ltr'],
            ['GRC-4019', 'Peanut Butter Creamy 340g', 'Groceries', 110, 185, 12, 24, 8, 'pcs'],
            ['GRC-4020', 'Dark Chocolate Bar 150g', 'Groceries', 95, 165, 18, 8, 10, 'pcs'],

            // Personal Care (20)
            ['PRC-5001', 'Herbal Shampoo 250ml', 'Personal Care', 140, 245, 18, 30, 10, 'pcs'],
            ['PRC-5002', 'Hand Wash Refill 750ml', 'Personal Care', 95, 165, 18, 3, 10, 'pack'],
            ['PRC-5003', 'Aloe Vera Face Wash 100ml', 'Personal Care', 85, 165, 18, 34, 10, 'pcs'],
            ['PRC-5004', 'Neem Bath Soap Pack (4)', 'Personal Care', 110, 185, 18, 42, 12, 'pack'],
            ['PRC-5005', 'Toothpaste Mint 150g', 'Personal Care', 60, 110, 18, 58, 15, 'pcs'],
            ['PRC-5006', 'Soft Bristle Toothbrush (3)', 'Personal Care', 55, 115, 18, 44, 12, 'pack'],
            ['PRC-5007', 'Coconut Hair Oil 200ml', 'Personal Care', 72, 125, 18, 38, 10, 'pcs'],
            ['PRC-5008', 'Body Lotion Moisturizing 400ml', 'Personal Care', 165, 299, 18, 22, 8, 'pcs'],
            ['PRC-5009', 'Sunscreen SPF 50 Gel 50g', 'Personal Care', 195, 360, 18, 16, 8, 'pcs'],
            ['PRC-5010', 'Hand Sanitizer 500ml', 'Personal Care', 90, 175, 18, 36, 10, 'pcs'],
            ['PRC-5011', 'Lip Balm Shea Butter', 'Personal Care', 55, 120, 18, 40, 10, 'pcs'],
            ['PRC-5012', 'Wet Wipes Aloe (72 pcs)', 'Personal Care', 68, 130, 18, 32, 10, 'pack'],
            ['PRC-5013', 'Talcum Powder Fresh 200g', 'Personal Care', 62, 115, 18, 29, 10, 'pcs'],
            ['PRC-5014', 'Shaving Foam Classic 200ml', 'Personal Care', 110, 210, 18, 18, 6, 'pcs'],
            ['PRC-5015', 'Deodorant Spray 150ml', 'Personal Care', 125, 240, 18, 26, 8, 'pcs'],
            ['PRC-5016', 'Cotton Ear Buds (200 pcs)', 'Personal Care', 35, 75, 18, 60, 15, 'pack'],
            ['PRC-5017', 'Nail Clipper Steel', 'Personal Care', 30, 70, 18, 48, 12, 'pcs'],
            ['PRC-5018', 'Micellar Cleansing Water 200ml', 'Personal Care', 145, 265, 18, 14, 6, 'pcs'],
            ['PRC-5019', 'Facial Tissue Box (200 pulls)', 'Personal Care', 58, 105, 12, 35, 10, 'box'],
            ['PRC-5020', 'Foot Care Cream 50g', 'Personal Care', 78, 150, 18, 6, 10, 'pcs'],
        ];

        foreach ($products as [$code, $name, $category, $purchase, $selling, $tax, $stock, $threshold, $unit]) {
            $product = Product::firstOrCreate(
                ['code' => $code],
                [
                    'category_id' => $categories[$category]->id,
                    'name' => $name,
                    'purchase_price' => $purchase,
                    'unit_price' => $selling,
                    'tax_percentage' => $tax,
                    'opening_stock' => $stock,
                    'stock_on_hand' => $stock,
                    'low_stock_threshold' => $threshold,
                    'unit_of_measure' => $unit,
                    'is_active' => true,
                ]
            );

            if ($product->wasRecentlyCreated && $stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'opening',
                    'quantity_change' => $stock,
                    'stock_before' => 0,
                    'stock_after' => $stock,
                    'unit_cost' => $purchase,
                    'reference_type' => 'product_opening',
                    'reference_id' => $product->id,
                    'note' => 'Initial opening stock from Product100Seeder',
                ]);
            }
        }
    }
}
