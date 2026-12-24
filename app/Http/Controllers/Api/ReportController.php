<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function dashboard(Request $request, ReportService $reportService)
    {
        $threshold = $request->filled('threshold') ? (int) $request->threshold : null;

        return response()->json([
            'success' => true,
            'message' => 'Dashboard summary retrieved successfully',
            'data' => $reportService->dashboardSummary($threshold),
        ]);
    }

    public function daily(Request $request, ReportService $reportService)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Daily sales report retrieved successfully',
            'data' => $reportService->dailyReport($validated['date'] ?? null),
        ]);
    }

    public function weekly(Request $request, ReportService $reportService)
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Weekly sales report retrieved successfully',
            'data' => $reportService->weeklyReport($validated['start_date'] ?? null),
        ]);
    }

    public function monthly(Request $request, ReportService $reportService)
    {
        $year = (int) $request->input('year', now()->year);
        $month = min(max((int) $request->input('month', now()->month), 1), 12);

        return response()->json([
            'success' => true,
            'message' => 'Monthly sales report retrieved successfully',
            'data' => $reportService->monthlyReport($year, $month),
        ]);
    }

    public function yearly(Request $request, ReportService $reportService)
    {
        $year = (int) $request->input('year', now()->year);

        return response()->json([
            'success' => true,
            'message' => 'Yearly sales report retrieved successfully',
            'data' => $reportService->yearlyReport($year),
        ]);
    }

    public function productSales(Request $request, ReportService $reportService)
    {
        $data = $reportService->productSalesReport($request->only(['from_date', 'to_date']));

        return response()->json([
            'success' => true,
            'message' => 'Product-wise sales report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function customerSales(Request $request, ReportService $reportService)
    {
        $data = $reportService->customerSalesReport($request->only(['from_date', 'to_date']));

        return response()->json([
            'success' => true,
            'message' => 'Customer-wise sales report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function stock(Request $request, ReportService $reportService)
    {
        $data = $reportService->stockReport([
            'category_id' => $request->input('category_id'),
            'low_stock_only' => $request->boolean('low_stock_only'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Stock report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function purchaseVsSales(Request $request, ReportService $reportService)
    {
        $data = $reportService->purchaseVsSalesReport($request->only(['from_date', 'to_date']));

        return response()->json([
            'success' => true,
            'message' => 'Purchase vs sales report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function profit(Request $request, ReportService $reportService)
    {
        $data = $reportService->profitReport($request->only(['from_date', 'to_date']));

        return response()->json([
            'success' => true,
            'message' => 'Profit report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function paymentCollection(Request $request, ReportService $reportService)
    {
        $data = $reportService->paymentCollectionReport($request->only(['from_date', 'to_date']));

        return response()->json([
            'success' => true,
            'message' => 'Payment collection report retrieved successfully',
            'data' => $data,
        ]);
    }

    public function outstanding(ReportService $reportService)
    {
        return response()->json([
            'success' => true,
            'message' => 'Outstanding balance report retrieved successfully',
            'data' => $reportService->outstandingBalanceReport(),
        ]);
    }

    /**
     * Excel-friendly UTF-8 CSV export for all report types.
     */
    public function exportCsv(Request $request, string $type, ReportService $reportService): StreamedResponse
    {
        $filters = $request->only(['date', 'start_date', 'year', 'month', 'from_date', 'to_date', 'category_id', 'low_stock_only']);
        $filename = "mallowstore-{$type}-" . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($type, $filters, $reportService) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel displays ₹ and Tamil characters properly.
            fwrite($out, "\xEF\xBB\xBF");

            switch ($type) {
                case 'daily':
                    $report = $reportService->dailyReport($filters['date'] ?? null);
                    fputcsv($out, ['Invoice #', 'Customer', 'Subtotal (INR)', 'Discount (INR)', 'Tax (INR)', 'Grand Total (INR)', 'Paid (INR)', 'Balance (INR)', 'Payment Status']);
                    foreach ($report['invoices'] as $inv) {
                        fputcsv($out, [$inv->order_number, $inv->customer->name ?? '', $inv->subtotal, $inv->discount_amount, $inv->tax_amount, $inv->grand_total, $inv->amount_paid, $inv->balance_due, $inv->payment_status]);
                    }
                    break;

                case 'product-sales':
                case 'profit':
                    $report = $reportService->productSalesReport($filters);
                    fputcsv($out, ['Product', 'SKU', 'Qty Sold', 'Revenue Ex-Tax (INR)', 'Cost (INR)', 'Tax (INR)', 'Revenue Inc-Tax (INR)', 'Gross Profit (INR)', 'Margin %']);
                    foreach ($report['rows'] as $row) {
                        fputcsv($out, [$row['product_name'], $row['product_code'], $row['quantity_sold'], $row['revenue_ex_tax'], $row['cost_total'], $row['tax_total'], $row['revenue_inc_tax'], $row['profit'], $row['margin_percent']]);
                    }
                    break;

                case 'customer-sales':
                    $report = $reportService->customerSalesReport($filters);
                    fputcsv($out, ['Customer', 'Email', 'Mobile', 'Invoices', 'Total Purchase (INR)', 'Total Paid (INR)', 'Balance Due (INR)']);
                    foreach ($report['rows'] as $row) {
                        fputcsv($out, [$row['customer_name'], $row['customer_email'], $row['customer_mobile'], $row['invoice_count'], $row['total_purchase'], $row['total_paid'], $row['balance_due']]);
                    }
                    break;

                case 'stock':
                case 'low-stock':
                    $report = $reportService->stockReport([
                        'category_id' => $filters['category_id'] ?? null,
                        'low_stock_only' => $type === 'low-stock' || ! empty($filters['low_stock_only']),
                    ]);
                    fputcsv($out, ['Product', 'SKU', 'Category', 'Unit', 'Purchase Price (INR)', 'Selling Price (INR)', 'Stock', 'Threshold', 'Cost Value (INR)', 'Retail Value (INR)', 'Low Stock']);
                    foreach ($report['rows'] as $row) {
                        fputcsv($out, [$row['name'], $row['code'], $row['category'], $row['unit_of_measure'], $row['purchase_price'], $row['selling_price'], $row['stock_on_hand'], $row['low_stock_threshold'], $row['cost_value'], $row['retail_value'], $row['is_low_stock'] ? 'YES' : 'NO']);
                    }
                    break;

                case 'payments':
                    $report = $reportService->paymentCollectionReport($filters);
                    fputcsv($out, ['Date', 'Invoice #', 'Customer', 'Method', 'Amount (INR)', 'Reference', 'Note']);
                    foreach ($report['payments'] as $p) {
                        fputcsv($out, [$p->payment_date ? $p->payment_date->toDateString() : '', $p->order->order_number ?? '', $p->customer->name ?? '', $p->payment_method, $p->amount, $p->reference_number, $p->note]);
                    }
                    break;

                case 'outstanding':
                    $report = $reportService->outstandingBalanceReport();
                    fputcsv($out, ['Invoice #', 'Customer', 'Mobile', 'Grand Total (INR)', 'Paid (INR)', 'Balance Due (INR)', 'Status']);
                    foreach ($report['invoices'] as $inv) {
                        fputcsv($out, [$inv->order_number, $inv->customer->name ?? '', $inv->customer->mobile ?? '', $inv->grand_total, $inv->amount_paid, $inv->balance_due, $inv->payment_status]);
                    }
                    break;

                default:
                    $report = $reportService->yearlyReport((int) ($filters['year'] ?? now()->year));
                    fputcsv($out, ['Month', 'Invoices', 'Current Revenue (INR)', 'Previous Year Revenue (INR)', 'Tax (INR)']);
                    foreach ($report['month_wise_comparison'] as $row) {
                        fputcsv($out, [$row['label'], $row['invoices'], $row['current_revenue'], $row['previous_revenue'], $row['tax']]);
                    }
                    break;
            }

            fclose($out);
        }, 200, $headers);
    }
}
