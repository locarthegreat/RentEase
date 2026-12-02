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
        $table->integer('advance_payment_id')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
        $table->string('reference_number')->nullable();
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

test('keeps the billing when its summary email cannot be sent', function (): void {
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();
    $billingDate = BillingCycleCalculator::missingDates(
        now()->subDays(30)->toDateString(),
        now(),
        [],
    )[0];
    Mail::shouldReceive('to')
        ->once()
        ->with('advance@example.test')
        ->andThrow(new RuntimeException('Mail server is unavailable.'));

    $this->actingAs($owner)->post(route('admin.billings.store'), [
        'tenant_id' => $tenantId,
        'billing_date' => $billingDate,
        'water_bill' => 100,
        'electricity_bill' => 200,
        'others' => 0,
    ])->assertRedirect(route('admin.dashboard').'#billings')
        ->assertSessionHas('warning', '1 billing (#1) created, but the billing email could not be sent. Check mail settings and try again.');

    $this->assertDatabaseHas('billings', [
        'tenant_id' => $tenantId,
        'billing_date' => $billingDate,
        'rent_amount' => 5000,
        'status' => 'unpaid',
    ]);
});

test('automatically applies partial advance credit and sends billing and receipt emails', function (): void {
    Mail::fake();
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();
    $advancePaymentId = DB::table('advance_payments')->insertGetId([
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
    $this->assertDatabaseHas('advance_payments', [
        'advance_payment_id' => $advancePaymentId,
        'tenant_id' => $tenantId,
        'amount' => 0,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'advance_payment_id' => $advancePaymentId,
        'amount' => 2000,
        'message' => 'Partial payment received through advance payment.',
    ]);
    $referenceNumber = DB::table('transaction_log')->where('tenant_id', $tenantId)->value('reference_number');
    expect($referenceNumber)->toMatch('/\ARENTEASE-[A-Z0-9]{16}\z/');
    Mail::assertSent(BillingCreatedMail::class, 1);
    Mail::assertSent(
        PaymentReceiptMail::class,
        fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === $referenceNumber
            && str_contains($mail->render(), $referenceNumber),
    );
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
    ])->assertSessionHas('success', 'Billing created and fully paid using advance payment (₱5,300.00).');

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
        'amount' => 1500.25,
        'payment_date' => '2026-11-23',
    ]);

    $this->assertDatabaseHas('advance_payments', [
        'tenant_id' => $tenantId,
        'amount' => 1500.25,
    ]);
    $transaction = DB::table('transaction_log')
        ->where('advance_payment_id', DB::table('advance_payments')->where('tenant_id', $tenantId)->value('advance_payment_id'))
        ->first();
    expect($transaction?->reference_number)->toMatch('/\ARENTEASE-[A-Z0-9]{16}\z/');
    Mail::assertSent(
        AdvancePaymentMail::class,
        fn (AdvancePaymentMail $mail): bool => $mail->referenceNumber === $transaction->reference_number
            && str_contains($mail->render(), $transaction->reference_number),
    );
});

test('shows advance payment validation errors with the modal context', function (): void {
    $owner = createAdvanceBillingOwner();
    $tenantId = createAdvanceBillingTenant();

    $this->actingAs($owner)
        ->from(route('admin.dashboard'))
        ->post(route('admin.advance-payments.store'), [
            'tenant_id' => $tenantId,
            'amount' => 0,
            'payment_date' => '2026-11-23',
            'form_context' => 'advance-payments',
            'form_modal' => 'advancePaymentModal',
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('amount')
        ->assertSessionHas('_old_input.form_context', 'advance-payments')
        ->assertSessionHas('_old_input.form_modal', 'advancePaymentModal');
});

test('keeps advance credit editable when cash payment validation returns with it selected', function (): void {
    $request = app('request');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->put('_old_input', [
        'use_advance_payment' => '1',
        'advance_amount' => '1500',
    ]);

    $html = (string) $this->view('admin.partials.cash-payment-modals', [
        'cashPayableBillings' => collect(),
        'tenantAdvanceCredits' => collect(),
        'tenants' => collect(),
        'errors' => new Illuminate\Support\ViewErrorBag(),
    ]);

    expect($html)
        ->toContain('data-confirm-payment="cash"')
        ->toContain('data-confirm-payment="advance"');
    preg_match('/<input\b(?=[^>]*\bid="cash_advance_amount")[^>]*>/s', $html, $matches);

    expect($matches)->not->toBeEmpty()
        ->and($matches[0])->toContain('value="1500"')
        ->and($matches[0])->not->toContain('disabled');
});
