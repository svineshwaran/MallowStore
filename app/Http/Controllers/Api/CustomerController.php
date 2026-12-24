<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Display all customers with optional search & computed purchase stats.
     */
    public function index(Request $request)
    {
        $query = Customer::query()
            ->withCount('orders')
            ->withSum('orders as total_purchase_amount', 'grand_total')
            ->withSum('orders as total_paid_amount', 'amount_paid')
            ->withSum('orders as outstanding_balance', 'balance_due');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('gst_number', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $customers = $query->latest()->paginate($perPage);

        $customers->getCollection()->transform(function (Customer $c) {
            $c->setAttribute('total_purchase_amount', Money::format($c->total_purchase_amount ?? 0));
            $c->setAttribute('total_paid_amount', Money::format($c->total_paid_amount ?? 0));
            $c->setAttribute('outstanding_balance', Money::format($c->outstanding_balance ?? 0));

            return $c;
        });

        return response()->json([
            'success' => true,
            'message' => 'Customers retrieved successfully',
            'data' => $customers,
        ]);
    }

    /**
     * Legacy query-param endpoint: GET /api/customers/order-history?email=...
     */
    public function orderHistory(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:customers,email'],
        ]);

        return $this->ordersByEmail($validated['email']);
    }

    /**
     * Assignment endpoint: GET /api/customers/{email}/orders
     */
    public function ordersByEmail(string $email)
    {
        $decodedEmail = urldecode($email);

        $customer = Customer::where('email', $decodedEmail)
            ->with([
                'orders' => function ($query) {
                    $query->latest();
                },
                'orders.items.product',
                'orders.payments',
            ])
            ->first();

        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => "Customer with email {$decodedEmail} not found.",
            ], 404);
        }

        $customer->setAttribute('total_purchase_amount', Money::format($customer->orders->sum('grand_total')));
        $customer->setAttribute('total_paid_amount', Money::format($customer->orders->sum('amount_paid')));
        $customer->setAttribute('outstanding_balance', Money::format($customer->orders->sum('balance_due')));

        return response()->json([
            'success' => true,
            'message' => 'Customer order history retrieved successfully',
            'data' => $customer,
        ]);
    }

    /**
     * Create a new customer.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $customer = Customer::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    /**
     * Display a specific customer with purchase summary & order history.
     */
    public function show(string $id)
    {
        $customer = Customer::with([
            'orders' => fn ($q) => $q->latest(),
            'orders.items',
            'payments' => fn ($q) => $q->latest(),
        ])->findOrFail($id);

        $customer->setAttribute('total_purchase_amount', Money::format($customer->orders->sum('grand_total')));
        $customer->setAttribute('total_paid_amount', Money::format($customer->orders->sum('amount_paid')));
        $customer->setAttribute('outstanding_balance', Money::format($customer->orders->sum('balance_due')));

        return response()->json([
            'success' => true,
            'message' => 'Customer retrieved successfully',
            'data' => $customer,
        ]);
    }

    /**
     * Update an existing customer.
     */
    public function update(Request $request, string $id)
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->ignore($customer->id),
            ],
            'mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $customer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $customer->fresh(),
        ]);
    }

    /**
     * Delete a customer (blocked if they have existing orders).
     */
    public function destroy(string $id)
    {
        $customer = Customer::findOrFail($id);

        if ($customer->orders()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Customer cannot be deleted because they have existing orders.',
            ], 409);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ]);
    }
}
