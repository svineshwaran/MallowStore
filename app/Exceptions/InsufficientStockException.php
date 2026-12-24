<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    private int $productId;
    private string $productName;
    private int $availableStock;
    private int $requestedQuantity;

    public function __construct(
        int $productId,
        string $productName,
        int $availableStock,
        int $requestedQuantity
    ) {
        $this->productId = $productId;
        $this->productName = $productName;
        $this->availableStock = $availableStock;
        $this->requestedQuantity = $requestedQuantity;

        parent::__construct("Insufficient stock for product {$productName}");
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }

    public function getRequestedQuantity(): int
    {
        return $this->requestedQuantity;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'product_id' => $this->productId,
            'available_stock' => $this->availableStock,
            'requested_quantity' => $this->requestedQuantity,
        ], 422);
    }
}
