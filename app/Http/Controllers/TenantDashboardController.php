<?php

namespace App\Http\Controllers;

use App\Services\PayMongoPaymentStatusService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantDashboardController extends Controller
{
    public function __invoke(Request $request, PayMongoPaymentStatusService $payMongoPaymentStatus): View
    {
        $account = $request->user();
        $tenant = DB::table('tenants')
            ->where('tenant_email', $account->username)
            ->first();

        if ($tenant) {
            DB::table('paymongo_payments')
                ->where('tenant_id', $tenant->tenant_id)
                ->where('status', 'pending')
                ->whereNotNull('paymongo_link_id')
                ->orderByDesc('created_at')
                ->get()
                ->each(fn (object $payment) => $payMongoPaymentStatus->confirm($payment));
        }

        $room = $tenant
            ? DB::table('rooms')->where('room_id', $tenant->room_id)->first()
            : null;

        $roommates = $tenant && $tenant->room_id
            ? DB::table('tenants')
                ->where('room_id', $tenant->room_id)
                ->where('status', 'Active')
                ->orderByRaw('tenant_id = ? desc', [$tenant->tenant_id])
                ->orderBy('move_in_date')
                ->get(['tenant_id', 'tenant_name', 'image', 'move_in_date'])
            : collect();

        $billings = $tenant
            ? DB::table('billings')->where('tenant_id', $tenant->tenant_id)->orderByDesc('billing_date')->get()
            : collect();
        $billingsByMonth = $billings
            ->groupBy(fn (object $billing): string => Carbon::parse($billing->billing_date)->format('Y-m'))
            ->sortKeysDesc();
        $complaints = $tenant
            ? DB::table('complaints')->where('tenant_id', $tenant->tenant_id)->orderByDesc('sent_at')->get()
            : collect();
        $advancePayments = $tenant
            ? round((float) DB::table('advance_payments')
                ->where('tenant_id', $tenant->tenant_id)
                ->where('amount', '>', 0)
                ->sum('amount'), 2)
            : 0.0;
        $pendingPaymongoPayments = $tenant
            ? DB::table('paymongo_payments')
                ->where('tenant_id', $tenant->tenant_id)
                ->where('status', 'pending')
                ->whereNotNull('paymongo_link_id')
                ->orderByDesc('created_at')
                ->get()
            : collect();
        $paymongoPayments = $tenant
            ? DB::table('paymongo_payments')
                ->leftJoin('billings', 'billings.billing_id', '=', 'paymongo_payments.billing_id')
                ->where('paymongo_payments.tenant_id', $tenant->tenant_id)
                ->select('paymongo_payments.*', 'billings.billing_date')
                ->orderByDesc('paymongo_payments.created_at')
                ->orderByDesc('paymongo_payments.id')
                ->get()
            : collect();
        $paymentHistory = $paymongoPayments
            ->map(static function (object $payment): object {
                [$statusLabel, $statusClass, $message] = match ($payment->status) {
                    'failed' => [
                        'Failed / error',
                        'payment-status-failed',
                        $payment->failure_reason ?: 'PayMongo payment failed.',
                    ],
                    'pending' => [
                        'Pending',
                        'payment-status-pending',
                        'PayMongo payment is still processing.',
                    ],
                    'paid' => [
                        'Paid / success',
                        'payment-status-paid',
                        'PayMongo payment completed successfully.',
                    ],
                    'cancelled' => [
                        'Cancelled',
                        'payment-status-cancelled',
                        'PayMongo checkout was cancelled or expired.',
                    ],
                    default => [
                        ucfirst($payment->status),
                        'payment-status-cancelled',
                        'PayMongo payment status: '.$payment->status,
                    ],
                };

                return (object) [
                    'transaction_date' => $payment->paid_at ?: $payment->created_at,
                    'billing_date' => $payment->billing_date,
                    'amount' => $payment->amount,
                    'reference_number' => $payment->reference_number,
                    'message' => $message,
                    'payment_status' => $payment->status,
                    'payment_status_label' => $statusLabel,
                    'payment_status_class' => $statusClass,
                ];
            })
            ->values();
        $billingTotal = static fn (object $billing): float => (float) $billing->rent_amount
            + (float) $billing->water_bill
            + (float) $billing->electricity_bill
            + (float) $billing->others;
        $billingBalance = fn (object $billing): float => max(0, $billingTotal($billing) - (float) $billing->amount_paid);
        $openBillings = $billings
            ->filter(fn (object $billing): bool => $billingBalance($billing) > 0)
            ->sortBy('billing_date')
            ->values();
        $pendingAmount = (float) $openBillings->sum($billingBalance);
        $paidAmount = (float) $billings->sum('amount_paid');
        $overdueCount = $billings->where('status', 'overdue')->count();
        $latestBilling = $billings->first();
        $nextBilling = $openBillings->first();
        $latestPayment = $billings
            ->filter(fn (object $billing): bool => $billing->last_pay_date !== null && (float) $billing->amount_paid > 0)
            ->sortByDesc('last_pay_date')
            ->first();
        $openComplaintCount = $complaints->whereIn('status', ['pending', 'in progress'])->count();
        $recentBillings = $billings->take(5);

        return view('tenant.dashboard', compact(
            'account',
            'tenant',
            'room',
            'roommates',
            'billings',
            'billingsByMonth',
            'complaints',
            'advancePayments',
            'pendingPaymongoPayments',
            'paymongoPayments',
            'pendingAmount',
            'paidAmount',
            'overdueCount',
            'latestBilling',
            'nextBilling',
            'latestPayment',
            'openComplaintCount',
            'recentBillings',
            'openBillings',
            'paymentHistory',
        ));
    }
}
