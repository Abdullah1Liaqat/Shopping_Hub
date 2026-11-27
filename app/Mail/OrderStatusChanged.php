<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderStatusChanged extends Mailable
{
    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->order->status) {
            'dispatched' => 'Your order is on its way',
            'delivered' => 'Your order has been delivered',
            default => 'Your order has been cancelled',
        };

        return new Envelope(subject: $subject . ' (' . $this->order->tracking_code . ')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.order-status');
    }
}