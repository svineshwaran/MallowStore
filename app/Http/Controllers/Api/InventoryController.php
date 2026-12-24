<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function lowStock(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'threshold' => ['sometimes', 'integer', 'min:0'],
        ]);

        $threshold = array_key_exists('threshold', $validated)
            ? (int) $validated['threshold']
            : null;

        $products = $inventoryService->getLowStockProducts($threshold);

        return response()->json([
            'success' => true,
            'message' => 'Low stock products retrieved successfully',
            'threshold' => $threshold,
            'total' => $products->count(),
            'data' => $products,
        ]);
    }

    public function movements(Request $request, InventoryService $inventoryService)
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $movements = $inventoryService->getMovements(
            $request->only(['product_id', 'type', 'from_date', 'to_date']),
            $perPage
        );

        return response()->json([
            'success' => true,
            'message' => 'Stock movements retrieved successfully',
            'data' => $movements,
        ]);
    }

    public function adjust(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'type' => ['required', Rule::in(['purchase_in', 'adjustment_in', 'adjustment_out', 'return'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $movement = $inventoryService->adjustStock(
            (int) $validated['product_id'],
            $validated['type'],
            (int) $validated['quantity'],
            $validated['note'] ?? null,
            isset($validated['unit_cost']) ? (string) $validated['unit_cost'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Stock adjusted successfully',
            'data' => $movement->load('product'),
        ], 201);
    }
}
