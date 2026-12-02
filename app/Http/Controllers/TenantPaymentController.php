<?php

namespace App\Http\Controllers;

use App\Services\PaymentReceiptService;
use App\Services\PayMongoPaymentStatusService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantPaymentController extends Controller
{
    public function store(Request $request, PayMongoPaymentStatusService $payMongoPaymentStatus): RedirectResponse
    {
        abort_unless($request->user()?->role === 'tenant', 403);

        $validated = $request->validate([
            'billing_id' => ['required', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        $tenant = DB::table('tenants')->where('tenant_email', $request->user()->username)->first();
        abort_unless($tenant, 404);

        $secretKey = (string) config('services.paymongo.secret_key');

        $pendingPayment = DB::table('paymongo_payments')
            ->where('billing_id', $validated['billing_id'])
            ->where('tenant_id', $tenant->tenant_id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if ($pendingPayment) {
            if ($payMongoPaymentStatus->confirm($pendingPayment)) {
                return redirect()->route('tenant.dashboard')
                    ->with('success', $this->confirmedPaymentSuccessMessage($pendingPayment, $request->user()->username));
            }

            DB::table('paymongo_payments')->where('id', $pendingPayment->id)->update([
                'status' => 'failed',
                'failure_reason' => 'Replaced by a new checkout after PayMongo did not confirm the prior attempt.',
                'updated_at' => now(),
            ]);
        }

        $payment = DB::transaction(function () use ($validated, $tenant): object {
            $billing = DB::table('billings')->where('billing_id', $validated['billing_id'])->where('tenant_id', $tenant->tenant_id)->lockForUpdate()->first();
            abort_unless($billing, 404);

            $total = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others;
            $balance = round(max(0, $total - (float) $billing->amount_paid), 2);
            $advanceAppliedBeforePayment = (float) $billing->amount_paid;
            $billingStatusBeforePayment = $billing->status;
            $paymentMethodBeforePayment = $billing->payment_method;
            $lastPayDateBeforePayment = $billing->last_pay_date;
            $requestedAdvance = round((float) ($validated['advance_amount'] ?? 0), 2);
            $onlineAmount = round((float) ($validated['amount'] ?? 0), 2);

            if ($balance === 0.0) {
                throw ValidationException::withMessages(['amount' => 'This billing has already been paid in full.']);
            }

            $advanceRows = DB::table('advance_payments')
                ->where('tenant_id', $tenant->tenant_id)
                ->where('amount', '>', 0)
                ->orderBy('payment_date')
                ->orderBy('advance_payment_id')
                ->lockForUpdate()
                ->get();
            $availableAdvance = round((float) $advanceRows->sum('amount'), 2);
            $advanceAmount = round(min($requestedAdvance, $availableAdvance, $balance), 2);
            $advanceAllocations = [];
            $advanceReferenceNumbers = [];

            if ($requestedAdvance > $availableAdvance) {
                throw ValidationException::withMessages(['advance_amount' => 'The advance amount cannot exceed your available credit of ₱'.number_format($availableAdvance, 2).'.']);
            }

            if ($advanceAmount > $balance) {
                throw ValidationException::withMessages(['advance_amount' => 'The advance amount cannot exceed the remaining balance of ₱'.number_format($balance, 2).'.']);
            }

            if ($advanceAmount > 0) {
                $advanceAllocations = $this->reduceAdvanceCredit($advanceRows, $advanceAmount);

                $amountPaid = round((float) $billing->amount_paid + $advanceAmount, 2);
                $billingStatus = $this->billingStatus($amountPaid, $total, $billing->billing_date);
                DB::table('billings')->where('billing_id', $billing->billing_id)->update([
                    'amount_paid' => $amountPaid,
                    'last_pay_date' => now()->toDateString(),
                    'payment_method' => 'advance payment',
                    'status' => $billingStatus,
                ]);
                foreach ($advanceAllocations as $allocation) {
                    $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
                    DB::table('transaction_log')->insert([
                        'tenant_id' => $tenant->tenant_id,
                        'billing_id' => $billing->billing_id,
                        'advance_payment_id' => $allocation['advance_payment_id'],
                        'amount' => $allocation['amount'],
                        'transaction_date' => now(),
                        'message' => ($billingStatus === 'paid' ? 'Full' : 'Partial').' payment received through advance payment.',
                        'reference_number' => $referenceNumber,
                    ]);
                    $advanceReferenceNumbers[] = $referenceNumber;
                }
            }

            $balanceAfterAdvance = round(max(0, $balance - $advanceAmount), 2);

            if ($balanceAfterAdvance === 0.0) {
                if ($onlineAmount > 0) {
                    throw ValidationException::withMessages(['amount' => 'Your advance payment covers the full balance, so no online payment is needed.']);
                }

                return (object) [
                    'id' => null,
                    'billing' => $billing,
                    'amount' => 0.0,
                    'advance_amount' => $advanceAmount,
                    'advance_only' => true,
                    'advance_allocations' => $advanceAllocations,
                    'advance_reference_numbers' => $advanceReferenceNumbers,
                    'advance_applied_before_payment' => $advanceAppliedBeforePayment,
                    'billing_status_before_payment' => $billingStatusBeforePayment,
                    'payment_method_before_payment' => $paymentMethodBeforePayment,
                    'last_pay_date_before_payment' => $lastPayDateBeforePayment,
                ];
            }

            if ($advanceAmount === 0.0 && $onlineAmount < 1) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount of at least ₱1.00.']);
            }

            if ($advanceAmount > 0.0 && $onlineAmount < 0.01) {
                throw ValidationException::withMessages(['amount' => 'Enter the remaining online amount or use enough advance credit to cover the full balance.']);
            }

            if ($onlineAmount > $balanceAfterAdvance) {
                throw ValidationException::withMessages(['amount' => 'The combined advance and online payment cannot exceed the remaining balance of ₱'.number_format($balance, 2).'.']);
            }

            do {
                $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
            } while (DB::table('paymongo_payments')->where('reference_number', $referenceNumber)->exists());

            $paymentId = DB::table('paymongo_payments')->insertGetId([
                'billing_id' => $billing->billing_id,
                'tenant_id' => $tenant->tenant_id,
                'amount' => $onlineAmount,
                'currency' => 'PHP',
                'status' => 'pending',
                'reference_number' => $referenceNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (object) [
                'id' => $paymentId,
                'reference_number' => $referenceNumber,
                'billing' => $billing,
                'amount' => $onlineAmount,
                'advance_amount' => $advanceAmount,
                'advance_only' => false,
                'advance_allocations' => $advanceAllocations,
                'advance_reference_numbers' => $advanceReferenceNumbers,
                'advance_applied_before_payment' => $advanceAppliedBeforePayment,
                'billing_status_before_payment' => $billingStatusBeforePayment,
                'payment_method_before_payment' => $paymentMethodBeforePayment,
                'last_pay_date_before_payment' => $lastPayDateBeforePayment,
            ];
        });

        if ($payment->advance_only) {
            $receiptSent = $payment->advance_amount > 0
                ? app(PaymentReceiptService::class)->send(
                    $payment->billing->billing_id,
                    $payment->advance_amount,
                    implode(', ', $payment->advance_reference_numbers),
                )
                : false;

            return redirect()->route('tenant.dashboard')->with(
                $receiptSent ? 'success' : 'warning',
                $receiptSent
                    ? 'Advance payment applied and billing updated successfully.'
                    : 'Advance payment was applied, but the receipt email could not be sent.',
            );
        }

        if ($secretKey === '') {
            if ($payment->advance_amount > 0) {
                $this->restoreAdvancePaymentAndBilling($tenant, $payment);
            }

            return back()->with('error', 'Online payments are not configured yet. Please contact the property administrator.');
        }

        try {
            $response = Http::baseUrl((string) config('services.paymongo.base_url'))->acceptJson()->connectTimeout(5)->timeout(20)->withBasicAuth($secretKey, '')->post('/v2/checkout_sessions', [
                'data' => [
                    'attributes' => [
                        'line_items' => [[
                            'name' => 'RentEase billing #'.$payment->billing->billing_id,
                            'amount' => (int) round($payment->amount * 100),
                            'currency' => 'PHP',
                            'quantity' => 1,
                        ]],
                        'payment_method_types' => ['gcash', 'paymaya', 'qrph'],
                        'success_url' => route('tenant.payments.return', ['payment' => $payment->id]),
                        'cancel_url' => route('tenant.payments.return', ['payment' => $payment->id]),
                        'reference_number' => $payment->reference_number,
                        'send_email_receipt' => false,
                        'billing' => ['name' => trim((string) $tenant->tenant_name)],
                        'metadata' => [
                            'payment_id' => (string) $payment->id,
                            'billing_id' => (string) $payment->billing->billing_id,
                            'tenant_id' => (string) $tenant->tenant_id,
                            'tenant_name' => trim((string) $tenant->tenant_name),
                        ],
                    ],
                ],
            ]);
            $response->throw();
            $link = $response->json('data');

            $checkoutUrl = data_get($link, 'attributes.checkout_url');
            if (! is_array($link) || empty($link['id']) || ! is_string($checkoutUrl) || $checkoutUrl === '') {
                throw new \RuntimeException('PayMongo did not return a checkout link.');
            }

            DB::table('paymongo_payments')->where('id', $payment->id)->update(['paymongo_link_id' => $link['id'], 'checkout_url' => $checkoutUrl, 'updated_at' => now()]);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $exception) {
            DB::table('paymongo_payments')->where('id', $payment->id)->update(['status' => 'failed', 'failure_reason' => 'Checkout could not be created.', 'updated_at' => now()]);
            if ($payment->advance_amount > 0) {
                $this->restoreAdvancePaymentAndBilling($tenant, $payment);
            }
            Log::error('PayMongo payment link creation failed.', ['payment_id' => $payment->id, 'billing_id' => $payment->billing->billing_id, 'exception' => $exception]);

            $errorMessage = $exception instanceof \Illuminate\Http\Client\RequestException
                && $exception->response->status() === 401
                    ? 'PayMongo rejected the configured secret key. Verify it is active and matches your test or live account.'
                    : 'We could not open PayMongo checkout. Please try again.';

            return back()->with('error', $errorMessage);
        }
    }

    public function paymentReturn(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'tenant', 403);

        $paymentId = $request->integer('payment');
        $tenant = DB::table('tenants')->where('tenant_email', $request->user()->username)->first();
        $payment = $tenant && $paymentId
            ? DB::table('paymongo_payments')->where('id', $paymentId)->where('tenant_id', $tenant->tenant_id)->first()
            : null;

        if ($payment?->status === 'paid') {
            return redirect()->route('tenant.dashboard')
                ->with('success', $this->confirmedPaymentSuccessMessage($payment, $request->user()->username));
        }

        if ($payment?->status === 'pending') {
            return redirect()->route('tenant.dashboard')->with('payment_status_check', $payment->id);
        }

        if ($payment?->status === 'failed') {
            return redirect()->route('tenant.dashboard')
                ->with('error', 'Payment failed. PayMongo could not complete this transaction. Please try again or choose another payment method.');
        }

        if ($payment?->status === 'cancelled') {
            return redirect()->route('tenant.dashboard')
                ->with('warning', 'The PayMongo checkout was cancelled or expired. No online payment was recorded.');
        }

        return redirect()->route('tenant.dashboard')->with(
            'warning',
            $payment
                ? 'PayMongo has not confirmed this payment. Check your billing status before trying again.'
                : 'We could not find a matching payment. Check your billing status before trying again.',
        );
    }

    public function resumeCheckout(Request $request, int $paymentId): RedirectResponse
    {
        abort_unless($request->user()?->role === 'tenant', 403);

        $tenant = DB::table('tenants')->where('tenant_email', $request->user()->username)->first();
        abort_unless($tenant, 404);

        $payment = DB::table('paymongo_payments')
            ->where('id', $paymentId)
            ->where('tenant_id', $tenant->tenant_id)
            ->where('status', 'pending')
            ->first();
        abort_unless($payment, 404);

        if (! $payment->checkout_url || ! str_starts_with((string) $payment->paymongo_link_id, 'cs_')) {
            return redirect()->route('tenant.dashboard')->with('error', 'This checkout can no longer be resumed. Please start a new payment.');
        }

        return redirect()->away($payment->checkout_url);
    }

    public function replaceCheckout(Request $request, int $paymentId, PayMongoPaymentStatusService $payMongoPaymentStatus): RedirectResponse
    {
        abort_unless($request->user()?->role === 'tenant', 403);

        $tenant = DB::table('tenants')->where('tenant_email', $request->user()->username)->first();
        abort_unless($tenant, 404);

        $payment = DB::table('paymongo_payments')
            ->where('id', $paymentId)
            ->where('tenant_id', $tenant->tenant_id)
            ->where('status', 'pending')
            ->first();
        abort_unless($payment, 404);

        if ($payMongoPaymentStatus->confirm($payment)) {
            return redirect()->route('tenant.dashboard')
                ->with('success', $this->confirmedPaymentSuccessMessage($payment, $request->user()->username));
        }

        DB::table('paymongo_payments')->where('id', $payment->id)->update([
            'status' => 'failed',
            'failure_reason' => 'Replaced by tenant after a checkout configuration error.',
            'updated_at' => now(),
        ]);

        return redirect()->route('tenant.dashboard')->with('success', 'The invalid checkout was replaced. Select Pay bill to start a new checkout.');
    }

    public function checkStatus(Request $request, int $paymentId, PayMongoPaymentStatusService $payMongoPaymentStatus): JsonResponse
    {
        abort_unless($request->user()?->role === 'tenant', 403);

        $tenant = DB::table('tenants')->where('tenant_email', $request->user()->username)->first();
        abort_unless($tenant, 404);

        $payment = DB::table('paymongo_payments')->where('id', $paymentId)->where('tenant_id', $tenant->tenant_id)->first();
        abort_unless($payment, 404);

        if ($payment->status !== 'paid' && $payment->paymongo_link_id) {
            $payMongoPaymentStatus->confirm($payment);
            $payment = DB::table('paymongo_payments')
                ->where('id', $paymentId)
                ->where('tenant_id', $tenant->tenant_id)
                ->first();
        }

        if ($payment->status === 'paid') {
            return response()->json([
                'status' => 'paid',
                'reference_number' => $payment->reference_number,
                'receipt_email' => $tenant->tenant_email,
            ]);
        }

        return response()->json(
            ['status' => $payment->status],
            $payment->status === 'pending' ? 202 : 200,
        );
    }

    private function reduceAdvanceCredit($advanceRows, float $advanceAmount): array
    {
        $remainingApplied = $advanceAmount;
        $allocations = [];

        foreach ($advanceRows as $advanceRow) {
            if ($remainingApplied <= 0) {
                break;
            }

            $rowAmount = round((float) $advanceRow->amount, 2);
            $usedFromRow = round(min($rowAmount, $remainingApplied), 2);
            $remainingRowAmount = round($rowAmount - $usedFromRow, 2);

            DB::table('advance_payments')->where('advance_payment_id', $advanceRow->advance_payment_id)->update([
                'amount' => $remainingRowAmount,
            ]);
            $allocations[] = [
                'advance_payment_id' => (int) $advanceRow->advance_payment_id,
                'amount' => $usedFromRow,
            ];

            $remainingApplied = round($remainingApplied - $usedFromRow, 2);
        }

        return $allocations;
    }

    private function paymentSuccessMessage(?string $referenceNumber, ?string $receiptEmail = null): string
    {
        $message = 'Payment successful. Your billing has been updated.';

        if ($receiptEmail) {
            $message .= ' Receipt email: '.$receiptEmail.'.';
        }

        return $referenceNumber ? $message.' Reference number: '.$referenceNumber : $message;
    }

    private function confirmedPaymentSuccessMessage(object $payment, ?string $receiptEmail = null): string
    {
        $referenceNumber = DB::table('paymongo_payments')
            ->where('id', $payment->id)
            ->value('reference_number') ?: $payment->reference_number;

        return $this->paymentSuccessMessage($referenceNumber, $receiptEmail);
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

    private function restoreAdvancePaymentAndBilling(object $tenant, object $payment): void
    {
        foreach ($payment->advance_allocations as $allocation) {
            DB::table('advance_payments')
                ->where('advance_payment_id', $allocation['advance_payment_id'])
                ->increment('amount', $allocation['amount']);
        }
        DB::table('billings')->where('billing_id', $payment->billing->billing_id)->update([
            'amount_paid' => $payment->advance_applied_before_payment,
            'status' => $payment->billing_status_before_payment,
            'payment_method' => $payment->payment_method_before_payment,
            'last_pay_date' => $payment->last_pay_date_before_payment,
        ]);
        DB::table('transaction_log')
            ->whereIn('reference_number', $payment->advance_reference_numbers)
            ->delete();
    }
}
