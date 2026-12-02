<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('uses Philippine time for application timestamps', function (): void {
    expect(now()->timezone->getName())->toBe('Asia/Manila');
});

function createRevenueReportSchema(): void
{
    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username');
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('admin_id')->nullable();
    });
    Schema::create('admins', function (Blueprint $table): void {
        $table->increments('admin_id');
        $table->string('status');
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_name');
        $table->string('tenant_email');
        $table->string('tenant_number');
        $table->date('move_in_date')->nullable();
        $table->string('status');
        $table->unsignedInteger('room_id')->nullable();
    });
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('room_number');
    });
    Schema::create('billings', function (Blueprint $table): void {
        $table->increments('billing_id');
        $table->unsignedInteger('tenant_id');
        $table->unsignedInteger('room_id')->nullable();
        $table->decimal('rent_amount', 10, 2);
        $table->decimal('water_bill', 10, 2)->default(0);
        $table->decimal('electricity_bill', 10, 2)->default(0);
        $table->decimal('others', 10, 2)->default(0);
        $table->text('others_description')->nullable();
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->date('billing_date');
        $table->date('last_pay_date')->nullable();
        $table->string('payment_method')->nullable();
        $table->string('status')->nullable();
    });
    Schema::create('transaction_log', function (Blueprint $table): void {
        $table->increments('t_id');
        $table->unsignedInteger('tenant_id')->nullable();
        $table->unsignedInteger('billing_id')->nullable();
        $table->integer('advance_payment_id')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
        $table->string('reference_number')->nullable();
    });
    Schema::create('maintenance', function (Blueprint $table): void {
        $table->increments('maintenance_id');
        $table->unsignedInteger('complaint_id')->nullable();
        $table->string('maintenance_status');
        $table->dateTime('scheduled_at')->nullable();
        $table->dateTime('started_at')->nullable();
        $table->dateTime('completed_at')->nullable();
        $table->decimal('actual_cost', 10, 2)->default(0);
        $table->text('admin_notes')->nullable();
        $table->timestamps();
    });
    Schema::create('audit_log', function (Blueprint $table): void {
        $table->increments('audit_id');
        $table->string('table_affected');
        $table->string('action');
        $table->unsignedInteger('record_id')->nullable();
        $table->text('details')->nullable();
        $table->dateTime('date_manipulated');
    });
    Schema::create('complaints', function (Blueprint $table): void {
        $table->increments('complaint_id');
        $table->unsignedInteger('tenant_id');
        $table->unsignedInteger('room_id')->nullable();
        $table->string('subject')->nullable();
        $table->text('description');
        $table->string('status');
        $table->dateTime('sent_at');
        $table->dateTime('fixed_at')->nullable();
    });
}

function createRevenueReportAdmin(): Accounts
{
    $adminId = DB::table('admins')->insertGetId(['status' => 'Active']);
    $account = Accounts::query()->create([
        'name' => 'Report Admin',
        'username' => 'report-admin@example.test',
        'password' => 'password',
        'role' => 'admin',
    ]);
    $account->forceFill(['admin_id' => $adminId])->save();

    return $account;
}

