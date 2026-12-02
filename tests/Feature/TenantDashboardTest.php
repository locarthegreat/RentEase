<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function createTenantDashboardSchema(): void
{
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_email');
        $table->string('tenant_name');
        $table->string('tenant_number')->nullable();
        $table->string('tenant_address')->nullable();
        $table->string('status');
        $table->unsignedInteger('room_id')->nullable();
        $table->date('move_in_date')->nullable();
        $table->binary('image')->nullable();
    });
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('room_number');
        $table->string('building_number');
        $table->string('building_address');
        $table->unsignedInteger('tenants_count')->default(0);
        $table->unsignedInteger('maximum_tenants');
        $table->string('availability_status');
        $table->decimal('rent_price', 10, 2);
    });
    Schema::create('billings', function (Blueprint $table): void {
        $table->increments('billing_id');
        $table->unsignedInteger('tenant_id');
        $table->date('billing_date');
        $table->decimal('rent_amount', 10, 2);
        $table->decimal('water_bill', 10, 2)->default(0);
        $table->decimal('electricity_bill', 10, 2)->default(0);
        $table->decimal('others', 10, 2)->default(0);
        $table->decimal('amount_paid', 10, 2)->default(0);
        $table->date('last_pay_date')->nullable();
        $table->string('status')->nullable();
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
    Schema::create('advance_payments', function (Blueprint $table): void {
        $table->increments('advance_payment_id');
        $table->unsignedInteger('tenant_id');
        $table->decimal('amount', 10, 2);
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
}

test('highlights invalid fields when a tenant submits a new complaint', function (): void {
    createTenantDashboardSchema();
    $account = new Accounts([
        'name' => 'Taylor Tenant',
        'username' => 'taylor@example.test',
        'role' => 'tenant',
    ]);
    DB::table('tenants')->insert([
        'tenant_id' => 1,
        'tenant_email' => 'taylor@example.test',
        'tenant_name' => 'Taylor Tenant',
        'status' => 'Active',
        'room_id' => null,
    ]);

    $response = $this->actingAs($account)
        ->from(route('tenant.dashboard'))
        ->followingRedirects()
        ->post(route('tenant.complaints.store'), [
            'subject' => '',
            'description' => 'The kitchen faucet is leaking.',
            'form_modal' => 'requestModal',
        ]);

    $response->assertOk()
        ->assertSee('data-validation-modal="requestModal"', false)
        ->assertSee('id="request_subject"', false);

    $html = $response->getContent();
    $fieldPosition = strpos($html, 'id="request_subject"');
    expect($fieldPosition)->not->toBeFalse();
    expect(substr($html, max(0, $fieldPosition - 100), 100))->toContain('is-invalid');
});

test('highlights invalid fields when a tenant edits a complaint', function (): void {
    createTenantDashboardSchema();
    $account = new Accounts([
        'name' => 'Taylor Tenant',
        'username' => 'taylor@example.test',
        'role' => 'tenant',
    ]);
    DB::table('tenants')->insert([
        'tenant_id' => 1,
        'tenant_email' => 'taylor@example.test',
        'tenant_name' => 'Taylor Tenant',
        'status' => 'Active',
        'room_id' => null,
    ]);
    DB::table('complaints')->insert([
        'complaint_id' => 1,
        'tenant_id' => 1,
        'room_id' => null,
        'subject' => 'Leaking faucet',
        'description' => 'The kitchen faucet is leaking.',
        'status' => 'pending',
        'sent_at' => '2026-11-10 09:00:00',
    ]);

    $response = $this->actingAs($account)
        ->from(route('tenant.dashboard'))
        ->followingRedirects()
        ->put(route('tenant.complaints.update', 1), [
            'editing_complaint' => 1,
            'form_modal' => 'editComplaintModal1',
            'edit_subject' => '',
            'edit_description' => 'The kitchen faucet is leaking.',
        ]);

    $response->assertOk()
        ->assertSee('data-validation-modal="editComplaintModal1"', false)
        ->assertSee('id="edit_subject_1"', false);

    $html = $response->getContent();
    $fieldPosition = strpos($html, 'id="edit_subject_1"');
    expect($fieldPosition)->not->toBeFalse();
    expect(substr($html, max(0, $fieldPosition - 100), 100))->toContain('is-invalid');
});

test('shows the tenant balance, next bill, home details, and latest payment', function (): void {
    createTenantDashboardSchema();
    $account = new Accounts([
        'name' => 'Taylor Tenant',
        'username' => 'taylor@example.test',
        'role' => 'tenant',
    ]);
    DB::table('rooms')->insert([
        'room_id' => 101,
        'room_number' => '101',
        'building_number' => 'A',
        'building_address' => 'Bucana, Nasugbu, Batangas',
        'tenants_count' => 1,
        'maximum_tenants' => 4,
        'availability_status' => 'OCCUPIED',
        'rent_price' => 5000,
    ]);
    DB::table('tenants')->insert([
        'tenant_id' => 1,
        'tenant_email' => 'taylor@example.test',
        'tenant_name' => 'Taylor Tenant',
        'tenant_number' => '555-0101',
        'tenant_address' => 'Nasugbu',
        'status' => 'Active',
        'room_id' => 101,
        'move_in_date' => '2026-08-25',
    ]);
    DB::table('billings')->insert([
        ['billing_id' => 1, 'tenant_id' => 1, 'billing_date' => '2026-09-01', 'rent_amount' => 5000, 'water_bill' => 100, 'electricity_bill' => 200, 'others' => 0, 'amount_paid' => 1000, 'last_pay_date' => '2026-09-05', 'status' => 'overdue'],
        ['billing_id' => 2, 'tenant_id' => 1, 'billing_date' => '2026-10-01', 'rent_amount' => 5000, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 5000, 'last_pay_date' => '2026-10-10', 'status' => 'paid'],
        ['billing_id' => 3, 'tenant_id' => 1, 'billing_date' => '2026-11-01', 'rent_amount' => 5200, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 0, 'last_pay_date' => null, 'status' => 'unpaid'],
        ['billing_id' => 4, 'tenant_id' => 1, 'billing_date' => '2026-12-01', 'rent_amount' => 100, 'water_bill' => 0, 'electricity_bill' => 0, 'others' => 0, 'amount_paid' => 50, 'last_pay_date' => null, 'status' => 'partial'],
    ]);
    DB::table('complaints')->insert([
        'complaint_id' => 1,
        'tenant_id' => 1,
        'room_id' => 101,
        'subject' => 'Leaking faucet',
        'description' => 'The kitchen faucet is leaking.',
        'status' => 'pending',
        'sent_at' => '2026-11-10 09:00:00',
    ]);
    DB::table('advance_payments')->insert([
        ['tenant_id' => 1, 'amount' => 500],
        ['tenant_id' => 1, 'amount' => 250],
    ]);
    DB::table('transaction_log')->insert([
        'tenant_id' => 1,
        'billing_id' => 3,
        'amount' => 1000,
        'transaction_date' => '2026-11-10 10:30:00',
        'message' => 'Partial payment received through cash.',
    ]);
    DB::table('paymongo_payments')->insert([
        'billing_id' => 3,
        'tenant_id' => 1,
        'amount' => 250,
        'currency' => 'PHP',
        'status' => 'failed',
        'failure_reason' => 'Payment was declined.',
        'reference_number' => 'RENTEASE-FAILED-1',
        'created_at' => '2026-11-11 10:30:00',
        'updated_at' => '2026-11-11 10:30:00',
    ]);
    DB::table('paymongo_payments')->insert([
        'billing_id' => 3,
        'tenant_id' => 2,
        'amount' => 400,
        'currency' => 'PHP',
        'status' => 'failed',
        'failure_reason' => 'Another tenant payment.',
        'reference_number' => 'RENTEASE-OTHER-TENANT',
        'created_at' => '2026-11-12 10:30:00',
        'updated_at' => '2026-11-12 10:30:00',
    ]);

    $response = $this->actingAs($account)->get(route('tenant.dashboard'));

    $response
        ->assertOk()
        ->assertSee('Total balance due')
        ->assertSee('₱9,550.00')
        ->assertSee('ADVANCE PAYMENT IN HAND')
        ->assertSee('750.00')
        ->assertSee('Oldest unpaid bill: September 2026')
        ->assertSee('Room and tenancy')
        ->assertSee('Bucana, Nasugbu, Batangas')
        ->assertSee('Latest payment date recorded')
        ->assertSee('Oct 10, 2026')
        ->assertDontSee('Partial payment received through cash.')
        ->assertSee('id="paymentHistoryStatusFilter"', false)
        ->assertSee('data-payment-history-status="failed"', false)
        ->assertSee('Error / failed')
        ->assertSee('Success / paid')
        ->assertSee('Payment was declined.')
        ->assertSee('RENTEASE-FAILED-1')
        ->assertDontSee('RENTEASE-OTHER-TENANT')
        ->assertDontSee('Another tenant payment.')
        ->assertSee('Billing history')
        ->assertSee('September 2026')
        ->assertSee('October 2026')
        ->assertSee('November 2026')
        ->assertSee('tenant-billing-month-status-overdue', false)
        ->assertSee('tenant-billing-month-status-partial', false)
        ->assertSee('tenant-billing-month-status-paid', false)
        ->assertSee('tenant-billing-month-status-unpaid', false)
        ->assertSee('tenant-billing-overdue', false)
        ->assertSee('tenant-billing-partial', false)
        ->assertSee('BILLING #1')
        ->assertSee('BILLING #2')
        ->assertSee('BILLING #3')
        ->assertSee('class="tenant-billing-month-statement tenant-billing-unpaid"', false)
        ->assertSee('class="tenant-billing-month-statement tenant-billing-paid"', false)
        ->assertSee('OPEN MAINTENANCE REQUESTS')
        ->assertSee('1 pending')
        ->assertSee('class="fab-compose tenant-billing-pay-fab"', false)
        ->assertSee('aria-label="Pay outstanding balance"', false)
        ->assertSee('bi-wallet2', false)
        ->assertSee('title="Pay outstanding balance" hidden', false);

    $html = $response->getContent();
    expect(strpos($html, 'id="request_image"'))->toBeLessThan(strpos($html, 'id="request_room"'))
        ->and(strpos($html, 'id="edit_image_1"'))->toBeLessThan(strpos($html, 'id="edit_subject_1"'))
        ->and(strpos($html, 'tenant-billing-pay-fab'))->toBeGreaterThan(strpos($html, '</main>'));
});
