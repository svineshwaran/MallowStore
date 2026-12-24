<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Display paginated invoices/orders with optional search & filters.
     */
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items.product', 'payments']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('from_date')) {
            $query->whereRaw('COALESCE(invoice_date, DATE(created_at)) >= ?', [$request->from_date]);
        }

        if ($request->filled('to_date')) {
            $query->whereRaw('COALESCE(invoice_date, DATE(created_at)) <= ?', [$request->to_date]);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $orders = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'data' => $orders,
        ]);
    }

    /**
     * Create a new invoice/order. Duplicate product lines are allowed and
     * aggregated safely inside OrderService while holding row locks.
     */
    public function store(Request $request, OrderService $orderService)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'required_without:customer_email', 'integer', 'exists:customers,id'],
            'customer_email' => ['nullable', 'required_without:customer_id', 'email', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_mobile' => ['nullable', 'string', 'max:20'],
            'invoice_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'discount_type' => ['nullable', Rule::in(['fixed', 'percentage'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(['cash', 'upi', 'card', 'bank_transfer'])],
            'payment_status' => ['nullable', Rule::in(['paid', 'partial', 'unpaid'])],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = $orderService->createOrder($validated);

        return response()->json([
            'success' => true,
            'message' => 'Order created successfully',
            'data' => $order,
        ], 201);
    }

    /**
     * Display a specific invoice/order.
     */
    public function show(string $id)
    {
        $order = Order::with(['customer', 'items.product', 'payments'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Order retrieved successfully',
            'data' => $order,
        ]);
    }

    /**
     * Record a follow-up payment on an unpaid or partial invoice.
     */
    public function recordPayment(Request $request, string $id, OrderService $orderService)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(['cash', 'upi', 'card', 'bank_transfer'])],
            'payment_date' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $orderService->recordPayment($order, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'data' => $updated,
        ]);
    }

    /**
     * Render a printable A4 Tax Invoice view (Print / Save as PDF in browser).
     */
    public function printInvoice(string $id)
    {
        $order = Order::with(['customer', 'items.product', 'payments'])->findOrFail($id);
        $businessProfile = BusinessProfile::first();

        return view('invoices.print', [
            'order' => $order,
            'businessProfile' => $businessProfile,
        ]);
    }
}
