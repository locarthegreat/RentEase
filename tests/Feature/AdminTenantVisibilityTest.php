<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();

    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username')->unique();
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('admin_id')->nullable();
        $table->unsignedInteger('tenant_id')->nullable();
        $table->boolean('must_change_password')->default(false);
        $table->binary('profile_image')->nullable();
    });
    Schema::create('admins', function (Blueprint $table): void {
        $table->increments('admin_id');
        $table->string('admin_name');
        $table->string('username');
        $table->string('admin_email');
        $table->string('phone_number')->nullable();
        $table->string('status');
        $table->binary('image')->nullable();
    });
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('room_number');
        $table->string('building_number');
        $table->string('building_address');
        $table->string('gender_allowed')->nullable();
        $table->unsignedInteger('tenants_count')->default(0);
        $table->unsignedInteger('maximum_tenants');
        $table->string('availability_status');
        $table->decimal('rent_price', 10, 2);
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_name');
        $table->unsignedInteger('tenant_age');
        $table->string('tenant_address');
        $table->string('tenant_email');
        $table->string('tenant_number');
        $table->string('tenant_gender');
        $table->unsignedInteger('room_id');
        $table->date('move_in_date');
        $table->string('status');
        $table->binary('image')->nullable();
    });
    Schema::create('billings', function (Blueprint $table): void {
        $table->increments('billing_id');
        $table->unsignedInteger('tenant_id');
        $table->unsignedInteger('room_id');
        $table->date('billing_date');
        $table->decimal('rent_amount', 10, 2);
        $table->decimal('water_bill', 10, 2)->default(0);
        $table->decimal('electricity_bill', 10, 2)->default(0);
        $table->decimal('others', 10, 2)->default(0);
        $table->text('others_description')->nullable();
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->date('last_pay_date')->nullable();
        $table->string('status')->nullable();
    });
    Schema::create('advance_payments', function (Blueprint $table): void {
        $table->increments('advance_payment_id');
        $table->unsignedInteger('tenant_id');
        $table->decimal('amount', 10, 2);
        $table->date('payment_date')->nullable();
    });
    Schema::create('complaints', function (Blueprint $table): void {
        $table->increments('complaint_id');
        $table->unsignedInteger('tenant_id');
        $table->unsignedInteger('room_id')->nullable();
        $table->string('subject')->nullable();
        $table->text('description');
        $table->binary('image')->nullable();
        $table->string('status');
        $table->dateTime('sent_at');
        $table->dateTime('edited_at')->nullable();
        $table->dateTime('fixed_at')->nullable();
    });
    Schema::create('audit_log', function (Blueprint $table): void {
        $table->increments('id');
        $table->unsignedInteger('user_id')->nullable();
        $table->string('action');
        $table->string('table_affected');
        $table->text('details')->nullable();
        $table->dateTime('date_manipulated');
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

    DB::connection()->getPdo()->sqliteCreateFunction(
        'YEAR',
        static fn (?string $date): ?int => $date === null ? null : (int) substr($date, 0, 4),
    );
});

test('shows tenants with uppercase statuses in the owner directories', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);

    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '101',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 1,
        'maximum_tenants' => 2,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    DB::table('tenants')->insert([
        [
            'tenant_name' => 'Uppercase Active Resident',
            'tenant_age' => 25,
            'tenant_address' => '1 Main Street',
            'tenant_email' => 'active@example.test',
            'tenant_number' => '555-0101',
            'tenant_gender' => 'Female',
            'room_id' => $roomId,
            'move_in_date' => '2026-11-01',
            'status' => 'ACTIVE',
        ],
        [
            'tenant_name' => 'Uppercase Inactive Resident',
            'tenant_age' => 26,
            'tenant_address' => '2 Main Street',
            'tenant_email' => 'inactive@example.test',
            'tenant_number' => '555-0102',
            'tenant_gender' => 'Male',
            'room_id' => $roomId,
            'move_in_date' => '2026-10-01',
            'status' => 'INACTIVE',
        ],
    ]);
    DB::table('transaction_log')->insert([
        'tenant_id' => 1,
        'billing_id' => null,
        'amount' => 1500,
        'transaction_date' => '2026-11-10 10:30:00',
        'message' => 'Partial payment received through cash.',
    ]);

    $response = $this->actingAs($owner)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Uppercase Active Resident')
        ->assertSee('Uppercase Inactive Resident')
        ->assertSee('data-room-gender=""', false)
        ->assertSee('Partial payment received through cash.')
        ->assertSee('₱1,500.00');
});

