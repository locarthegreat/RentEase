<?php

use App\Mail\PaymentReceiptMail;
use App\Models\Accounts;
use App\Services\PayMongoPaymentStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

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
        $table->integer('advance_payment_id')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->dateTime('transaction_date')->nullable();
        $table->text('message')->nullable();
        $table->string('reference_number')->nullable();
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

    $referenceNumber = DB::table('paymongo_payments')->value('reference_number');
    expect($referenceNumber)->toMatch('/\ARENTEASE-[A-Z0-9]{16}\z/');

    $this->assertDatabaseHas('paymongo_payments', [
        'billing_id' => $billingId,
        'amount' => 1000,
        'paymongo_link_id' => 'cs_payment_123',
        'reference_number' => $referenceNumber,
        'status' => 'pending',
    ]);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.paymongo.com/v2/checkout_sessions'
        && $request['data']['attributes']['success_url'] === route('tenant.payments.return', ['payment' => 1])
        && $request['data']['attributes']['cancel_url'] === route('tenant.payments.return', ['payment' => 1])
        && $request['data']['attributes']['reference_number'] === $referenceNumber
        && $request['data']['attributes']['payment_method_types'] === ['gcash', 'paymaya', 'qrph']
        && $request['data']['attributes']['send_email_receipt'] === false
        && $request['data']['attributes']['billing']['name'] === 'Cash Tenant'
        && $request['data']['attributes']['metadata']['tenant_name'] === 'Cash Tenant');

});

test('reports rejected PayMongo credentials when checkout creation is unauthorized', function (): void {
    Http::fake([
        'https://api.paymongo.com/v2/checkout_sessions' => Http::response([
            'errors' => [['code' => 'authentication_error']],
        ], 401),
    ]);
    config(['services.paymongo.secret_key' => 'sk_test_example']);
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
    ]);

    $this->actingAs($tenant)
        ->from(route('tenant.dashboard'))
        ->post(route('tenant.payments.store'), ['billing_id' => $billingId, 'amount' => 2500])
        ->assertRedirect(route('tenant.dashboard'))
        ->assertSessionHas('error', 'PayMongo rejected the configured secret key. Verify it is active and matches your test or live account.');

    $this->assertDatabaseHas('paymongo_payments', [
        'billing_id' => $billingId,
        'status' => 'failed',
        'failure_reason' => 'Checkout could not be created.',
    ]);
});

test('shows the PayMongo reference number after successful checkout return', function (): void {
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 1000,
        'billing_date' => '2026-11-20',
        'status' => 'partial',
    ]);
    $referenceNumber = 'RENTEASE-ABC123DEF456GHIJ';
    $paymentId = DB::table('paymongo_payments')->insertGetId([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'paid',
        'reference_number' => $referenceNumber,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($tenant)
        ->get(route('tenant.payments.return', ['payment' => $paymentId]))
        ->assertRedirect(route('tenant.dashboard'))
        ->assertSessionHas(
            'success',
            'Payment successful. Your billing has been updated. Receipt email: tenant@example.test. Reference number: '.$referenceNumber,
        );
});

test('shows an error message when PayMongo marks the returned payment as failed', function (): void {
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
    ]);
    $paymentId = DB::table('paymongo_payments')->insertGetId([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'failed',
        'failure_reason' => 'Insufficient funds.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($tenant)
        ->get(route('tenant.payments.return', ['payment' => $paymentId]))
        ->assertRedirect(route('tenant.dashboard'))
        ->assertSessionHas('error', 'Payment failed. PayMongo could not complete this transaction. Please try again or choose another payment method.')
        ->assertSessionMissing('warning');
});

test('returns from a pending checkout immediately and starts dashboard status polling', function (): void {
    Http::preventStrayRequests();
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
    ]);
    $paymentId = DB::table('paymongo_payments')->insertGetId([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'pending',
        'paymongo_link_id' => 'cs_waiting_123',
        'reference_number' => 'RENTEASE-WAITING123456',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($tenant)
        ->get(route('tenant.payments.return', ['payment' => $paymentId]))
        ->assertRedirect(route('tenant.dashboard'))
        ->assertSessionHas('payment_status_check', $paymentId)
        ->assertSessionMissing('success');
});

