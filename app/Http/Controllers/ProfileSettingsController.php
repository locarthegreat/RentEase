<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $account = $request->user();

        if ($account->role === 'tenant') {
            return $this->updateTenant($request);
        }

        abort_unless(in_array($account->role, ['admin', 'owner'], true), 403);

        return $this->updateAdmin($request);
    }

    private function updateTenant(Request $request): RedirectResponse
    {
        $account = $request->user();
        $tenant = DB::table('tenants')->where('tenant_email', $account->username)->first();
        abort_unless($tenant, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:50', 'unique:tenants,tenant_email,'.$tenant->tenant_id.',tenant_id', 'unique:accounts,username,'.$account->user_id.',user_id'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:70'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;

        try {
            DB::transaction(function () use ($account, $tenant, $validated, $image, $imageMime): void {
                $tenantUpdates = [
                    'tenant_name' => $validated['name'],
                    'tenant_email' => $validated['email'],
                    'tenant_number' => $validated['phone'],
                    'tenant_address' => $validated['address'],
                ];

                if ($image !== null) {
                    $tenantUpdates['image'] = $image;
                    $tenantUpdates['image_mime'] = $imageMime;
                }

                DB::table('tenants')->where('tenant_id', $tenant->tenant_id)->update($tenantUpdates);
                DB::table('accounts')->where('user_id', $account->user_id)->update([
                    'name' => $validated['name'],
                    'username' => $validated['email'],
                    ...(isset($validated['password']) && $validated['password'] !== '' ? ['password' => Hash::make($validated['password'])] : []),
                ]);
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        return redirect()->route('tenant.dashboard')->with('success', 'Your profile settings were updated.');
    }

    private function updateAdmin(Request $request): RedirectResponse
    {
        $account = $request->user();
        $admin = $account->admin_id ? DB::table('admins')->where('admin_id', $account->admin_id)->first() : null;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:50', 'unique:accounts,username,'.$account->user_id.',user_id'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'image' => $account->role === 'admin'
                ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['prohibited'],
        ]);

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;

        try {
            DB::transaction(function () use ($account, $admin, $validated, $image, $imageMime): void {
                if ($admin) {
                    $adminUpdates = [
                        'admin_name' => $validated['name'],
                        'username' => $validated['email'],
                        'admin_email' => $validated['email'],
                        'phone_number' => $validated['phone'] ?? $admin->phone_number,
                    ];

                    if ($image !== null) {
                        $adminUpdates['image'] = $image;
                        $adminUpdates['image_mime'] = $imageMime;
                    }

                    DB::table('admins')->where('admin_id', $admin->admin_id)->update($adminUpdates);
                }

                $accountUpdates = [
                    'name' => $validated['name'],
                    'username' => $validated['email'],
                    ...(isset($validated['password']) && $validated['password'] !== '' ? ['password' => Hash::make($validated['password'])] : []),
                ];

                if ($image !== null) {
                    $accountUpdates['profile_image'] = $image;
                }

                DB::table('accounts')->where('user_id', $account->user_id)->update($accountUpdates);
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        return redirect()->route('admin.dashboard')->with('success', 'Your profile settings were updated.');
    }
}