test('hides zero-value advance payments from the dashboard table', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '101',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 1,
        'maximum_tenants' => 2,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    $tenantId = DB::table('tenants')->insertGetId([
        'tenant_name' => 'Advance Payment Tenant',
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => 'advance@example.test',
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => '2026-11-01',
        'status' => 'ACTIVE',
    ]);
    DB::table('advance_payments')->insert([
        [
            'tenant_id' => $tenantId,
            'amount' => 0,
            'payment_date' => '2026-11-01',
        ],
        [
            'tenant_id' => $tenantId,
            'amount' => 1250,
            'payment_date' => '2026-11-02',
        ],
    ]);
    $positivePaymentId = DB::table('advance_payments')
        ->where('amount', '>', 0)
        ->value('advance_payment_id');

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('advancePayments', fn ($payments): bool => $payments
            ->pluck('advance_payment_id')
            ->all() === [$positivePaymentId]);
});

test('shows month-filtered tenants to bill and net revenue labels on the dashboard', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '103',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 3,
        'maximum_tenants' => 4,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    $today = now()->startOfDay();
    $createTenant = fn (string $name, string $status, string $moveInDate): int => DB::table('tenants')->insertGetId([
        'tenant_name' => $name,
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => $moveInDate,
        'status' => $status,
    ]);
    $createTenant('Missing Bills Tenant', 'Active', $today->copy()->subDays(61)->toDateString());
    $billedTenantId = $createTenant('Already Billed Tenant', 'Active', $today->copy()->subDays(30)->toDateString());
    $createTenant('Inactive Tenant', 'Inactive', $today->copy()->subDays(61)->toDateString());
    DB::table('billings')->insert([
        'tenant_id' => $billedTenantId,
        'room_id' => $roomId,
        'billing_date' => $today->toDateString(),
        'rent_amount' => 5000,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'others_description' => null,
        'amount_paid' => 0,
        'status' => 'unpaid',
    ]);
    DB::table('transaction_log')->insert([
        [
            'tenant_id' => $billedTenantId,
            'billing_id' => null,
            'amount' => 200,
            'transaction_date' => '2026-10-12 10:00:00',
            'message' => 'October rent payment',
        ],
        [
            'tenant_id' => $billedTenantId,
            'billing_id' => null,
            'amount' => 300,
            'transaction_date' => '2026-11-12 10:00:00',
            'message' => 'November rent payment',
        ],
    ]);

    $latestMissingBillingDate = $today->copy()->subDays(31);
    $this->actingAs($owner)
        ->get(route('admin.dashboard', [
            'dashboard_month' => $latestMissingBillingDate->month,
            'dashboard_year' => $latestMissingBillingDate->year,
        ]))
        ->assertOk()
        ->assertSee('aria-label="Show 1 tenant to bill for '.$latestMissingBillingDate->format('F Y').'"', false)
        ->assertSee('1 outstanding billing month')
        ->assertSee('Missing Bills Tenant')
        ->assertSee($latestMissingBillingDate->format('F j, Y'))
        ->assertSee('Tenants to bill - '.$latestMissingBillingDate->format('F Y'))
        ->assertSee('class="trend-value-label trend-value-label-net"', false);

    $this->actingAs($owner)
        ->get(route('admin.dashboard', [
            'dashboard_month' => $latestMissingBillingDate->month,
            'dashboard_year' => $latestMissingBillingDate->year,
            'revenue_month' => 10,
            'revenue_year' => 2026,
        ]))
        ->assertOk()
        ->assertSee('Collected in October 2026')
        ->assertSee('₱200.00')
        ->assertSee('0 completed in October 2026')
        ->assertSee('Total revenue less maintenance costs in October 2026')
        ->assertDontSee('All-time net:')
        ->assertDontSee('Pending:');
});

