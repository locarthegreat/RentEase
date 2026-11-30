<?php

use App\Support\BillingCycleCalculator;
use Carbon\Carbon;

test('returns missing calendar months and skips already billed and future months', function (): void {
    $dates = BillingCycleCalculator::missingDates(
        '2026-10-01',
        Carbon::parse('2026-12-01'),
        ['2026-10-31'],
    );

    expect($dates)->toBe(['2026-11-30']);
});

test('treats a month as billed even when its existing billing date differs from the current due date', function (): void {
    $dates = BillingCycleCalculator::missingDates(
        '2026-09-01',
        Carbon::parse('2026-11-30'),
        ['2026-10-31', '2026-11-15'],
    );

    expect($dates)->toBe([]);
});

test('keeps the due day across months and clamps to the last day of shorter months', function (): void {
    $dates = BillingCycleCalculator::missingDates(
        '2026-01-01',
        Carbon::parse('2026-04-30'),
        [],
    );

    expect($dates)->toBe(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30']);
});

test('does not schedule cycles without a move-in date', function (): void {
    expect(BillingCycleCalculator::missingDates(null, Carbon::parse('2026-12-01'), []))->toBe([]);
});
