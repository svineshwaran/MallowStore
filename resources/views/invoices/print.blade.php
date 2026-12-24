<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 24px; color: #111827; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 32px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #172337; padding-bottom: 16px; margin-bottom: 20px; gap: 16px; }
        .brand { display: flex; gap: 14px; align-items: center; }
        .logo { max-width: 72px; max-height: 72px; object-fit: contain; }
        h1 { margin: 0; font-size: 24px; color: #172337; }
        .muted { color: #6b7280; font-size: 12px; line-height: 1.5; }
        .inv-meta { text-align: right; font-size: 13px; line-height: 1.6; }
        .bill-to { margin-bottom: 20px; padding: 12px 16px; background: #f9fafb; border-radius: 6px; border: 1px solid #e5e7eb; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
        th { background: #172337; color: #fff; padding: 9px 8px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .num { text-align: right; }
        .totals { width: 290px; margin-left: auto; font-size: 13px; }
        .totals td { border: none; padding: 4px 0; }
        .totals .grand td { border-top: 2px solid #172337; padding-top: 8px; font-size: 16px; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .paid { background: #dcfce7; color: #166534; }
        .partial { background: #fef3c7; color: #92400e; }
        .unpaid { background: #fee2e2; color: #991b1b; }
        .footer { margin-top: 28px; padding-top: 12px; border-top: 1px dashed #d1d5db; text-align: center; font-size: 12px; color: #6b7280; }
        .actions { text-align: right; margin-bottom: 12px; }
        .btn { background: #172337; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: none; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    @php
        $shop = $order->business_profile_snapshot ?? ($businessProfile ? $businessProfile->toInvoiceSnapshot() : []);
        $symbol = $shop['currency_symbol'] ?? '₹';
        $businessName = $shop['business_name'] ?? 'MallowStore';
    @endphp
    <div class="sheet">
        <div class="actions">
            <button class="btn" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <div class="header">
            <div class="brand">
                @if(!empty($shop['logo_path']))
                    <img class="logo" src="{{ url('/api/business-profile/logo') }}" alt="Logo">
                @endif
                <div>
                    <h1>{{ $businessName }}</h1>
                    <div class="muted">
                        @if(!empty($shop['address'])) {{ $shop['address'] }}<br> @endif
                        {{ implode(', ', array_filter([$shop['city'] ?? null, $shop['state'] ?? null, $shop['pincode'] ?? null])) }}
                        @if(!empty($shop['mobile'])) <br>Mobile: {{ $shop['mobile'] }} @endif
                        @if(!empty($shop['email'])) | Email: {{ $shop['email'] }} @endif
                        @if(!empty($shop['gst_number'])) <br><strong>GSTIN:</strong> {{ $shop['gst_number'] }} @endif
                    </div>
                </div>
            </div>
            <div class="inv-meta">
                <div style="font-size: 18px; font-weight: bold; color: #172337;">TAX INVOICE</div>
                <div><strong>Invoice #:</strong> {{ $order->order_number }}</div>
                <div><strong>Date:</strong> {{ $order->invoice_date ? $order->invoice_date->format('d M Y') : $order->created_at->format('d M Y') }}</div>
                <div>
                    <span class="badge {{ $order->payment_status }}">{{ $order->payment_status }}</span>
                </div>
            </div>
        </div>

        <div class="bill-to">
            <strong>Bill To:</strong><br>
            {{ $order->customer->name }}<br>
            @if($order->customer->address) {{ $order->customer->address }}<br> @endif
            @if($order->customer->city || $order->customer->state || $order->customer->pincode)
                {{ implode(', ', array_filter([$order->customer->city, $order->customer->state, $order->customer->pincode])) }}<br>
            @endif
            @if($order->customer->mobile) Mobile: {{ $order->customer->mobile }} &nbsp;|&nbsp; @endif
            Email: {{ $order->customer->email }}
            @if($order->customer->gst_number) <br><strong>GSTIN:</strong> {{ $order->customer->gst_number }} @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Discount</th>
                    <th class="num">Tax</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name ?? ($item->product->name ?? 'Product') }}</strong>
                        <div class="muted">{{ $item->product_code ?? ($item->product->code ?? '') }}</div>
                    </td>
                    <td class="num">{{ $item->quantity }} {{ $item->unit_of_measure ?? '' }}</td>
                    <td class="num">{{ $symbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">{{ $symbol }}{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="num">{{ $symbol }}{{ number_format((float) $item->tax_amount, 2) }}<div class="muted">{{ number_format((float) $item->tax_percentage, 2) }}%</div></td>
                    <td class="num"><strong>{{ $symbol }}{{ number_format((float) $item->total, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="num">{{ $symbol }}{{ number_format((float) $order->subtotal, 2) }}</td>
            </tr>
            @if((float) $order->discount_amount > 0)
            <tr>
                <td>Discount</td>
                <td class="num">-{{ $symbol }}{{ number_format((float) $order->discount_amount, 2) }}</td>
            </tr>
            @endif
            <tr>
                <td>Tax (GST)</td>
                <td class="num">{{ $symbol }}{{ number_format((float) $order->tax_amount, 2) }}</td>
            </tr>
            <tr class="grand">
                <td>Grand Total</td>
                <td class="num">{{ $symbol }}{{ number_format((float) $order->grand_total, 2) }}</td>
            </tr>
            <tr>
                <td>Amount Paid ({{ strtoupper(str_replace('_', ' ', $order->payment_method ?? 'cash')) }})</td>
                <td class="num">{{ $symbol }}{{ number_format((float) $order->amount_paid, 2) }}</td>
            </tr>
            @if((float) $order->balance_due > 0)
            <tr style="color: #991b1b; font-weight: bold;">
                <td>Balance Due</td>
                <td class="num">{{ $symbol }}{{ number_format((float) $order->balance_due, 2) }}</td>
            </tr>
            @endif
        </table>

        @if($order->notes)
        <p style="font-size: 12px; color: #374151;"><strong>Notes:</strong> {{ $order->notes }}</p>
        @endif

        <div class="footer">
            {{ $shop['invoice_footer_text'] ?? 'Thank you for your business!' }}
        </div>
    </div>
</body>
</html>
