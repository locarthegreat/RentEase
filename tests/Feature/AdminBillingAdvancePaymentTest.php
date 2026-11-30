<?php

use App\Mail\AdvancePaymentMail;
use App\Mail\BillingCreatedMail;
use App\Mail\PaymentReceiptMail;
use App\Models\Accounts;
use App\Support\BillingCycleCalculator;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();

    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username');
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('tenant_id')->nullable();
        $table->unsignedInteger('admin_id')->nullable();
    });
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('room_number');
        $table->decimal('rent_price', 10, 2);
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_name');
        $table->string('tenant_email');
        $table->unsignedInteger('room_id');
        $table->date('move_in_date')->nullable();
        $table->string('status');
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
        $table->string('payment_method')->nullable();
        $table->string('status')->nullable();
    });
    Schema::create('advance_payments', function (Blueprint $table): void {
        $table->increments('advance_payment_id');
        $table->unsignedInteger('tenant_id');
        $table->decimal('amount', 10, 2);
        $table->date('payment_date')->nullable();
    });
    Schema::create('transaction_log', function (Blueprint $table): void {
        $table->increments('t_id');
        $table->unsignedInteger('tenant_id')->nullable();
        $table->unsignedInteger('billing_id')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
    });
});

function createAdvanceBillingOwner(): Accounts
{
    return Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
}

function createAdvanceBillingTenant(float $rent = 5000, int $moveInDaysAgo = 30): int
{
    $roomId = DB::table('rooms')->insertGetId([
        'room_number' => '101',
        'rent_price' => $rent,
    ]);

    return DB::table('tenants')->insertGetId([
        'tenant_name' => 'Advance Tenant',
        'tenant_email' => 'advance@example.test',
        'room_id' => $roomId,
        'move_in_date' => now()->subDays($moveInDaysAgo)->toDateString(),
        'status' => 'Active',
    ]);
}

test('stores and emails the other charge description', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => now()->toDateString(),
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 350,
        'others_description' => 'Replacement water valve and cleaning supplies',
    ])->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'tenant_id' => $tenantId,
        'others' => 350,
        'others_description' => 'Replacement Water Valve And Cleaning Supplies',
    ]);

    Mail::assertSent(BillingCreatedMail::class, function (BillingCreatedMail $mail): bool {
        return $mail->billing['others_description'] === 'Replacement Water Valve And Cleaning Supplies';
    });
});

test('automatically applies partial advance credit and sends billing and receipt emails', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();
    DB::table('advance_payments')->insert([
        'tenant_id' => $tenantId,
        'amount' => 2000,
        'payment_date' => '2026-11-20',
    ]);

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => now()->toDateString(),
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
    ])->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'tenant_id' => $tenantId,
        'amount_paid' => 2000,
        'payment_method' => 'advance payment',
        'status' => 'partial',
    ]);
    $this->assertDatabaseMissing('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 2000,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'amount' => 2000,
        'message' => 'Partial payment received through advance payment.',
    ]);
    Mail::assertSent(BillingCreatedMail::class, 1);
    Mail::assertSent(PaymentReceiptMail::class, 1);
});

test('creates one selected monthly billing and does not recreate billed months after move-in changes', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant(5000, 61);
    $moveInDate = now()->subDays(61)->toDateString();
    $billingDates = BillingCycleCalculator::missingDates($moveInDate, now(), []);
    expect($billingDates)->toHaveCount(2);

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => $billingDates[0],
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 50,
        'others_description' => 'Monthly utility charges',
    ])->assertRedirect(route('admin.dashboard').'#billings')
        ->assertSessionHas('success', 'Billing Created Successfully');

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => $billingDates[1],
        'water_bill' => 25,
        'electricity_bill' => 50,
        'others' => 75,
        'others_description' => 'Second month charges',
    ])->assertRedirect(route('admin.dashboard').'#billings')
        ->assertSessionHas('success', 'Billing Created Successfully');

    $billings = DB::table('billings')
        ->where('tenant_id', $tenantId)
        ->orderBy('billing_date')
        ->get();

    expect($billings)->toHaveCount(2)
        ->and($billings->pluck('billing_date')->all())->toBe($billingDates)
        ->and($billings->pluck('water_bill')->map(fn ($amount): float => (float) $amount)->all())->toBe([100.0, 25.0])
        ->and($billings->pluck('electricity_bill')->map(fn ($amount): float => (float) $amount)->all())->toBe([200.0, 50.0])
        ->and($billings->pluck('others')->map(fn ($amount): float => (float) $amount)->all())->toBe([50.0, 75.0]);

    $adjustedMoveInDate = Carbon::parse($billingDates[0])->startOfMonth()->subDays(30)->toDateString();
    DB::table('tenants')->where('tenant_id', $tenantId)->update(['move_in_date' => $adjustedMoveInDate]);
    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => $billingDates[0],
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
    ])->assertSessionHasErrors('billing_date');

    expect(DB::table('billings')->where('tenant_id', $tenantId)->count())->toBe(2);
    Mail::assertSent(BillingCreatedMail::class, 2);
});

test('automatically applies full advance credit and keeps the remaining credit', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant(5000);
    DB::table('advance_payments')->insert([
        'tenant_id' => $tenantId,
        'amount' => 6000,
        'payment_date' => '2026-11-20',
    ]);

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => now()->toDateString(),
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
    ]);

    $this->assertDatabaseHas('billings', [
        'tenant_id' => $tenantId,
        'amount_paid' => 5300,
        'payment_method' => 'advance payment',
        'status' => 'paid',
    ]);
    $this->assertDatabaseHas('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 700,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'amount' => 5300,
        'message' => 'Full payment received through advance payment.',
    ]);
});

test('emails the tenant when an advance cash payment is recorded', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();

    $this->actingAs($owner)->post(route('admin.advance-payments.store'), [
        'tenant_id' => $tenantId,
        'amount' => 1500,
        'payment_date' => '2026-11-23',
    ]);

    $this->assertDatabaseHas('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 1500,
    ]);
    Mail::assertSent(AdvancePaymentMail::class, 1);
});
