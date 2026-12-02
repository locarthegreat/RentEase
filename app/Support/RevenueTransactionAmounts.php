<?php

namespace App\Support;

use Illuminate\Support\Collection;

class RevenueTransactionAmounts
{
    public static function annotate(Collection $transactions): Collection
    {
        return $transactions->map(function (object $transaction): object {
            $amount = round((float) ($transaction->amount ?? 0), 2);
            $isUnusedAdvanceDeposit = ($transaction->advance_payment_id ?? null) !== null
                && ($transaction->billing_id ?? null) === null;

            $transaction->revenue_amount = $isUnusedAdvanceDeposit ? 0.0 : $amount;

            return $transaction;
        });
    }
}
