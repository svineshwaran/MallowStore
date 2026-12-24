<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation - {{ $order->order_number }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background: #f3f4f6; padding: 24px;">
    @php
        $shop = $order->business_profile_snapshot ?? [];
        $symbol = $shop['currency_symbol'] ?? '₹';
        $businessName = $shop['business_name'] ?? 'MallowStore';
    @endphp
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin: 0 0 6px; color: #172337;">{{ $businessName }}</h2>
        <p style="margin: 0 0 18px; color: #6b7280; font-size: 13px;">
            {{ $shop['address'] ?? '' }} {{ $shop['city'] ?? '' }} {{ $shop['state'] ?? '' }} {{ $shop['pincode'] ?? '' }}
            @if(!empty($shop['gst_number']))
                <br>GSTIN: {{ $shop['gst_number'] }}
            @endif
        </p>

        <h3 style="margin: 0 0 8px;">Order Confirmation</h3>
        <p style="margin: 0 0 16px;">
            Hello <strong>{{ $order->customer->name }}</strong>,<br>
            Thank you for your purchase! Your invoice <strong>{{ $order->order_number }}</strong> has been generated.
        </p>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 14px;">
            <thead>
                <tr style="background: #f3f4f6;">
                    <th style="text-align: left; padding: 8px; border: 1px solid #e5e7eb;">Item</th>
                    <th style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">Qty</th>
                    <th style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">Price</th>
                    <th style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">Tax</th>
                    <th style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td style="padding: 8px; border: 1px solid #e5e7eb;">
                        {{ $item->product_name ?? ($item->product->name ?? 'Item') }}
                        @if($item->product_code)
                            <br><span style="font-size: 11px; color: #6b7280;">{{ $item->product_code }}</span>
                        @endif
                    </td>
                    <td style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">{{ $item->quantity }}</td>
                    <td style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">{{ $symbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">{{ $symbol }}{{ number_format((float) $item->tax_amount, 2) }} ({{ number_format((float) $item->tax_percentage, 2) }}%)</td>
                    <td style="text-align: right; padding: 8px; border: 1px solid #e5e7eb;">{{ $symbol }}{{ number_format((float) $item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table style="width: 260px; margin-left: auto; font-size: 14px;">
            <tr>
                <td style="padding: 4px 0; color: #6b7280;">Subtotal:</td>
                <td style="text-align: right; padding: 4px 0;">{{ $symbol }}{{ number_format((float) $order->subtotal, 2) }}</td>
            </tr>
            @if((float) $order->discount_amount > 0)
            <tr>
                <td style="padding: 4px 0; color: #6b7280;">Discount:</td>
                <td style="text-align: right; padding: 4px 0; color: #dc2626;">-{{ $symbol }}{{ number_format((float) $order->discount_amount, 2) }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding: 4px 0; color: #6b7280;">Tax:</td>
                <td style="text-align: right; padding: 4px 0;">{{ $symbol }}{{ number_format((float) $order->tax_amount, 2) }}</td>
            </tr>
            <tr style="font-weight: bold; font-size: 16px; border-top: 2px solid #172337;">
                <td style="padding: 8px 0 4px;">Grand Total:</td>
                <td style="text-align: right; padding: 8px 0 4px;">{{ $symbol }}{{ number_format((float) $order->grand_total, 2) }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; color: #6b7280;">Paid ({{ strtoupper($order->payment_status) }}):</td>
                <td style="text-align: right; padding: 2px 0;">{{ $symbol }}{{ number_format((float) $order->amount_paid, 2) }}</td>
            </tr>
            @if((float) $order->balance_due > 0)
            <tr>
                <td style="padding: 2px 0; color: #dc2626;">Balance Due:</td>
                <td style="text-align: right; padding: 2px 0; color: #dc2626;">{{ $symbol }}{{ number_format((float) $order->balance_due, 2) }}</td>
            </tr>
            @endif
        </table>

        @if(!empty($shop['invoice_footer_text']))
        <p style="margin-top: 24px; padding-top: 12px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; text-align: center;">
            {{ $shop['invoice_footer_text'] }}
        </p>
        @endif
    </div>
</body>
</html>
