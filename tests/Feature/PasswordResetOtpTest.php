<?php

use App\Mail\PasswordResetOtpMail;
use App\Models\Accounts;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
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
    Schema::create('admins', function (Blueprint $table): void {
        $table->increments('admin_id');
        $table->string('status');
    });

    foreach ([
        'tenant|tenant@example.test',
        'admin|owner@example.test',
        'admin|active-admin@example.test',
        'admin|inactive-admin@example.test',
        'admin|tenant@example.test',
    ] as $identity) {
        [$accountType, $email] = explode('|', $identity, 2);
        $limiterKey = 'password-reset-request|'.$accountType.'|'.hash('sha256', $email.'|127.0.0.1');
        RateLimiter::clear($limiterKey);
    }
});

test('tenant and admin login pages link to the matching recovery flow', function (): void {
    $this->withoutVite();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('password.reset.request', ['accountType' => 'tenant']))
        ->assertSee('data-password-reset-link', false);

    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee(route('password.reset.request', ['accountType' => 'admin']));
});

test('tenant recovery pre-fills the email and shows a modal for an unregistered address', function (): void {
    $this->withoutVite();

    $this->get(route('password.reset.request', ['accountType' => 'tenant', 'email' => 'tenant@example.test']))
        ->assertOk()
        ->assertSee('value="tenant@example.test"', false);

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => 'unknown@example.test',
    ])->assertRedirect(route('password.reset.request', [
        'accountType' => 'tenant',
        'email' => 'unknown@example.test',
    ]))
        ->assertSessionHas('email_not_registered', true);

    $this->get(route('password.reset.request', ['accountType' => 'tenant', 'email' => 'unknown@example.test']))
        ->assertOk()
        ->assertSee('data-swal-type="error"', false)
        ->assertSee('data-swal-title="Email not registered"', false)
        ->assertSee('That email address is not registered to a tenant account.', false)
        ->assertSee('value="unknown@example.test"', false);
});

test('invalid recovery input shows a warning and identifies the field for highlighting', function (): void {
    $this->withoutVite();
    $requestUrl = route('password.reset.request', ['accountType' => 'tenant']);

    $this->from($requestUrl)
        ->followingRedirects()
        ->post(route('password.reset.email', ['accountType' => 'tenant']), [
            'email' => 'not-an-email',
        ])
        ->assertOk()
        ->assertSee('data-swal-type="warning"', false)
        ->assertSee('data-invalid-name="email"', false);
});

test('tenant can resend an otp without returning to the email form and restarts the two-minute cooldown', function (): void {
    Mail::fake();
    $account = Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => $account->username,
    ])->assertRedirect(route('password.reset.otp', ['accountType' => 'tenant']));

    DB::table('password_reset_otps')
        ->where('user_id', $account->user_id)
        ->update(['created_at' => now()->subSeconds(119)]);

    $this->get(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertOk()
        ->assertSee('data-cooldown-seconds="1"', false)
        ->assertSee('data-otp-resend-countdown', false)
        ->assertSee('Resend code in', false)
        ->assertSee('disabled', false);

    $this->post(route('password.reset.otp.resend', ['accountType' => 'tenant']))
        ->assertRedirect(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertSessionHas('warning');
    Mail::assertSentTimes(PasswordResetOtpMail::class, 1);

    DB::table('password_reset_otps')
        ->where('user_id', $account->user_id)
        ->update(['created_at' => now()->subSeconds(120)]);

    $this->post(route('password.reset.otp.resend', ['accountType' => 'tenant']))
        ->assertRedirect(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertSessionHas('status');
    Mail::assertSentTimes(PasswordResetOtpMail::class, 2);

    $this->get(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertOk()
        ->assertSee('data-cooldown-seconds="120"', false)
        ->assertSee('disabled', false);
});

test('a tenant can verify an emailed otp and set a confirmed password', function (): void {
    Mail::fake();

    $account = Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => 'TENANT@example.test',
    ])->assertRedirect(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertSessionHas('status');

    $code = null;
    Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($account, &$code): bool {
        $code = $mail->code;

        return $mail->recipientName === $account->name
            && $mail->accountType === 'tenant'
            && strlen($mail->code) === 6
            && ctype_digit($mail->code);
    });

    expect($code)->not->toBeNull();
    $otpRecord = DB::table('password_reset_otps')->where('user_id', $account->user_id)->first();
    expect(Hash::check($code, $otpRecord->otp_hash))->toBeTrue()
        ->and($otpRecord->otp_hash)->not->toBe($code);

    $emailHtml = (new PasswordResetOtpMail(
        $code,
        $account->name,
        Carbon::parse($otpRecord->expires_at),
        'tenant',
    ))->render();
    expect($emailHtml)->toContain($code)
        ->toContain('Reset your password')
        ->toContain('can only be used once');

    $this->post(route('password.reset.otp.verify', ['accountType' => 'tenant']), [
        'otp' => $code,
    ])->assertRedirect(route('password.reset.new', ['accountType' => 'tenant']));

    $this->get(route('password.reset.new', ['accountType' => 'tenant']))
        ->assertOk()
        ->assertSee('Confirm new password');

    $this->post(route('password.reset.update', ['accountType' => 'tenant']), [
        'password' => 'new-password-123',
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');

    $this->post(route('password.reset.update', ['accountType' => 'tenant']), [
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('new-password-123', DB::table('accounts')->where('user_id', $account->user_id)->value('password')))
        ->toBeTrue();
    $this->assertDatabaseMissing('password_reset_otps', ['user_id' => $account->user_id]);
});

test('an owner can reset a password through the admin recovery flow', function (): void {
    Mail::fake();

    $owner = Accounts::query()->create([
        'name' => 'System Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'owner',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'admin']), [
        'email' => $owner->username,
    ])->assertRedirect(route('password.reset.otp', ['accountType' => 'admin']));

    $code = null;
    Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$code): bool {
        $code = $mail->code;

        return $mail->accountType === 'admin';
    });

    $this->post(route('password.reset.otp.verify', ['accountType' => 'admin']), [
        'otp' => $code,
    ])->assertRedirect(route('password.reset.new', ['accountType' => 'admin']));

    $this->post(route('password.reset.update', ['accountType' => 'admin']), [
        'password' => 'updated-owner-password',
        'password_confirmation' => 'updated-owner-password',
    ])->assertRedirect(route('admin.login'));

    expect(Hash::check('updated-owner-password', DB::table('accounts')->where('user_id', $owner->user_id)->value('password')))
        ->toBeTrue();
});

test('only active administrator accounts receive an admin reset code', function (): void {
    Mail::fake();

    foreach ([
        ['name' => 'Active Admin', 'email' => 'active-admin@example.test', 'status' => 'Active'],
        ['name' => 'Inactive Admin', 'email' => 'inactive-admin@example.test', 'status' => 'Inactive'],
    ] as $index => $admin) {
        $adminId = $index + 1;
        DB::table('admins')->insert([
            'admin_id' => $adminId,
            'status' => $admin['status'],
        ]);
        DB::table('accounts')->insert([
            'name' => $admin['name'],
            'username' => $admin['email'],
            'password' => Hash::make('old-password'),
            'role' => 'admin',
            'admin_id' => $adminId,
        ]);

        $this->post(route('password.reset.email', ['accountType' => 'admin']), [
            'email' => $admin['email'],
        ])->assertRedirect(route('password.reset.otp', ['accountType' => 'admin']));
    }

    Mail::assertSentTimes(PasswordResetOtpMail::class, 1);
    Mail::assertSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail): bool => $mail->recipientName === 'Active Admin');
});

