<?php

use App\Mail\AdminCredentialsMail;
use App\Mail\TenantCredentialsMail;
use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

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
        $table->string('profile_image_mime')->nullable();
    });
    Schema::create('admins', function (Blueprint $table): void {
        $table->increments('admin_id');
        $table->string('admin_name');
        $table->string('username');
        $table->string('admin_email');
        $table->string('phone_number')->nullable();
        $table->dateTime('last_login')->nullable();
        $table->string('status');
        $table->binary('image')->nullable();
        $table->string('image_mime')->nullable();
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_name');
        $table->unsignedInteger('tenant_age');
        $table->string('tenant_address');
        $table->string('tenant_email')->unique();
        $table->string('tenant_number');
        $table->string('tenant_gender');
        $table->unsignedInteger('room_id');
        $table->date('move_in_date');
        $table->string('status');
        $table->binary('image')->nullable();
        $table->string('image_mime')->nullable();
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
});

function createTenantOnboardingAdmin(): Accounts
{
    $adminId = DB::table('admins')->insertGetId([
        'admin_name' => 'Property Admin',
        'username' => 'admin@example.test',
        'admin_email' => 'admin@example.test',
        'phone_number' => '555-0001',
        'status' => 'Active',
    ]);

    $userId = DB::table('accounts')->insertGetId([
        'name' => 'Property Admin',
        'username' => 'admin@example.test',
        'password' => Hash::make('admin-password'),
        'role' => 'admin',
        'admin_id' => $adminId,
    ]);

    return Accounts::query()->findOrFail($userId);
}

function createTenantOnboardingRoom(): int
{
    return (int) DB::table('rooms')->insertGetId([
        'room_number' => '101',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Female',
        'tenants_count' => 0,
        'maximum_tenants' => 2,
        'availability_status' => 'VACANT',
        'rent_price' => 5000,
    ]);
}

function createFirstLoginTenant(string $email, string $temporaryPassword): Accounts
{
    $account = Accounts::query()->create([
        'name' => 'Taylor Tenant',
        'username' => $email,
        'password' => $temporaryPassword,
        'role' => 'tenant',
        'must_change_password' => true,
    ]);

    DB::table('tenants')->insert([
        'tenant_name' => 'Taylor Tenant',
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => $email,
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => 1,
        'move_in_date' => '2026-11-19',
        'status' => 'Active',
    ]);

    return $account;
}

test('updates tenant details without a server error', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner-edit@example.test',
        'password' => Hash::make('owner-password'),
        'role' => 'owner',
    ]);
    $roomId = createTenantOnboardingRoom();
    $tenantId = DB::table('tenants')->insertGetId([
        'tenant_name' => 'Taylor Tenant',
        'tenant_age' => 25,
        'tenant_address' => '1 Main Street',
        'tenant_email' => 'taylor-edit@example.test',
        'tenant_number' => '555-0101',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => '2026-11-19',
        'status' => 'Active',
    ]);
    DB::table('accounts')->insert([
        'name' => 'Taylor Tenant',
        'username' => 'taylor-edit@example.test',
        'password' => Hash::make('tenant-password'),
        'role' => 'tenant',
    ]);

    $this->actingAs($owner)
        ->patch(route('admin.tenants.update', $tenantId), [
            'tenant_name' => 'taylor updated tenant',
            'tenant_email' => 'taylor-edit@example.test',
            'tenant_age' => 26,
            'tenant_address' => '123 new address',
            'tenant_number' => '555-0199',
            'tenant_gender' => 'Female',
            'room_id' => $roomId,
            'move_in_date' => '2026-11-20',
            'status' => 'Active',
            'form_context' => 'tenants',
        ])
        ->assertRedirect(route('admin.dashboard').'#tenants');

    $this->assertDatabaseHas('tenants', [
        'tenant_id' => $tenantId,
        'tenant_name' => 'Taylor Updated Tenant',
        'tenant_address' => '123 New Address',
        'tenant_age' => 26,
    ]);
});