test('confirms payment from the background status check and shows the receipt email', function (): void {
    Mail::fake();
    Http::fake([
        'https://api.paymongo.com/v1/checkout_sessions/cs_status_paid' => Http::response([
            'data' => [
                'attributes' => [
                    'payments' => [[
                        'attributes' => [
                            'status' => 'paid',
                            'source' => ['type' => 'gcash'],
                        ],
                    ]],
                ],
            ],
        ]),
    ]);
    config(['services.paymongo.secret_key' => 'sk_test_example']);

    $tenant = paymentTenant();
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '101']);
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'room_id' => $roomId,
        'rent_amount' => 2500,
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
        'paymongo_link_id' => 'cs_status_paid',
        'reference_number' => 'RENTEASE-STATUS123456',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($tenant)
        ->postJson(route('tenant.payments.check-status', ['paymentId' => $paymentId]))
        ->assertOk()
        ->assertJson([
            'status' => 'paid',
            'reference_number' => 'RENTEASE-STATUS123456',
            'receipt_email' => 'tenant@example.test',
        ]);

    $this->assertDatabaseHas('paymongo_payments', ['id' => $paymentId, 'status' => 'paid']);
    Mail::assertSent(
        PaymentReceiptMail::class,
        fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === 'RENTEASE-STATUS123456',
    );
});

test('keeps a payment pending until PayMongo confirms it', function (): void {
    Mail::fake();
    Http::fake([
        'https://api.paymongo.com/v1/checkout_sessions/cs_status_pending' => Http::response([
            'data' => ['attributes' => ['payments' => []]],
        ]),
    ]);
    config(['services.paymongo.secret_key' => 'sk_test_example']);

    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 2500,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
    ]);
    $paymentId = DB::table('paymongo_payments')->insertGetId([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'pending',
        'paymongo_link_id' => 'cs_status_pending',
        'reference_number' => 'RENTEASE-PENDING123456',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($tenant)
        ->postJson(route('tenant.payments.check-status', ['paymentId' => $paymentId]))
        ->assertStatus(202)
        ->assertJson(['status' => 'pending']);

    $this->assertDatabaseHas('paymongo_payments', ['id' => $paymentId, 'status' => 'pending']);
    Mail::assertNothingSent();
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
        'reference_number' => 'RENTEASE-1',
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
        'reference_number' => 'RENTEASE-1',
    ]);
});

test('PayMongo paid webhook updates the billing and records its reference number once', function (): void {
    Mail::fake();
    config([
        'services.paymongo.secret_key' => 'sk_test_example',
        'services.paymongo.webhook_secret' => 'whsec_example',
    ]);
    $tenant = paymentTenant();
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '101']);
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'room_id' => $roomId,
        'rent_amount' => 5000,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 0,
        'billing_date' => '2026-11-20',
        'status' => 'unpaid',
    ]);
    DB::table('paymongo_payments')->insert([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'pending',
        'paymongo_link_id' => 'cs_webhook_paid',
        'reference_number' => 'PAYMONGO-REFERENCE-1',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $event = [
        'data' => [
            'id' => 'evt_webhook_paid',
            'attributes' => [
                'type' => 'checkout_session.payment.paid',
                'data' => [
                    'id' => 'cs_webhook_paid',
                    'attributes' => [
                        'reference_number' => 'PAYMONGO-REFERENCE-1',
                        'payments' => [[
                            'attributes' => [
                                'status' => 'paid',
                                'source' => ['type' => 'gcash'],
                            ],
                        ]],
                    ],
                ],
            ],
        ],
    ];

    postSignedPayMongoWebhook($this, $event, 'whsec_example')
        ->assertOk()
        ->assertJson(['received' => true]);
    $duplicateEvent = $event;
    $duplicateEvent['data']['id'] = 'evt_webhook_paid_retry';
    postSignedPayMongoWebhook($this, $duplicateEvent, 'whsec_example')
        ->assertOk()
        ->assertJson(['received' => true]);

    $this->assertDatabaseHas('paymongo_payments', [
        'paymongo_link_id' => 'cs_webhook_paid',
        'status' => 'paid',
        'reference_number' => 'PAYMONGO-REFERENCE-1',
    ]);
    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 1000,
        'status' => 'overdue',
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenant->tenant_id,
        'billing_id' => $billingId,
        'amount' => 1000,
        'reference_number' => 'PAYMONGO-REFERENCE-1',
    ]);
    $this->assertDatabaseCount('transaction_log', 1);
    Mail::assertSent(
        PaymentReceiptMail::class,
        fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === 'PAYMONGO-REFERENCE-1',
    );
});

