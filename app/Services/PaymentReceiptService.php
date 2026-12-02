<?php

namespace App\Services;

use App\Mail\PaymentReceiptMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentReceiptService
{
    public function send(
        int $billingId,
        float $paymentAmount,
        ?string $referenceNumber = null,
        ?array $paymentBreakdown = null,
    ): bool
    {
        $billing = DB::table('billings')
            ->join('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->join('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'tenants.tenant_email', 'rooms.room_number')
            ->where('billings.billing_id', $billingId)
            ->first();

        if (! $billing) {
            return false;
        }

        $billingTotal = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others;
        $monthlyRemainingBalance = round(max(0, $billingTotal - (float) $billing->amount_paid), 2);
        $overallRemainingBalance = DB::table('billings')
            ->where('tenant_id', $billing->tenant_id)
            ->get(['rent_amount', 'water_bill', 'electricity_bill', 'others', 'amount_paid'])
            ->sum(fn (object $tenantBilling): float => max(0, (float) $tenantBilling->rent_amount + (float) $tenantBilling->water_bill + (float) $tenantBilling->electricity_bill + (float) $tenantBilling->others - (float) $tenantBilling->amount_paid));

        try {
            Mail::to($billing->tenant_email)->send(new PaymentReceiptMail(
                billing: $billing,
                paymentAmount: $paymentAmount,
                monthlyRemainingBalance: $monthlyRemainingBalance,
                overallRemainingBalance: (float) $overallRemainingBalance,
                referenceNumber: $referenceNumber,
                paymentBreakdown: $paymentBreakdown,
            ));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Payment receipt email could not be sent.', [
                'billing_id' => $billingId,
                'tenant_id' => $billing->tenant_id,
                'exception' => $exception,
            ]);

            return false;
        }
    }
}