test('recovery requests do not disclose accounts from the other account type', function (): void {
    Mail::fake();

    Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'admin']), [
        'email' => 'tenant@example.test',
    ])->assertRedirect(route('password.reset.otp', ['accountType' => 'admin']))
        ->assertSessionHas('status', 'If an account matches that email address, we will try to send a 6-digit code. Check your inbox and spam folder. If it does not arrive, try again later.');

    Mail::assertNothingSent();

    $this->post(route('password.reset.otp.verify', ['accountType' => 'admin']), [
        'otp' => '123456',
    ])->assertSessionHasErrors('otp');
});

test('keeps the recovery response generic when the mail provider rejects delivery', function (): void {
    Log::spy();
    $account = Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    Mail::shouldReceive('to')
        ->once()
        ->with($account->username)
        ->andThrow(new RuntimeException('SMTP unavailable'));

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => $account->username,
    ])->assertRedirect(route('password.reset.otp', ['accountType' => 'tenant']))
        ->assertSessionHas('status', 'If an account matches that email address, we will try to send a 6-digit code. Check your inbox and spam folder. If it does not arrive, try again later.');

    $this->assertDatabaseMissing('password_reset_otps', ['user_id' => $account->user_id]);
    Log::shouldHaveReceived('error')->once();
});

test('a reset code stops working after five invalid attempts', function (): void {
    Mail::fake();

    $account = Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => $account->username,
    ]);

    $code = null;
    Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });
    $invalidCode = $code === '000000' ? '000001' : '000000';

    foreach (range(1, 5) as $attempt) {
        $this->post(route('password.reset.otp.verify', ['accountType' => 'tenant']), [
            'otp' => $invalidCode,
        ])->assertSessionHasErrors('otp');
    }

    $this->post(route('password.reset.otp.verify', ['accountType' => 'tenant']), [
        'otp' => $code,
    ])->assertSessionHasErrors('otp');
});

test('an expired reset code cannot verify', function (): void {
    Mail::fake();

    $account = Accounts::query()->create([
        'name' => 'Tenant Example',
        'username' => 'tenant@example.test',
        'password' => Hash::make('old-password'),
        'role' => 'tenant',
    ]);

    $this->post(route('password.reset.email', ['accountType' => 'tenant']), [
        'email' => $account->username,
    ]);

    $code = null;
    Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });

    DB::table('password_reset_otps')
        ->where('user_id', $account->user_id)
        ->update(['expires_at' => now()->subSecond()]);

    $this->post(route('password.reset.otp.verify', ['accountType' => 'tenant']), [
        'otp' => $code,
    ])->assertSessionHasErrors('otp');
});