test('revenue graphs include advance credit applied to bills but exclude unused deposits', function (): void {
    if (! Schema::hasTable('transaction_log_advance_payment_allocations')) {
        Schema::create('transaction_log_advance_payment_allocations', function (Blueprint $table): void {
            $table->unsignedInteger('t_id');
            $table->unsignedInteger('advance_payment_id');
            $table->decimal('amount', 10, 2);
            $table->primary(['t_id', 'advance_payment_id']);
        });
    }

    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '104',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 1,
        'maximum_tenants' => 2,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    $tenantId = DB::table('tenants')->insertGetId([
        'tenant_name' => 'Revenue Chart Tenant',
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => 'revenue-chart@example.test',
        'tenant_number' => '555-0104',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => '2026-01-01',
        'status' => 'Active',
    ]);
    DB::table('billings')->insert([
        'tenant_id' => $tenantId,
        'room_id' => $roomId,
        'billing_date' => '2026-10-01',
        'rent_amount' => 5000,
        'amount_paid' => 4300,
        'last_pay_date' => '2026-11-15',
        'status' => 'partial',
    ]);
    $advancePaymentIds = [];
    foreach ([500, 900, 800] as $advanceAmount) {
        $advancePaymentIds[] = DB::table('advance_payments')->insertGetId([
            'tenant_id' => $tenantId,
            'amount' => $advanceAmount,
            'payment_date' => '2026-10-01',
        ]);
    }
    DB::table('transaction_log')->insertGetId([
        'tenant_id' => $tenantId,
        'billing_id' => 1,
        'amount' => 1000,
        'transaction_date' => '2026-10-15 10:00:00',
        'message' => 'October partial payment',
    ]);
    $combinedPaymentId = DB::table('transaction_log')->insertGetId([
        'tenant_id' => $tenantId,
        'billing_id' => 1,
        'advance_payment_id' => $advancePaymentIds[0],
        'amount' => 2500,
        'transaction_date' => '2026-11-15 10:00:00',
        'message' => 'Cash and advance payment',
    ]);
    DB::table('transaction_log')->insert([
        [
            'tenant_id' => $tenantId,
            'billing_id' => null,
            'advance_payment_id' => $advancePaymentIds[1],
            'amount' => 900,
            'transaction_date' => '2026-10-10 10:00:00',
            'message' => 'Advance payment received.',
        ],
        [
            'tenant_id' => $tenantId,
            'billing_id' => 1,
            'advance_payment_id' => $advancePaymentIds[2],
            'amount' => 800,
            'transaction_date' => '2026-10-12 10:00:00',
            'message' => 'Full payment received through advance payment.',
        ],
    ]);
    DB::table('transaction_log_advance_payment_allocations')->insert([
        't_id' => $combinedPaymentId,
        'advance_payment_id' => $advancePaymentIds[0],
        'amount' => 500,
    ]);

    $this->actingAs($owner)
        ->get(route('admin.dashboard', ['revenue_year' => 2026]))
        ->assertOk()
        ->assertViewHas('selectedYearMonthlyRevenue', function ($months): bool {
            $amounts = $months->keyBy('label')->map(fn (array $month): float => $month['amount']);

            return $amounts['Oct'] === 1800.0 && $amounts['Nov'] === 2500.0;
        })
        ->assertViewHas('monthlyRevenue', function ($months): bool {
            $amounts = $months->keyBy('label')->map(fn (array $month): float => $month['amount']);

            return $amounts['Oct'] === 1800.0 && $amounts['Nov'] === 2500.0;
        })
        ->assertViewHas('paidTotal', 4300.0)
        ->assertSee('₱1,800.00')
        ->assertSee('₱2,500.00');
});

