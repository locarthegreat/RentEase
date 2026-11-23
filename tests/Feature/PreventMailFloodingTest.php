<?php

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mime\Email;

beforeEach(function (): void {
    foreach (['flood@example.test', 'copy@example.test', 'blind@example.test', 'other@example.test', 'unrelated@example.test'] as $email) {
        $key = 'outgoing-mail:recipient:'.hash('sha256', $email);
        RateLimiter::clear($key);
        RateLimiter::clear($key.':blocked-log');
    }
});

test('blocks a recipient after five outgoing emails in ten minutes', function (): void {
    $email = new Email;
    $email->to('flood@example.test');

    foreach (range(1, 5) as $attempt) {
        expect(Event::until(new MessageSending($email)))->toBeNull();
    }

    expect(fn () => Event::until(new MessageSending($email)))
        ->toThrow(RuntimeException::class, 'This email was blocked by the sending rate limit.');
});

test('blocks a sixth directly sent email to the same recipient', function (): void {
    foreach (range(1, 5) as $attempt) {
        Mail::raw('Flood prevention test', function ($message): void {
            $message->to('flood@example.test');
        });
    }

    expect(fn () => Mail::raw('Flood prevention test', function ($message): void {
        $message->to('flood@example.test');
    }))->toThrow(RuntimeException::class, 'This email was blocked by the sending rate limit.');
});

test('applies the limit to cc recipients and resets it after the window', function (): void {
    $email = new Email;
    $email->to('other@example.test')
        ->cc('copy@example.test')
        ->bcc('blind@example.test');

    foreach (range(1, 5) as $attempt) {
        Event::until(new MessageSending($email));
    }

    $copyOnlyEmail = new Email;
    $copyOnlyEmail->to('copy@example.test');

    expect(fn () => Event::until(new MessageSending($copyOnlyEmail)))
        ->toThrow(RuntimeException::class, 'This email was blocked by the sending rate limit.');

    $blindOnlyEmail = new Email;
    $blindOnlyEmail->to('blind@example.test');

    expect(fn () => Event::until(new MessageSending($blindOnlyEmail)))
        ->toThrow(RuntimeException::class, 'This email was blocked by the sending rate limit.');

    $unrelatedEmail = new Email;
    $unrelatedEmail->to('unrelated@example.test');

    expect(Event::until(new MessageSending($unrelatedEmail)))->toBeNull();

    $this->travel(11)->minutes();

    expect(Event::until(new MessageSending($copyOnlyEmail)))->toBeNull();
});
