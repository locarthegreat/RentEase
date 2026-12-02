<?php

namespace App\Http\Controllers;

use App\Mail\AdvancePaymentMail;
use App\Mail\BillingCreatedMail;
use App\Mail\OverdueBillingReminderMail;
use App\Services\PaymentReceiptService;
use App\Support\BillingCycleCalculator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminBillingController extends Controller
{
    public function __construct(private PaymentReceiptService $paymentReceiptService) {}

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,tenant_id'],
            'billing_date' => ['required', 'date_format:Y-m-d'],
            'water_bill' => ['nullable', 'numeric', 'min:0'],
            'electricity_bill' => ['nullable', 'numeric', 'min:0'],
            'others' => ['nullable', 'numeric', 'min:0'],
            'others_description' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $billingBatch = DB::transaction(function () use ($request, $validated): array {
                $tenant = DB::table('tenants')
                    ->join('rooms', 'rooms.room_id', '=', 'tenants.room_id')
                    ->select('tenants.tenant_id', 'tenants.tenant_name', 'tenants.tenant_email', 'tenants.room_id', 'tenants.move_in_date', 'tenants.status', 'rooms.room_number', 'rooms.rent_price')
                    ->where('tenants.tenant_id', $validated['tenant_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $tenant || strcasecmp((string) $tenant->status, 'active') !== 0) {
                    throw ValidationException::withMessages(['tenant_id' => 'Select an active tenant.']);
                }

                if (! $tenant->move_in_date) {
                    throw ValidationException::withMessages(['tenant_id' => 'A move-in date is required to calculate billing months.']);
                }

                $existingBillingDates = DB::table('billings')
                    ->where('tenant_id', $tenant->tenant_id)
                    ->pluck('billing_date');
                $billingDates = BillingCycleCalculator::missingDates(
                    $tenant->move_in_date,
                    now(),
                    $existingBillingDates,
                );

                if ($billingDates === []) {
                    throw ValidationException::withMessages(['billing_date' => 'There are no unbilled monthly periods due for this tenant.']);
                }

                if (! in_array($validated['billing_date'], $billingDates, true)) {
                    throw ValidationException::withMessages(['billing_date' => 'That billing month is no longer due. Refresh the dashboard and select an available month.']);
                }

                $billingDates = [$validated['billing_date']];

                if (DB::connection()->getDriverName() === 'mysql') {
                    DB::statement('SET @current_user_id = ?', [$request->user()->getKey()]);
                }

                try {
                    $createdBillings = [];
                    foreach ($billingDates as $billingDate) {
                        $billing = [
                            'billing_date' => $billingDate,
                            'rent_amount' => (float) $tenant->rent_price,
                            'water_bill' => (float) ($validated['water_bill'] ?? 0),
                            'electricity_bill' => (float) ($validated['electricity_bill'] ?? 0),
                            'others' => (float) ($validated['others'] ?? 0),
                            'others_description' => $validated['others_description'] ?? null,
                        ];
                        $billingTotal = (float) $billing['rent_amount']
                            + (float) $billing['water_bill']
                            + (float) $billing['electricity_bill']
                            + (float) $billing['others'];
                        $billingId = DB::table('billings')->insertGetId([
                            'tenant_id' => $tenant->tenant_id,
                            'room_id' => $tenant->room_id,
                            ...$billing,
                            'amount_paid' => 0,
                            'status' => $this->billingStatus(0, $billingTotal, $billingDate),
                        ]);
                        $advancePayment = $this->applyAdvanceCredit(
                            $tenant->tenant_id,
                            $billingId,
                            $billingTotal,
                            $billingDate,
                        );
                        $createdBillings[] = [
                            ...$billing,
                            'billing_id' => (int) $billingId,
                            'advance_applied' => $advancePayment['amount'],
                            'advance_reference_numbers' => $advancePayment['reference_numbers'],
                            'balance_due' => round(max(0, $billingTotal - $advancePayment['amount']), 2),
                        ];
                    }

                    $summaryEmailSent = true;
                    try {
                        $pendingMail = Mail::to($tenant->tenant_email);
                        $billingAuditAddress = config('mail.billing_audit_address');

                        if ($billingAuditAddress && strcasecmp($billingAuditAddress, $tenant->tenant_email) !== 0) {
                            $pendingMail->bcc($billingAuditAddress);
                        }

                        $sentMessage = $pendingMail->send(new BillingCreatedMail($tenant, $createdBillings));
                        Log::info('Billing summary email sent.', [
                            'tenant_id' => $tenant->tenant_id,
                            'billing_ids' => array_column($createdBillings, 'billing_id'),
                            'billing_dates' => array_column($createdBillings, 'billing_date'),
                            'mailer' => config('mail.default'),
                            'audit_copy_sent' => (bool) $billingAuditAddress,
                            'advance_applied' => array_sum(array_column($createdBillings, 'advance_applied')),
                            'message_id' => $sentMessage?->getMessageId(),
                        ]);
                    } catch (Throwable $exception) {
                        $summaryEmailSent = false;
                        Log::error('Billing summary email could not be sent.', [
                            'tenant_id' => $tenant->tenant_id,
                            'billing_ids' => array_column($createdBillings, 'billing_id'),
                            'exception' => $exception,
                        ]);
                    }

                    return [
                        'billings' => $createdBillings,
                        'summary_email_sent' => $summaryEmailSent,
                    ];
                } finally {
                    if (DB::connection()->getDriverName() === 'mysql') {
                        DB::statement('SET @current_user_id = NULL');
                    }
                }
            });
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        } catch (Throwable $exception) {
            Log::error('Billing could not be created.', [
                'tenant_id' => $validated['tenant_id'],
                'exception' => $exception,
            ]);

            return back()->withInput()->withErrors(['tenant_id' => $this->billingMailErrorMessage($exception)]);
        }

        $advanceAppliedTotal = array_sum(array_column($billingBatch['billings'], 'advance_applied'));
        $receiptSent = true;
        foreach ($billingBatch['billings'] as $billing) {
            if ($billing['advance_applied'] > 0) {
                $receiptSent = $this->paymentReceiptService->send(
                    $billing['billing_id'],
                    $billing['advance_applied'],
                    implode(', ', $billing['advance_reference_numbers']),
                ) && $receiptSent;
            }
        }

        $billingIds = implode(', ', array_map(
            fn (array $billing): string => '#'.$billing['billing_id'],
            $billingBatch['billings'],
        ));
        $billingCount = count($billingBatch['billings']);
        $billingLabel = $billingCount === 1 ? 'billing' : 'billings';
        $remainingBalance = round(array_sum(array_column($billingBatch['billings'], 'balance_due')), 2);
        $advanceFullyPaid = $advanceAppliedTotal > 0
            && collect($billingBatch['billings'])->every(fn (array $billing): bool => $billing['balance_due'] === 0.0);
        $warnings = [];
        if (! $billingBatch['summary_email_sent']) {
            $warnings[] = $billingCount.' '.$billingLabel.' ('.$billingIds.') created, but the billing email could not be sent. Check mail settings and try again.';
        }
        if ($advanceAppliedTotal > 0 && ! $receiptSent) {
            $warnings[] = 'Advance credit was applied, but one or more payment receipts could not be emailed.';
        }
        $flashStatus = $warnings === [] ? 'success' : 'warning';
        $flashMessage = $warnings !== []
            ? implode(' ', $warnings)
            : ($advanceFullyPaid
                ? 'Billing created and fully paid using advance payment (₱'.number_format($advanceAppliedTotal, 2).').'
                : ($advanceAppliedTotal > 0
                    ? 'Billing created successfully. Advance payment of ₱'.number_format($advanceAppliedTotal, 2)
                        .' applied; remaining balance is ₱'.number_format($remainingBalance, 2).'.'
                    : 'Billing Created Successfully'));

        return redirect()->route('admin.dashboard')
            ->withFragment('billings')
            ->with($flashStatus, $flashMessage);
    }

    public function update(Request $request, int $billingId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $billing = DB::table('billings')->where('billing_id', $billingId)->first();
        abort_unless($billing, 404);
        $validated = $this->validateBilling($request, (float) $billing->rent_amount);
        $total = (float) $validated['rent_amount'] + (float) $validated['water_bill'] + (float) $validated['electricity_bill'] + (float) $validated['others'];

        if ((float) $billing->amount_paid > $total) {
            return back()->withInput()->withErrors(['rent_amount' => 'The total amount cannot be lower than the amount already paid.']);
        }

        DB::transaction(function () use ($request, $billingId, $billing, $validated, $total): void {
            DB::statement('SET @current_user_id = ?', [$request->user()->getKey()]);

            try {
                DB::table('billings')->where('billing_id', $billingId)->update([
                    ...$validated,
                    'status' => $this->billingStatus($billing->amount_paid, $total, $billing->billing_date),
                ]);
            } finally {
                DB::statement('SET @current_user_id = NULL');
            }
        });

        return redirect()->route('admin.dashboard')->withFragment('billings')->with('success', 'Billing updated successfully.');
    }

    public function destroy(Request $request, int $billingId): RedirectResponse
    {
        $this->ensureAdmin($request);

        DB::transaction(function () use ($request, $billingId): void {
            DB::statement('SET @current_user_id = ?', [$request->user()->getKey()]);

            try {
                DB::table('billings')->where('billing_id', $billingId)->delete();
            } finally {
                DB::statement('SET @current_user_id = NULL');
            }
        });

        return redirect()->route('admin.dashboard')->withFragment('billings')->with('success', 'Billing deleted.');
    }

    public function sendOverdueReminder(Request $request, int $billingId): RedirectResponse
    {
        $this->ensureAdmin($request);

        $billing = DB::table('billings')
            ->join('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->join('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'tenants.tenant_email', 'rooms.room_number')
            ->where('billings.billing_id', $billingId)
            ->first();
        abort_unless($billing, 404);

        if ($billing->status !== 'overdue') {
            return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('error', 'Only overdue billings can receive an overdue reminder.');
        }

        try {
            $pendingMail = Mail::to($billing->tenant_email);
            $billingAuditAddress = config('mail.billing_audit_address');

            if ($billingAuditAddress && strcasecmp($billingAuditAddress, $billing->tenant_email) !== 0) {
                $pendingMail->bcc($billingAuditAddress);
            }

            $sentMessage = $pendingMail->send(new OverdueBillingReminderMail($billing));
            Log::info('Overdue billing reminder sent.', [
                'billing_id' => $billing->billing_id,
                'tenant_id' => $billing->tenant_id,
                'mailer' => config('mail.default'),
                'audit_copy_sent' => (bool) $billingAuditAddress,
                'message_id' => $sentMessage?->getMessageId(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Overdue billing reminder could not be sent.', [
                'billing_id' => $billing->billing_id,
                'tenant_id' => $billing->tenant_id,
                'exception' => $exception,
            ]);

            return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('error', $this->billingMailErrorMessage($exception, false));
        }

        return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('success', 'Overdue reminder emailed to '.$billing->tenant_name.'.');
    }

    public function sendAllOverdueReminders(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $overdueBillings = DB::table('billings')
            ->join('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->join('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'tenants.tenant_email', 'rooms.room_number')
            ->where('billings.status', 'overdue')
            ->orderByDesc('billings.billing_date')
            ->get();

        if ($overdueBillings->isEmpty()) {
            return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('error', 'There are no overdue billings to remind.');
        }

        $sentCount = 0;
        $failedCount = 0;
        $billingAuditAddress = config('mail.billing_audit_address');

        foreach ($overdueBillings->unique('tenant_id') as $billing) {
            try {
                $pendingMail = Mail::to($billing->tenant_email);

                if ($billingAuditAddress && strcasecmp($billingAuditAddress, $billing->tenant_email) !== 0) {
                    $pendingMail->bcc($billingAuditAddress);
                }

                $pendingMail->send(new OverdueBillingReminderMail($billing));
                $sentCount++;
            } catch (Throwable $exception) {
                $failedCount++;

                Log::error('Overdue billing reminder could not be sent.', [
                    'billing_id' => $billing->billing_id,
                    'tenant_id' => $billing->tenant_id,
                    'exception' => $exception,
                ]);
            }
        }

        if ($sentCount === 0) {
            return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('error', 'No overdue reminders could be sent. Check the SMTP settings and try again.');
        }

        $message = $sentCount.' tenant'.($sentCount === 1 ? ' was' : 's were').' emailed an overdue reminder.';
        if ($failedCount > 0) {
            $message .= ' '.$failedCount.' could not be sent. Check the application log for details.';
        }

        return redirect()->route('admin.dashboard')->withFragment('overdue-billings')->with('success', $message);
    }

    public function recordCashPayment(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'billing_id' => ['required', 'integer', 'exists:billings,billing_id'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'use_advance_payment' => ['nullable', 'boolean'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $payment = DB::transaction(function () use ($request, $validated): object {
            $billing = DB::table('billings')
                ->where('billing_id', $validated['billing_id'])
                ->lockForUpdate()
                ->first();
            abort_unless($billing, 404);

            $total = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others;
            $balance = round(max(0, $total - (float) $billing->amount_paid), 2);
            $requestedCash = round((float) ($validated['amount'] ?? 0), 2);
            $requestedAdvance = ($validated['use_advance_payment'] ?? false)
                ? round((float) ($validated['advance_amount'] ?? 0), 2)
                : 0.0;

            if ($balance === 0.0) {
                throw ValidationException::withMessages(['amount' => 'This billing has already been paid in full.']);
            }

            $advanceRows = DB::table('advance_payments')
                ->where('tenant_id', $billing->tenant_id)
                ->where('amount', '>', 0)
                ->orderBy('payment_date')
                ->orderBy('advance_payment_id')
                ->lockForUpdate()
                ->get();
            $availableAdvance = round((float) $advanceRows->sum('amount'), 2);
            $advanceAmount = round(min($requestedAdvance, $availableAdvance, $balance), 2);

            if ($requestedAdvance > $availableAdvance) {
                throw ValidationException::withMessages(['advance_amount' => 'The advance amount cannot exceed the available credit of ₱'.number_format($availableAdvance, 2).'.']);
            }

            $cashAmount = $requestedCash;
            $combinedAmount = round($advanceAmount + $cashAmount, 2);

            if ($combinedAmount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter a cash amount or use advance payment credit.']);
            }

            if ($combinedAmount > $balance) {
                throw ValidationException::withMessages(['amount' => 'The combined advance and cash payment cannot exceed the remaining balance of ₱'.number_format($balance, 2).'.']);
            }

            $advanceAllocations = $advanceAmount > 0
                ? $this->reduceAdvanceCredit($advanceRows, $advanceAmount)
                : [];

            $amountPaid = round((float) $billing->amount_paid + $combinedAmount, 2);

            $billingStatus = $this->billingStatus($amountPaid, $total, $billing->billing_date);

            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement('SET @current_user_id = ?', [$request->user()->getKey()]);
            }

            try {
                DB::table('billings')->where('billing_id', $billing->billing_id)->update([
                    'amount_paid' => $amountPaid,
                    'last_pay_date' => now()->toDateString(),
                    'payment_method' => match (true) {
                        $cashAmount > 0 && $advanceAmount > 0 => 'cash and advance payment',
                        $cashAmount > 0 => 'cash',
                        default => 'advance payment',
                    },
                    'status' => $billingStatus,
                ]);
                $referenceNumbers = [];
                if ($cashAmount > 0 && $advanceAmount > 0) {
                    $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
                    $transactionLogId = DB::table('transaction_log')->insertGetId([
                        'tenant_id' => $billing->tenant_id,
                        'billing_id' => $billing->billing_id,
                        'advance_payment_id' => count($advanceAllocations) === 1
                            ? $advanceAllocations[0]['advance_payment_id']
                            : null,
                        'amount' => $combinedAmount,
                        'transaction_date' => now(),
                        'message' => ($billingStatus === 'paid' ? 'Full' : 'Partial').' payment received through cash and advance payment.',
                        'reference_number' => $referenceNumber,
                    ]);
                    foreach ($advanceAllocations as $allocation) {
                        DB::table('transaction_log_advance_payment_allocations')->insert([
                            't_id' => $transactionLogId,
                            'advance_payment_id' => $allocation['advance_payment_id'],
                            'amount' => $allocation['amount'],
                        ]);
                    }
                    $referenceNumbers[] = $referenceNumber;
                } else {
                    foreach ($advanceAllocations as $allocation) {
                        $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
                        DB::table('transaction_log')->insert([
                            'tenant_id' => $billing->tenant_id,
                            'billing_id' => $billing->billing_id,
                            'advance_payment_id' => $allocation['advance_payment_id'],
                            'amount' => $allocation['amount'],
                            'transaction_date' => now(),
                            'message' => ($billingStatus === 'paid' ? 'Full' : 'Partial').' payment received through advance payment.',
                            'reference_number' => $referenceNumber,
                        ]);
                        $referenceNumbers[] = $referenceNumber;
                    }
                    if ($cashAmount > 0) {
                        $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
                        DB::table('transaction_log')->insert([
                            'tenant_id' => $billing->tenant_id,
                            'billing_id' => $billing->billing_id,
                            'amount' => $cashAmount,
                            'transaction_date' => now(),
                            'message' => ($billingStatus === 'paid' ? 'Full' : 'Partial').' payment received through cash.',
                            'reference_number' => $referenceNumber,
                        ]);
                        $referenceNumbers[] = $referenceNumber;
                    }
                }
            } finally {
                if (DB::connection()->getDriverName() === 'mysql') {
                    DB::statement('SET @current_user_id = NULL');
                }
            }

            return (object) [
                'billing_id' => $billing->billing_id,
                'amount' => $combinedAmount,
                'cash_amount' => $cashAmount,
                'advance_amount' => $advanceAmount,
                'reference_numbers' => $referenceNumbers,
            ];
        });

        $receiptSent = $this->paymentReceiptService->send(
            $payment->billing_id,
            $payment->amount,
            implode(', ', $payment->reference_numbers),
            ['advance' => $payment->advance_amount, 'cash' => $payment->cash_amount],
        );

        return redirect()->route('admin.dashboard')->withFragment('billings')->with(
            $receiptSent ? 'success' : 'warning',
            $receiptSent
                ? 'Payment recorded and receipt emailed successfully.'
                : 'Payment was recorded, but the receipt email could not be sent. Check the mail settings.',
        );
    }

    public function storeAdvancePayment(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,tenant_id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'payment_date' => ['required', 'date'],
        ]);

        $advancePayment = DB::transaction(function () use ($request, $validated): object {
            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement('SET @current_user_id = ?', [$request->user()->getKey()]);
            }

            try {
                $advancePaymentId = DB::table('advance_payments')->insertGetId([
                    'tenant_id' => $validated['tenant_id'],
                    'amount' => round((float) $validated['amount'], 2),
                    'payment_date' => Carbon::parse($validated['payment_date'])->toDateString(),
                ]);
                $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
                DB::table('transaction_log')->insert([
                    'tenant_id' => $validated['tenant_id'],
                    'advance_payment_id' => $advancePaymentId,
                    'amount' => round((float) $validated['amount'], 2),
                    'transaction_date' => Carbon::parse($validated['payment_date'])->toDateTimeString(),
                    'message' => 'Advance payment received.',
                    'reference_number' => $referenceNumber,
                ]);
            } finally {
                if (DB::connection()->getDriverName() === 'mysql') {
                    DB::statement('SET @current_user_id = NULL');
                }
            }

            $tenant = DB::table('tenants')
                ->join('rooms', 'rooms.room_id', '=', 'tenants.room_id')
                ->select('tenants.*', 'rooms.room_number')
                ->where('tenants.tenant_id', $validated['tenant_id'])
                ->first();

            return (object) [
                'id' => $advancePaymentId,
                'tenant' => $tenant,
                'amount' => round((float) $validated['amount'], 2),
                'payment_date' => Carbon::parse($validated['payment_date'])->toDateString(),
                'reference_number' => $referenceNumber,
            ];
        });

        $emailSent = true;
        if ($advancePayment->tenant?->tenant_email) {
            try {
                $pendingMail = Mail::to($advancePayment->tenant->tenant_email);
                $billingAuditAddress = config('mail.billing_audit_address');
                if ($billingAuditAddress && strcasecmp($billingAuditAddress, $advancePayment->tenant->tenant_email) !== 0) {
                    $pendingMail->bcc($billingAuditAddress);
                }
                $pendingMail->send(new AdvancePaymentMail(
                    $advancePayment->tenant,
                    $advancePayment->amount,
                    $advancePayment->payment_date,
                    $advancePayment->reference_number,
                ));
            } catch (Throwable $exception) {
                $emailSent = false;
                Log::error('Advance payment email could not be sent.', [
                    'advance_payment_id' => $advancePayment->id,
                    'tenant_id' => $advancePayment->tenant->tenant_id,
                    'exception' => $exception,
                ]);
            }
        }

        return redirect()->route('admin.dashboard')->withFragment('advance-payments')->with(
            $emailSent ? 'success' : 'warning',
            $emailSent
                ? 'Advance cash payment recorded and confirmation emailed successfully.'
                : 'Advance payment was recorded, but the confirmation email could not be sent.',
        );
    }

    private function validateBilling(Request $request, float $rentAmount): array
    {
        $validated = $request->validate([
            'water_bill' => ['required', 'numeric', 'min:0'],
            'electricity_bill' => ['required', 'numeric', 'min:0'],
            'others' => ['required', 'numeric', 'min:0'],
            'others_description' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            ...$validated,
            'rent_amount' => $rentAmount,
        ];
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
    }

    private function billingMailErrorMessage(Throwable $exception, bool $creatingBilling = true): string
    {
        $message = strtolower($exception->getMessage());
        $notSentMessage = $creatingBilling ? ' No billing was created.' : ' The reminder was not sent.';

        if (str_contains($message, 'could not be established') || str_contains($message, 'connection refused')) {
            return 'The application could not connect to the SMTP server. Check MAIL_HOST, MAIL_PORT, MAIL_SCHEME, and your internet connection.'.$notSentMessage;
        }

        if (str_contains($message, 'authentication') || str_contains($message, '535')) {
            return 'SMTP rejected the Gmail credentials. Confirm MAIL_USERNAME and use a current Gmail app password in MAIL_PASSWORD.'.$notSentMessage;
        }

        return 'SMTP could not send the billing email. Check the Gmail SMTP settings and try again.'.$notSentMessage;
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

            DB::table('advance_payments')
                ->where('advance_payment_id', $advanceRow->advance_payment_id)
                ->update(['amount' => $remainingRowAmount]);

            $allocations[] = [
                'advance_payment_id' => (int) $advanceRow->advance_payment_id,
                'amount' => $usedFromRow,
            ];

            $remainingApplied = round($remainingApplied - $usedFromRow, 2);
        }

        return $allocations;
    }

    private function applyAdvanceCredit(int $tenantId, int $billingId, float $billingTotal, string $billingDate): array
    {
        $advanceRows = DB::table('advance_payments')
            ->where('tenant_id', $tenantId)
            ->where('amount', '>', 0)
            ->orderBy('payment_date')
            ->orderBy('advance_payment_id')
            ->lockForUpdate()
            ->get();

        $availableCredit = round((float) $advanceRows->sum('amount'), 2);
        $advanceApplied = round(min($availableCredit, max(0, $billingTotal)), 2);

        if ($advanceApplied <= 0) {
            return ['amount' => 0.0, 'reference_numbers' => []];
        }

        $remainingApplied = $advanceApplied;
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

        $amountPaid = $advanceApplied;
        $status = $this->billingStatus($amountPaid, $billingTotal, $billingDate);

        DB::table('billings')->where('billing_id', $billingId)->update([
            'amount_paid' => $amountPaid,
            'last_pay_date' => now()->toDateString(),
            'payment_method' => 'advance payment',
            'status' => $status,
        ]);
        $referenceNumbers = [];
        foreach ($allocations as $allocation) {
            $referenceNumber = 'RENTEASE-'.Str::upper(Str::random(16));
            DB::table('transaction_log')->insert([
                'tenant_id' => $tenantId,
                'billing_id' => $billingId,
                'advance_payment_id' => $allocation['advance_payment_id'],
                'amount' => $allocation['amount'],
                'transaction_date' => now(),
                'message' => ($status === 'paid' ? 'Full' : 'Partial').' payment received through advance payment.',
                'reference_number' => $referenceNumber,
            ]);
            $referenceNumbers[] = $referenceNumber;
        }

        return ['amount' => $advanceApplied, 'reference_numbers' => $referenceNumbers];
    }
}