test('renders maintenance with the current table columns', function (): void {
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

    DB::table('maintenance')->insert([
        'complaint_id' => null,
        'maintenance_status' => 'pending',
        'actual_cost' => 0,
        'admin_notes' => 'HVAC inspection',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $tenantId = DB::table('tenants')->insertGetId([
        'tenant_name' => 'Maintenance Test Tenant',
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => 'maintenance-tenant@example.test',
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => 1,
        'move_in_date' => '2026-11-01',
        'status' => 'Active',
    ]);
    $pendingComplaintId = DB::table('complaints')->insertGetId([
        'tenant_id' => $tenantId,
        'subject' => 'Open maintenance complaint',
        'description' => 'Needs attention.',
        'status' => 'pending',
        'sent_at' => now(),
    ]);
    $resolvedComplaintId = DB::table('complaints')->insertGetId([
        'tenant_id' => $tenantId,
        'subject' => 'Resolved maintenance complaint',
        'description' => 'Already fixed.',
        'status' => 'resolved',
        'sent_at' => now(),
    ]);

    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('General maintenance')
        ->assertSee('HVAC inspection')
        ->assertSee('Actual cost');

    $content = $this->get(route('admin.dashboard'))->getContent();
    preg_match('/<select[^>]*id="new_maintenance_complaint_id"[^>]*>(.*?)<\/select>/s', $content, $matches);

    expect($matches)->not->toBeEmpty()
        ->and($matches[1])->toContain('value="'.$pendingComplaintId.'"')
        ->and($matches[1])->not->toContain('value="'.$resolvedComplaintId.'"');
});

test('duplicate tenant email validation keeps the add modal open and highlights the email', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '202',
        'building_number' => 'B',
        'building_address' => '2 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 1,
        'maximum_tenants' => 2,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    DB::table('tenants')->insert([
        'tenant_name' => 'Existing Tenant',
        'tenant_age' => 25,
        'tenant_address' => '2 Main Street',
        'tenant_email' => 'taken@example.test',
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => '2026-11-01',
        'status' => 'Active',
    ]);
    DB::table('accounts')->insert([
        'name' => 'Existing Tenant',
        'username' => 'taken@example.test',
        'password' => 'tenant-password',
        'role' => 'tenant',
    ]);

    $response = $this->actingAs($owner)
        ->from(route('admin.dashboard'))
        ->followingRedirects()
        ->post(route('admin.tenants.store'), [
            'tenant_name' => 'Duplicate Email Tenant',
            'tenant_email' => 'taken@example.test',
            'tenant_age' => 24,
            'tenant_address' => '2 Main Street',
            'tenant_number' => '555-0102',
            'tenant_gender' => 'Female',
            'room_id' => $roomId,
            'move_in_date' => '2026-11-29',
            'status' => 'Active',
            'form_context' => 'tenants',
            'form_modal' => 'addTenantModal',
        ]);

    $response->assertOk()
        ->assertSee('data-validation-modal="addTenantModal"', false)
        ->assertSee('data-swal-type="warning"', false)
        ->assertSee('data-invalid-name="tenant_email"', false)
        ->assertSee('class="form-control is-invalid" id="tenant_email"', false)
        ->assertDontSee('class="form-control is-invalid" id="tenant_email_1"', false)
        ->assertSee('The tenant email has already been taken.');
});

test('new rooms are created vacant without asking for availability', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('All genders')
        ->assertDontSee('id="availability_status"', false);

    $this->post(route('admin.rooms.store'), [
        'room_number' => '202',
        'building_number' => 'B',
        'building_address' => '2 Main Street',
        'rent_price' => 5000,
        'maximum_tenants' => 2,
        'gender_allowed' => 'Any',
        'availability_status' => 'OCCUPIED',
    ])->assertRedirect(route('admin.dashboard').'#rooms');

    $this->assertDatabaseHas('rooms', [
        'room_number' => '202',
        'availability_status' => 'VACANT',
        'tenants_count' => 0,
    ]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('id="gender_allowed_1"', false)
        ->assertSee('All genders');
});

test('does not add an identical room but allows a matching room number with different details', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomDetails = [
        'room_number' => '202',
        'building_number' => 'B',
        'building_address' => '2 Main Street',
        'rent_price' => 5000,
        'maximum_tenants' => 2,
        'gender_allowed' => 'Any',
    ];

    $this->actingAs($owner)
        ->post(route('admin.rooms.store'), $roomDetails)
        ->assertRedirect(route('admin.dashboard').'#rooms');

    $this->post(route('admin.rooms.store'), $roomDetails)
        ->assertRedirect(route('admin.dashboard').'#rooms')
        ->assertSessionHas('error', 'This room already exists with the same room number, building number, address, and gender restriction.');

    $this->post(route('admin.rooms.store'), [
        ...$roomDetails,
        'building_address' => '3 Main Street',
    ])->assertRedirect(route('admin.dashboard').'#rooms');

    expect(DB::table('rooms')->where('room_number', '202')->count())->toBe(2);
});
