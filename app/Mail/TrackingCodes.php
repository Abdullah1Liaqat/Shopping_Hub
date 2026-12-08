<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class TrackingCodes extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Collection $orders) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your order tracking codes');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.tracking-codes');
    }
}
