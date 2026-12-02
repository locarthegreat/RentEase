<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayMongoPaymentStatusService
{
    public function __construct(private PaymentReceiptService $paymentReceiptService) {}

    public function confirm(object $payment): bool
    {
        if ($payment->status === 'paid' || ! $payment->paymongo_link_id) {
            return $payment->status === 'paid';
        }

        $secretKey = (string) config('services.paymongo.secret_key');
        if ($secretKey === '') {
            return false;
        }

        try {
            $response = Http::baseUrl((string) config('services.paymongo.base_url'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(20)
                ->withBasicAuth($secretKey, '')
                ->get('/v1/checkout_sessions/'.$payment->paymongo_link_id);
            $response->throw();

            $paidPayment = collect($response->json('data.attributes.payments', []))->first(function (array $paymongoPayment): bool {
                return data_get($paymongoPayment, 'attributes.status') === 'paid';
            });

            if (! $paidPayment) {
                return false;
            }

            $confirmed = DB::table('paymongo_payments')
                ->where('id', $payment->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'paid',
                    'payment_method' => $this->paymentMethod($paidPayment),
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]) === 1;

            if ($confirmed) {
                $paymentMethod = $this->paymentMethod($paidPayment);
                $this->recordTransactionLog($payment, $paymentMethod);
                $this->paymentReceiptService->send(
                    $payment->billing_id,
                    (float) $payment->amount,
                    $payment->reference_number,
                );
            }

            return $confirmed;
        } catch (\Throwable $exception) {
            Log::warning('PayMongo payment status check failed.', [
                'payment_id' => $payment->id,
                'exception' => $exception,
            ]);

            return false;
        }
    }

    public function recordTransactionLog(object $payment, string $paymentMethod, ?string $referenceNumber = null): void
    {
        $billing = DB::table('billings')
            ->where('billing_id', $payment->billing_id)
            ->first();

        if (! $billing) {
            return;
        }

        $total = (float) $billing->rent_amount
            + (float) $billing->water_bill
            + (float) $billing->electricity_bill
            + (float) $billing->others;
        $paidAfterTransaction = (float) $billing->amount_paid;
        if (DB::connection()->getDriverName() !== 'mysql') {
            $paidAfterTransaction += (float) $payment->amount;
            DB::table('billings')->where('billing_id', $payment->billing_id)->update([
                'amount_paid' => $paidAfterTransaction,
                'last_pay_date' => now()->toDateString(),
                'payment_method' => $paymentMethod,
                'status' => $this->billingStatus($paidAfterTransaction, $total, $billing->billing_date),
            ]);
        } else {
            DB::table('billings')->where('billing_id', $payment->billing_id)->update([
                'status' => $this->billingStatus($paidAfterTransaction, $total, $billing->billing_date),
            ]);
        }
        $kind = $paidAfterTransaction >= $total ? 'Full' : 'Partial';
        $method = $paymentMethod ?: 'paymongo';
        $message = $kind.' payment received through '.$method.'.';
        $referenceNumber ??= $payment->reference_number ?? null;

        $transactionLogQuery = DB::table('transaction_log')
            ->where('tenant_id', $payment->tenant_id)
            ->where('billing_id', $payment->billing_id)
            ->where('amount', (float) $payment->amount)
            ->where('message', $message);
        if ($referenceNumber === null) {
            $transactionLogQuery->whereNull('reference_number');
        } else {
            $transactionLogQuery->where('reference_number', $referenceNumber);
        }

        if (! $transactionLogQuery->exists()) {
            DB::table('transaction_log')->insert([
                'tenant_id' => $payment->tenant_id,
                'billing_id' => $payment->billing_id,
                'amount' => $payment->amount,
                'transaction_date' => $payment->paid_at ?? now(),
                'message' => $message,
                'reference_number' => $referenceNumber,
            ]);
        }
    }

    private function paymentMethod(array $payment): string
    {
        $paymentMethod = strtolower((string) (data_get($payment, 'source.type')
            ?? data_get($payment, 'attributes.source.type')
            ?? data_get($payment, 'attributes.payment_method.type')
            ?? ''));

        return match ($paymentMethod) {
            'gcash' => 'gcash',
            'maya', 'paymaya' => 'paymaya',
            'qrph' => 'qrph',
            default => 'paymongo',
        };
    }

    private function billingStatus(float $amountPaid, float $total, string $billingDate): string
    {
        if ($amountPaid >= $total) {
            return 'paid';
        }

        if (Carbon::parse($billingDate)->addDays(7)->isPast()) {
            return 'overdue';
        }

        if ($amountPaid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }
}
