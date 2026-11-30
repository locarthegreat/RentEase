<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BillingCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{billing_id: int, billing_date: string, rent_amount: float, water_bill: float, electricity_bill: float, others: float, others_description: ?string, advance_applied: float, balance_due: float}>  $billings
     */
    public array $billing;

    public function __construct(public object $tenant, public array $billings)
    {
        $this->billing = $billings[0];
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $billingCount = count($this->billings);

        return new Envelope(
            subject: $billingCount === 1
                ? 'Your RentEase billing for '.Carbon::parse($this->billings[0]['billing_date'])->format('F Y')
                : 'Your RentEase billing statements for '.$billingCount.' cycles',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.billings.created-summary',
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
