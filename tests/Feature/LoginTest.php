<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->string('tenant_email')->unique();
        $table->string('status');
    });

    RateLimiter::clear('tenant-login|unknown@example.test|127.0.0.1');
});

function createLoginTestTenant(string $email, string $status): Accounts
{
    $account = Accounts::query()->create([
        'name' => 'Test Tenant',
        'username' => $email,
        'password' => 'correct-password',
        'role' => 'tenant',
    ]);

    DB::table('tenants')->insert([
        'tenant_email' => $email,
        'status' => $status,
    ]);

    return $account;
}

test('shows how many login tries remain after incorrect credentials', function (): void {
    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), [
            'username' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])
        ->assertOk()
        ->assertSeeText('4 tries remaining before temporary lockout.');
});

test('allows an active tenant to sign in', function (): void {
    $account = createLoginTestTenant('active@example.test', 'Active');

    $this->post(route('login.store'), [
        'username' => $account->username,
        'password' => 'correct-password',
    ])->assertRedirect(route('tenant.dashboard'));

    $this->assertAuthenticatedAs($account);
});

test('redirects an owner to the admin panel when the tenant panel was intended', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'correct-password',
        'role' => 'owner',
    ]);

    $this->withSession(['url.intended' => route('tenant.dashboard')])
        ->post(route('admin.login.store'), [
            'username' => $owner->username,
            'password' => 'correct-password',
        ])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($owner);
});

test('redirects an owner away from the tenant panel', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'password' => 'correct-password',
        'role' => 'owner',
    ]);

    $this->actingAs($owner)
        ->get(route('tenant.dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('denies sign-in to an inactive tenant', function (): void {
    $account = createLoginTestTenant('inactive@example.test', 'Inactive');

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => $account->username,
            'password' => 'correct-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => 'This tenant account is inactive. Please contact property management.',
        ]);

    $this->assertGuest();
});

test('ends an inactive tenant session before a protected page is rendered', function (): void {
    $account = createLoginTestTenant('inactive@example.test', 'Inactive');

    $this->actingAs($account)
        ->get(route('tenant.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
