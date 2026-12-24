<?php

use App\Http\Controllers\Api\BusinessProfileController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'MallowStore API is running',
    ]);
});

// Dashboard Summary
Route::get('/dashboard/summary', [ReportController::class, 'dashboard']);

// Business Profile & Logo
Route::get('/business-profile', [BusinessProfileController::class, 'show']);
Route::put('/business-profile', [BusinessProfileController::class, 'update']);
Route::post('/business-profile', [BusinessProfileController::class, 'update']);
Route::get('/business-profile/logo', [BusinessProfileController::class, 'logo']);
Route::post('/business-profile/logo', [BusinessProfileController::class, 'uploadLogo']);
Route::delete('/business-profile/logo', [BusinessProfileController::class, 'deleteLogo']);

// Product Categories
Route::apiResource('categories', ProductCategoryController::class);

// Products (static low-stock route must precede apiResource)
Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
Route::get('/products/{id}/image', [ProductController::class, 'image']);
Route::post('/products/{id}/image', [ProductController::class, 'uploadImage']);
Route::delete('/products/{id}/image', [ProductController::class, 'deleteImage']);
Route::apiResource('products', ProductController::class);

// Customers (static routes must precede apiResource)
Route::get('/customers/order-history', [CustomerController::class, 'orderHistory']);
Route::get('/customers/{email}/orders', [CustomerController::class, 'ordersByEmail']);
Route::apiResource('customers', CustomerController::class);

// Orders / Invoices
Route::get('/orders', [OrderController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::post('/orders/{id}/payments', [OrderController::class, 'recordPayment']);
Route::get('/orders/{id}/print', [OrderController::class, 'printInvoice']);

// Inventory & Stock Movements
Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock']);
Route::get('/inventory/movements', [InventoryController::class, 'movements']);
Route::post('/inventory/adjust', [InventoryController::class, 'adjust']);

// Sales & Financial Reports
Route::prefix('reports')->group(function () {
    Route::get('/daily', [ReportController::class, 'daily']);
    Route::get('/weekly', [ReportController::class, 'weekly']);
    Route::get('/monthly', [ReportController::class, 'monthly']);
    Route::get('/yearly', [ReportController::class, 'yearly']);
    Route::get('/product-sales', [ReportController::class, 'productSales']);
    Route::get('/customer-sales', [ReportController::class, 'customerSales']);
    Route::get('/stock', [ReportController::class, 'stock']);
    Route::get('/purchase-vs-sales', [ReportController::class, 'purchaseVsSales']);
    Route::get('/profit', [ReportController::class, 'profit']);
    Route::get('/payments', [ReportController::class, 'paymentCollection']);
    Route::get('/outstanding', [ReportController::class, 'outstanding']);
    Route::get('/export/{type}', [ReportController::class, 'exportCsv']);
});
