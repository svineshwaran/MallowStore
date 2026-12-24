<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public const INBOUND_TYPES = ['opening', 'purchase_in', 'adjustment_in', 'return'];
    public const OUTBOUND_TYPES = ['sale', 'adjustment_out'];

    /**
     * Record opening stock movement when a new product is created with stock > 0.
     */
    public function recordOpeningStock(
        Product $product,
        int $quantity,
        ?string $unitCost = null,
        ?string $note = null,
        ?int $userId = null
    ): ?StockMovement {
        if ($quantity <= 0) {
            return null;
        }

        return StockMovement::create([
            'product_id' => $product->id,
            'type' => 'opening',
            'quantity_change' => $quantity,
            'stock_before' => 0,
            'stock_after' => $quantity,
            'unit_cost' => $unitCost ?? $product->purchase_price,
            'reference_type' => 'product_opening',
            'reference_id' => $product->id,
            'note' => $note ?? 'Initial opening stock',
            'user_id' => $userId,
        ]);
    }

    /**
     * Safely adjust a product's stock using row-level locking inside a transaction.
     */
    public function adjustStock(
        int $productId,
        string $type,
        int $quantity,
        ?string $note = null,
        ?string $unitCost = null,
        ?string $referenceType = 'manual_adjustment',
        ?int $referenceId = null,
        ?int $userId = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        $isInbound = in_array($type, self::INBOUND_TYPES, true);
        $isOutbound = in_array($type, self::OUTBOUND_TYPES, true);

        if (! $isInbound && ! $isOutbound) {
            throw new InvalidArgumentException("Invalid stock movement type: {$type}");
        }

        return DB::transaction(function () use (
            $productId,
            $type,
            $quantity,
            $isOutbound,
            $note,
            $unitCost,
            $referenceType,
            $referenceId,
            $userId
        ) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();

            $before = (int) $product->stock_on_hand;
            $delta = $isOutbound ? -$quantity : $quantity;
            $after = $before + $delta;

            if ($after < 0) {
                throw new InsufficientStockException(
                    $product->id,
                    $product->name,
                    $before,
                    $quantity
                );
            }

            $product->stock_on_hand = $after;
            if ($type === 'purchase_in' && $unitCost !== null) {
                $product->purchase_price = $unitCost;
            }
            $product->save();

            return StockMovement::create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity_change' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'unit_cost' => $unitCost ?? $product->purchase_price,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'user_id' => $userId,
            ]);
        }, 3);
    }

    /**
     * Fetch products below a configurable threshold.
     * When threshold is null, compares each product against its own low_stock_threshold.
     */
    public function getLowStockProducts(?int $threshold = null): Collection
    {
        $query = Product::with('category')->where('is_active', true);

        if ($threshold !== null) {
            $query->where('stock_on_hand', '<', $threshold);
        } else {
            $query->whereColumn('stock_on_hand', '<', 'low_stock_threshold');
        }

        return $query->orderBy('stock_on_hand')->orderBy('name')->get();
    }

    /**
     * Paginated, filterable stock movement ledger.
     */
    public function getMovements(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = StockMovement::with(['product.category'])->latest();

        if (! empty($filters['product_id'])) {
            $query->where('product_id', (int) $filters['product_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->paginate($perPage);
    }
}
