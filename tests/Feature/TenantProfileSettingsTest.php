<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username')->unique();
        $table->string('password');
        $table->string('role');
        $table->binary('profile_image')->nullable();
        $table->string('profile_image_mime')->nullable();
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_email')->unique();
        $table->string('tenant_name');
        $table->string('tenant_number')->nullable();
        $table->string('tenant_address')->nullable();
        $table->string('status');
        $table->unsignedInteger('room_id')->nullable();
        $table->date('move_in_date')->nullable();
        $table->binary('image')->nullable();
        $table->string('image_mime')->nullable();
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

    if (! Schema::hasTable('paymongo_payments')) {
        Schema::create('paymongo_payments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('tenant_id');
            $table->string('status');
            $table->string('paymongo_link_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    $account = Accounts::query()->create([
        'name' => 'Taylor Tenant',
        'username' => 'taylor@example.test',
        'password' => 'tenant-password',
        'role' => 'tenant',
    ]);

    DB::table('tenants')->insert([
        'tenant_id' => 1,
        'tenant_email' => 'taylor@example.test',
        'tenant_name' => 'Taylor Tenant',
        'tenant_number' => '555-0101',
        'tenant_address' => 'Nasugbu',
        'status' => 'Active',
        'room_id' => null,
        'move_in_date' => null,
        'image' => null,
    ]);
});

function tenantProfileSettingsPayload(): array
{
    return [
        'settings_form' => '1',
        'name' => 'Taylor Tenant',
        'email' => 'taylor@example.test',
        'phone' => '555-0101',
        'address' => 'Nasugbu',
    ];
}

function tenantProfileSettingsAccount(): Accounts
{
    return Accounts::query()->where('username', 'taylor@example.test')->firstOrFail();
}

test('title-cases tenant name and address when saving profile settings', function (): void {
    $this->actingAs(tenantProfileSettingsAccount())
        ->from(route('tenant.dashboard'))
        ->patch(route('profile.settings.update'), [
            ...tenantProfileSettingsPayload(),
            'name' => 'taylor john doe',
            'address' => '123 main street, nasugbu',
        ])
        ->assertRedirect(route('tenant.dashboard'));

    $this->assertDatabaseHas('tenants', [
        'tenant_id' => 1,
        'tenant_name' => 'Taylor John Doe',
        'tenant_address' => '123 Main Street, Nasugbu',
    ]);

    $this->assertDatabaseHas('accounts', [
        'username' => 'taylor@example.test',
        'name' => 'Taylor John Doe',
    ]);
});

test('stores a tenant photo and preserves it when settings are saved without another upload', function (): void {
    $previousPhoto = 'previous photo';
    DB::table('tenants')->where('tenant_id', 1)->update(['image' => $previousPhoto]);

    $this->actingAs(tenantProfileSettingsAccount())
        ->from(route('tenant.dashboard'))
        ->patch(route('profile.settings.update'), [
            ...tenantProfileSettingsPayload(),
            'image' => UploadedFile::fake()->createWithContent(
                'tenant.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ),
        ])
        ->assertRedirect(route('tenant.dashboard'));

    $storedPhoto = DB::table('tenants')->where('tenant_id', 1)->value('image');

    expect($storedPhoto)->not->toBe($previousPhoto)
        ->and(strlen($storedPhoto))->toBeGreaterThan(0);

    $this->patch(route('profile.settings.update'), tenantProfileSettingsPayload())
        ->assertRedirect(route('tenant.dashboard'));

    expect(DB::table('tenants')->where('tenant_id', 1)->value('image'))->toBe($storedPhoto);
});

test('rejects invalid tenant photos and reopens profile settings with the validation error', function (): void {
    $this->actingAs(tenantProfileSettingsAccount())
        ->from(route('tenant.dashboard'))
        ->followingRedirects()
        ->patch(route('profile.settings.update'), [
            ...tenantProfileSettingsPayload(),
            'image' => UploadedFile::fake()->create('tenant.pdf', 10, 'application/pdf'),
        ])
        ->assertOk()
        ->assertSee('data-validation-modal="tenantSettingsModal"', false)
        ->assertSee('The image field must be an image.');
});
