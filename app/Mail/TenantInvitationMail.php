<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Absolute link to the tenant registration page, included in the email.
     */
    public string $registrationUrl;

    public function __construct(public Inquiry $inquiry, public string $code)
    {
        $this->registrationUrl = $this->buildRegistrationUrl();
    }

    /**
     * Build the registration link from the canonical APP_URL domain (Cloudflare
     * tunnel or custom domain) so recipients always get a publicly reachable
     * URL, even when the admin browses the panel from localhost. When APP_URL
     * is unset or still points at localhost (local development), fall back to
     * the host of the current request instead.
     */
    private function buildRegistrationUrl(): string
    {
        $path = route('register', ['invitation' => 1], false);
        $configured = rtrim((string) config('app.url'), '/');
        $configuredHost = $configured !== '' ? (parse_url($configured, PHP_URL_HOST) ?: null) : null;

        if ($configured !== '' && ! self::isLoopbackHost($configuredHost)) {
            return $configured.$path;
        }

        if (! self::isLoopbackHost(request()->getHost())) {
            return request()->root().$path;
        }

        return ($configured !== '' ? $configured : rtrim(url('/'), '/')).$path;
    }

    private static function isLoopbackHost(?string $host): bool
    {
        return $host === null || in_array(strtolower($host), ['localhost', '127.0.0.1', '[::1]', '::1'], true);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), (string) config('mail.from.name')),
            replyTo: [new Address((string) config('mail.from.address'), (string) config('mail.from.name'))],
            tags: ['tenant-invitation'],
            subject: 'Your RentEase tenant registration invitation',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.tenant-invitation',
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
