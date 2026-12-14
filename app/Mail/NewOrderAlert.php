<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailables\Content;

class NewOrderAlert extends StoreMailable
{
    public function __construct(public Order $order) {}

    protected function subjectLine(): string
    {
        return 'New order #'.$this->order->id.' waiting in admin';
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return $this->markdownContent('emails.orders.admin-new', [
            'order' => $this->order,
            'adminUrl' => route('admin.orders.show', $this->order),
        ]);
    }
}
