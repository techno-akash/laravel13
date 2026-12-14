<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailables\Content;

class PaymentReceivedMail extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'Payment received for order #'.$this->order->id;
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return $this->markdownContent('emails.orders.payment-received', ['order' => $this->order]);
    }
}
