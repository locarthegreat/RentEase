<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class PreventMailFlooding
{
    private const MAX_SENDS_PER_RECIPIENT = 5;

    private const WINDOW_SECONDS = 600;

    public function handle(MessageSending $event): ?bool
    {
        $recipients = [];

        foreach (array_merge(
            $event->message->getTo(),
            $event->message->getCc(),
            $event->message->getBcc(),
        ) as $address) {
            $email = strtolower($address->getAddress());
            $recipients[$email] = $this->limiterKey($email);
        }

        foreach ($recipients as $email => $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_SENDS_PER_RECIPIENT)) {
                if (RateLimiter::attempt(
                    $key.':blocked-log',
                    1,
                    static fn (): bool => true,
                    self::WINDOW_SECONDS,
                )) {
                    Log::warning('Outgoing email blocked by the per-recipient rate limit.', [
                        'recipient_hash' => hash('sha256', $email),
                        'limit' => self::MAX_SENDS_PER_RECIPIENT,
                        'window_seconds' => self::WINDOW_SECONDS,
                    ]);
                }

                throw new RuntimeException('This email was blocked by the sending rate limit. Please wait before sending again.');
            }
        }

        foreach ($recipients as $key) {
            RateLimiter::hit($key, self::WINDOW_SECONDS);
        }

        return null;
    }

    private function limiterKey(string $email): string
    {
        return 'outgoing-mail:recipient:'.hash('sha256', $email);
    }
}
