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
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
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