test('allows both genders to use an unrestricted room with available capacity', function (): void {
    Mail::fake();
    $admin = createTenantOnboardingAdmin();
    $roomId = (int) DB::table('rooms')->insertGetId([
        'room_number' => 'ANY-101',
        'building_number' => 'A',
        'building_address' => '1 Main Street',
        'gender_allowed' => 'Any',
        'tenants_count' => 1,
        'maximum_tenants' => 2,
        'availability_status' => 'FULL',
        'rent_price' => 5000,
    ]);

    $this->actingAs($admin)->post(route('admin.tenants.store'), [
        'tenant_name' => 'All Residents Tenant',
        'tenant_email' => 'all-residents@example.test',
        'tenant_age' => 24,
        'tenant_address' => '2 Main Street',
        'tenant_number' => '555-0199',
        'tenant_gender' => 'Male',
        'room_id' => $roomId,
        'move_in_date' => '2026-11-19',
        'status' => 'Active',
        'form_context' => 'tenants',
    ])->assertRedirect(route('admin.dashboard').'#tenants')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('tenants', [
        'tenant_email' => 'all-residents@example.test',
        'room_id' => $roomId,
        'status' => 'Active',
    ]);
});

test('creates a tenant with the default temporary password and emails the credentials', function (): void {
    Mail::fake();
    $admin = createTenantOnboardingAdmin();
    $roomId = createTenantOnboardingRoom();
    $image = UploadedFile::fake()->createWithContent(
        'resident.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
    );

    $response = $this->actingAs($admin)->post(route('admin.tenants.store'), [
        'tenant_name' => 'New Resident',
        'tenant_email' => 'resident@example.test',
        'tenant_age' => 24,
        'tenant_address' => '2 Main Street',
        'tenant_number' => '555-0102',
        'tenant_gender' => 'Female',
        'room_id' => $roomId,
        'move_in_date' => '2026-11-19',
        'status' => 'Active',
        'form_context' => 'tenants',
        'image' => $image,
    ]);

    $response->assertRedirect(route('admin.dashboard').'#tenants')
        ->assertSessionHas('success', 'Tenant added and credentials email sent.');

    $tenantAccount = Accounts::query()->where('username', 'resident@example.test')->firstOrFail();
    expect($tenantAccount->must_change_password)->toBeTrue();
    expect($tenantAccount->password)->not->toBe('password123');
    Mail::assertSent(TenantCredentialsMail::class, function (TenantCredentialsMail $mail) use ($tenantAccount): bool {
        return $mail->tenantName === 'New Resident'
            && $mail->email === 'resident@example.test'
            && $mail->temporaryPassword === 'password123'
            && Hash::check('password123', $tenantAccount->password);
    });
});

test('resends the default credentials while the tenant still needs a first login password change', function (): void {
    Mail::fake();
    $admin = createTenantOnboardingAdmin();
    $account = createFirstLoginTenant('reminder@example.test', 'previous-temporary-password');
    $tenantId = DB::table('tenants')->where('tenant_email', $account->username)->value('tenant_id');

    $this->actingAs($admin)
        ->post(route('admin.tenants.credentials-reminder', $tenantId), [
            'form_context' => 'tenants',
        ])
        ->assertRedirect(route('admin.dashboard').'#tenants')
        ->assertSessionHas('success', 'Tenant credentials reminder email sent.');

    $storedPassword = DB::table('accounts')->where('user_id', $account->user_id)->value('password');
    expect(Hash::check('password123', $storedPassword))->toBeTrue();
    $this->assertDatabaseHas('accounts', [
        'user_id' => $account->user_id,
        'must_change_password' => true,
    ]);

    Mail::assertSent(TenantCredentialsMail::class, function (TenantCredentialsMail $mail): bool {
        return $mail->email === 'reminder@example.test'
            && $mail->temporaryPassword === 'password123';
    });
});

test('does not resend or reset credentials after a tenant changes their password', function (): void {
    Mail::fake();
    $admin = createTenantOnboardingAdmin();
    $account = createFirstLoginTenant('changed-password@example.test', 'old-temporary-password');
    $currentPasswordHash = Hash::make('tenant-chosen-password');
    DB::table('accounts')->where('user_id', $account->user_id)->update([
        'password' => $currentPasswordHash,
        'must_change_password' => false,
    ]);
    $tenantId = DB::table('tenants')->where('tenant_email', $account->username)->value('tenant_id');

    $this->actingAs($admin)
        ->post(route('admin.tenants.credentials-reminder', $tenantId), [
            'form_context' => 'tenants',
        ])
        ->assertRedirect(route('admin.dashboard').'#tenants')
        ->assertSessionHas('error', 'This tenant has already changed the temporary password. Ask them to use Forgot password if needed.');

    expect(DB::table('accounts')->where('user_id', $account->user_id)->value('password'))
        ->toBe($currentPasswordHash);
    Mail::assertNothingSent();
});

