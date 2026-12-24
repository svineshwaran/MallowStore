<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Resolve effective invoice date SQL expression (falls back to created_at for legacy rows).
     */
    private function dateExpression(): string
    {
        return 'DATE(COALESCE(orders.invoice_date, orders.created_at))';
    }

    private function monthExpression(string $dateExpr): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return "CAST(strftime('%m', {$dateExpr}) AS INTEGER)";
        }

        return "MONTH({$dateExpr})";
    }

    private function applyDateRange(Builder $query, ?string $fromDate, ?string $toDate): Builder
    {
        $expr = $this->dateExpression();

        if ($fromDate) {
            $query->whereRaw("{$expr} >= ?", [$fromDate]);
        }

        if ($toDate) {
            $query->whereRaw("{$expr} <= ?", [$toDate]);
        }

        return $query;
    }

    private function computeProfitForRange(?string $fromDate, ?string $toDate): array
    {
        $expr = $this->dateExpression();
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled');

        if ($fromDate) {
            $query->whereRaw("{$expr} >= ?", [$fromDate]);
        }
        if ($toDate) {
            $query->whereRaw("{$expr} <= ?", [$toDate]);
        }

        $row = $query->selectRaw('
            COALESCE(SUM(order_items.quantity), 0) as items_sold,
            COALESCE(SUM(order_items.subtotal - order_items.discount_amount), 0) as revenue_ex_tax,
            COALESCE(SUM(order_items.purchase_price * order_items.quantity), 0) as cost_of_goods,
            COALESCE(SUM(order_items.tax_amount), 0) as tax_total,
            COALESCE(SUM(order_items.total), 0) as revenue_inc_tax
        ')->first();

        $revenueExTax = Money::format($row->revenue_ex_tax ?? 0);
        $cogs = Money::format($row->cost_of_goods ?? 0);
        $grossProfit = Money::sub($revenueExTax, $cogs, Money::SCALE);
        $margin = Money::compare($revenueExTax, '0') > 0
            ? Money::round(Money::mul(Money::div($grossProfit, $revenueExTax), '100'))
            : '0.00';

        return [
            'items_sold' => (int) ($row->items_sold ?? 0),
            'revenue_ex_tax' => $revenueExTax,
            'cost_of_goods' => $cogs,
            'tax_total' => Money::format($row->tax_total ?? 0),
            'revenue_inc_tax' => Money::format($row->revenue_inc_tax ?? 0),
            'gross_profit' => $grossProfit,
            'profit_margin_percent' => $margin,
        ];
    }

    /**
     * Full dashboard summary with live KPIs, charts, recent invoices, top products & low stock.
     */
    public function dashboardSummary(?int $threshold = null): array
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->endOfWeek()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();
        $yearEnd = now()->endOfYear()->toDateString();

        $sumFor = function (string $from, string $to): string {
            $total = $this->applyDateRange(
                Order::query()->where('status', '!=', 'cancelled'),
                $from,
                $to
            )->sum('grand_total');

            return Money::format($total);
        };

        $lowStockQuery = Product::with('category')->where('is_active', true);
        if ($threshold !== null) {
            $lowStockQuery->where('stock_on_hand', '<', $threshold);
        } else {
            $lowStockQuery->whereColumn('stock_on_hand', '<', 'low_stock_threshold');
        }
        $lowStockItems = $lowStockQuery->orderBy('stock_on_hand')->limit(10)->get();

        $lowStockCount = Product::where('is_active', true)
            ->when(
                $threshold !== null,
                fn ($q) => $q->where('stock_on_hand', '<', $threshold),
                fn ($q) => $q->whereColumn('stock_on_hand', '<', 'low_stock_threshold')
            )
            ->count();

        // Last 14 days sales trend chart
        $chartStart = now()->subDays(13)->toDateString();
        $expr = $this->dateExpression();
        $dailyRows = DB::table('orders')
            ->where('status', '!=', 'cancelled')
            ->whereRaw("{$expr} >= ?", [$chartStart])
            ->whereRaw("{$expr} <= ?", [$today])
            ->selectRaw("{$expr} as sale_date, COALESCE(SUM(grand_total), 0) as total, COUNT(*) as invoices")
            ->groupByRaw($expr)
            ->pluck('total', 'sale_date');

        $salesChart = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->toDateString();
            $salesChart[] = [
                'date' => $key,
                'label' => $d->format('d M'),
                'total' => Money::format($dailyRows[$key] ?? 0),
            ];
        }

        // Top 5 selling products (all time)
        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', 'cancelled')
            ->selectRaw('
                order_items.product_id,
                COALESCE(MAX(order_items.product_name), MAX(products.name)) as product_name,
                COALESCE(MAX(order_items.product_code), MAX(products.code)) as product_code,
                SUM(order_items.quantity) as total_quantity,
                SUM(order_items.total) as total_revenue,
                SUM((order_items.subtotal - order_items.discount_amount) - (order_items.purchase_price * order_items.quantity)) as total_profit
            ')
            ->groupBy('order_items.product_id')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                return [
                    'product_id' => $row->product_id,
                    'product_name' => $row->product_name,
                    'product_code' => $row->product_code,
                    'total_quantity' => (int) $row->total_quantity,
                    'total_revenue' => Money::format($row->total_revenue),
                    'total_profit' => Money::format($row->total_profit),
                ];
            });

        $recentInvoices = Order::with('customer')
            ->latest()
            ->limit(8)
            ->get();

        $totalOutstanding = Money::format(
            Order::where('status', '!=', 'cancelled')->sum('balance_due')
        );

        return [
            'today_sales' => $sumFor($today, $today),
            'week_sales' => $sumFor($weekStart, $weekEnd),
            'month_sales' => $sumFor($monthStart, $monthEnd),
            'year_sales' => $sumFor($yearStart, $yearEnd),
            'total_products' => Product::where('is_active', true)->count(),
            'total_customers' => Customer::where('is_active', true)->count(),
            'total_invoices' => Order::where('status', '!=', 'cancelled')->count(),
            'low_stock_count' => $lowStockCount,
            'total_outstanding' => $totalOutstanding,
            'month_profit' => $this->computeProfitForRange($monthStart, $monthEnd)['gross_profit'],
            'sales_chart' => $salesChart,
            'top_products' => $topProducts,
            'recent_invoices' => $recentInvoices,
            'low_stock_items' => $lowStockItems,
        ];
    }

    public function dailyReport(?string $date = null): array
    {
        $target = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();

        $orders = $this->applyDateRange(
            Order::with(['customer', 'items'])->where('status', '!=', 'cancelled'),
            $target,
            $target
        )->latest()->get();

        $profit = $this->computeProfitForRange($target, $target);

        $paymentSummary = Payment::whereDate('payment_date', $target)
            ->selectRaw('payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('payment_method')
            ->get()
            ->map(fn ($r) => [
                'payment_method' => $r->payment_method,
                'count' => (int) $r->count,
                'total' => Money::format($r->total),
            ]);

        return [
            'date' => $target,
            'summary' => [
                'total_sales' => Money::format($orders->sum('grand_total')),
                'total_invoices' => $orders->count(),
                'total_items_sold' => $profit['items_sold'],
                'total_tax' => Money::format($orders->sum('tax_amount')),
                'total_discounts' => Money::format($orders->sum('discount_amount')),
                'gross_profit' => $profit['gross_profit'],
                'amount_collected' => Money::format($orders->sum('amount_paid')),
                'balance_due' => Money::format($orders->sum('balance_due')),
            ],
            'payment_summary' => $paymentSummary,
            'invoices' => $orders,
        ];
    }

    public function weeklyReport(?string $startDate = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfWeek();
        $end = $start->copy()->addDays(6);
        $from = $start->toDateString();
        $to = $end->toDateString();

        $expr = $this->dateExpression();
        $dailyRows = DB::table('orders')
            ->where('status', '!=', 'cancelled')
            ->whereRaw("{$expr} >= ?", [$from])
            ->whereRaw("{$expr} <= ?", [$to])
            ->selectRaw("{$expr} as sale_date, COUNT(*) as invoices, COALESCE(SUM(grand_total), 0) as sales, COALESCE(SUM(tax_amount), 0) as tax, COALESCE(SUM(discount_amount), 0) as discounts")
            ->groupByRaw($expr)
            ->get()
            ->keyBy('sale_date');

        $days = [];
        $totalSales = '0.00';
        $totalInvoices = 0;

        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $key = $d->toDateString();
            $row = $dailyRows->get($key);
            $daySales = Money::format($row->sales ?? 0);
            $dayInv = (int) ($row->invoices ?? 0);
            $totalSales = Money::add($totalSales, $daySales, Money::SCALE);
            $totalInvoices += $dayInv;

            $days[] = [
                'date' => $key,
                'label' => $d->format('D, d M'),
                'invoices' => $dayInv,
                'sales' => $daySales,
                'tax' => Money::format($row->tax ?? 0),
                'discounts' => Money::format($row->discounts ?? 0),
            ];
        }

        $profit = $this->computeProfitForRange($from, $to);

        return [
            'from_date' => $from,
            'to_date' => $to,
            'summary' => [
                'total_sales' => $totalSales,
                'total_invoices' => $totalInvoices,
                'total_items_sold' => $profit['items_sold'],
                'total_tax' => $profit['tax_total'],
                'gross_profit' => $profit['gross_profit'],
            ],
            'day_wise_sales' => $days,
            'best_selling_products' => $this->productSalesReport(['from_date' => $from, 'to_date' => $to])['rows']->take(10)->values(),
        ];
    }

    public function monthlyReport(int $year, int $month): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $from = $start->toDateString();
        $to = $end->toDateString();

        $expr = $this->dateExpression();
        $dailyRows = DB::table('orders')
            ->where('status', '!=', 'cancelled')
            ->whereRaw("{$expr} >= ?", [$from])
            ->whereRaw("{$expr} <= ?", [$to])
            ->selectRaw("{$expr} as sale_date, COUNT(*) as invoices, COALESCE(SUM(grand_total), 0) as sales")
            ->groupByRaw($expr)
            ->get()
            ->keyBy('sale_date');

        $days = [];
        for ($day = 1; $day <= $end->day; $day++) {
            $d = Carbon::createFromDate($year, $month, $day);
            $key = $d->toDateString();
            $row = $dailyRows->get($key);
            $days[] = [
                'date' => $key,
                'label' => $d->format('d'),
                'invoices' => (int) ($row->invoices ?? 0),
                'sales' => Money::format($row->sales ?? 0),
            ];
        }

        $ordersStats = $this->applyDateRange(
            Order::query()->where('status', '!=', 'cancelled'),
            $from,
            $to
        )->selectRaw('COUNT(*) as invoices, COALESCE(SUM(grand_total), 0) as revenue, COALESCE(SUM(tax_amount), 0) as tax, COALESCE(SUM(discount_amount), 0) as discounts')->first();

        $profit = $this->computeProfitForRange($from, $to);

        return [
            'year' => $year,
            'month' => $month,
            'month_label' => $start->format('F Y'),
            'summary' => [
                'total_revenue' => Money::format($ordersStats->revenue ?? 0),
                'total_invoices' => (int) ($ordersStats->invoices ?? 0),
                'total_tax' => Money::format($ordersStats->tax ?? 0),
                'total_discounts' => Money::format($ordersStats->discounts ?? 0),
                'total_items_sold' => $profit['items_sold'],
                'cost_of_goods' => $profit['cost_of_goods'],
                'gross_profit' => $profit['gross_profit'],
                'profit_margin_percent' => $profit['profit_margin_percent'],
            ],
            'day_wise_sales' => $days,
            'product_wise_sales' => $this->productSalesReport(['from_date' => $from, 'to_date' => $to])['rows'],
            'customer_wise_sales' => $this->customerSalesReport(['from_date' => $from, 'to_date' => $to])['rows'],
        ];
    }

    public function yearlyReport(int $year): array
    {
        $from = "{$year}-01-01";
        $to = "{$year}-12-31";
        $prevFrom = ($year - 1) . '-01-01';
        $prevTo = ($year - 1) . '-12-31';

        $expr = $this->dateExpression();
        $monthExpr = $this->monthExpression($expr);
        $monthRows = function (string $f, string $t) use ($expr, $monthExpr) {
            return DB::table('orders')
                ->where('status', '!=', 'cancelled')
                ->whereRaw("{$expr} >= ?", [$f])
                ->whereRaw("{$expr} <= ?", [$t])
                ->selectRaw("{$monthExpr} as sale_month, COUNT(*) as invoices, COALESCE(SUM(grand_total), 0) as revenue, COALESCE(SUM(tax_amount), 0) as tax")
                ->groupByRaw($monthExpr)
                ->get()
                ->keyBy('sale_month');
        };

        $currentMonths = $monthRows($from, $to);
        $previousMonths = $monthRows($prevFrom, $prevTo);

        $comparison = [];
        $annualRevenue = '0.00';
        $prevRevenue = '0.00';
        $annualInvoices = 0;
        $annualTax = '0.00';

        for ($m = 1; $m <= 12; $m++) {
            $cur = $currentMonths->get($m);
            $prev = $previousMonths->get($m);
            $cRev = Money::format($cur->revenue ?? 0);
            $pRev = Money::format($prev->revenue ?? 0);
            $cTax = Money::format($cur->tax ?? 0);
            $cInv = (int) ($cur->invoices ?? 0);

            $annualRevenue = Money::add($annualRevenue, $cRev, Money::SCALE);
            $prevRevenue = Money::add($prevRevenue, $pRev, Money::SCALE);
            $annualTax = Money::add($annualTax, $cTax, Money::SCALE);
            $annualInvoices += $cInv;

            $comparison[] = [
                'month' => $m,
                'label' => Carbon::createFromDate($year, $m, 1)->format('M'),
                'current_revenue' => $cRev,
                'previous_revenue' => $pRev,
                'invoices' => $cInv,
                'tax' => $cTax,
            ];
        }

        $growthPercent = Money::compare($prevRevenue, '0') > 0
            ? Money::round(Money::mul(Money::div(Money::sub($annualRevenue, $prevRevenue), $prevRevenue), '100'))
            : (Money::compare($annualRevenue, '0') > 0 ? '100.00' : '0.00');

        $profit = $this->computeProfitForRange($from, $to);

        return [
            'year' => $year,
            'summary' => [
                'annual_revenue' => $annualRevenue,
                'previous_year_revenue' => $prevRevenue,
                'growth_percent' => $growthPercent,
                'total_invoices' => $annualInvoices,
                'annual_tax' => $annualTax,
                'cost_of_goods' => $profit['cost_of_goods'],
                'gross_profit' => $profit['gross_profit'],
                'profit_margin_percent' => $profit['profit_margin_percent'],
            ],
            'month_wise_comparison' => $comparison,
            'best_selling_products' => $this->productSalesReport(['from_date' => $from, 'to_date' => $to])['rows']->take(10)->values(),
        ];
    }

    public function productSalesReport(array $filters = []): array
    {
        $expr = $this->dateExpression();
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', 'cancelled');

        if (! empty($filters['from_date'])) {
            $query->whereRaw("{$expr} >= ?", [$filters['from_date']]);
        }
        if (! empty($filters['to_date'])) {
            $query->whereRaw("{$expr} <= ?", [$filters['to_date']]);
        }

        $rows = $query->selectRaw('
            order_items.product_id,
            COALESCE(MAX(order_items.product_name), MAX(products.name)) as product_name,
            COALESCE(MAX(order_items.product_code), MAX(products.code)) as product_code,
            SUM(order_items.quantity) as quantity_sold,
            SUM(order_items.subtotal - order_items.discount_amount) as revenue_ex_tax,
            SUM(order_items.tax_amount) as tax_total,
            SUM(order_items.total) as revenue_inc_tax,
            SUM(order_items.purchase_price * order_items.quantity) as cost_total
        ')
            ->groupBy('order_items.product_id')
            ->orderByDesc('quantity_sold')
            ->get()
            ->map(function ($r) {
                $revEx = Money::format($r->revenue_ex_tax);
                $cost = Money::format($r->cost_total);
                $profit = Money::sub($revEx, $cost, Money::SCALE);
                $margin = Money::compare($revEx, '0') > 0
                    ? Money::round(Money::mul(Money::div($profit, $revEx), '100'))
                    : '0.00';

                return [
                    'product_id' => $r->product_id,
                    'product_name' => $r->product_name,
                    'product_code' => $r->product_code,
                    'quantity_sold' => (int) $r->quantity_sold,
                    'revenue_ex_tax' => $revEx,
                    'tax_total' => Money::format($r->tax_total),
                    'revenue_inc_tax' => Money::format($r->revenue_inc_tax),
                    'cost_total' => $cost,
                    'profit' => $profit,
                    'margin_percent' => $margin,
                ];
            });

        return ['rows' => $rows];
    }

    public function customerSalesReport(array $filters = []): array
    {
        $expr = $this->dateExpression();
        $query = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->where('orders.status', '!=', 'cancelled');

        if (! empty($filters['from_date'])) {
            $query->whereRaw("{$expr} >= ?", [$filters['from_date']]);
        }
        if (! empty($filters['to_date'])) {
            $query->whereRaw("{$expr} <= ?", [$filters['to_date']]);
        }

        $rows = $query->selectRaw('
            customers.id as customer_id,
            customers.name as customer_name,
            customers.email as customer_email,
            customers.mobile as customer_mobile,
            COUNT(orders.id) as invoice_count,
            COALESCE(SUM(orders.grand_total), 0) as total_purchase,
            COALESCE(SUM(orders.amount_paid), 0) as total_paid,
            COALESCE(SUM(orders.balance_due), 0) as balance_due
        ')
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.mobile')
            ->orderByDesc('total_purchase')
            ->get()
            ->map(fn ($r) => [
                'customer_id' => $r->customer_id,
                'customer_name' => $r->customer_name,
                'customer_email' => $r->customer_email,
                'customer_mobile' => $r->customer_mobile,
                'invoice_count' => (int) $r->invoice_count,
                'total_purchase' => Money::format($r->total_purchase),
                'total_paid' => Money::format($r->total_paid),
                'balance_due' => Money::format($r->balance_due),
            ]);

        return ['rows' => $rows];
    }

    public function stockReport(array $filters = []): array
    {
        $query = Product::with('category');
        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['low_stock_only'])) {
            $query->whereColumn('stock_on_hand', '<', 'low_stock_threshold');
        }

        $products = $query->orderBy('name')->get();
        $totalCostValue = '0.00';
        $totalRetailValue = '0.00';
        $totalUnits = 0;

        $rows = $products->map(function (Product $p) use (&$totalCostValue, &$totalRetailValue, &$totalUnits) {
            $costValue = Money::round(Money::mul($p->purchase_price ?? 0, $p->stock_on_hand));
            $retailValue = Money::round(Money::mul($p->unit_price ?? 0, $p->stock_on_hand));
            $totalCostValue = Money::add($totalCostValue, $costValue, Money::SCALE);
            $totalRetailValue = Money::add($totalRetailValue, $retailValue, Money::SCALE);
            $totalUnits += (int) $p->stock_on_hand;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'category' => $p->category ? $p->category->name : null,
                'unit_of_measure' => $p->unit_of_measure,
                'purchase_price' => Money::format($p->purchase_price ?? 0),
                'selling_price' => Money::format($p->unit_price),
                'stock_on_hand' => (int) $p->stock_on_hand,
                'low_stock_threshold' => (int) $p->low_stock_threshold,
                'is_low_stock' => (int) $p->stock_on_hand < (int) $p->low_stock_threshold,
                'cost_value' => $costValue,
                'retail_value' => $retailValue,
            ];
        });

        return [
            'summary' => [
                'total_products' => $rows->count(),
                'total_units' => $totalUnits,
                'total_cost_value' => $totalCostValue,
                'total_retail_value' => $totalRetailValue,
                'potential_profit' => Money::sub($totalRetailValue, $totalCostValue, Money::SCALE),
            ],
            'rows' => $rows,
        ];
    }

    public function purchaseVsSalesReport(array $filters = []): array
    {
        $from = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to_date'] ?? now()->toDateString();

        $purchaseRow = StockMovement::whereIn('type', ['opening', 'purchase_in'])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->selectRaw('COALESCE(SUM(quantity_change), 0) as units_purchased, COALESCE(SUM(quantity_change * COALESCE(unit_cost, 0)), 0) as purchase_total')
            ->first();

        $salesProfit = $this->computeProfitForRange($from, $to);

        return [
            'from_date' => $from,
            'to_date' => $to,
            'summary' => [
                'units_purchased' => (int) ($purchaseRow->units_purchased ?? 0),
                'purchase_total' => Money::format($purchaseRow->purchase_total ?? 0),
                'units_sold' => $salesProfit['items_sold'],
                'sales_ex_tax' => $salesProfit['revenue_ex_tax'],
                'sales_inc_tax' => $salesProfit['revenue_inc_tax'],
                'cost_of_goods_sold' => $salesProfit['cost_of_goods'],
                'gross_profit' => $salesProfit['gross_profit'],
                'net_cashflow_difference' => Money::sub(
                    $salesProfit['revenue_ex_tax'],
                    Money::format($purchaseRow->purchase_total ?? 0),
                    Money::SCALE
                ),
            ],
        ];
    }

    public function profitReport(array $filters = []): array
    {
        $from = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to_date'] ?? now()->toDateString();

        return [
            'from_date' => $from,
            'to_date' => $to,
            'summary' => $this->computeProfitForRange($from, $to),
            'by_product' => $this->productSalesReport(['from_date' => $from, 'to_date' => $to])['rows'],
        ];
    }

    public function paymentCollectionReport(array $filters = []): array
    {
        $from = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to_date'] ?? now()->toDateString();

        $baseQuery = Payment::whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);

        $byMethod = (clone $baseQuery)
            ->selectRaw('payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('payment_method')
            ->get()
            ->map(fn ($r) => [
                'payment_method' => $r->payment_method,
                'count' => (int) $r->count,
                'total' => Money::format($r->total),
            ]);

        $payments = (clone $baseQuery)
            ->with(['order:id,order_number,grand_total', 'customer:id,name,email,mobile'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return [
            'from_date' => $from,
            'to_date' => $to,
            'total_collected' => Money::format($payments->sum('amount')),
            'by_method' => $byMethod,
            'payments' => $payments,
        ];
    }

    public function outstandingBalanceReport(): array
    {
        $invoices = Order::with('customer:id,name,email,mobile')
            ->where('status', '!=', 'cancelled')
            ->where('balance_due', '>', 0)
            ->orderByDesc('balance_due')
            ->get();

        $byCustomer = $invoices->groupBy('customer_id')->map(function ($group) {
            $customer = $group->first()->customer;
            return [
                'customer_id' => $customer ? $customer->id : null,
                'customer_name' => $customer ? $customer->name : 'Unknown',
                'customer_email' => $customer ? $customer->email : null,
                'customer_mobile' => $customer ? $customer->mobile : null,
                'unpaid_invoices' => $group->count(),
                'total_due' => Money::format($group->sum('balance_due')),
            ];
        })->values();

        return [
            'total_outstanding' => Money::format($invoices->sum('balance_due')),
            'unpaid_invoice_count' => $invoices->count(),
            'by_customer' => $byCustomer,
            'invoices' => $invoices,
        ];
    }
}
