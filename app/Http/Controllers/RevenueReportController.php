<?php

namespace App\Http\Controllers;

use App\Support\RevenueTransactionAmounts;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RevenueReportController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $report = $this->reportForMonth($request->validate(['month' => ['required', 'date_format:Y-m']])['month']);

        return response()->json([
            'month' => $report['month']->format('F Y'),
            'billing_count' => $report['billings']->count(),
            'billing_statuses' => $report['billing_statuses'],
            'payments_received_count' => $report['payments_received']->count(),
            'payments_received_paid_to_date' => number_format($report['payments_received_paid_to_date'], 2),
            'revenue_transactions' => $report['revenue_transactions']->map(fn (object $transaction): array => [
                'transaction_date' => Carbon::parse($transaction->transaction_date)->format('M j, Y'),
                'tenant_name' => $transaction->tenant_name ?: 'Tenant record unavailable',
                'room_number' => $transaction->room_number,
                'amount' => number_format((float) $transaction->revenue_amount, 2),
                'message' => $transaction->message,
            ]),
            'payments_received_details' => $report['payments_received']->map(fn (object $billing): array => [
                'billing_date' => $billing->billing_date,
                'payment_date' => $billing->last_pay_date,
                'tenant_name' => $billing->tenant_name ?: 'Tenant record unavailable',
                'room_number' => $billing->room_number,
                'total_billed' => number_format($billing->total_billed, 2),
                'amount_paid' => number_format((float) $billing->amount_paid, 2),
                'balance_due' => number_format($billing->balance_due, 2),
                'payment_method' => $billing->payment_method,
            ]),
            'tenants_added' => $report['tenants_added'],
            'tenants_inactivated' => $report['tenants_inactivated'],
            'added_tenant_details' => $report['added_tenant_details'],
            'inactivated_tenant_details' => $report['inactivated_tenant_details'],
            'billed_total' => number_format($report['billed_total'], 2),
            'paid_total' => number_format($report['paid_total'], 2),
            'outstanding_total' => number_format($report['outstanding_total'], 2),
            'total_revenue' => number_format($report['total_revenue'], 2),
            'maintenance_total' => number_format($report['maintenance_total'], 2),
            'maintenance_count' => $report['maintenance_records']->count(),
            'maintenance_details' => $report['maintenance_records']->map(fn (object $item): array => [
                'completed_date' => Carbon::parse($item->effective_completed_at)->format('M j, Y'),
                'description' => $item->subject ?: ($item->admin_notes ?: 'Maintenance work'),
                'tenant_name' => $item->tenant_name ?: 'Property maintenance',
                'room_number' => $item->room_number,
                'actual_cost' => number_format((float) $item->actual_cost, 2),
            ]),
            'net_revenue' => number_format($report['net_revenue'], 2),
            'charge_totals' => collect($report['charge_totals'])
                ->map(fn (float $total): string => number_format($total, 2)),
            'collection_rate' => $report['collection_rate'] === null ? null : number_format($report['collection_rate'], 1),
            'complaints_reported' => $report['complaints']->count(),
            'complaints_resolved' => $report['complaints_resolved'],
            'complaint_status_counts' => $report['complaint_status_counts'],
        ]);
    }

    public function download(Request $request)
    {
        $this->ensureAdmin($request);
        $report = $this->reportForMonth($request->validate(['month' => ['required', 'date_format:Y-m']])['month']);
        $filename = 'nadine-apartment-rentals-revenue-'.$report['month']->format('Y-m').'.pdf';

        return Pdf::loadView('admin.reports.revenue-pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    private function reportForMonth(string $month): array
    {
        $date = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $billings = DB::table('billings')
            ->leftJoin('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'rooms.room_number')
            ->whereBetween('billings.billing_date', [$date->toDateString(), $date->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('billings.billing_date')
            ->get();
        $billings->each(function (object $billing): void {
            $billing->total_billed = (float) $billing->rent_amount
                + (float) $billing->water_bill
                + (float) $billing->electricity_bill
                + (float) $billing->others;
            $billing->balance_due = max(0, $billing->total_billed - (float) $billing->amount_paid);
        });
        $billedTotal = (float) $billings->sum('total_billed');
        $paidTotal = (float) $billings->sum('amount_paid');
        $outstandingTotal = (float) $billings->sum('balance_due');
        $billingStatuses = collect([
            'paid' => 'Paid',
            'partial' => 'Partial',
            'unpaid' => 'Unpaid',
            'overdue' => 'Overdue',
        ])->map(function (string $label, string $status) use ($billings): array {
            $statusBillings = $billings->where('status', $status);

            return [
                'label' => $label,
                'count' => $statusBillings->count(),
                'billed_total' => (float) $statusBillings->sum('total_billed'),
                'paid_total' => (float) $statusBillings->sum('amount_paid'),
                'outstanding_total' => (float) $statusBillings->sum('balance_due'),
            ];
        });
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();
        $revenueTransactions = RevenueTransactionAmounts::annotate(DB::table('transaction_log')
            ->leftJoin('tenants', 'tenants.tenant_id', '=', 'transaction_log.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'tenants.room_id')
            ->select('transaction_log.*', 'tenants.tenant_name', 'rooms.room_number')
            ->whereNotNull('transaction_date')
            ->whereBetween('transaction_log.transaction_date', [$monthStart->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->orderBy('transaction_log.transaction_date')
            ->orderBy('transaction_log.t_id')
            ->get())
            ->filter(fn (object $transaction): bool => $transaction->revenue_amount > 0)
            ->values();
        $totalRevenue = (float) $revenueTransactions->sum('revenue_amount');
        $maintenanceRecords = Schema::hasTable('maintenance')
            ? DB::table('maintenance')
                ->leftJoin('complaints', 'complaints.complaint_id', '=', 'maintenance.complaint_id')
                ->leftJoin('tenants', 'tenants.tenant_id', '=', 'complaints.tenant_id')
                ->leftJoin('rooms', 'rooms.room_id', '=', 'tenants.room_id')
                ->select('maintenance.*', 'complaints.subject', 'tenants.tenant_name', 'rooms.room_number')
                ->where('maintenance.maintenance_status', 'completed')
                ->get()
                ->map(function (object $item): object {
                    $item->effective_completed_at = $item->completed_at ?: ($item->updated_at ?: $item->created_at);

                    return $item;
                })
                ->filter(fn (object $item): bool => $item->effective_completed_at !== null
                    && Carbon::parse($item->effective_completed_at)->betweenIncluded($monthStart, $monthEnd))
                ->values()
            : collect();
        $maintenanceTotal = (float) $maintenanceRecords->sum('actual_cost');
        $netRevenue = $totalRevenue - $maintenanceTotal;
        $paymentsReceived = DB::table('billings')
            ->leftJoin('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'rooms.room_number')
            ->whereNotNull('billings.last_pay_date')
            ->where('billings.amount_paid', '>', 0)
            ->whereBetween('billings.last_pay_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderByDesc('billings.last_pay_date')
            ->get()
            ->each(function (object $billing): void {
                $billing->total_billed = (float) $billing->rent_amount
                    + (float) $billing->water_bill
                    + (float) $billing->electricity_bill
                    + (float) $billing->others;
                $billing->balance_due = max(0, $billing->total_billed - (float) $billing->amount_paid);
            });
        $complaints = DB::table('complaints')
            ->leftJoin('tenants', 'tenants.tenant_id', '=', 'complaints.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'complaints.room_id')
            ->select(
                'complaints.*',
                'tenants.tenant_name',
                'rooms.room_number',
            )
            ->whereBetween('complaints.sent_at', [$monthStart, $monthEnd])
            ->orderBy('complaints.sent_at')
            ->get();
        $complaintStatusCounts = collect(['pending', 'in progress', 'resolved', 'rejected'])
            ->mapWithKeys(fn (string $status): array => [
                $status => $complaints->where('status', $status)->count(),
            ]);
        $complaintsResolved = DB::table('complaints')
            ->whereNotNull('fixed_at')
            ->whereBetween('fixed_at', [$monthStart, $monthEnd])
            ->count();
        $tenantAuditLogs = DB::table('audit_log')
            ->where('table_affected', 'tenants')
            ->whereBetween('date_manipulated', [$monthStart, $monthEnd])
            ->orderBy('date_manipulated')
            ->get();
        $addedTenantIds = $tenantAuditLogs
            ->where('action', 'INSERT')
            ->pluck('record_id')
            ->filter()
            ->unique()
            ->values();
        $lastStatusChangeByTenant = $tenantAuditLogs
            ->filter(fn (object $audit): bool => $audit->action === 'UPDATE' && str_contains((string) $audit->details, 'Status:'))
            ->groupBy('record_id')
            ->map(fn ($audits) => $audits->last());
        $inactivatedTenantIds = $lastStatusChangeByTenant
            ->filter(fn (object $audit): bool => str_contains((string) $audit->details, 'Status: "Active" to "Inactive"'))
            ->keys()
            ->filter()
            ->values();
        $tenantDetails = $this->tenantDetails($addedTenantIds->merge($inactivatedTenantIds)->unique());
        $addedTenantDetails = $addedTenantIds->map(fn (int $tenantId): ?object => $tenantDetails->get($tenantId))->filter()->values();
        $inactivatedTenantDetails = $inactivatedTenantIds->map(fn (int $tenantId): ?object => $tenantDetails->get($tenantId))->filter()->values();

        return [
            'month' => $date,
            'billings' => $billings,
            'payments_received' => $paymentsReceived,
            'payments_received_paid_to_date' => (float) $paymentsReceived->sum('amount_paid'),
            'revenue_transactions' => $revenueTransactions,
            'total_revenue' => $totalRevenue,
            'maintenance_records' => $maintenanceRecords,
            'maintenance_total' => $maintenanceTotal,
            'net_revenue' => $netRevenue,
            'billed_total' => $billedTotal,
            'paid_total' => $paidTotal,
            'outstanding_total' => $outstandingTotal,
            'charge_totals' => [
                'rent' => (float) $billings->sum('rent_amount'),
                'water' => (float) $billings->sum('water_bill'),
                'electricity' => (float) $billings->sum('electricity_bill'),
                'other' => (float) $billings->sum('others'),
            ],
            'billing_statuses' => $billingStatuses,
            'collection_rate' => $billedTotal > 0 ? ($paidTotal / $billedTotal) * 100 : null,
            'tenants_added' => $addedTenantDetails->count(),
            'tenants_inactivated' => $inactivatedTenantDetails->count(),
            'added_tenant_details' => $addedTenantDetails,
            'inactivated_tenant_details' => $inactivatedTenantDetails,
            'complaints' => $complaints,
            'complaints_resolved' => $complaintsResolved,
            'complaint_status_counts' => $complaintStatusCounts,
        ];
    }

    private function tenantDetails(Collection $tenantIds): Collection
    {
        return DB::table('tenants')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'tenants.room_id')
            ->whereIn('tenants.tenant_id', $tenantIds)
            ->select(
                'tenants.tenant_id',
                'tenants.tenant_name',
                'tenants.tenant_email',
                'tenants.tenant_number',
                'tenants.move_in_date',
                'tenants.status',
                'rooms.room_number',
            )
            ->get()
            ->keyBy('tenant_id');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
    }
}