test('stores an admin profile photo in both admin and account records', function (): void {
    $admin = createTenantOnboardingAdmin();

    $this->actingAs($admin)->patch(route('profile.settings.update'), [
        'name' => 'Updated Admin',
        'email' => 'admin@example.test',
        'phone' => '555-0001',
        'image' => UploadedFile::fake()->createWithContent(
            'admin.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
        ),
    ])->assertRedirect(route('admin.dashboard'));

    $accountImage = DB::table('accounts')->where('user_id', $admin->user_id)->value('profile_image');
    $adminImage = DB::table('admins')->where('admin_id', $admin->admin_id)->value('image');

    expect(strlen($accountImage))->toBeGreaterThan(0)
        ->and($adminImage)->toBe($accountImage);
});

test('hides the profile photo control and rejects uploads for owners', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('owner-password'),
        'role' => 'owner',
    ]);

    $settingsModal = view('admin.partials.settings-modal', [
        'account' => $owner,
        'adminProfile' => null,
    ])->render();

    expect($settingsModal)->not->toContain('admin_settings_image')
        ->and($settingsModal)->not->toContain('Add photo');

    $this->actingAs($owner)
        ->from(route('admin.dashboard'))
        ->patch(route('profile.settings.update'), [
            'name' => 'Property Owner',
            'email' => 'owner@example.test',
            'phone' => '',
            'image' => UploadedFile::fake()->createWithContent(
                'owner.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ),
        ])
        ->assertSessionHasErrors('image');

});

