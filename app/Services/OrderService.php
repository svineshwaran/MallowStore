<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create a new invoice/order safely inside a DB transaction with row locking,
     * BCMath HALF_UP calculations, discount pro-rating, payment tracking,
     * historical snapshots, and stock movement ledger entries.
     */
    public function createOrder(array $data): Order
    {
        $order = DB::transaction(function () use ($data) {
            // 0. Resolve customer from customer_id OR customer_email (+ name for new customers).
            if (! empty($data['customer_id'])) {
                $customerId = (int) $data['customer_id'];
            } else {
                $email = strtolower(trim((string) ($data['customer_email'] ?? '')));
                $customer = Customer::where('email', $email)->first();

                if (! $customer) {
                    $name = trim((string) ($data['customer_name'] ?? ''));
                    if ($name === '') {
                        throw ValidationException::withMessages([
                            'customer_name' => ['Customer name is required for a new email address.'],
                        ]);
                    }

                    $customer = Customer::create([
                        'name' => $name,
                        'email' => $email,
                        'mobile' => ! empty($data['customer_mobile']) ? trim((string) $data['customer_mobile']) : null,
                        'is_active' => true,
                    ]);
                }

                $customerId = $customer->id;
            }

            // 1. Aggregate duplicate product lines in the same order.
            $quantities = [];
            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
            }

            if (empty($quantities)) {
                throw ValidationException::withMessages([
                    'items' => ['At least one product line is required.'],
                ]);
            }

            // 2. Sort IDs to enforce consistent lock order and prevent deadlocks.
            ksort($quantities);

            // 3. Lock product rows to prevent overselling across concurrent counters.
            $products = Product::whereIn('id', array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages([
                    'items' => ['One or more selected products do not exist.'],
                ]);
            }

            // 4. Validate available stock for every product before deducting any stock.
            $lineDrafts = [];
            $orderSubtotal = '0.00';

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'items' => ["Invalid quantity for product {$product->name}."],
                    ]);
                }

                if ((int) $product->stock_on_hand < $quantity) {
                    throw new InsufficientStockException(
                        $product->id,
                        $product->name,
                        (int) $product->stock_on_hand,
                        $quantity
                    );
                }

                $unitPrice = Money::format($product->unit_price);
                $lineSubtotal = Money::round(Money::mul($unitPrice, $quantity));
                $orderSubtotal = Money::add($orderSubtotal, $lineSubtotal, Money::SCALE);

                $lineDrafts[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'purchase_price' => Money::format($product->purchase_price ?? 0),
                    'tax_percentage' => Money::format($product->tax_percentage ?? 0),
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            // 5. Calculate order-level discount (percentage or fixed), capped at subtotal.
            $discountType = $data['discount_type'] ?? null;
            $discountValue = Money::format($data['discount_value'] ?? 0);
            $orderDiscount = '0.00';

            if ($discountType === 'percentage' && Money::compare($discountValue, '0') > 0) {
                if (Money::compare($discountValue, '100') > 0) {
                    throw ValidationException::withMessages([
                        'discount_value' => ['Percentage discount cannot exceed 100%.'],
                    ]);
                }
                $orderDiscount = Money::round(
                    Money::div(Money::mul($orderSubtotal, $discountValue), '100')
                );
            } elseif ($discountType === 'fixed' && Money::compare($discountValue, '0') > 0) {
                if (Money::compare($discountValue, $orderSubtotal) > 0) {
                    throw ValidationException::withMessages([
                        'discount_value' => ['Discount cannot exceed the order subtotal.'],
                    ]);
                }
                $orderDiscount = Money::format($discountValue);
            } else {
                $discountType = null;
                $discountValue = '0.00';
            }

            // 6. Pro-rate discount across lines and compute exact GST tax & totals.
            $remainingDiscount = $orderDiscount;
            $orderTax = '0.00';
            $orderItems = [];
            $stockUpdates = [];
            $lineCount = count($lineDrafts);

            foreach ($lineDrafts as $index => $draft) {
                $isLast = ($index === $lineCount - 1);
                $lineSubtotal = $draft['line_subtotal'];

                if (Money::compare($orderDiscount, '0') > 0 && Money::compare($orderSubtotal, '0') > 0) {
                    if ($isLast) {
                        $lineDiscount = $remainingDiscount;
                    } else {
                        $ratio = Money::div($lineSubtotal, $orderSubtotal);
                        $lineDiscount = Money::round(Money::mul($orderDiscount, $ratio));
                        if (Money::compare($lineDiscount, $remainingDiscount) > 0) {
                            $lineDiscount = $remainingDiscount;
                        }
                        $remainingDiscount = Money::sub($remainingDiscount, $lineDiscount, Money::SCALE);
                    }
                } else {
                    $lineDiscount = '0.00';
                }

                $taxableAmount = Money::sub($lineSubtotal, $lineDiscount, Money::SCALE);
                if (Money::compare($taxableAmount, '0') < 0) {
                    $taxableAmount = '0.00';
                }

                $lineTax = Money::round(
                    Money::div(Money::mul($taxableAmount, $draft['tax_percentage']), '100')
                );
                $lineTotal = Money::add($taxableAmount, $lineTax, Money::SCALE);

                $orderTax = Money::add($orderTax, $lineTax, Money::SCALE);

                /** @var Product $product */
                $product = $draft['product'];

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->code,
                    'unit_of_measure' => $product->unit_of_measure ?: 'pcs',
                    'quantity' => $draft['quantity'],
                    'unit_price' => $draft['unit_price'],
                    'purchase_price' => $draft['purchase_price'],
                    'tax_percentage' => $draft['tax_percentage'],
                    'subtotal' => $lineSubtotal,
                    'discount_amount' => $lineDiscount,
                    'tax_amount' => $lineTax,
                    'total' => $lineTotal,
                ];

                $stockUpdates[] = [
                    'product' => $product,
                    'quantity' => $draft['quantity'],
                ];
            }

            $netSubtotal = Money::sub($orderSubtotal, $orderDiscount, Money::SCALE);
            $grandTotal = Money::add($netSubtotal, $orderTax, Money::SCALE);

            // 7. Determine payment status, paid amount, and balance due.
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $requestedStatus = $data['payment_status'] ?? 'paid';

            if ($requestedStatus === 'unpaid') {
                $amountPaid = '0.00';
                $balanceDue = $grandTotal;
                $paymentStatus = Money::compare($grandTotal, '0') === 0 ? 'paid' : 'unpaid';
            } elseif ($requestedStatus === 'partial') {
                $amountPaid = Money::format($data['amount_paid'] ?? 0);
                if (Money::compare($amountPaid, '0') <= 0) {
                    throw ValidationException::withMessages([
                        'amount_paid' => ['Partial payment amount must be greater than zero.'],
                    ]);
                }
                if (Money::compare($amountPaid, $grandTotal) >= 0) {
                    $amountPaid = $grandTotal;
                    $balanceDue = '0.00';
                    $paymentStatus = 'paid';
                } else {
                    $balanceDue = Money::sub($grandTotal, $amountPaid, Money::SCALE);
                    $paymentStatus = 'partial';
                }
            } else {
                $amountPaid = $grandTotal;
                $balanceDue = '0.00';
                $paymentStatus = 'paid';
            }

            // 8. Snapshot business profile & generate prefixed invoice number.
            $profile = BusinessProfile::first();
            $prefix = $profile && $profile->invoice_prefix ? strtoupper(trim($profile->invoice_prefix)) : 'INV';
            $invoiceDate = ! empty($data['invoice_date']) ? $data['invoice_date'] : now()->toDateString();
            $orderNumber = $prefix . '-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));

            $order = Order::create([
                'customer_id' => $customerId,
                'order_number' => $orderNumber,
                'invoice_date' => $invoiceDate,
                'subtotal' => $orderSubtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $orderDiscount,
                'tax_amount' => $orderTax,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance_due' => $balanceDue,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'business_profile_snapshot' => $profile ? $profile->toInvoiceSnapshot() : null,
            ]);

            $order->items()->createMany($orderItems);

            // 9. Deduct stock and record stock_movements ledger entries.
            foreach ($stockUpdates as $update) {
                $product = $update['product'];
                $qty = $update['quantity'];
                $before = (int) $product->stock_on_hand;
                $after = $before - $qty;

                $product->stock_on_hand = $after;
                $product->save();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'sale',
                    'quantity_change' => -$qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'unit_cost' => $product->purchase_price,
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'note' => "Sold on invoice {$order->order_number}",
                ]);
            }

            // 10. Record initial payment entry if any amount was collected.
            if (Money::compare($amountPaid, '0') > 0) {
                Payment::create([
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'amount' => $amountPaid,
                    'payment_method' => $paymentMethod,
                    'payment_date' => $invoiceDate,
                    'reference_number' => $data['payment_reference'] ?? null,
                    'note' => $paymentStatus === 'paid' ? 'Full invoice payment' : 'Initial partial payment',
                ]);
            }

            return $order->load([
                'customer',
                'items.product',
                'payments',
            ]);
        }, 3);

        // Dispatched ONLY after the database transaction commits successfully.
        SendOrderConfirmationJob::dispatch($order->id);

        return $order;
    }

    /**
     * Record a follow-up payment on an unpaid or partially paid invoice.
     */
    public function recordPayment(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $balanceDue = Money::format($locked->balance_due);
            if (Money::compare($balanceDue, '0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['This invoice is already fully paid.'],
                ]);
            }

            $amount = Money::format($data['amount'] ?? 0);
            if (Money::compare($amount, '0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment amount must be greater than zero.'],
                ]);
            }
            if (Money::compare($amount, $balanceDue) > 0) {
                throw ValidationException::withMessages([
                    'amount' => ["Payment amount cannot exceed balance due of ₹{$balanceDue}."],
                ]);
            }

            Payment::create([
                'order_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'reference_number' => $data['reference_number'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            $newPaid = Money::add($locked->amount_paid, $amount, Money::SCALE);
            $newBalance = Money::sub($locked->grand_total, $newPaid, Money::SCALE);
            $newStatus = Money::compare($newBalance, '0') <= 0 ? 'paid' : 'partial';

            $locked->amount_paid = $newPaid;
            $locked->balance_due = Money::compare($newBalance, '0') < 0 ? '0.00' : $newBalance;
            $locked->payment_status = $newStatus;
            $locked->payment_method = $data['payment_method'];
            $locked->save();

            return $locked->load(['customer', 'items.product', 'payments']);
        }, 3);
    }
}