test('paid PayMongo webhook replaces the local reference without crediting twice', function (): void {
    Mail::fake();
    config([
        'services.paymongo.secret_key' => 'sk_test_example',
        'services.paymongo.webhook_secret' => 'whsec_example',
    ]);
    $tenant = paymentTenant();
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenant->tenant_id,
        'rent_amount' => 5000,
        'water_bill' => 0,
        'electricity_bill' => 0,
        'others' => 0,
        'amount_paid' => 1000,
        'billing_date' => '2026-11-20',
        'status' => 'partial',
    ]);
    DB::table('paymongo_payments')->insert([
        'billing_id' => $billingId,
        'tenant_id' => $tenant->tenant_id,
        'amount' => 1000,
        'currency' => 'PHP',
        'status' => 'paid',
        'paymongo_link_id' => 'cs_webhook_already_paid',
        'payment_method' => 'gcash',
        'reference_number' => 'LOCAL-REFERENCE-2',
        'paid_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('transaction_log')->insert([
        'tenant_id' => $tenant->tenant_id,
        'billing_id' => $billingId,
        'amount' => 1000,
        'transaction_date' => now(),
        'message' => 'Partial payment received through gcash.',
        'reference_number' => 'LOCAL-REFERENCE-2',
    ]);
    $event = [
        'data' => [
            'id' => 'evt_webhook_reference_sync',
            'attributes' => [
                'type' => 'checkout_session.payment.paid',
                'data' => [
                    'id' => 'cs_webhook_already_paid',
                    'attributes' => [
                        'reference_number' => 'PAYMONGO-REFERENCE-2',
                        'payments' => [[
                            'attributes' => [
                                'status' => 'paid',
                                'source' => ['type' => 'gcash'],
                            ],
                        ]],
                    ],
                ],
            ],
        ],
    ];

    postSignedPayMongoWebhook($this, $event, 'whsec_example')->assertOk();

    $this->assertDatabaseHas('paymongo_payments', [
        'paymongo_link_id' => 'cs_webhook_already_paid',
        'status' => 'paid',
        'reference_number' => 'PAYMONGO-REFERENCE-2',
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'billing_id' => $billingId,
        'amount' => 1000,
        'reference_number' => 'PAYMONGO-REFERENCE-2',
    ]);
    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 1000,
        'status' => 'partial',
    ]);
    $this->assertDatabaseCount('transaction_log', 1);
    Mail::assertNothingSent();
});

test('PayMongo failure and cancellation webhooks do not credit a billing', function (): void {
    config(['services.paymongo.webhook_secret' => 'whsec_example']);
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
    foreach ([
        ['failed', 'checkout_session.payment.failed', 'failed'],
        ['cancelled', 'checkout_session.expired', 'cancelled'],
    ] as [$suffix, $eventType, $expectedStatus]) {
        $linkId = 'cs_webhook_'.$suffix;
        $referenceNumber = 'RENTEASE-'.$suffix;
        DB::table('paymongo_payments')->insert([
            'billing_id' => $billingId,
            'tenant_id' => $tenant->tenant_id,
            'amount' => 1000,
            'currency' => 'PHP',
            'status' => 'pending',
            'paymongo_link_id' => $linkId,
            'reference_number' => $referenceNumber,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $event = [
            'data' => [
                'id' => 'evt_webhook_'.$suffix,
                'attributes' => [
                    'type' => $eventType,
                    'data' => [
                        'id' => $linkId,
                        'attributes' => ['reference_number' => $referenceNumber],
                    ],
                ],
            ],
        ];

        postSignedPayMongoWebhook($this, $event, 'whsec_example')->assertOk();
        $this->assertDatabaseHas('paymongo_payments', [
            'paymongo_link_id' => $linkId,
            'status' => $expectedStatus,
        ]);
    }

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 0,
        'status' => 'unpaid',
    ]);
    $this->assertDatabaseCount('transaction_log', 0);
});

test('PayMongo webhook rejects an invalid signature', function (): void {
    config(['services.paymongo.webhook_secret' => 'whsec_example']);

    foreach (['/webhooks/paymongo', '/webhook/paymongo'] as $path) {
        $this->call(
            'POST',
            $path,
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_PAYMONGO_SIGNATURE' => 't=123,te=invalid',
            ],
            '{"data":{}}',
        )->assertUnauthorized();
    }
});

test('tenant can pay a full billing balance with advance credit', function (): void {
    Mail::fake();
    $tenant = paymentTenant();
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '101']);
    DB::table('tenants')->where('tenant_id', $tenantId)->update(['room_id' => $roomId]);
    DB::table('advance_payments')->insert([
        'tenant_id' => $tenantId,
        'amount' => 2800,
        'payment_date' => '2026-11-23',
    ]);
    $billingId = DB::table('billings')->insertGetId([
        'tenant_id' => $tenantId,
        'room_id' => $roomId,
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
    $advancePaymentId = DB::table('advance_payments')->where('tenant_id', $tenantId)->value('advance_payment_id');
    $this->assertDatabaseHas('advance_payments', [
        'advance_payment_id' => $advancePaymentId,
        'tenant_id' => $tenantId,
        'amount' => 0,
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'advance_payment_id' => $advancePaymentId,
        'amount' => 2800,
        'message' => 'Full payment received through advance payment.',
    ]);
    $referenceNumber = DB::table('transaction_log')->where('billing_id', $billingId)->value('reference_number');
    Mail::assertSent(
        PaymentReceiptMail::class,
        fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === $referenceNumber
            && str_contains($mail->render(), $referenceNumber),
    );
});

