<?php

namespace App\Services;

use App\Mail\NewOrderAlert;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderDeliveredMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderShippedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\StoreMailable;
use App\Models\Order;

class OrderMailer extends TransactionalMailer
{
    public function orderPlaced(Order $order): void
    {
        if (MailSettings::customerEmailsEnabled()) {
            $this->queue(new OrderPlacedMail($order), (string) $order->email, [
                'event' => 'order_placed',
                'order_id' => $order->id,
            ]);
        }

        if (MailSettings::adminEmailsEnabled()) {
            $this->queue(new NewOrderAlert($order), MailSettings::adminRecipients(), [
                'event' => 'new_order_alert',
                'order_id' => $order->id,
            ]);
        }
    }

    public function paymentReceived(Order $order): void
    {
        if (! MailSettings::customerEmailsEnabled()) {
            return;
        }

        $this->queue(new PaymentReceivedMail($order), (string) $order->email, [
            'event' => 'payment_received',
            'order_id' => $order->id,
        ]);
    }

    public function paymentFailed(Order $order): void
    {
        if (! MailSettings::customerEmailsEnabled()) {
            return;
        }

        $this->queue(new PaymentFailedMail($order), (string) $order->email, [
            'event' => 'payment_failed',
            'order_id' => $order->id,
        ]);
    }

    public function shipped(Order $order): void
    {
        $this->sendCustomerUpdate($order, new OrderShippedMail($order), 'order_shipped');
    }

    public function delivered(Order $order): void
    {
        $this->sendCustomerUpdate($order, new OrderDeliveredMail($order), 'order_delivered');
    }

    public function cancelled(Order $order): void
    {
        $this->sendCustomerUpdate($order, new OrderCancelledMail($order), 'order_cancelled');
    }

    private function sendCustomerUpdate(Order $order, StoreMailable $mailable, string $event): void
    {
        if (! MailSettings::customerEmailsEnabled()) {
            return;
        }

        $this->queue($mailable, (string) $order->email, [
            'event' => $event,
            'order_id' => $order->id,
        ]);
    }
}
