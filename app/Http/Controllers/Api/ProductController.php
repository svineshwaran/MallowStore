<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock_on_hand', '<', 'low_stock_threshold');
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $products = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products,
        ]);
    }

    public function lowStock(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'threshold' => ['sometimes', 'integer', 'min:0'],
        ]);

        $threshold = array_key_exists('threshold', $validated)
            ? (int) $validated['threshold']
            : 10;

        $products = $inventoryService->getLowStockProducts($threshold);

        return response()->json([
            'success' => true,
            'message' => 'Low stock products retrieved successfully',
            'threshold' => $threshold,
            'total' => $products->count(),
            'data' => $products,
        ]);
    }

    public function store(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:products,code'],
            'purchase_price' => ['sometimes', 'numeric', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'opening_stock' => ['sometimes', 'integer', 'min:0'],
            'stock_on_hand' => ['sometimes', 'integer', 'min:0'],
            'low_stock_threshold' => ['sometimes', 'integer', 'min:0'],
            'unit_of_measure' => ['sometimes', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $openingStock = isset($validated['opening_stock'])
            ? (int) $validated['opening_stock']
            : (int) ($validated['stock_on_hand'] ?? 0);

        $validated['opening_stock'] = $openingStock;
        $validated['stock_on_hand'] = isset($validated['stock_on_hand'])
            ? (int) $validated['stock_on_hand']
            : $openingStock;
        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;
        $validated['low_stock_threshold'] = $validated['low_stock_threshold'] ?? 10;
        $validated['unit_of_measure'] = $validated['unit_of_measure'] ?? 'pcs';

        $product = DB::transaction(function () use ($validated, $inventoryService) {
            $created = Product::create($validated);

            if ($created->stock_on_hand > 0) {
                $inventoryService->recordOpeningStock(
                    $created,
                    (int) $created->stock_on_hand,
                    (string) $created->purchase_price,
                    'Initial opening stock on product creation'
                );
            }

            return $created->load('category');
        });

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    public function show(string $id)
    {
        $product = Product::with(['category', 'stockMovements' => function ($q) {
            $q->latest()->limit(25);
        }])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $product,
        ]);
    }

    public function update(Request $request, string $id, InventoryService $inventoryService)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'code')->ignore($product->id),
            ],
            'purchase_price' => ['sometimes', 'numeric', 'min:0'],
            'unit_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'tax_percentage' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'opening_stock' => ['sometimes', 'integer', 'min:0'],
            'stock_on_hand' => ['sometimes', 'required', 'integer', 'min:0'],
            'low_stock_threshold' => ['sometimes', 'integer', 'min:0'],
            'unit_of_measure' => ['sometimes', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($product, $validated, $inventoryService) {
            $oldStock = (int) $product->stock_on_hand;
            $hasStockUpdate = array_key_exists('stock_on_hand', $validated);
            $newStock = $hasStockUpdate ? (int) $validated['stock_on_hand'] : $oldStock;

            // Update non-stock fields first; handle stock diff via InventoryService ledger.
            $nonStockData = $validated;
            unset($nonStockData['stock_on_hand']);
            $product->update($nonStockData);

            if ($hasStockUpdate && $newStock !== $oldStock) {
                $diff = $newStock - $oldStock;
                $inventoryService->adjustStock(
                    $product->id,
                    $diff > 0 ? 'adjustment_in' : 'adjustment_out',
                    abs($diff),
                    'Stock updated from product edit form',
                    (string) $product->purchase_price,
                    'product_edit',
                    $product->id
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    public function image(string $id)
    {
        $product = Product::findOrFail($id);

        if (! $product->image_path || ! Storage::disk('public')->exists($product->image_path)) {
            abort(404);
        }

        $fullPath = Storage::disk('public')->path($product->image_path);
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $mime = $mimeMap[$ext] ?? (mime_content_type($fullPath) ?: 'application/octet-stream');

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function uploadImage(Request $request, string $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $path = $request->file('image')->store('products', 'public');
        $product->image_path = $path;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Product image uploaded successfully',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    public function deleteImage(string $id)
    {
        $product = Product::findOrFail($id);

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->image_path = null;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Product image removed successfully',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        if ($product->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Product cannot be deleted because it is already used in orders.',
            ], 409);
        }

        if ($product->stockMovements()->exists()) {
            $product->stockMovements()->delete();
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }
}
