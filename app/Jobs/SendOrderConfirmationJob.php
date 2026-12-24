<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationJob implements ShouldQueue
{
    use Queueable;

    public int $orderId;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
    }

    public function handle(): void
    {
        $order = Order::with([
            'customer',
            'items.product',
        ])->find($this->orderId);

        if (! $order) {
            Log::warning('Order confirmation skipped: order not found.', [
                'order_id' => $this->orderId,
            ]);

            return;
        }

        if ($order->customer && $order->customer->email) {
            Mail::to($order->customer->email)->send(new OrderConfirmationMail($order));
        }

        Log::info('Order confirmation email sent.', [
            'order_number' => $order->order_number,
            'customer_name' => $order->customer ? $order->customer->name : null,
            'customer_email' => $order->customer ? $order->customer->email : null,
            'grand_total' => $order->grand_total,
        ]);
    }
}