test('previews billings and operating activity for the selected month', function (): void {
    createRevenueReportSchema();
    if (! Schema::hasTable('transaction_log_advance_payment_allocations')) {
        Schema::create('transaction_log_advance_payment_allocations', function (Blueprint $table): void {
            $table->unsignedInteger('t_id');
            $table->unsignedInteger('advance_payment_id');
            $table->decimal('amount', 10, 2);
            $table->primary(['t_id', 'advance_payment_id']);
        });
    }
    if (! Schema::hasTable('advance_payments')) {
        Schema::create('advance_payments', function (Blueprint $table): void {
            $table->increments('advance_payment_id');
            $table->unsignedInteger('tenant_id');
            $table->decimal('amount', 10, 2);
            $table->date('payment_date')->nullable();
        });
    }
    $admin = createRevenueReportAdmin();

    DB::table('rooms')->insert(['room_id' => 101, 'room_number' => '101']);
    DB::table('tenants')->insert([
        ['tenant_id' => 1, 'tenant_name' => 'New Tenant', 'tenant_email' => 'new@example.test', 'tenant_number' => '555-0101', 'move_in_date' => '2026-10-03', 'status' => 'Active', 'room_id' => 101],
        ['tenant_id' => 2, 'tenant_name' => 'Inactive Tenant', 'tenant_email' => 'inactive@example.test', 'tenant_number' => '555-0102', 'move_in_date' => '2026-09-01', 'status' => 'Inactive', 'room_id' => 101],
    ]);
    $advancePaymentIds = [];
    foreach ([900, 800, 400] as $advanceAmount) {
        $advancePaymentIds[] = DB::table('advance_payments')->insertGetId([
            'tenant_id' => 1,
            'amount' => $advanceAmount,
            'payment_date' => '2026-10-01',
        ]);
    }
    DB::table('billings')->insert([
        ['billing_id' => 1, 'tenant_id' => 1, 'room_id' => 101, 'rent_amount' => 1000, 'water_bill' => 50, 'electricity_bill' => 25, 'others' => 100, 'amount_paid' => 900, 'billing_date' => '2026-10-01', 'last_pay_date' => '2026-10-04', 'payment_method' => 'cash', 'status' => 'partial'],
        ['billing_id' => 2, 'tenant_id' => 2, 'room_id' => 101, 'rent_amount' => 1200, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 0, 'billing_date' => '2026-10-31', 'last_pay_date' => null, 'payment_method' => null, 'status' => 'overdue'],
        ['billing_id' => 3, 'tenant_id' => 1, 'room_id' => 101, 'rent_amount' => 1000, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 1000, 'billing_date' => '2026-09-30', 'last_pay_date' => '2026-10-02', 'payment_method' => 'cash', 'status' => 'paid'],
        ['billing_id' => 4, 'tenant_id' => 1, 'room_id' => 101, 'rent_amount' => 1100, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 0, 'billing_date' => '2026-11-01', 'last_pay_date' => null, 'payment_method' => null, 'status' => 'unpaid'],
    ]);
    DB::table('audit_log')->insert([
        ['table_affected' => 'tenants', 'action' => 'INSERT', 'record_id' => 1, 'details' => 'Added tenant', 'date_manipulated' => '2026-10-03 10:00:00'],
        ['table_affected' => 'tenants', 'action' => 'UPDATE', 'record_id' => 2, 'details' => 'Status: "Active" to "Inactive";', 'date_manipulated' => '2026-10-07 10:00:00'],
    ]);
    DB::table('complaints')->insert([
        ['tenant_id' => 1, 'room_id' => 101, 'subject' => 'Leaking tap', 'description' => 'The sink tap is leaking.', 'status' => 'pending', 'sent_at' => '2026-10-05 10:00:00', 'fixed_at' => null],
        ['tenant_id' => 2, 'room_id' => 101, 'subject' => 'Broken lock', 'description' => 'The door lock was repaired.', 'status' => 'resolved', 'sent_at' => '2026-09-28 10:00:00', 'fixed_at' => '2026-10-10 10:00:00'],
        ['tenant_id' => 1, 'room_id' => 101, 'subject' => 'Noise', 'description' => 'Noise complaint.', 'status' => 'pending', 'sent_at' => '2026-11-01 10:00:00', 'fixed_at' => null],
    ]);
    DB::table('transaction_log')->insert([
        ['tenant_id' => 1, 'billing_id' => 1, 'amount' => 600, 'transaction_date' => '2026-10-04 10:00:00', 'message' => 'Partial payment received through cash.'],
        ['tenant_id' => 1, 'billing_id' => 1, 'amount' => 300, 'transaction_date' => '2026-10-14 10:00:00', 'message' => 'Partial payment received through cash.'],
        ['tenant_id' => 1, 'billing_id' => 3, 'amount' => 200, 'transaction_date' => '2026-10-02 10:00:00', 'message' => 'Full payment received through cash.'],
        ['tenant_id' => 1, 'billing_id' => 1, 'amount' => 100, 'transaction_date' => '2026-11-01 10:00:00', 'message' => 'Partial payment received through cash.'],
    ]);
    DB::table('transaction_log')->insert([
        'tenant_id' => 1,
        'advance_payment_id' => $advancePaymentIds[0],
        'amount' => 900,
        'transaction_date' => '2026-10-06 10:00:00',
        'message' => 'Advance payment received.',
    ]);
    DB::table('transaction_log')->insert([
        [
            'tenant_id' => 1,
            'billing_id' => 1,
            'advance_payment_id' => $advancePaymentIds[1],
            'amount' => 800,
            'transaction_date' => '2026-10-07 10:00:00',
            'message' => 'Full payment received through advance payment.',
        ],
    ]);
    $combinedPaymentId = DB::table('transaction_log')->insertGetId([
        'tenant_id' => 1,
        'billing_id' => 1,
        'advance_payment_id' => $advancePaymentIds[2],
        'amount' => 700,
        'transaction_date' => '2026-10-20 10:00:00',
        'message' => 'Cash and advance payment',
    ]);
    DB::table('transaction_log_advance_payment_allocations')->insert([
        't_id' => $combinedPaymentId,
        'advance_payment_id' => $advancePaymentIds[2],
        'amount' => 400,
    ]);
    DB::table('maintenance')->insert([
        [
            'complaint_id' => 1,
            'maintenance_status' => 'completed',
            'actual_cost' => 250,
            'admin_notes' => 'Repaired leaking tap.',
            'completed_at' => '2026-10-15 12:00:00',
            'created_at' => '2026-10-05 10:00:00',
            'updated_at' => '2026-10-15 12:00:00',
        ],
        [
            'complaint_id' => null,
            'maintenance_status' => 'completed',
            'actual_cost' => 80,
            'admin_notes' => 'Hallway light replacement.',
            'completed_at' => '2026-09-15 12:00:00',
            'created_at' => '2026-09-05 10:00:00',
            'updated_at' => '2026-09-15 12:00:00',
        ],
    ]);

    $response = $this->actingAs($admin)->getJson(route('admin.revenue-report.preview', ['month' => '2026-10']));

    $response
        ->assertOk()
        ->assertJsonPath('billing_count', 2)
        ->assertJsonPath('payments_received_count', 2)
        ->assertJsonPath('payments_received_paid_to_date', '1,900.00')
        ->assertJsonPath('payments_received_details.1.billing_date', '2026-09-30')
        ->assertJsonPath('payments_received_details.1.amount_paid', '1,000.00')
        ->assertJsonPath('billed_total', '2,375.00')
        ->assertJsonPath('paid_total', '900.00')
        ->assertJsonPath('total_revenue', '2,600.00')
        ->assertJsonCount(5, 'revenue_transactions')
        ->assertJsonPath('revenue_transactions.2.amount', '800.00')
        ->assertJsonPath('revenue_transactions.4.amount', '700.00')
        ->assertJsonPath('revenue_transactions.0.amount', '200.00')
        ->assertJsonPath('maintenance_total', '250.00')
        ->assertJsonPath('maintenance_count', 1)
        ->assertJsonPath('maintenance_details.0.description', 'Leaking tap')
        ->assertJsonPath('maintenance_details.0.actual_cost', '250.00')
        ->assertJsonPath('net_revenue', '2,350.00')
        ->assertJsonPath('outstanding_total', '1,475.00')
        ->assertJsonPath('charge_totals.rent', '2,200.00')
        ->assertJsonPath('charge_totals.water', '50.00')
        ->assertJsonPath('collection_rate', '37.9')
        ->assertJsonPath('billing_statuses.partial.count', 1)
        ->assertJsonPath('billing_statuses.overdue.outstanding_total', 1200)
        ->assertJsonPath('tenants_added', 1)
        ->assertJsonPath('tenants_inactivated', 1)
        ->assertJsonPath('complaints_reported', 1)
        ->assertJsonPath('complaints_resolved', 1)
        ->assertJsonPath('complaint_status_counts.pending', 1);
});

test('downloads the monthly business report as a pdf', function (): void {
    createRevenueReportSchema();
    $admin = createRevenueReportAdmin();

    $response = $this->actingAs($admin)->get(route('admin.revenue-report.download', ['month' => '2026-10']));

    $response->assertDownload('nadine-apartment-rentals-revenue-2026-10.pdf');
});
