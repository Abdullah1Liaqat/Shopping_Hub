<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class TrackingCodes extends Mailable
{
    public function __construct(public Collection $orders)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your order tracking codes');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.tracking-codes');
    }
}