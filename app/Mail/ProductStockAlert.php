<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductStockAlert extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public string $productName,
        public string $alertType,
        public int $stock,
        public int $threshold,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->alertType === 'out_of_stock'
                ? 'Out of stock: '.$this->productName
                : 'Low stock: '.$this->productName,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.product-stock-alert',
        );
    }
}
