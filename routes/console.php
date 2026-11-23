<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:test {address? : Recipient (defaults to MAIL_FROM_ADDRESS)}', function (?string $address = null) {
    $mailer = (string) config('mail.default');
    $from = (string) config('mail.from.address');

    $this->info('Mailer: '.$mailer);

    if ($mailer === 'log') {
        $this->warn('MAIL_MAILER is "log" — emails are written to laravel.log instead of being sent. Set MAIL_MAILER and credentials in .env.');
    }

    if (in_array($mailer, ['smtp', 'failover'], true)) {
        $this->info(sprintf(
            'SMTP: %s:%s | From: %s',
            config('mail.mailers.smtp.host') ?? '(unset)',
            config('mail.mailers.smtp.port') ?? '(unset)',
            $from !== '' ? $from : '(unset)',
        ));
    }

    $target = $address ?: ($from !== '' ? $from : null);

    if (! $target) {
        $this->error('No recipient. Pass an address (php artisan mail:test you@example.com) or set MAIL_FROM_ADDRESS.');

        return;
    }

    try {
        Mail::raw(
            'RentEase mail test — sent at '.now()->toDateTimeString().' from '.config('app.url').'.',
            fn ($message) => $message->to($target)->subject('[RentEase] Mail configuration test')
        );
    } catch (Throwable $exception) {
        $this->error('Mail test FAILED: '.$exception->getMessage());
        $this->newLine();
        $this->line('Checklist for servers / tunnels / custom domains:');
        $this->line(' - MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME and MAIL_PASSWORD are set in THIS environment (.env or platform dashboard), not just on your laptop.');
        $this->line(' - If MAIL_MAILER=resend/postmark/ses, the sending domain/identity must be verified (Resend only lets unverified accounts email your own address).');
        $this->line(' - The server must allow outbound connections on the SMTP port (587 for Gmail).');
        $this->line(' - If config was cached before the variables were added, run: php artisan config:clear');

        return;
    }

    $this->info("Test email sent to {$target}.");
})->purpose('Send a test email through the configured mailer');
