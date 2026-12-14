<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailables\Content;

class OrderPlacedMail extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'Order #'.$this->order->id.' received';
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return $this->markdownContent('emails.orders.placed', ['order' => $this->order]);
    }
}
