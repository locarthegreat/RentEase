<?php

namespace App\Support;

use Carbon\Carbon;

final class BillingCycleCalculator
{
    /**
     * @param  iterable<string>  $existingBillingDates
     * @return list<string>
     */
    public static function missingDates(?string $moveInDate, Carbon $throughDate, iterable $existingBillingDates): array
    {
        if (! $moveInDate) {
            return [];
        }

        $existingMonths = [];
        foreach ($existingBillingDates as $billingDate) {
            $existingMonths[Carbon::parse($billingDate)->format('Y-m')] = true;
        }

        $firstDueDate = Carbon::parse($moveInDate)->startOfDay()->addDays(30);
        $cutoff = $throughDate->copy()->startOfDay();
        $missingDates = [];
        $dueMonth = $firstDueDate->copy()->startOfMonth();
        $dueDay = $firstDueDate->day;

        while (true) {
            $dueDate = $dueMonth->copy()->day(min($dueDay, $dueMonth->daysInMonth));
            if ($dueDate->gt($cutoff)) {
                break;
            }

            $date = $dueDate->toDateString();
            if (! isset($existingMonths[$dueMonth->format('Y-m')])) {
                $missingDates[] = $date;
            }

            $dueMonth->addMonth();
        }

        return $missingDates;
    }
}
