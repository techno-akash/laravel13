<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailables\Content;

class OrderCancelledMail extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'Your order #'.$this->order->id.' has been cancelled';
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return $this->markdownContent('emails.orders.cancelled', ['order' => $this->order]);
    }
}
