<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $loginUrl;

    public function __construct(
        public string $tenantName,
        public string $email,
        public string $temporaryPassword,
    ) {
        $this->loginUrl = route('login');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), (string) config('mail.from.name')),
            subject: 'Your RentEase tenant login credentials',
            tags: ['tenant-credentials'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.tenant-credentials',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
