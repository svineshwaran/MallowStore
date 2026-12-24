<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Category15ProductsSeeder extends Seeder
{
    private const TARGET_PER_CATEGORY = 15;

    public function run(): void
    {
        // Ensure core categories exist (does not touch any custom user-created categories).
        $defaultCategories = [
            'Electronics',
            'Accessories',
            'Stationery',
            'Groceries',
            'Personal Care',
        ];

        foreach ($defaultCategories as $name) {
            ProductCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }

        $catalog = [
            'electronics' => [
                ['ELC-1001', 'Wireless Mouse', 320, 599, 18, 35, 10, 'pcs'],
                ['ELC-1002', 'Mechanical Keyboard', 1450, 2499, 18, 6, 10, 'pcs'],
                ['ELC-1003', 'USB-C Fast Charger 65W', 650, 1199, 18, 22, 8, 'pcs'],
                ['ELC-1004', 'Bluetooth Earbuds Pro', 950, 1799, 18, 18, 8, 'pcs'],
                ['ELC-1005', 'USB 3.0 Flash Drive 64GB', 290, 499, 18, 45, 10, 'pcs'],
                ['ELC-1006', 'External SSD 500GB', 2900, 4499, 18, 9, 5, 'pcs'],
                ['ELC-1007', 'HDMI 2.1 Cable 2m', 180, 399, 18, 40, 10, 'pcs'],
                ['ELC-1008', 'Wi-Fi Dual Band Router', 1100, 1899, 18, 14, 6, 'pcs'],
                ['ELC-1009', 'Full HD Webcam 1080p', 820, 1499, 18, 7, 8, 'pcs'],
                ['ELC-1010', 'Portable Bluetooth Speaker', 750, 1399, 18, 16, 6, 'pcs'],
                ['ELC-1011', 'Power Bank 20000mAh', 980, 1699, 18, 20, 8, 'pcs'],
                ['ELC-1012', 'Smart LED Bulb 9W', 110, 249, 12, 60, 15, 'pcs'],
                ['ELC-1013', 'Surge Protector 4-Socket', 310, 599, 18, 24, 8, 'pcs'],
                ['ELC-1014', 'Wired Optical Mouse', 130, 299, 18, 50, 12, 'pcs'],
                ['ELC-1015', 'USB-C Multiport Hub', 680, 1299, 18, 11, 6, 'pcs'],
            ],
            'accessories' => [
                ['ACC-2001', 'Laptop Backpack 15.6"', 780, 1499, 18, 4, 8, 'pcs'],
                ['ACC-2002', 'Stainless Water Bottle 1L', 260, 499, 12, 28, 10, 'pcs'],
                ['ACC-2003', 'Aluminum Laptop Stand', 480, 899, 18, 18, 8, 'pcs'],
                ['ACC-2004', 'Mouse Pad XL Gaming', 170, 349, 18, 32, 10, 'pcs'],
                ['ACC-2005', 'Mobile Phone Holder Desk', 110, 249, 18, 40, 10, 'pcs'],
                ['ACC-2006', 'Travel Cable Organizer Pouch', 190, 399, 18, 25, 8, 'pcs'],
                ['ACC-2007', 'Tempered Glass Screen Guard', 55, 199, 18, 80, 20, 'pcs'],
                ['ACC-2008', 'Type-C Braided Cable 1.5m', 120, 299, 18, 55, 15, 'pcs'],
                ['ACC-2009', 'Laptop Sleeve 14"', 310, 599, 18, 20, 8, 'pcs'],
                ['ACC-2010', 'Sunglasses UV400 Classic', 280, 699, 18, 14, 6, 'pcs'],
                ['ACC-2011', 'Leather Wallet Bi-Fold', 290, 649, 12, 22, 8, 'pcs'],
                ['ACC-2012', 'Compact Umbrella Auto', 240, 499, 12, 17, 6, 'pcs'],
                ['ACC-2013', 'Insulated Lunch Box Set', 390, 749, 12, 16, 8, 'pcs'],
                ['ACC-2014', 'Ceramic Coffee Mug 350ml', 95, 199, 12, 36, 10, 'pcs'],
                ['ACC-2015', 'Keychain Carabiner Metal', 45, 120, 18, 65, 15, 'pcs'],
            ],
            'stationery' => [
                ['STN-3001', 'A4 Copier Paper 500 Sheets', 215, 310, 12, 40, 12, 'pack'],
                ['STN-3002', 'Gel Pen Box (10 pcs)', 65, 120, 12, 7, 10, 'box'],
                ['STN-3003', 'Hardcover Notebook A5', 95, 180, 0, 50, 15, 'pcs'],
                ['STN-3004', 'Ballpoint Pen Pack Blue (20)', 85, 150, 12, 60, 15, 'pack'],
                ['STN-3005', 'Whiteboard Marker Set (4)', 70, 130, 18, 34, 10, 'pack'],
                ['STN-3006', 'Sticky Notes 3x3 Pad (5)', 60, 115, 12, 48, 12, 'pack'],
                ['STN-3007', 'Stapler No.10 Heavy Duty', 80, 155, 18, 26, 8, 'pcs'],
                ['STN-3008', 'Staple Pins Box No.10 (20)', 90, 160, 18, 38, 10, 'box'],
                ['STN-3009', 'Highlighter Set Pastel (6)', 110, 210, 18, 29, 10, 'pack'],
                ['STN-3010', 'Scientific Calculator FX', 420, 699, 18, 14, 6, 'pcs'],
                ['STN-3011', 'Desk File Organizer 3-Tier', 310, 549, 18, 12, 5, 'pcs'],
                ['STN-3012', 'Clear Tape Roll 24mm (6)', 75, 140, 18, 44, 12, 'pack'],
                ['STN-3013', 'Correction Tape Roller', 35, 70, 18, 52, 12, 'pcs'],
                ['STN-3014', 'Spiral Drawing Book A4', 70, 135, 0, 35, 10, 'pcs'],
                ['STN-3015', 'Binder Clips Assorted (24)', 45, 95, 18, 55, 12, 'box'],
            ],
            'groceries' => [
                ['GRC-4001', 'Basmati Rice 5kg', 420, 580, 5, 18, 10, 'pack'],
                ['GRC-4002', 'Cold Pressed Coconut Oil 1L', 280, 395, 5, 5, 10, 'ltr'],
                ['GRC-4003', 'Toor Dal Premium 1kg', 125, 175, 0, 42, 12, 'kg'],
                ['GRC-4004', 'Sona Masoori Rice 10kg', 510, 675, 5, 20, 8, 'pack'],
                ['GRC-4005', 'Wheat Atta Chakki 5kg', 195, 265, 5, 36, 10, 'pack'],
                ['GRC-4006', 'Sunflower Cooking Oil 1L', 120, 160, 5, 48, 15, 'ltr'],
                ['GRC-4007', 'Filter Coffee Powder 500g', 220, 325, 5, 28, 10, 'pack'],
                ['GRC-4008', 'Assam Leaf Tea 500g', 185, 270, 5, 30, 10, 'pack'],
                ['GRC-4009', 'Raw Organic Honey 500g', 240, 360, 5, 19, 8, 'pcs'],
                ['GRC-4010', 'Crystal Sugar 1kg', 40, 54, 5, 75, 20, 'kg'],
                ['GRC-4011', 'Rock Salt Himalayan 1kg', 45, 85, 0, 50, 15, 'kg'],
                ['GRC-4012', 'Almonds California 500g', 340, 495, 12, 14, 6, 'pack'],
                ['GRC-4013', 'Cashew Nuts W320 250g', 210, 320, 12, 16, 6, 'pack'],
                ['GRC-4014', 'Turmeric Powder 200g', 48, 82, 5, 45, 12, 'pack'],
                ['GRC-4015', 'Red Chilli Powder 200g', 62, 105, 5, 40, 12, 'pack'],
            ],
            'personal-care' => [
                ['PRC-5001', 'Herbal Shampoo 250ml', 140, 245, 18, 30, 10, 'pcs'],
                ['PRC-5002', 'Hand Wash Refill 750ml', 95, 165, 18, 3, 10, 'pack'],
                ['PRC-5003', 'Aloe Vera Face Wash 100ml', 85, 165, 18, 34, 10, 'pcs'],
                ['PRC-5004', 'Neem Bath Soap Pack (4)', 110, 185, 18, 42, 12, 'pack'],
                ['PRC-5005', 'Toothpaste Mint 150g', 60, 110, 18, 58, 15, 'pcs'],
                ['PRC-5006', 'Soft Bristle Toothbrush (3)', 55, 115, 18, 44, 12, 'pack'],
                ['PRC-5007', 'Coconut Hair Oil 200ml', 72, 125, 18, 38, 10, 'pcs'],
                ['PRC-5008', 'Body Lotion Moisturizing 400ml', 165, 299, 18, 22, 8, 'pcs'],
                ['PRC-5009', 'Sunscreen SPF 50 Gel 50g', 195, 360, 18, 16, 8, 'pcs'],
                ['PRC-5010', 'Hand Sanitizer 500ml', 90, 175, 18, 36, 10, 'pcs'],
                ['PRC-5011', 'Lip Balm Shea Butter', 55, 120, 18, 40, 10, 'pcs'],
                ['PRC-5012', 'Wet Wipes Aloe (72 pcs)', 68, 130, 18, 32, 10, 'pack'],
                ['PRC-5013', 'Talcum Powder Fresh 200g', 62, 115, 18, 29, 10, 'pcs'],
                ['PRC-5014', 'Shaving Foam Classic 200ml', 110, 210, 18, 18, 6, 'pcs'],
                ['PRC-5015', 'Deodorant Spray 150ml', 125, 240, 18, 26, 8, 'pcs'],
            ],
        ];

        $categories = ProductCategory::all();
        $totalAdded = 0;

        foreach ($categories as $category) {
            $slug = Str::slug($category->name);
            $existingCount = Product::where('category_id', $category->id)->count();

            if ($existingCount >= self::TARGET_PER_CATEGORY) {
                if ($this->command) {
                    $this->command->info("Category '{$category->name}' already has {$existingCount} products.");
                }
                continue;
            }

            $addedForCategory = 0;

            // 1. Insert curated items for standard categories.
            if (isset($catalog[$slug])) {
                foreach ($catalog[$slug] as [$code, $name, $purchase, $selling, $tax, $stock, $threshold, $unit]) {
                    if ($existingCount + $addedForCategory >= self::TARGET_PER_CATEGORY) {
                        break;
                    }

                    $product = Product::firstOrCreate(
                        ['code' => $code],
                        [
                            'category_id' => $category->id,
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

                    if ($product->wasRecentlyCreated) {
                        $this->recordOpeningMovement($product, $stock, $purchase);
                        $addedForCategory++;
                    }
                }
            }

            // 2. For ANY custom category (or if still below 15), fill remaining slots cleanly.
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $category->name) ?: 'CAT', 0, 3));
            $seq = 1;

            while ($existingCount + $addedForCategory < self::TARGET_PER_CATEGORY) {
                $code = sprintf('%s-%04d', $prefix, 6000 + $seq);
                $itemNumber = $existingCount + $addedForCategory + 1;
                $seq++;

                if (Product::where('code', $code)->exists()) {
                    continue;
                }

                $selling = round(100 + (($seq * 47) % 900) + 0.00, 2);
                $purchase = round($selling * 0.65, 2);
                $stock = 10 + (($seq * 7) % 40);
                $tax = [0, 5, 12, 18][$seq % 4];

                $product = Product::create([
                    'category_id' => $category->id,
                    'name' => "{$category->name} Item {$itemNumber}",
                    'code' => $code,
                    'purchase_price' => $purchase,
                    'unit_price' => $selling,
                    'tax_percentage' => $tax,
                    'opening_stock' => $stock,
                    'stock_on_hand' => $stock,
                    'low_stock_threshold' => 10,
                    'unit_of_measure' => 'pcs',
                    'is_active' => true,
                ]);

                $this->recordOpeningMovement($product, $stock, $purchase);
                $addedForCategory++;
            }

            $totalAdded += $addedForCategory;
            if ($this->command) {
                $finalCount = $existingCount + $addedForCategory;
                $this->command->info("Category '{$category->name}': added {$addedForCategory} (total: {$finalCount}).");
            }
        }

        if ($this->command) {
            $this->command->info("Done! Total new products added: {$totalAdded}.");
        }
    }

    private function recordOpeningMovement(Product $product, int $stock, float $purchasePrice): void
    {
        if ($stock <= 0) {
            return;
        }

        StockMovement::create([
            'product_id' => $product->id,
            'type' => 'opening',
            'quantity_change' => $stock,
            'stock_before' => 0,
            'stock_after' => $stock,
            'unit_cost' => $purchasePrice,
            'reference_type' => 'product_opening',
            'reference_id' => $product->id,
            'note' => 'Initial opening stock from Category15ProductsSeeder',
        ]);
    }
}
