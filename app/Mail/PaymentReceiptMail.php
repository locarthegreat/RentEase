<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public object $billing,
        public float $paymentAmount,
        public float $monthlyRemainingBalance,
        public float $overallRemainingBalance,
        public ?string $referenceNumber = null,
        public ?array $paymentBreakdown = null,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->monthlyRemainingBalance === 0.0
                ? 'Payment received in full for '.Carbon::parse($this->billing->billing_date)->format('F Y')
                : 'Partial payment received for '.Carbon::parse($this->billing->billing_date)->format('F Y'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.billings.payment-receipt',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
