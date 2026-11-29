<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const OTP_MAX_ATTEMPTS = 5;

    private const REQUEST_COOLDOWN_SECONDS = 120;

    private const REQUEST_LIMIT = 3;

    private const REQUEST_DECAY_SECONDS = 900;

    private const GENERIC_REQUEST_STATUS = 'If an account matches that email address, we will try to send a 6-digit code. Check your inbox and spam folder. If it does not arrive, try again later.';

    public function requestForm(Request $request, string $accountType): View
    {
        $this->clearResetSession($request);

        return view('auth.passwords.request', compact('accountType'));
    }

    public function sendOtp(Request $request, string $accountType): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:50'],
        ]);
        $email = Str::lower(trim($validated['email']));
        $limiterKey = 'password-reset-request|'.$accountType.'|'.hash('sha256', $email.'|'.$request->ip());
        $isRateLimited = RateLimiter::tooManyAttempts($limiterKey, self::REQUEST_LIMIT);

        if (! $isRateLimited) {
            RateLimiter::hit($limiterKey, self::REQUEST_DECAY_SECONDS);
        }

        $account = $this->findAccount($accountType, $email);
        $request->session()->put([
            'password_reset_type' => $accountType,
            'password_reset_identifier' => $email,
            'password_reset_user_id' => $account?->user_id,
        ]);
        $request->session()->forget(['password_reset_verified_user_id', 'password_reset_verified_until']);

        if ($account === null && $accountType === 'tenant') {
            return redirect()->route('password.reset.request', [
                'accountType' => $accountType,
                'email' => $email,
            ])->with('email_not_registered', true);
        }

        if ($account === null || $isRateLimited) {
            return redirect()->route('password.reset.otp', ['accountType' => $accountType])
                ->with('status', self::GENERIC_REQUEST_STATUS);
        }

        if ($this->resendCooldownSeconds((int) $account->user_id, $accountType) > 0) {
            return redirect()->route('password.reset.otp', ['accountType' => $accountType])
                ->with('warning', 'Please wait for the current 2-minute cooldown before requesting another code.');
        }

        $this->sendOtpToAccount($account, $accountType);

        return redirect()->route('password.reset.otp', ['accountType' => $accountType])
            ->with('status', self::GENERIC_REQUEST_STATUS);
    }

    public function resendOtp(Request $request, string $accountType): RedirectResponse
    {
        $email = $request->session()->get('password_reset_identifier');

        if (
            $request->session()->get('password_reset_type') !== $accountType
            || ! is_string($email)
        ) {
            return redirect()->route('password.reset.request', ['accountType' => $accountType]);
        }

        if ($request->session()->get('password_reset_user_id') === null) {
            return redirect()->route('password.reset.otp', ['accountType' => $accountType])
                ->with('status', self::GENERIC_REQUEST_STATUS);
        }

        $account = $this->findAccount($accountType, $email);
        if ($account === null || (int) $account->user_id !== (int) $request->session()->get('password_reset_user_id')) {
            return redirect()->route('password.reset.request', [
                'accountType' => $accountType,
                'email' => $email,
            ])->with('email_not_registered', true);
        }

        $limiterKey = 'password-reset-request|'.$accountType.'|'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($limiterKey, self::REQUEST_LIMIT)) {
            return redirect()->route('password.reset.otp', ['accountType' => $accountType])
                ->with('warning', 'Too many code requests. Please try again later.');
        }

        RateLimiter::hit($limiterKey, self::REQUEST_DECAY_SECONDS);

        if ($this->resendCooldownSeconds((int) $account->user_id, $accountType) > 0) {
            return redirect()->route('password.reset.otp', ['accountType' => $accountType])
                ->with('warning', 'Please wait for the current 2-minute cooldown before requesting another code.');
        }

        $request->session()->forget(['password_reset_verified_user_id', 'password_reset_verified_until']);
        $this->sendOtpToAccount($account, $accountType);

        return redirect()->route('password.reset.otp', ['accountType' => $accountType])
            ->with('status', self::GENERIC_REQUEST_STATUS);
    }

    public function verifyForm(Request $request, string $accountType): View|RedirectResponse
    {
        if ($request->session()->get('password_reset_type') !== $accountType) {
            return redirect()->route('password.reset.request', ['accountType' => $accountType]);
        }

        $userId = $request->session()->get('password_reset_user_id');
        $resendCooldownSeconds = $userId === null
            ? 0
            : $this->resendCooldownSeconds((int) $userId, $accountType);

        return view('auth.passwords.verify', compact('accountType', 'resendCooldownSeconds'));
    }

    public function verifyOtp(Request $request, string $accountType): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $validated = $validator->validated();
        $userId = $request->session()->get('password_reset_user_id');

        $verified = $userId !== null && $request->session()->get('password_reset_type') === $accountType
            ? DB::transaction(function () use ($accountType, $userId, $validated): bool {
                $otpRecord = DB::table('password_reset_otps')
                    ->where('user_id', $userId)
                    ->where('role', $accountType)
                    ->lockForUpdate()
                    ->first();

                if (
                    $otpRecord === null
                    || Carbon::parse($otpRecord->expires_at)->isPast()
                    || $otpRecord->attempts >= self::OTP_MAX_ATTEMPTS
                ) {
                    return false;
                }

                if (! Hash::check($validated['otp'], $otpRecord->otp_hash)) {
                    DB::table('password_reset_otps')
                        ->where('user_id', $userId)
                        ->where('role', $accountType)
                        ->increment('attempts');

                    return false;
                }

                DB::table('password_reset_otps')
                    ->where('user_id', $userId)
                    ->where('role', $accountType)
                    ->delete();

                return true;
            })
            : false;

        if (! $verified) {
            return back()->withErrors([
                'otp' => 'That code is invalid or expired. Request a new code and try again.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'password_reset_verified_user_id' => (int) $userId,
            'password_reset_verified_until' => now()->addMinutes(self::OTP_EXPIRY_MINUTES)->timestamp,
        ]);

        return redirect()->route('password.reset.new', ['accountType' => $accountType]);
    }

    public function resetForm(Request $request, string $accountType): View|RedirectResponse
    {
        if (! $this->canSetNewPassword($request, $accountType)) {
            return redirect()->route('password.reset.request', ['accountType' => $accountType])
                ->with('error', 'Verify a valid reset code before creating a new password.');
        }

        return view('auth.passwords.reset', compact('accountType'));
    }

    public function updatePassword(Request $request, string $accountType): RedirectResponse
    {
        if (! $this->canSetNewPassword($request, $accountType)) {
            $this->clearResetSession($request);

            return redirect()->route('password.reset.request', ['accountType' => $accountType])
                ->with('error', 'Your password reset session expired. Request a new code to continue.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $userId = (int) $request->session()->get('password_reset_verified_user_id');
        $accounts = DB::table('accounts')->where('user_id', $userId);

        if ($accountType === 'tenant') {
            $accounts->where('role', 'tenant');
        } else {
            $accounts->whereIn('role', ['admin', 'owner']);
        }

        $updated = $accounts->update([
            'password' => Hash::make($validated['password']),
        ]);

        if ($updated !== 1) {
            $this->clearResetSession($request);

            return redirect()->route('password.reset.request', ['accountType' => $accountType])
                ->with('error', 'The account could not be updated. Request a new code and try again.');
        }

        $this->clearResetSession($request);
        $request->session()->regenerateToken();

        $loginRoute = $accountType === 'admin' ? 'admin.login' : 'login';

        return redirect()->route($loginRoute)
            ->with('success', 'Your password has been updated. Sign in with your new password.');
    }

    private function findAccount(string $accountType, string $email): ?object
    {
        $accounts = DB::table('accounts')
            ->whereRaw('LOWER(username) = ?', [$email]);

        if ($accountType === 'tenant') {
            $accounts->where('role', 'tenant');
        } else {
            $accounts->whereIn('role', ['admin', 'owner']);
        }

        $account = $accounts->first();

        if (
            $account !== null
            && $accountType === 'admin'
            && $account->role === 'admin'
            && DB::table('admins')->where('admin_id', $account->admin_id)->value('status') !== 'Active'
        ) {
            return null;
        }

        return $account;
    }

    private function resendCooldownSeconds(int $userId, string $accountType): int
    {
        $createdAt = DB::table('password_reset_otps')
            ->where('user_id', $userId)
            ->where('role', $accountType)
            ->value('created_at');

        if ($createdAt === null) {
            return 0;
        }

        $resendAvailableAt = Carbon::parse($createdAt)->addSeconds(self::REQUEST_COOLDOWN_SECONDS)->getTimestamp();

        return max(0, $resendAvailableAt - now()->getTimestamp());
    }

    private function sendOtpToAccount(object $account, string $accountType): void
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::OTP_EXPIRY_MINUTES);

        DB::table('password_reset_otps')->updateOrInsert(
            ['user_id' => $account->user_id],
            [
                'role' => $accountType,
                'otp_hash' => Hash::make($code),
                'attempts' => 0,
                'created_at' => now(),
                'expires_at' => $expiresAt,
            ],
        );

        try {
            Mail::to($account->username)->send(
                new PasswordResetOtpMail($code, $account->name, $expiresAt, $accountType),
            );
        } catch (RuntimeException|TransportExceptionInterface $exception) {
            DB::table('password_reset_otps')
                ->where('user_id', $account->user_id)
                ->where('role', $accountType)
                ->delete();

            Log::error('Password reset OTP email could not be sent.', [
                'user_id' => $account->user_id,
                'account_type' => $accountType,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function canSetNewPassword(Request $request, string $accountType): bool
    {
        $verifiedUntil = $request->session()->get('password_reset_verified_until');

        return $request->session()->get('password_reset_type') === $accountType
            && $request->session()->get('password_reset_verified_user_id') !== null
            && is_numeric($verifiedUntil)
            && (int) $verifiedUntil > now()->timestamp;
    }

    private function clearResetSession(Request $request): void
    {
        $request->session()->forget([
            'password_reset_type',
            'password_reset_identifier',
            'password_reset_user_id',
            'password_reset_verified_user_id',
            'password_reset_verified_until',
        ]);
    }
}
