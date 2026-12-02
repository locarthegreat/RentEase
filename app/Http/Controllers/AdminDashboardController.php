<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Services\PayMongoPaymentStatusService;
use App\Support\BillingCycleCalculator;
use App\Support\RevenueTransactionAmounts;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request, PayMongoPaymentStatusService $payMongoPaymentStatus): View
    {
        $account = $request->user();
        abort_unless(in_array($account->role, ['admin', 'owner'], true), 403);

        DB::table('paymongo_payments')
            ->where('status', 'pending')
            ->whereNotNull('paymongo_link_id')
            ->orderByDesc('created_at')
            ->get()
            ->each(fn (object $payment) => $payMongoPaymentStatus->confirm($payment));

        $adminProfile = $account->admin_id
            ? DB::table('admins')->where('admin_id', $account->admin_id)->first()
            : null;
        $profileImage = $account->profile_image ?: $adminProfile?->image;
        $admins = $account->role === 'owner'
            ? DB::table('admins')->leftJoin('accounts', 'accounts.admin_id', '=', 'admins.admin_id')->select('admins.*', 'accounts.user_id')->orderBy('admins.admin_name')->get()
            : collect();
        $allTenants = DB::table('tenants')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'tenants.room_id')
            ->select('tenants.*', 'rooms.room_number', 'rooms.building_number', 'rooms.rent_price')
            ->orderByDesc('tenants.tenant_id')
            ->get();
        $tenants = $allTenants
            ->filter(fn (object $tenant): bool => strcasecmp((string) $tenant->status, 'Active') === 0)
            ->values();
        $inactiveTenants = $allTenants
            ->filter(fn (object $tenant): bool => strcasecmp((string) $tenant->status, 'Inactive') === 0)
            ->values();
        $activeTenantCounts = DB::table('tenants')
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->selectRaw('room_id, COUNT(*) as active_tenants_count')
            ->groupBy('room_id')
            ->pluck('active_tenants_count', 'room_id');
        $rooms = DB::table('rooms')
            ->orderBy('building_number')
            ->orderBy('room_number')
            ->get()
            ->map(function (object $room) use ($activeTenantCounts): object {
                $room->tenants_count = (int) ($activeTenantCounts[$room->room_id] ?? 0);
                $room->availability_status = match (true) {
                    $room->tenants_count >= (int) $room->maximum_tenants => 'FULL',
                    $room->tenants_count > 0 => 'OCCUPIED',
                    default => 'VACANT',
                };

                return $room;
            });
        $billingQuery = fn () => DB::table('billings')
            ->join('tenants', 'tenants.tenant_id', '=', 'billings.tenant_id')
            ->join('rooms', 'rooms.room_id', '=', 'billings.room_id')
            ->select('billings.*', 'tenants.tenant_name', 'rooms.room_number');
        $billings = $billingQuery()
            ->orderByDesc('billings.billing_date')
            ->get();
        $transactionLogs = RevenueTransactionAmounts::annotate(DB::table('transaction_log')
            ->leftJoin('tenants', 'tenants.tenant_id', '=', 'transaction_log.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'tenants.room_id')
            ->leftJoin('billings', 'billings.billing_id', '=', 'transaction_log.billing_id')
            ->select(
                'transaction_log.*',
                'tenants.tenant_name',
                'rooms.room_number',
                'billings.billing_date',
            )
            ->orderByDesc('transaction_log.transaction_date')
            ->orderByDesc('transaction_log.t_id')
            ->get());
        $advancePayments = DB::table('advance_payments')
            ->join('tenants', 'tenants.tenant_id', '=', 'advance_payments.tenant_id')
            ->where('advance_payments.amount', '<>', 0)
            ->select('advance_payments.*', 'tenants.tenant_name')
            ->orderByDesc('advance_payments.payment_date')
            ->paginate(10, ['*'], 'advance_payment_page')
            ->withQueryString();
        $advancePaymentTotal = round((float) DB::table('advance_payments')
            ->where('amount', '>', 0)
            ->sum('amount'), 2);
        $complaints = DB::table('complaints')
            ->join('tenants', 'tenants.tenant_id', '=', 'complaints.tenant_id')
            ->leftJoin('rooms', 'rooms.room_id', '=', 'complaints.room_id')
            ->select('complaints.*', 'tenants.tenant_name', 'rooms.room_number')
            ->orderByDesc('complaints.sent_at')
            ->get();
        $newComplaintCount = $complaints->where('status', 'pending')->count();
        $maintenance = Schema::hasTable('maintenance')
            ? DB::table('maintenance')
                ->leftJoin('complaints', 'complaints.complaint_id', '=', 'maintenance.complaint_id')
                ->leftJoin('tenants', 'tenants.tenant_id', '=', 'complaints.tenant_id')
                ->leftJoin('rooms', 'rooms.room_id', '=', 'complaints.room_id')
                ->select(
                    'maintenance.maintenance_id',
                    'maintenance.complaint_id',
                    'complaints.subject',
                    'complaints.description',
                    'complaints.status as complaint_status',
                    'complaints.sent_at',
                    'tenants.tenant_name',
                    'rooms.room_number',
                    'maintenance.maintenance_status',
                    'maintenance.scheduled_at',
                    'maintenance.started_at',
                    'maintenance.completed_at',
                    'maintenance.actual_cost',
                    'maintenance.admin_notes',
                    'maintenance.created_at',
                    'maintenance.updated_at',
                )
                ->orderByDesc('maintenance.updated_at')
                ->orderByDesc('maintenance.maintenance_id')
                ->get()
            : collect();
        $maintenanceByComplaint = $maintenance
            ->whereNotNull('complaint_id')
            ->keyBy('complaint_id');
        $unassignedComplaints = $complaints
            ->filter(fn (object $complaint): bool => ! $maintenanceByComplaint->has($complaint->complaint_id)
                && ! in_array(strtolower((string) $complaint->status), ['resolved', 'rejected'], true))
            ->values();
        $openMaintenanceCount = $maintenance
            ->whereIn('maintenance_status', ['pending', 'scheduled', 'in progress'])
            ->count();
        $inquiryFilters = $request->validate([
            'inquiry_search' => ['nullable', 'string', 'max:100'],
            'inquiry_status' => ['nullable', 'in:new,contacted'],
            'inquiry_sort' => ['nullable', 'in:latest,oldest'],
        ]);
        $newInquiryCount = Inquiry::query()->where('status', 'new')->count();
        $inquiries = Inquiry::query()
            ->when($inquiryFilters['inquiry_search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->when($inquiryFilters['inquiry_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('created_at', ($inquiryFilters['inquiry_sort'] ?? 'latest') === 'oldest' ? 'asc' : 'desc')
            ->paginate(15, ['*'], 'inquiry_page')
            ->withQueryString();

        $billingTotal = $billings->sum(fn (object $billing): float => (float) $billing->rent_amount
            + (float) $billing->water_bill
            + (float) $billing->electricity_bill
            + (float) $billing->others);
        $paidTotal = (float) $transactionLogs->sum('revenue_amount');
        $revenueBillings = $billings
            ->filter(fn (object $billing): bool => (float) $billing->amount_paid > 0 && $billing->last_pay_date !== null)
            ->values();
        $overdueBillings = $billings->where('status', 'overdue');
        $cashPayableBillings = $billings
            ->filter(function (object $billing): bool {
                $total = (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others;

                return (float) $billing->amount_paid < $total;
            })
            ->sortByDesc('billing_date')
            ->values();
        $tenantAdvanceCredits = DB::table('advance_payments')
            ->selectRaw('tenant_id, SUM(amount) as amount')
            ->groupBy('tenant_id')
            ->pluck('amount', 'tenant_id')
            ->map(fn ($amount): float => round((float) $amount, 2));
        $currentBillings = $billingQuery()
            ->whereIn('billings.status', ['unpaid', 'partial', 'overdue'])
            ->orderByDesc('billings.billing_date')
            ->paginate(10, ['*'], 'current_billing_page')
            ->withQueryString();
        $overdueBillingRecords = $billingQuery()
            ->where('billings.status', 'overdue')
            ->orderByDesc('billings.billing_date')
            ->paginate(10, ['*'], 'overdue_billing_page')
            ->withQueryString();
        $paidBillings = $billingQuery()
            ->where('billings.status', 'paid')
            ->orderByDesc('billings.last_pay_date')
            ->paginate(10, ['*'], 'paid_billing_page')
            ->withQueryString();
        $outstandingTotal = $billings->sum(fn (object $billing): float => max(
            0,
            (float) $billing->rent_amount
                + (float) $billing->water_bill
                + (float) $billing->electricity_bill
                + (float) $billing->others
                - (float) $billing->amount_paid,
        ));
        $today = now();
        $rawDashboardMonth = $request->query('dashboard_month');
        if (is_string($rawDashboardMonth) && preg_match('/^(\d{4})-(\d{2})$/', $rawDashboardMonth, $matches) === 1) {
            $selectedDashboardYear = (int) $matches[1];
            $selectedDashboardMonthValue = (string) (int) $matches[2];
        } else {
            $validatedPeriod = $request->validate([
                'dashboard_month' => ['nullable', 'regex:/^(all|0?[1-9]|1[0-2])$/'],
                'dashboard_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            ]);
            $selectedDashboardYear = (int) ($validatedPeriod['dashboard_year'] ?? $today->year);
            $monthInput = $validatedPeriod['dashboard_month'] ?? (string) $today->month;
            $selectedDashboardMonthValue = $monthInput === 'all' ? 'all' : (string) (int) $monthInput;
        }

        if ($selectedDashboardYear < 2000 || $selectedDashboardYear > 2100) {
            $selectedDashboardYear = (int) $today->year;
        }
        if ($selectedDashboardMonthValue !== 'all' && ((int) $selectedDashboardMonthValue < 1 || (int) $selectedDashboardMonthValue > 12)) {
            $selectedDashboardMonthValue = (string) $today->month;
        }

        if ($selectedDashboardMonthValue === 'all') {
            $periodStart = Carbon::create($selectedDashboardYear, 1, 1)->startOfYear();
            $periodEnd = $periodStart->copy()->addYear();
            $previousPeriodStart = $periodStart->copy()->subYear();
            $previousPeriodEnd = $periodStart->copy();
            $dashboardRangeLabel = (string) $selectedDashboardYear;
            $dashboardRange = 'all';
        } else {
            $selectedDashboardMonth = Carbon::create($selectedDashboardYear, (int) $selectedDashboardMonthValue, 1)->startOfMonth();
            $periodStart = $selectedDashboardMonth->copy();
            $periodEnd = $selectedDashboardMonth->copy()->addMonth();
            $previousPeriodStart = $selectedDashboardMonth->copy()->subMonth();
            $previousPeriodEnd = $selectedDashboardMonth->copy();
            $dashboardRangeLabel = $selectedDashboardMonth->format('F Y');
            $dashboardRange = $selectedDashboardMonth->format('Y-m');
        }

        $inPeriod = fn (?string $date, Carbon $start, Carbon $end): bool => $date !== null && Carbon::parse($date)->betweenIncluded($start, $end->copy()->subSecond());
        $periodBillings = $billings->filter(fn (object $billing): bool => $inPeriod($billing->billing_date, $periodStart, $periodEnd));
        $periodExpectedRevenue = (float) $periodBillings->sum(fn (object $billing): float => (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others);
        $periodCollectedRevenue = (float) $transactionLogs
            ->filter(fn (object $transaction): bool => $inPeriod($transaction->transaction_date, $periodStart, $periodEnd))
            ->sum('revenue_amount');
        $completedMaintenance = $maintenance
            ->filter(fn (object $item): bool => strtolower((string) $item->maintenance_status) === 'completed')
            ->map(function (object $item): object {
                $item->effective_completed_at = $item->completed_at ?: ($item->updated_at ?: $item->created_at);

                return $item;
            })
            ->values();
        $periodMaintenanceRecords = $completedMaintenance
            ->filter(fn (object $item): bool => $inPeriod($item->effective_completed_at, $periodStart, $periodEnd))
            ->values();
        $periodMaintenanceTotal = (float) $periodMaintenanceRecords->sum('actual_cost');
        $periodMaintenanceCount = $periodMaintenanceRecords->count();
        $totalCompletedMaintenanceCost = (float) $completedMaintenance->sum('actual_cost');
        $netRevenue = $periodCollectedRevenue - $periodMaintenanceTotal;
        $allTimeNetRevenue = (float) $paidTotal - $totalCompletedMaintenanceCost;
        $previousPeriodRevenue = (float) $transactionLogs
            ->filter(fn (object $transaction): bool => $inPeriod($transaction->transaction_date, $previousPeriodStart, $previousPeriodEnd))
            ->sum('revenue_amount');
        $periodRevenueChange = $previousPeriodRevenue > 0 ? (($periodCollectedRevenue - $previousPeriodRevenue) / $previousPeriodRevenue) * 100 : null;
        $periodOutstandingTotal = (float) $periodBillings->sum(fn (object $billing): float => max(0, (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others - (float) $billing->amount_paid));
        $periodOverdueBillings = $periodBillings->where('status', 'overdue');
        $periodOverdueBillingCount = $periodOverdueBillings->count();
        $periodOverdueTotal = (float) $periodOverdueBillings->sum(fn (object $billing): float => max(0, (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others - (float) $billing->amount_paid));
        $periodNewTenantCount = $allTenants->filter(fn (object $tenant): bool => $inPeriod($tenant->move_in_date, $periodStart, $periodEnd))->count();
        $overdueTotal = (float) $overdueBillings->sum(fn (object $billing): float => max(0, (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others - (float) $billing->amount_paid));
        $collectionRate = $periodExpectedRevenue > 0 ? ($periodCollectedRevenue / $periodExpectedRevenue) * 100 : null;
        $thisMonthTransactions = $transactionLogs->filter(fn (object $transaction): bool => $transaction->transaction_date !== null && Carbon::parse($transaction->transaction_date)->isSameMonth($today));
        $lastMonthTransactions = $transactionLogs->filter(fn (object $transaction): bool => $transaction->transaction_date !== null && Carbon::parse($transaction->transaction_date)->isSameMonth($today->copy()->subMonth()));
        $thisMonthRevenue = (float) $thisMonthTransactions->sum('revenue_amount');
        $lastMonthRevenue = (float) $lastMonthTransactions->sum('revenue_amount');
        $monthlyRevenueChange = $lastMonthRevenue > 0
            ? (($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100
            : null;
        $trendMonths = $selectedDashboardMonthValue === 'all'
            ? collect(range(1, 12))->map(fn (int $monthNumber): Carbon => Carbon::create($selectedDashboardYear, $monthNumber, 1))
            : collect(range(5, 0))->map(fn (int $monthsAgo): Carbon => $selectedDashboardMonth->copy()->subMonths($monthsAgo));
        $spansMultipleYears = $trendMonths->map(fn (Carbon $month): int => $month->year)->unique()->count() > 1;
        $monthlyRevenue = $trendMonths->map(function (Carbon $month) use ($transactionLogs, $completedMaintenance, $allTenants, $spansMultipleYears): array {
            $revenue = (float) $transactionLogs
                ->filter(fn (object $transaction): bool => $transaction->transaction_date !== null && Carbon::parse($transaction->transaction_date)->isSameMonth($month))
                ->sum('revenue_amount');
            $maintenanceCost = (float) $completedMaintenance
                ->filter(fn (object $item): bool => Carbon::parse($item->effective_completed_at)->isSameMonth($month))
                ->sum('actual_cost');

            return [
                'label' => $spansMultipleYears ? $month->format("M 'y") : $month->format('M'),
                'amount' => $revenue,
                'net_revenue' => $revenue - $maintenanceCost,
                'maintenance_cost' => $maintenanceCost,
                'new_tenants' => $allTenants
                    ->filter(fn (object $tenant): bool => Carbon::parse($tenant->move_in_date)->isSameMonth($month))
                    ->count(),
                'active_tenants' => $allTenants
                    ->filter(fn (object $tenant): bool => Carbon::parse($tenant->move_in_date)->isSameMonth($month) && strcasecmp((string) $tenant->status, 'Active') === 0)
                    ->count(),
                'inactive_tenants' => $allTenants
                    ->filter(fn (object $tenant): bool => Carbon::parse($tenant->move_in_date)->isSameMonth($month) && strcasecmp((string) $tenant->status, 'Inactive') === 0)
                    ->count(),
            ];
        });
        $recentActivity = $account->role === 'owner'
            ? DB::table('audit_log')
                ->leftJoin('accounts', 'accounts.user_id', '=', 'audit_log.user_id')
                ->select('audit_log.*', 'accounts.name as actor_name')
                ->orderByDesc('audit_log.date_manipulated')
                ->limit(20)
                ->get()
                ->map(fn (object $audit): object => (object) [
                    'icon' => match ($audit->action) {
                        'INSERT' => 'bi-plus-circle',
                        'UPDATE' => 'bi-pencil-square',
                        'DELETE' => 'bi-trash3',
                        default => 'bi-clock-history',
                    },
                    'message' => trim(($audit->actor_name ?: 'System').' '.strtolower($audit->action).' '.str_replace('_', ' ', $audit->table_affected).($audit->details ? ': '.$audit->details : '')),
                    'at' => Carbon::parse($audit->date_manipulated),
                ])
            : collect();
        $nearCapacityRooms = $rooms->filter(function (object $room): bool {
            if ($room->maximum_tenants <= 0) {
                return false;
            }

            $occupancy = $room->tenants_count / $room->maximum_tenants;

            return $occupancy >= 0.8 && $occupancy < 1;
        });
        $billingDatesByTenant = $billings
            ->groupBy('tenant_id')
            ->map(fn ($tenantBillings): array => $tenantBillings
                ->pluck('billing_date')
                ->map(fn (string $billingDate): string => Carbon::parse($billingDate)->toDateString())
                ->all());
        $pendingBillingCyclesByTenant = $tenants->mapWithKeys(fn (object $tenant): array => [
            $tenant->tenant_id => BillingCycleCalculator::missingDates(
                $tenant->move_in_date,
                $today,
                $billingDatesByTenant->get($tenant->tenant_id, []),
            ),
        ]);
        $pendingBillingCyclesInPeriodByTenant = $pendingBillingCyclesByTenant
            ->map(fn (array $dates): array => collect($dates)
                ->filter(fn (string $date): bool => $inPeriod($date, $periodStart, $periodEnd))
                ->values()
                ->all());
        $pendingBillingCycleCount = $pendingBillingCyclesInPeriodByTenant
            ->sum(fn (array $dates): int => count($dates));
        $tenantsNeedingBillingCount = $pendingBillingCyclesInPeriodByTenant
            ->filter(fn (array $dates): bool => $dates !== [])
            ->count();
        $totalBedCount = (int) $rooms->sum('maximum_tenants');
        $occupiedBedCount = (int) $rooms->sum('tenants_count');
        $vacantBedCount = max(0, $totalBedCount - $occupiedBedCount);
        $vacantBedPercentage = $totalBedCount > 0 ? ($vacantBedCount / $totalBedCount) * 100 : 0;
        $revenueByYear = $transactionLogs
            ->filter(fn (object $transaction): bool => $transaction->transaction_date !== null && $transaction->revenue_amount > 0)
            ->groupBy(fn (object $transaction): string => Carbon::parse($transaction->transaction_date)->format('Y'))
            ->map(fn ($yearTransactions): float => (float) $yearTransactions->sum('revenue_amount'))
            ->sortKeysDesc();
        $currentYear = (int) $today->format('Y');
        $earliestDataYear = collect()
            ->merge($billings->pluck('billing_date'))
            ->merge($billings->pluck('last_pay_date'))
            ->merge($transactionLogs->pluck('transaction_date'))
            ->merge($completedMaintenance->pluck('effective_completed_at'))
            ->merge($allTenants->pluck('move_in_date'))
            ->filter()
            ->map(fn (string $date): int => (int) Carbon::parse($date)->format('Y'))
            ->min();
        $firstDashboardYear = min($currentYear - 5, $earliestDataYear ?: $currentYear, $selectedDashboardYear);
        $maxDashboardYear = max($currentYear, $selectedDashboardYear);
        $dashboardYears = collect(range($maxDashboardYear, $firstDashboardYear))->values();
        $revenueYears = $dashboardYears->map(fn (int $year): string => (string) $year);
        $selectedRevenueYear = (string) $request->query('revenue_year', (string) $selectedDashboardYear);
        if (! $revenueYears->contains($selectedRevenueYear)) {
            $selectedRevenueYear = (string) ($revenueYears->first() ?? $currentYear);
        }
        $revenueMonthInput = $request->query('revenue_month');
        $selectedRevenueMonthValue = is_string($revenueMonthInput) && preg_match('/^(0?[1-9]|1[0-2])$/', $revenueMonthInput) === 1
            ? (string) (int) $revenueMonthInput
            : ($selectedDashboardMonthValue === 'all' ? (string) $today->month : $selectedDashboardMonthValue);
        $revenuePeriodStart = Carbon::create((int) $selectedRevenueYear, (int) $selectedRevenueMonthValue, 1)->startOfMonth();
        $revenuePeriodEnd = $revenuePeriodStart->copy()->addMonth();
        $revenuePeriodLabel = $revenuePeriodStart->format('F Y');
        $revenuePeriodCollected = (float) $transactionLogs
            ->filter(fn (object $transaction): bool => $inPeriod($transaction->transaction_date, $revenuePeriodStart, $revenuePeriodEnd))
            ->sum('revenue_amount');
        $revenuePeriodMaintenanceRecords = $completedMaintenance
            ->filter(fn (object $item): bool => $inPeriod($item->effective_completed_at, $revenuePeriodStart, $revenuePeriodEnd));
        $revenuePeriodMaintenanceTotal = (float) $revenuePeriodMaintenanceRecords->sum('actual_cost');
        $revenuePeriodNet = $revenuePeriodCollected - $revenuePeriodMaintenanceTotal;
        $selectedYearBillings = $revenueBillings
            ->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->format('Y') === $selectedRevenueYear)
            ->sortByDesc('last_pay_date')
            ->values();
        $selectedYearMaintenanceTotal = (float) $completedMaintenance
            ->filter(fn (object $item): bool => Carbon::parse($item->effective_completed_at)->format('Y') === $selectedRevenueYear)
            ->sum('actual_cost');
        $selectedYearNetRevenue = (float) $selectedYearBillings->sum('amount_paid') - $selectedYearMaintenanceTotal;
        $selectedYearMonthlyRevenue = collect(range(1, 12))->map(function (int $monthNumber) use ($transactionLogs, $selectedRevenueYear): array {
            $month = Carbon::create((int) $selectedRevenueYear, $monthNumber, 1);

            return [
                'label' => $month->format('M'),
                'amount' => (float) $transactionLogs
                    ->filter(fn (object $transaction): bool => $transaction->transaction_date !== null
                        && Carbon::parse($transaction->transaction_date)->year === (int) $selectedRevenueYear
                        && Carbon::parse($transaction->transaction_date)->month === $monthNumber)
                    ->sum('revenue_amount'),
            ];
        });

        return view('admin.dashboard', [
            'account' => $account,
            'adminProfile' => $adminProfile,
            'profileImage' => $profileImage,
            'admins' => $admins,
            'tenants' => $tenants,
            'totalTenantCount' => $allTenants->count(),
            'inactiveTenants' => $inactiveTenants,
            'rooms' => $rooms,
            'billings' => $billings,
            'cashPayableBillings' => $cashPayableBillings,
            'tenantAdvanceCredits' => $tenantAdvanceCredits,
            'currentBillings' => $currentBillings,
            'paidBillings' => $paidBillings,
            'overdueBillingRecords' => $overdueBillingRecords,
            'advancePayments' => $advancePayments,
            'advancePaymentTotal' => $advancePaymentTotal,
            'complaints' => $complaints,
            'newComplaintCount' => $newComplaintCount,
            'maintenance' => $maintenance,
            'maintenanceByComplaint' => $maintenanceByComplaint,
            'unassignedComplaints' => $unassignedComplaints,
            'openMaintenanceCount' => $openMaintenanceCount,
            'inquiries' => $inquiries,
            'inquiryFilters' => $inquiryFilters,
            'newInquiryCount' => $newInquiryCount,
            'activeTenantCount' => $tenants->count(),
            'fullyOccupiedRoomCount' => $rooms->filter(fn (object $room): bool => $room->maximum_tenants > 0 && $room->tenants_count >= $room->maximum_tenants)->count(),
            'vacantRoomCount' => $rooms->where('tenants_count', 0)->count(),
            'availableRoomCount' => $rooms->where('availability_status', '!=', 'FULL')->count(),
            'pendingBillingCount' => $billings->whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'overdueBillingCount' => $overdueBillings->count(),
            'pendingBillingCyclesByTenant' => $pendingBillingCyclesByTenant,
            'pendingBillingCyclesInPeriodByTenant' => $pendingBillingCyclesInPeriodByTenant,
            'pendingBillingCycleCount' => $pendingBillingCycleCount,
            'tenantsNeedingBillingCount' => $tenantsNeedingBillingCount,
            'totalBedCount' => $totalBedCount,
            'occupiedBedCount' => $occupiedBedCount,
            'vacantBedCount' => $vacantBedCount,
            'vacantBedPercentage' => $vacantBedPercentage,
            'billingTotal' => $billingTotal,
            'paidTotal' => $paidTotal,
            'outstandingTotal' => $outstandingTotal,
            'overdueBillings' => $overdueBillings,
            'pendingComplaintCount' => $complaints->whereIn('status', ['pending', 'in progress'])->count(),
            'totalUserCount' => DB::table('accounts')->count(),
            'thisMonthRevenue' => $thisMonthRevenue,
            'monthlyRevenueChange' => $monthlyRevenueChange,
            'dashboardRange' => $dashboardRange,
            'selectedDashboardMonthValue' => $selectedDashboardMonthValue,
            'selectedDashboardYear' => $selectedDashboardYear,
            'dashboardYears' => $dashboardYears,
            'dashboardRangeLabel' => $dashboardRangeLabel,
            'periodCollectedRevenue' => $periodCollectedRevenue,
            'periodMaintenanceTotal' => $periodMaintenanceTotal,
            'periodMaintenanceCount' => $periodMaintenanceCount,
            'totalCompletedMaintenanceCost' => $totalCompletedMaintenanceCost,
            'netRevenue' => $netRevenue,
            'allTimeNetRevenue' => $allTimeNetRevenue,
            'periodExpectedRevenue' => $periodExpectedRevenue,
            'periodOutstandingTotal' => $periodOutstandingTotal,
            'periodOverdueBillingCount' => $periodOverdueBillingCount,
            'periodOverdueTotal' => $periodOverdueTotal,
            'periodNewTenantCount' => $periodNewTenantCount,
            'previousPeriodRevenue' => $previousPeriodRevenue,
            'periodRevenueChange' => $periodRevenueChange,
            'overdueTotal' => $overdueTotal,
            'collectionRate' => $collectionRate,
            'monthlyRevenue' => $monthlyRevenue,
            'recentTenants' => $tenants->take(4),
            'recentBillings' => $billings->take(5),
            'recentActivity' => $recentActivity,
            'nearCapacityRooms' => $nearCapacityRooms,
            'revenueByYear' => $revenueByYear,
            'revenueYears' => $revenueYears,
            'selectedRevenueYear' => $selectedRevenueYear,
            'selectedRevenueMonthValue' => $selectedRevenueMonthValue,
            'revenuePeriodLabel' => $revenuePeriodLabel,
            'revenuePeriodCollected' => $revenuePeriodCollected,
            'revenuePeriodMaintenanceTotal' => $revenuePeriodMaintenanceTotal,
            'revenuePeriodMaintenanceCount' => $revenuePeriodMaintenanceRecords->count(),
            'revenuePeriodNet' => $revenuePeriodNet,
            'selectedYearBillings' => $selectedYearBillings,
            'selectedYearMaintenanceTotal' => $selectedYearMaintenanceTotal,
            'selectedYearNetRevenue' => $selectedYearNetRevenue,
            'selectedYearMonthlyRevenue' => $selectedYearMonthlyRevenue,
            'transactionLogs' => $transactionLogs,
        ]);
    }
}
