<?php

namespace App\Listeners;

use App\Events\OrderPaymentUpdateEvent;
use App\Models\Order;
use Illuminate\Support\Facades\Schema;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class OrderPaymentUpdateListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OrderPaymentUpdateEvent $event): void
    {
        $orderId = $event->orderId;
        $order = Order::find($orderId);
        $order->payment_method = $event->paymentMethod;
        $order->payment_status = $event->paymentInfo['status'];
        $order->payment_approve_date = now();
        $order->transaction_id = $event->paymentInfo['transaction_id'];
        $order->currency_name = $event->paymentInfo['currency'];

        // Update paid and due amounts when provided (manual gateways)
        if (isset($event->paymentInfo['amount'])) {
            // Only set if columns exist (prevents errors before migration is run)
            if (Schema::hasColumn('orders', 'paid_amount')) {
                $order->paid_amount = (float) $event->paymentInfo['amount'];
            }
            if (Schema::hasColumn('orders', 'due_amount')) {
                $order->due_amount = isset($order->paid_amount)
                    ? max(($order->grand_total - (float) $order->paid_amount), 0)
                    : null;
            }
        }

        $order->save();
    }
}
