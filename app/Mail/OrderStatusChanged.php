<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->order->status) {
            'confirmed' => 'Your order is confirmed',
            'dispatched' => 'Your order is on its way',
            'delivered' => 'Your order has been delivered',
            default => 'Your order has been cancelled',
        };

        return new Envelope(subject: $subject.' ('.$this->order->tracking_code.')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.order-status');
    }
}
