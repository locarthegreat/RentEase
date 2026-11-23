<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Services\PayMongoPaymentStatusService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $transactionLogs = DB::table('transaction_log')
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
            ->get();
        $advancePayments = DB::table('advance_payments')
            ->join('tenants', 'tenants.tenant_id', '=', 'advance_payments.tenant_id')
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
        $paidTotal = $billings->sum('amount_paid');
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
        $dashboardRange = $request->query('dashboard_range', 'this_month');
        $allowedDashboardRanges = ['this_month', 'last_month', 'last_6_months', 'this_year', 'last_12_months'];
        if (! in_array($dashboardRange, $allowedDashboardRanges, true)) {
            $dashboardRange = 'this_month';
        }
        [$periodStart, $periodEnd, $previousPeriodStart, $previousPeriodEnd, $dashboardRangeLabel] = match ($dashboardRange) {
            'last_month' => [$today->copy()->subMonth()->startOfMonth(), $today->copy()->startOfMonth(), $today->copy()->subMonths(2)->startOfMonth(), $today->copy()->subMonth()->startOfMonth(), 'Last Month'],
            'last_6_months' => [$today->copy()->subMonths(5)->startOfMonth(), $today->copy()->addMonth()->startOfMonth(), $today->copy()->subMonths(11)->startOfMonth(), $today->copy()->subMonths(5)->startOfMonth(), 'Last 6 Months'],
            'this_year' => [$today->copy()->startOfYear(), $today->copy()->addYear()->startOfYear(), $today->copy()->subYear()->startOfYear(), $today->copy()->startOfYear(), 'This Year'],
            'last_12_months' => [$today->copy()->subMonths(11)->startOfMonth(), $today->copy()->addMonth()->startOfMonth(), $today->copy()->subMonths(23)->startOfMonth(), $today->copy()->subMonths(11)->startOfMonth(), 'Last 12 Months'],
            default => [$today->copy()->startOfMonth(), $today->copy()->addMonth()->startOfMonth(), $today->copy()->subMonth()->startOfMonth(), $today->copy()->startOfMonth(), 'This Month'],
        };
        $inPeriod = fn (?string $date, Carbon $start, Carbon $end): bool => $date !== null && Carbon::parse($date)->betweenIncluded($start, $end->copy()->subSecond());
        $periodBillings = $billings->filter(fn (object $billing): bool => $inPeriod($billing->billing_date, $periodStart, $periodEnd));
        $periodExpectedRevenue = (float) $periodBillings->sum(fn (object $billing): float => (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others);
        $periodCollectedRevenue = (float) $revenueBillings->filter(fn (object $billing): bool => $inPeriod($billing->last_pay_date, $periodStart, $periodEnd))->sum('amount_paid');
        $previousPeriodRevenue = (float) $revenueBillings->filter(fn (object $billing): bool => $inPeriod($billing->last_pay_date, $previousPeriodStart, $previousPeriodEnd))->sum('amount_paid');
        $periodRevenueChange = $previousPeriodRevenue > 0 ? (($periodCollectedRevenue - $previousPeriodRevenue) / $previousPeriodRevenue) * 100 : null;
        $periodOutstandingTotal = (float) $periodBillings->sum(fn (object $billing): float => max(0, (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others - (float) $billing->amount_paid));
        $overdueTotal = (float) $overdueBillings->sum(fn (object $billing): float => max(0, (float) $billing->rent_amount + (float) $billing->water_bill + (float) $billing->electricity_bill + (float) $billing->others - (float) $billing->amount_paid));
        $collectionRate = $periodExpectedRevenue > 0 ? ($periodCollectedRevenue / $periodExpectedRevenue) * 100 : null;
        $thisMonthBillings = $revenueBillings->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->isSameMonth($today));
        $lastMonthBillings = $revenueBillings->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->isSameMonth($today->copy()->subMonth()));
        $thisMonthRevenue = (float) $thisMonthBillings->sum('amount_paid');
        $lastMonthRevenue = (float) $lastMonthBillings->sum('amount_paid');
        $monthlyRevenueChange = $lastMonthRevenue > 0
            ? (($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100
            : null;
        $monthlyRevenue = collect(range(5, 0))->map(function (int $monthsAgo) use ($revenueBillings, $allTenants, $today): array {
            $month = $today->copy()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M'),
                'amount' => (float) $revenueBillings
                    ->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->isSameMonth($month))
                    ->sum('amount_paid'),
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
        $tenantsNearBillingDate = $tenants
            ->map(function (object $tenant) use ($today): object {
                $daysSinceMoveIn = Carbon::parse($tenant->move_in_date)
                    ->startOfDay()
                    ->diffInDays($today->copy()->startOfDay(), false);
                $cycleDay = $daysSinceMoveIn % 30;
                $daysUntilBilling = $cycleDay === 0 ? 0 : 30 - $cycleDay;
                $tenant = clone $tenant;
                $tenant->days_since_move_in = $daysSinceMoveIn;
                $tenant->days_until_billing = $daysUntilBilling;
                $tenant->next_billing_date = $today->copy()
                    ->startOfDay()
                    ->addDays($daysUntilBilling)
                    ->toDateString();

                return $tenant;
            })
            ->filter(fn (object $tenant): bool => $tenant->days_since_move_in >= 23
                && $tenant->days_until_billing <= 7)
            ->sortBy('days_until_billing')
            ->values();
        $totalBedCount = (int) $rooms->sum('maximum_tenants');
        $occupiedBedCount = (int) $rooms->sum('tenants_count');
        $vacantBedCount = max(0, $totalBedCount - $occupiedBedCount);
        $vacantBedPercentage = $totalBedCount > 0 ? ($vacantBedCount / $totalBedCount) * 100 : 0;
        $revenueByYear = $revenueBillings
            ->groupBy(fn (object $billing): string => Carbon::parse($billing->last_pay_date)->format('Y'))
            ->map(fn ($yearBillings): float => (float) $yearBillings->sum('amount_paid'))
            ->sortKeysDesc();
        $currentYear = (int) now()->format('Y');
        $earliestBillingYear = DB::table('billings')
            ->whereNotNull('last_pay_date')
            ->where('amount_paid', '>', 0)
            ->selectRaw('MIN(YEAR(last_pay_date)) as year')
            ->value('year');
        $firstRevenueYear = min($currentYear - 5, $earliestBillingYear ? (int) $earliestBillingYear : $currentYear);
        $revenueYears = collect(range($currentYear, $firstRevenueYear))->map(fn (int $year): string => (string) $year);
        $selectedRevenueYear = (string) $request->query('revenue_year', $revenueYears->first());
        if (! $revenueYears->contains($selectedRevenueYear)) {
            $selectedRevenueYear = (string) ($revenueYears->first() ?? now()->format('Y'));
        }
        $selectedYearBillings = $revenueBillings
            ->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->format('Y') === $selectedRevenueYear)
            ->sortByDesc('last_pay_date')
            ->values();
        $selectedYearMonthlyRevenue = collect(range(1, 12))->map(function (int $monthNumber) use ($selectedYearBillings, $selectedRevenueYear): array {
            $month = Carbon::create((int) $selectedRevenueYear, $monthNumber, 1);

            return [
                'label' => $month->format('M'),
                'amount' => (float) $selectedYearBillings
                    ->filter(fn (object $billing): bool => Carbon::parse($billing->last_pay_date)->month === $monthNumber)
                    ->sum('amount_paid'),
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
            'inquiries' => $inquiries,
            'inquiryFilters' => $inquiryFilters,
            'newInquiryCount' => $newInquiryCount,
            'activeTenantCount' => $tenants->count(),
            'fullyOccupiedRoomCount' => $rooms->filter(fn (object $room): bool => $room->maximum_tenants > 0 && $room->tenants_count >= $room->maximum_tenants)->count(),
            'vacantRoomCount' => $rooms->where('tenants_count', 0)->count(),
            'occupiedRoomCount' => $rooms->where('tenants_count', '>', 0)->count(),
            'availableRoomCount' => $rooms->where('availability_status', '!=', 'FULL')->count(),
            'pendingBillingCount' => $billings->whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'overdueBillingCount' => $overdueBillings->count(),
            'billingMonthsByTenant' => $billings
                ->groupBy('tenant_id')
                ->map(fn ($tenantBillings): array => $tenantBillings
                    ->map(fn (object $billing): string => Carbon::parse($billing->billing_date)->format('Y-m'))
                    ->unique()
                    ->values()
                    ->all()),
            'tenantsNearBillingDate' => $tenantsNearBillingDate,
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
            'dashboardRangeLabel' => $dashboardRangeLabel,
            'periodCollectedRevenue' => $periodCollectedRevenue,
            'periodExpectedRevenue' => $periodExpectedRevenue,
            'periodOutstandingTotal' => $periodOutstandingTotal,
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
            'selectedYearBillings' => $selectedYearBillings,
            'selectedYearMonthlyRevenue' => $selectedYearMonthlyRevenue,
            'transactionLogs' => $transactionLogs,
        ]);
    }
}