function postSignedPayMongoWebhook(TestCase $testCase, array $event, string $secret): TestResponse
{
    $payload = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

    return $testCase->call(
        'POST',
        '/webhooks/paymongo',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.$timestamp.',te='.$signature,
        ],
        $payload,
    );
}

test('admin cash payment can combine advance credit and cash', function (): void {
    Mail::fake();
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
    $advancePaymentIds = collect([400, 600])->map(fn (int $amount): int => (int) DB::table('advance_payments')->insertGetId([
        'tenant_id' => $tenantId,
        'amount' => $amount,
        'payment_date' => '2026-11-23',
    ]))->all();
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
        'status' => 'overdue',
        'payment_method' => 'cash and advance payment',
    ]);
    foreach ($advancePaymentIds as $advancePaymentId) {
        $this->assertDatabaseHas('advance_payments', [
            'advance_payment_id' => $advancePaymentId,
            'amount' => 0,
        ]);
    }
    $transaction = DB::table('transaction_log')
        ->where('billing_id', $billingId)
        ->first();
    expect(DB::table('transaction_log')->where('billing_id', $billingId)->count())->toBe(1)
        ->and($transaction->advance_payment_id)->toBeNull()
        ->and((float) $transaction->amount)->toBe(1500.0)
        ->and($transaction->message)->toBe('Partial payment received through cash and advance payment.')
        ->and($transaction->reference_number)->toStartWith('RENTEASE-');
    $allocations = DB::table('transaction_log_advance_payment_allocations')
        ->where('t_id', $transaction->t_id)
        ->orderBy('advance_payment_id')
        ->get();
    expect($allocations->pluck('advance_payment_id')->all())->toBe($advancePaymentIds)
        ->and((float) $allocations->sum('amount'))->toBe(1000.0);
    Mail::assertSent(PaymentReceiptMail::class, fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === $transaction->reference_number
        && str_contains($mail->render(), $transaction->reference_number)
        && str_contains($mail->render(), 'Advance payment applied')
        && str_contains($mail->render(), '₱1,000.00')
        && str_contains($mail->render(), 'Cash received')
        && str_contains($mail->render(), '₱500.00')
        && str_contains($mail->render(), 'Cash and advance payment'));
});

test('admin cash payment accepts partial advance credit without requiring cash', function (): void {
    Mail::fake();
    $tenant = paymentTenant();
    $tenantId = DB::table('tenants')->where('tenant_email', 'tenant@example.test')->value('tenant_id');
    $roomId = DB::table('rooms')->insertGetId(['room_number' => '304']);
    DB::table('tenants')->where('tenant_id', $tenantId)->update(['room_id' => $roomId]);
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'owner-password',
        'role' => 'owner',
    ]);
    $advancePaymentId = DB::table('advance_payments')->insertGetId([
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
        ])
        ->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 1000,
        'status' => 'overdue',
        'payment_method' => 'advance payment',
    ]);
    $this->assertDatabaseHas('advance_payments', [
        'advance_payment_id' => $advancePaymentId,
        'amount' => 0,
    ]);

    $referenceNumber = DB::table('transaction_log')
        ->where('billing_id', $billingId)
        ->value('reference_number');
    Mail::assertSent(
        PaymentReceiptMail::class,
        fn (PaymentReceiptMail $mail): bool => $mail->referenceNumber === $referenceNumber
            && str_contains($mail->render(), 'Advance payment applied')
            && str_contains($mail->render(), '₱1,000.00')
            && str_contains($mail->render(), 'Partial payment recorded')
            && ! str_contains($mail->render(), 'Cash received'),
    );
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
        'status' => 'overdue',
    ]);
    $this->assertDatabaseHas('transaction_log', [
        'tenant_id' => $tenantId,
        'billing_id' => $billingId,
        'amount' => 90.01,
        'message' => 'Partial payment received through cash.',
    ]);

    $this->actingAs($owner)
        ->post(route('admin.billings.cash-payment'), [
            'billing_id' => $billingId,
            'amount' => 5209.99,
        ])
        ->assertRedirect(route('admin.dashboard').'#billings');

    $this->assertDatabaseHas('billings', [
        'billing_id' => $billingId,
        'amount_paid' => 5300,
        'status' => 'paid',
    ]);
});

test('requires confirmation before submitting a tenant billing payment', function (): void {
    $html = (string) $this->view('tenant.partials.pay-bill-modal', [
        'advancePayments' => 0,
        'openBillings' => collect(),
        'nextBilling' => null,
        'errors' => new Illuminate\Support\ViewErrorBag(),
    ]);

    expect($html)->toContain('data-confirm-payment="billing"');
});
