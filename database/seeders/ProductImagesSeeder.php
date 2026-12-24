<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImagesSeeder extends Seeder
{
    public function run(): void
    {
        $palettes = [
            'electronics' => ['#1d4ed8', '#3b82f6', '#dbeafe', 'CPU'],
            'accessories' => ['#0f766e', '#14b8a6', '#ccfbf1', 'BAG'],
            'stationery' => ['#7c3aed', '#a78bfa', '#ede9fe', 'PEN'],
            'groceries' => ['#15803d', '#22c55e', '#dcfce7', 'GRC'],
            'personal-care' => ['#be185d', '#f472b6', '#fce7f3', 'CARE'],
        ];

        $icons = [
            'electronics' => '<rect x="12" y="14" width="40" height="28" rx="4" fill="none" stroke="white" stroke-width="3"/><path d="M22 48h20M32 42v6" stroke="white" stroke-width="3" stroke-linecap="round"/>',
            'accessories' => '<rect x="16" y="20" width="32" height="28" rx="5" fill="none" stroke="white" stroke-width="3"/><path d="M24 20v-4a8 8 0 0 1 16 0v4" fill="none" stroke="white" stroke-width="3" stroke-linecap="round"/>',
            'stationery' => '<path d="M18 46l6-2 22-22-6-6-22 22-2 6z" fill="none" stroke="white" stroke-width="3" stroke-linejoin="round"/><path d="M36 20l6 6" stroke="white" stroke-width="3"/>',
            'groceries' => '<path d="M14 24h36l-4 22H18L14 24z" fill="none" stroke="white" stroke-width="3" stroke-linejoin="round"/><path d="M22 24l4-10h12l4 10" fill="none" stroke="white" stroke-width="3" stroke-linejoin="round"/>',
            'personal-care' => '<rect x="22" y="20" width="20" height="28" rx="6" fill="none" stroke="white" stroke-width="3"/><path d="M26 20v-4h12v4M32 16v-4M26 12h12" stroke="white" stroke-width="3" stroke-linecap="round"/>',
        ];

        $products = Product::with('category')->get();
        $updated = 0;

        foreach ($products as $product) {
            $slug = $product->category ? Str::slug($product->category->name) : 'default';
            [$c1, $c2, $bg, $tag] = $palettes[$slug] ?? ['#334155', '#64748b', '#e2e8f0', 'ITEM'];
            $icon = $icons[$slug] ?? '<rect x="16" y="16" width="32" height="32" rx="6" fill="none" stroke="white" stroke-width="3"/><circle cx="32" cy="32" r="6" fill="white"/>';

            // Keep existing uploaded raster images (jpg/png/webp) intact!
            if ($product->image_path && ! str_ends_with($product->image_path, '.svg') && Storage::disk('public')->exists($product->image_path)) {
                continue;
            }

            $safeCode = htmlspecialchars($product->code, ENT_QUOTES, 'UTF-8');
            $shortName = Str::limit($product->name, 22, '...');
            $safeName = htmlspecialchars($shortName, ENT_QUOTES, 'UTF-8');
            $initials = htmlspecialchars(strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $product->name) ?: 'PR', 0, 2)), ENT_QUOTES, 'UTF-8');
            $gradId = 'g' . $product->id;

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 240" width="320" height="240">
  <defs>
    <linearGradient id="{$gradId}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$c1}"/>
      <stop offset="100%" stop-color="{$c2}"/>
    </linearGradient>
  </defs>
  <rect width="320" height="240" rx="18" fill="{$bg}"/>
  <circle cx="275" cy="40" r="55" fill="{$c2}" opacity="0.14"/>
  <circle cx="40" cy="210" r="65" fill="{$c1}" opacity="0.10"/>
  <rect x="108" y="34" width="104" height="104" rx="26" fill="url(#{$gradId})"/>
  <g transform="translate(128,54)">{$icon}</g>
  <rect x="16" y="16" width="54" height="22" rx="11" fill="{$c1}" opacity="0.15"/>
  <text x="43" y="31" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="{$c1}">{$initials}</text>
  <text x="160" y="172" text-anchor="middle" font-family="Arial, sans-serif" font-size="17" font-weight="700" fill="#0f172a">{$safeName}</text>
  <text x="160" y="196" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="600" fill="{$c1}">{$safeCode} · {$tag}</text>
</svg>
SVG;

            $filename = 'products/' . Str::slug($product->code) . '.svg';
            Storage::disk('public')->put($filename, $svg);

            $product->image_path = $filename;
            $product->save();
            $updated++;
        }

        if ($this->command) {
            $this->command->info("Product images generated & saved to DB: {$updated} products.");
        }
    }
}
