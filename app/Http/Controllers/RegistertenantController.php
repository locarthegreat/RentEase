<?php

namespace App\Http\Controllers;

use App\Models\Accounts;
use App\Models\TenantInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistertenantController extends Controller
{
    private function roomAllowsGender(?string $roomGender, string $tenantGender): bool
    {
        $normalizedRoomGender = strtolower(trim((string) $roomGender));

        return in_array($normalizedRoomGender, ['', 'any', 'all', 'all residents'], true)
            || strcasecmp($normalizedRoomGender, $tenantGender) === 0;
    }

    public function create(Request $request): View
    {
        $rooms = DB::table('rooms')
            ->whereRaw('(SELECT COUNT(*) FROM tenants WHERE tenants.room_id = rooms.room_id AND LOWER(tenants.status) = ?) < maximum_tenants', ['active'])
            ->orderBy('building_number')
            ->orderBy('room_number')
            ->get();

        $invitation = TenantInvitation::find($request->session()->get('tenant_invitation_id'));
        $invitationVerified = $invitation?->isUsable() ?? false;
        $inquiry = $invitationVerified ? $invitation->inquiry : null;
        $showInvitationModal = $request->boolean('invitation') || ! $invitationVerified;

        return view('auth.register', compact('rooms', 'invitationVerified', 'showInvitationModal', 'inquiry'));
    }

    public function store(Request $request): RedirectResponse
    {
        $invitation = TenantInvitation::findOrFail($request->session()->get('tenant_invitation_id'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'email', 'max:50', 'same:email', 'unique:accounts,username'],
            'email' => ['required', 'email', 'max:50', 'unique:tenants,tenant_email'],
            'age' => ['required', 'integer', 'min:18', 'max:100'],
            'address' => ['required', 'string', 'max:70'],
            'phone' => ['required', 'string', 'max:50'],
            'gender' => ['required', 'string', 'max:10'],
            'room_id' => ['required', 'integer', 'exists:rooms,room_id'],
            'move_in_date' => ['required', 'date'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'username.unique' => 'This email already has an account. Please log in instead.',
            'email.unique' => 'This email is already registered to a tenant account.',
        ]);

        if (strcasecmp($validated['email'], $invitation->email) !== 0) {
            return back()->withInput()->withErrors([
                'email' => 'Use the email address that received the invitation.',
            ]);
        }

        $room = DB::table('rooms')
            ->where('room_id', $validated['room_id'])
            ->first();

        $activeTenantCount = $room
            ? DB::table('tenants')
                ->where('room_id', $room->room_id)
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->count()
            : 0;
        if ($room === null || $activeTenantCount >= (int) $room->maximum_tenants || ! $this->roomAllowsGender($room->gender_allowed, $validated['gender'])) {
            return back()->withInput()->withErrors([
                'room_id' => 'That room is unavailable for the selected gender. Please choose another room.',
            ]);
        }

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;

        try {
            $account = DB::transaction(function () use ($validated, $image, $imageMime, $invitation): Accounts {
                $auditUserId = DB::table('accounts')
                    ->whereIn('role', ['admin', 'owner'])
                    ->orderBy('user_id')
                    ->value('user_id');

                $account = null;
                if ($auditUserId === null) {
                    $account = Accounts::create([
                        'name' => $validated['name'],
                        'username' => $validated['username'],
                        'password' => $validated['password'],
                        'role' => null,
                    ]);
                    $auditUserId = $account->getKey();
                }

                DB::statement('SET @current_user_id = ?', [$auditUserId]);

                try {
                    DB::table('tenants')->insertGetId([
                        'tenant_name' => $validated['name'],
                        'tenant_age' => $validated['age'],
                        'tenant_address' => $validated['address'],
                        'tenant_email' => $validated['email'],
                        'tenant_number' => $validated['phone'],
                        'room_id' => $validated['room_id'],
                        'tenant_gender' => $validated['gender'],
                        'move_in_date' => $validated['move_in_date'],
                        'status' => 'Active',
                        'image' => $image,
                        'image_mime' => $imageMime,
                    ]);
                } finally {
                    DB::statement('SET @current_user_id = NULL');
                }

                if ($account === null) {
                    $account = Accounts::create([
                        'name' => $validated['name'],
                        'username' => $validated['username'],
                        'password' => $validated['password'],
                        'role' => 'tenant',
                    ]);

                    $invitation->update(['accepted_at' => now()]);

                    return $account;
                }

                $account->update(['role' => 'tenant']);
                $invitation->update(['accepted_at' => now()]);

                return $account->fresh();
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        Auth::login($account);
        $request->session()->forget('tenant_invitation_id');
        $request->session()->regenerate();

        return redirect()->route('tenant.dashboard')->with('welcome', 'Your account is ready, '.$account->name.'!');
    }
}
