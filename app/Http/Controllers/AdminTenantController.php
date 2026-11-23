<?php

namespace App\Http\Controllers;

use App\Mail\TenantCredentialsMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AdminTenantController extends Controller
{
    private const DEFAULT_TENANT_PASSWORD = 'password123';

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $this->validateTenant($request, true);
        $this->ensureRoomIsAvailable($validated);

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;

        $temporaryPassword = self::DEFAULT_TENANT_PASSWORD;

        try {
            $tenantId = DB::transaction(function () use ($validated, $request, $image, $imageMime, $temporaryPassword): int {
                $this->setCurrentUserId((int) $request->user()->getKey());

                try {
                    $tenantId = (int) DB::table('tenants')->insertGetId([
                        'tenant_name' => $validated['tenant_name'],
                        'tenant_age' => $validated['tenant_age'],
                        'tenant_address' => $validated['tenant_address'],
                        'tenant_email' => $validated['tenant_email'],
                        'tenant_number' => $validated['tenant_number'],
                        'tenant_gender' => $validated['tenant_gender'],
                        'room_id' => $validated['room_id'],
                        'move_in_date' => $validated['move_in_date'],
                        'status' => 'Active',
                        'image' => $image,
                        'image_mime' => $imageMime,
                    ]);

                    DB::table('accounts')->insert([
                        'name' => $validated['tenant_name'],
                        'username' => $validated['tenant_email'],
                        'password' => Hash::make($temporaryPassword),
                        'role' => 'tenant',
                        'must_change_password' => true,
                    ]);

                    return $tenantId;
                } finally {
                    $this->setCurrentUserId(null);
                }
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        try {
            Mail::to($validated['tenant_email'])->send(new TenantCredentialsMail(
                $validated['tenant_name'],
                $validated['tenant_email'],
                $temporaryPassword,
            ));
        } catch (RuntimeException|TransportExceptionInterface $exception) {
            Log::error('Tenant credentials email delivery failed.', [
                'tenant_id' => $tenantId,
                'exception' => $exception->getMessage(),
            ]);

            return $this->dashboardRedirect($request)->with(
                'error',
                'The tenant was created, but the credentials email could not be sent. Check mail delivery and help the tenant reset their password before they sign in.',
            );
        }

        return $this->dashboardRedirect($request)->with('success', 'Tenant added and credentials email sent.');
    }

    public function sendCredentialsReminder(Request $request, int $tenantId): RedirectResponse
    {
        $this->ensureAdmin($request);

        $tenant = DB::table('tenants')
            ->join('accounts', 'accounts.username', '=', 'tenants.tenant_email')
            ->where('tenants.tenant_id', $tenantId)
            ->where('accounts.role', 'tenant')
            ->select(
                'tenants.tenant_name',
                'tenants.tenant_email',
                'tenants.status',
                'accounts.must_change_password',
            )
            ->first();

        abort_unless($tenant, 404);

        if ($tenant->status !== 'Active') {
            return $this->dashboardRedirect($request)->with('error', 'Credentials can only be sent to active tenants.');
        }

        if (! $tenant->must_change_password) {
            return $this->dashboardRedirect($request)->with(
                'error',
                'This tenant has already changed the temporary password. Ask them to use Forgot password if needed.',
            );
        }

        $passwordUpdated = DB::table('accounts')
            ->where('username', $tenant->tenant_email)
            ->where('role', 'tenant')
            ->where('must_change_password', true)
            ->update([
                'password' => Hash::make(self::DEFAULT_TENANT_PASSWORD),
            ]);

        if ($passwordUpdated !== 1) {
            return $this->dashboardRedirect($request)->with(
                'error',
                'This tenant has already changed the temporary password. Ask them to use Forgot password if needed.',
            );
        }

        try {
            Mail::to($tenant->tenant_email)->send(new TenantCredentialsMail(
                $tenant->tenant_name,
                $tenant->tenant_email,
                self::DEFAULT_TENANT_PASSWORD,
            ));
        } catch (RuntimeException|TransportExceptionInterface $exception) {
            Log::error('Tenant credentials reminder email delivery failed.', [
                'tenant_id' => $tenantId,
                'exception' => $exception->getMessage(),
            ]);

            return $this->dashboardRedirect($request)->with(
                'error',
                'The credentials were updated, but the reminder email could not be sent. Check mail delivery and try again.',
            );
        }

        return $this->dashboardRedirect($request)->with('success', 'Tenant credentials reminder email sent.');
    }

    public function update(Request $request, int $tenantId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $tenant = DB::table('tenants')->where('tenant_id', $tenantId)->first();
        abort_unless($tenant, 404);

        $validated = $this->validateTenant($request, false, $tenantId, $tenant->tenant_email);
        $this->ensureRoomIsAvailable($validated, $tenant->room_id);

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;

        try {
            DB::transaction(function () use ($validated, $tenantId, $tenant, $request, $image, $imageMime): void {
                $this->setCurrentUserId((int) $request->user()->getKey());

                try {
                    DB::table('tenants')->where('tenant_id', $tenantId)->update([
                        'tenant_name' => $validated['tenant_name'],
                        'tenant_age' => $validated['tenant_age'],
                        'tenant_address' => $validated['tenant_address'],
                        'tenant_email' => $validated['tenant_email'],
                        'tenant_number' => $validated['tenant_number'],
                        'tenant_gender' => $validated['tenant_gender'],
                        'room_id' => $validated['room_id'],
                        'move_in_date' => $validated['move_in_date'],
                        'status' => $validated['status'],
                        'image' => $image ?? $tenant->image,
                        'image_mime' => $image !== null ? $imageMime : $tenant->image_mime,
                    ]);

                    DB::table('accounts')->where('username', $tenant->tenant_email)->update([
                        'name' => $validated['tenant_name'],
                        'username' => $validated['tenant_email'],
                    ]);
                } finally {
                    $this->setCurrentUserId(null);
                }
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        return $this->dashboardRedirect($request)->with('success', 'Tenant details updated.');
    }

    private function validateTenant(Request $request, bool $creating, ?int $tenantId = null, ?string $originalEmail = null): array
    {
        $emailRules = ['required', 'email', 'max:50'];
        $tenantEmailRule = 'unique:tenants,tenant_email';
        $accountEmailRule = 'unique:accounts,username';

        if (! $creating) {
            $tenantEmailRule .= ','.$tenantId.',tenant_id';
            $accountEmailRule .= ','.$originalEmail.',username';
        }

        $rules = [
            'tenant_name' => ['required', 'string', 'max:50'],
            'tenant_email' => [...$emailRules, $tenantEmailRule, $accountEmailRule],
            'tenant_age' => ['required', 'integer', 'min:18', 'max:100'],
            'tenant_address' => ['required', 'string', 'max:70'],
            'tenant_number' => ['required', 'string', 'max:50'],
            'tenant_gender' => ['required', 'in:Male,Female'],
            'room_id' => ['required', 'integer', 'exists:rooms,room_id'],
            'move_in_date' => ['required', 'date'],
            'status' => ['required', 'in:Active,Inactive'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        return $request->validate($rules);
    }

    private function setCurrentUserId(?int $userId): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('SET @current_user_id = ?', [$userId]);
        }
    }

    private function ensureRoomIsAvailable(array $validated, ?int $currentRoomId = null): void
    {
        $room = DB::table('rooms')->where('room_id', $validated['room_id'])->first();
        $activeTenantCount = $room
            ? DB::table('tenants')
                ->where('room_id', $room->room_id)
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->count()
            : 0;
        $roomHasSpace = $room
            && (
                (int) $room->room_id === $currentRoomId
                || $activeTenantCount < (int) $room->maximum_tenants
            );
        $genderAllowed = $room
            ? $this->roomAllowsGender($room->gender_allowed, $validated['tenant_gender'])
            : false;

        if (! $roomHasSpace || ! $genderAllowed) {
            redirect()->back()->withInput()->withErrors([
                'room_id' => 'That room is unavailable for the selected gender. Please choose another room.',
            ])->throwResponse();
        }
    }

    private function roomAllowsGender(?string $roomGender, string $tenantGender): bool
    {
        $normalizedRoomGender = strtolower(trim((string) $roomGender));

        return in_array($normalizedRoomGender, ['', 'any', 'all', 'all residents'], true)
            || strcasecmp($normalizedRoomGender, $tenantGender) === 0;
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
    }

    private function dashboardRedirect(Request $request): RedirectResponse
    {
        $view = $request->input('form_context');
        $allowedViews = ['tenants', 'inactive-tenants'];

        return redirect()
            ->route('admin.dashboard')
            ->withFragment(in_array($view, $allowedViews, true) ? $view : 'tenants');
    }
}
