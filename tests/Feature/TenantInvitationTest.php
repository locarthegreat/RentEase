<?php

use App\Mail\TenantInvitationMail;
use App\Models\Accounts;
use App\Models\Inquiry;
use App\Models\TenantInvitation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username')->unique();
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('admin_id')->nullable();
    });
});

function invitationOwner(): Accounts
{
    return Accounts::query()->create([
        'name' => 'System Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('password'),
        'role' => 'owner',
    ]);
}

test('an administrator can send a 24-hour tenant invitation from an inquiry', function (): void {
    Mail::fake();
    $inquiry = Inquiry::factory()->create([
        'email' => 'prospect@example.test',
        'admin_notes' => 'Please bring a valid ID when completing your registration.',
    ]);

    $this->actingAs(invitationOwner())
        ->post("/admin/inquiries/{$inquiry->id}/tenant-invitation")
        ->assertRedirect(route('admin.dashboard').'#inquiries');

    $invitation = TenantInvitation::query()->sole();
    expect($invitation->email)->toBe('prospect@example.test')
        ->and($invitation->expires_at->between(now()->addHours(23), now()->addDay()->addMinute()))->toBeTrue()
        ->and(Hash::check('12345678', $invitation->code_hash))->toBeFalse();

    $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'contacted']);

    Mail::assertSent(TenantInvitationMail::class, function (TenantInvitationMail $mail) use ($inquiry): bool {
        return $mail->inquiry->is($inquiry)
            && $mail->inquiry->admin_notes === 'Please bring a valid ID when completing your registration.'
            && strlen($mail->code) === 8
            && ctype_digit($mail->code);
    });
});

test('a valid unexpired invitation code unlocks registration in the session', function (): void {
    $invitation = TenantInvitation::factory()->create();

    $this->post('/register/verify-invitation', ['invitation_code' => '12345678'])
        ->assertRedirect(route('register'))
        ->assertSessionHas('tenant_invitation_id', $invitation->id);
});

test('prefills registration contact fields from the verified invitation inquiry', function (): void {
    Schema::create('rooms', function (Blueprint $table): void {
        $table->increments('room_id');
        $table->string('building_number');
        $table->string('room_number');
        $table->unsignedInteger('maximum_tenants');
    });
    Schema::create('tenants', function (Blueprint $table): void {
        $table->increments('tenant_id');
        $table->unsignedInteger('room_id');
        $table->string('status');
    });
    $inquiry = Inquiry::factory()->create([
        'name' => 'Jordan Tenant',
        'email' => 'jordan@example.test',
        'phone' => '09171234567',
    ]);
    $invitation = TenantInvitation::factory()->create([
        'inquiry_id' => $inquiry->id,
        'email' => $inquiry->email,
    ]);

    $this->withSession(['tenant_invitation_id' => $invitation->id])
        ->get(route('register'))
        ->assertOk()
        ->assertSee('id="name"', false)
        ->assertSee('value="Jordan Tenant"', false)
        ->assertSee('id="username"', false)
        ->assertSee('value="jordan@example.test"', false)
        ->assertSee('id="email"', false)
        ->assertSee('id="phone"', false)
        ->assertSee('value="09171234567"', false);
});

test('an expired invitation cannot unlock or submit tenant registration', function (): void {
    $invitation = TenantInvitation::factory()->create(['expires_at' => now()->subMinute()]);

    $this->post('/register/verify-invitation', ['invitation_code' => '12345678'])
        ->assertSessionHasErrors('invitation_code');

    $this->withSession(['tenant_invitation_id' => $invitation->id])
        ->post('/register', [])
        ->assertRedirect(route('register'));
});

test('the invitation link uses the canonical app url domain no matter which host the admin browses with', function (): void {
    Mail::fake();
    config(['app.url' => 'https://rentease.example']);

    $inquiry = Inquiry::factory()->create();

    $this->actingAs(invitationOwner())
        ->post("https://admin-browsing-host.example/admin/inquiries/{$inquiry->id}/tenant-invitation")
        ->assertSessionHas('success');

    Mail::assertSent(TenantInvitationMail::class, function (TenantInvitationMail $mail): bool {
        return $mail->registrationUrl === 'https://rentease.example/register?invitation=1';
    });
});

test('the invitation link falls back to the browsing host when app url is localhost', function (): void {
    Mail::fake();
    config(['app.url' => 'http://localhost']);

    $inquiry = Inquiry::factory()->create();

    $this->actingAs(invitationOwner())
        ->post("https://fresh-tunnel.trycloudflare.com/admin/inquiries/{$inquiry->id}/tenant-invitation")
        ->assertSessionHas('success');

    Mail::assertSent(TenantInvitationMail::class, function (TenantInvitationMail $mail): bool {
        return $mail->registrationUrl === 'https://fresh-tunnel.trycloudflare.com/register?invitation=1';
    });
});

test('the rendered invitation email contains the registration link and the code', function (): void {
    config(['app.url' => 'https://rentease.example']);

    $inquiry = Inquiry::factory()->create();

    $html = (new TenantInvitationMail($inquiry, '12345678'))->render();

    expect($html)->toContain('https://rentease.example/register?invitation=1')
        ->toContain('12345678');
});

test('a failed invitation send surfaces the error and keeps no invitation row', function (): void {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Connection could not be established with host'));

    $inquiry = Inquiry::factory()->create();

    $this->actingAs(invitationOwner())
        ->post("/admin/inquiries/{$inquiry->id}/tenant-invitation")
        ->assertSessionHas('error');

    expect(TenantInvitation::query()->count())->toBe(0)
        ->and($inquiry->fresh()->status)->toBe('new');
});
