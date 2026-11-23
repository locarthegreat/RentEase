<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $loginUrl;

    public function __construct(
        public string $adminName,
        public string $email,
        public string $temporaryPassword,
    ) {
        $this->loginUrl = route('admin.login');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), (string) config('mail.from.name')),
            subject: 'Your RentEase administrator login credentials',
            tags: ['admin-credentials'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin-credentials',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
