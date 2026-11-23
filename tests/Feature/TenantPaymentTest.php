<?php

use App\Models\Accounts;
use App\Services\PayMongoPaymentStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username')->unique();
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('tenant_id')->nullable();
        $table->unsignedInteger('admin_id')->nullable();
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_email')->unique();
        $table->string('tenant_name')->nullable();
        $table->unsignedInteger('room_id')->nullable();
        $table->string('status')->default('Active');
    });
    Schema::create('billings', function (Blueprint $table): void {
        $table->increments('billing_id');
        $table->unsignedInteger('tenant_id');
        $table->unsignedInteger('room_id')->nullable();
        $table->decimal('rent_amount', 10, 2);
        $table->decimal('water_bill', 10, 2)->default(0);
        $table->decimal('electricity_bill', 10, 2)->default(0);
        $table->decimal('others', 10, 2)->default(0);
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->date('billing_date')->nullable();
        $table->date('last_pay_date')->nullable();
        $table->string('payment_method')->nullable();
        $table->string('status')->nullable();
    });
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('room_number');
    });
    Schema::create('transaction_log', function (Blueprint $table): void {
        $table->increments('t_id');
        $table->unsignedInteger('tenant_id')->nullable();
        $table->unsignedInteger('billing_id')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
    });
    Schema::create('advance_payments', function (Blueprint $table): void {
        $table->increments('advance_payment_id');
        $table->unsignedInteger('tenant_id');
        $table->decimal('amount', 10, 2);
        $table->date('payment_date')->nullable();
    });
});

function paymentTenant(): Accounts
{
    DB::table('tenants')->insert([
        'tenant_email' => 'tenant@example.test',
        'tenant_name' => 'Cash Tenant',
        'status' => 'Active',
    ]);
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');

    $account = Accounts::query()->create([
        'name' => 'Tenant Account',
        'username' => 'tenant@example.test',
        'password' => 'password',
        'role' => 'tenant',
    ]);
    $account->setAttribute('tenant_id', $tenantId);

    return $account;
}

test('creates a PayMongo hosted checkout for the tenant billing', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.paymongo.com/v2/checkout_sessions' => Http::response([
            'data' => [
                'id' => 'cs_payment_123',
                'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/payment-123'],
            ],
        ]),
    ]);
    config(['services.paymongo.secret_key' => 'sk_test_example']);
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
        'amount_paid' => 0,
    ]);

    $this->actingAs($tenant)
        ->post(route('tenant.payments.store'), ['billing_id' => $billingId, 'amount' => 1000])
        ->assertRedirect('https://checkout.paymongo.com/payment-123');

    $this->assertDatabaseHas('paymongo_payments', [
        'billing_id' => $billingId,
        'amount' => 1000,
        'paymongo_link_id' => 'cs_payment_123',
        'status' => 'pending',
    ]);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.paymongo.com/v2/checkout_sessions'
        && $request['data']['attributes']['success_url'] === route('tenant.payments.return', ['payment' => 1])
        && $request['data']['attributes']['payment_method_types'] === ['gcash', 'paymaya', 'qrph']
        && $request['data']['attributes']['send_email_receipt'] === false);

});

test('records a confirmed PayMongo partial payment in transaction log', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.paymongo.com/v1/checkout_sessions/cs_partial_123' => Http::response([
            'data' => [
                'attributes' => [
                    'payments' => [
                        [
                            'attributes' => [
                                'status' => 'paid',
                                'source' => ['type' => 'gcash'],
                            ],
                        ],
                    ],
                ],
            ],
        ]),
    ]);
    config(['services.paymongo.secret_key' => 'sk_test_example']);

    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 5000,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
        'billing_date' => '2026-11-20',
        'status' => 'unpaid',
    ]);
    $paymentId = DB::table('paymongo_payments')->insertGetId([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'pending',
        'paymongo_link_id' => 'cs_partial_123',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $payment = DB::table('paymongo_payments')->where('id', $paymentId)->first();

    expect(app(PayMongoPaymentStatusService::class)->confirm($payment))->toBeTrue();

    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenant->tenant_id,
        'billing_id' => $billingId,
        'amount' => 1000,
        'message' => 'Partial payment received through gcash.',
    ]);
});

test('tenant can pay a full billing balance with advance credit', function (): void {
    $tenant = paymentTenant();
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');
    DB::table('advance_payments')->insert([
        'tenant_id' => $tenantId,
        'amount' => 2800,
        'payment_date' => '2026-11-23',
    ]);
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenantId,
        'rent_amount' => 2500,
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
        'amount_paid' => 0,
        'billing_date' => '2026-11-20',
        'status' => 'unpaid',
    ]);

    $this->actingAs($tenant)
        ->post(route('tenant.payments.store'), [
            'billing_id' => $billingId,
            'amount' => 0,
            'advance_amount' => 2800,
        ])
        ->assertRedirect(route('tenant.dashboard'));

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 2800,
        'payment_method' => 'advance payment',
        'status' => 'paid',
    ]);
    $this->assertDatabaseMissing('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 2800,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'amount' => 2800,
        'message' => 'Full payment received through advance payment.',
    ]);
});

test('admin cash payment can combine advance credit and cash', function (): void {
    paymentTenant();
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '303']);
    DB::table('tenants')->where('tenant_email', 'tenant@example.test')->update([
        'tenant_name' => 'Cash Tenant',
        'room_id' => $roomId,
    ]);
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');
    DB::table('advance_payments')->insert([
        'tenant_id' => $tenantId,
        'amount' => 1000,
        'payment_date' => '2026-11-23',
    ]);
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenantId,
        'room_id' => $roomId,
        'billing_date' => '2026-11-20',
        'rent_amount' => 5000,
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
        'amount_paid' => 0,
        'status' => 'unpaid',
    ]);

    $this->actingAs($owner)
        ->post(route('admin.billings.cash-payment'), [
            'billing_id' => $billingId,
            'use_advance_payment' => '1',
            'advance_amount' => 1000,
            'amount' => 500,
        ])
        ->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 1500,
        'status' => 'partial',
    ]);
    $this->assertDatabaseMissing('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 1000,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'amount' => 1000,
        'message' => 'Partial payment received through advance payment.',
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'amount' => 500,
        'message' => 'Partial payment received through cash.',
    ]);
});

test('records an admin cash payment in transaction log with cent precision', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '302']);
    DB::table('tenants')->where('tenant_email', 'tenant@example.test')->update([
        'tenant_name' => 'Cash Tenant',
        'room_id' => $roomId,
    ]);
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');

    if (! $tenantId) {
        $tenantId = DB::table('tenants')->insertGetId([
            'tenant_email' => 'tenant@example.test',
            'tenant_name' => 'Cash Tenant',
            'room_id' => $roomId,
            'status' => 'Active',
        ]);
    }

    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenantId,
        'room_id' => $roomId,
        'billing_date' => '2026-11-20',
        'rent_amount' => 5000,
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
        'amount_paid' => 0,
        'status' => 'unpaid',
    ]);

    $this->actingAs($owner)
        ->post(route('admin.billings.cash-payment'), [
            'billing_id' => $billingId,
            'amount' => 90.01,
        ])
        ->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 90.01,
        'status' => 'partial',
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'amount' => 90.01,
        'message' => 'Partial payment received through cash.',
    ]);
});
