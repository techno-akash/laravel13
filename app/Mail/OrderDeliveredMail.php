<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailables\Content;

class OrderDeliveredMail extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'Your order #'.$this->order->id.' was delivered';
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return $this->markdownContent('emails.orders.delivered', ['order' => $this->order]);
    }
}