test('requires a new password before a first-time tenant can access the portal', function (): void {
    $account = createFirstLoginTenant('first-login@example.test', 'temporary-password');

    $this->post(route('login.store'), [
        'username' => $account->username,
        'password' => 'temporary-password',
    ])->assertRedirect(route('tenant.password.change'))
        ->assertSessionHas('notice');

    $this->assertAuthenticatedAs($account);

    $this->get(route('tenant.dashboard'))
        ->assertRedirect(route('tenant.password.change'));

    $this->get(route('tenant.password.change'))
        ->assertOk()
        ->assertSee('Create your password')
        ->assertSee('Confirm new password');

    $this->patch(route('tenant.password.change.update'), [
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('success');

    $this->assertGuest();
    expect(Hash::check('new-secure-password', DB::table('accounts')->where('user_id', $account->user_id)->value('password')))
        ->toBeTrue();
    $this->assertDatabaseHas('accounts', [
        'user_id' => $account->user_id,
        'must_change_password' => false,
    ]);

    $this->post(route('login.store'), [
        'username' => $account->username,
        'password' => 'new-secure-password',
    ])->assertRedirect(route('tenant.dashboard'));
});

test('rejects reusing a first-time tenant temporary password', function (): void {
    $account = createFirstLoginTenant('reuse-password@example.test', 'temporary-password');

    $this->actingAs($account)
        ->patch(route('tenant.password.change.update'), [
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
        ])
        ->assertSessionHasErrors([
            'password' => 'Your new password must be different from the temporary password.',
        ]);

    $this->assertAuthenticatedAs($account);
    $this->assertDatabaseHas('accounts', [
        'user_id' => $account->user_id,
        'must_change_password' => true,
    ]);
});

test('stores an admin profile photo and replaces the previous photo', function (): void {
    $oldPhoto = 'old photo';

    $adminId = DB::table('admins')->insertGetId([
        'admin_name' => 'Property Admin',
        'username' => 'admin@example.test',
        'admin_email' => 'admin@example.test',
        'phone_number' => '555-0001',
        'status' => 'Active',
        'image' => $oldPhoto,
    ]);
    $userId = DB::table('accounts')->insertGetId([
        'name' => 'Property Admin',
        'username' => 'admin@example.test',
        'password' => Hash::make('admin-password'),
        'role' => 'admin',
        'admin_id' => $adminId,
        'profile_image' => $oldPhoto,
    ]);
    $account = Accounts::query()->findOrFail($userId);

    $this->actingAs($account)
        ->patch(route('profile.settings.update'), [
            'name' => 'Property Admin',
            'email' => 'admin@example.test',
            'phone' => '555-0001',
            'image' => UploadedFile::fake()->createWithContent(
                'admin.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
            ),
        ])
        ->assertRedirect(route('admin.dashboard'));

    $storedPhoto = DB::table('accounts')->where('user_id', $userId)->value('profile_image');
    expect(strlen($storedPhoto))->toBeGreaterThan(0)
        ->and($storedPhoto)->not->toBe($oldPhoto);
    $this->assertDatabaseHas('admins', [
        'admin_id' => $adminId,
        'image' => $storedPhoto,
    ]);
});

test('rejects non-image admin profile uploads', function (): void {
    $account = createTenantOnboardingAdmin();

    $this->actingAs($account)
        ->from(route('admin.dashboard'))
        ->patch(route('profile.settings.update'), [
            'name' => $account->name,
            'email' => $account->username,
            'phone' => '555-0001',
            'image' => UploadedFile::fake()->create('admin.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('image');

    expect(DB::table('accounts')->where('user_id', $account->user_id)->value('profile_image'))
        ->toBeNull();
});

test('creates an administrator with temporary credentials emailed to their address', function (): void {
    Mail::fake();
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('owner-password'),
        'role' => 'owner',
    ]);

    $this->actingAs($owner)
        ->post(route('admin.accounts.store'), [
            'admin_name' => 'New Administrator',
            'admin_email' => 'new-admin@example.test',
            'phone_number' => '555-0123',
            'form_context' => 'admin-accounts',
        ])
        ->assertRedirect(route('admin.dashboard').'#admin-accounts')
        ->assertSessionHas('success', 'Administrator account created and credentials email sent.');

    $account = Accounts::query()->where('username', 'new-admin@example.test')->firstOrFail();

    expect($account->must_change_password)->toBeTrue()
        ->and(Hash::check('password123', $account->password))->toBeTrue();
    Mail::assertSent(AdminCredentialsMail::class, function (AdminCredentialsMail $mail): bool {
        return $mail->adminName === 'New Administrator'
            && $mail->email === 'new-admin@example.test'
            && $mail->temporaryPassword === 'password123';
    });
});

test('requires a new administrator password after signing in with temporary credentials', function (): void {
    $adminId = DB::table('admins')->insertGetId([
        'admin_name' => 'New Administrator',
        'username' => 'new-admin@example.test',
        'admin_email' => 'new-admin@example.test',
        'phone_number' => '555-0123',
        'status' => 'Active',
    ]);
    $account = Accounts::query()->create([
        'name' => 'New Administrator',
        'username' => 'new-admin@example.test',
        'password' => Hash::make('password123'),
        'role' => 'admin',
        'admin_id' => $adminId,
        'must_change_password' => true,
    ]);

    $this->post(route('admin.login.store'), [
        'username' => 'new-admin@example.test',
        'password' => 'password123',
    ])->assertRedirect(route('admin.password.change'));

    $this->actingAs($account)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.password.change'));

    $this->actingAs($account)
        ->patch(route('admin.password.change.update'), [
            'password' => 'new-admin-password',
            'password_confirmation' => 'new-admin-password',
        ])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('success');

    expect(DB::table('accounts')->where('user_id', $account->user_id)->value('must_change_password'))
        ->toBe(0);
});

test('reports credential email failures instead of claiming delivery succeeded', function (): void {
    Log::spy();
    Mail::shouldReceive('to')
        ->once()
        ->with('undeliverable@example.test')
        ->andThrow(new RuntimeException('SMTP quota exceeded'));
    $admin = createTenantOnboardingAdmin();
    $roomId = createTenantOnboardingRoom();

    $this->actingAs($admin)
        ->post(route('admin.tenants.store'), [
            'tenant_name' => 'Mail Failure Resident',
            'tenant_email' => 'undeliverable@example.test',
            'tenant_age' => 24,
            'tenant_address' => '2 Main Street',
            'tenant_number' => '555-0102',
            'tenant_gender' => 'Female',
            'room_id' => $roomId,
            'move_in_date' => '2026-11-19',
            'status' => 'Active',
            'form_context' => 'tenants',
        ])
        ->assertRedirect(route('admin.dashboard').'#tenants')
        ->assertSessionHas('error');

    $this->assertDatabaseHas('accounts', [
        'username' => 'undeliverable@example.test',
        'must_change_password' => true,
    ]);
    Log::shouldHaveReceived('error')->once();
});
