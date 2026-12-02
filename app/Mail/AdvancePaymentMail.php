<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdvancePaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public object $tenant,
        public float $amount,
        public string $paymentDate,
        public string $referenceNumber,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Advance payment recorded');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.billings.advance-payment');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
