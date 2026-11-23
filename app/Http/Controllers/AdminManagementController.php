<?php

namespace App\Http\Controllers;

use App\Mail\AdminCredentialsMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AdminManagementController extends Controller
{
    private const DEFAULT_ADMIN_PASSWORD = 'password123';

    public function index(Request $request): View
    {
        $this->ensureOwner($request);

        $admins = DB::table('admins')
            ->leftJoin('accounts', 'accounts.admin_id', '=', 'admins.admin_id')
            ->select('admins.*', 'accounts.user_id')
            ->orderBy('admins.admin_name')
            ->get();

        return view('admin.accounts', [
            'account' => $request->user(),
            'admins' => $admins,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureOwner($request);

        $validated = $request->validate([
            'admin_name' => ['required', 'string', 'max:50'],
            'admin_email' => ['required', 'email', 'max:50', 'unique:admins,admin_email', 'unique:accounts,username'],
            'phone_number' => ['required', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $image = $request->hasFile('image')
            ? $request->file('image')->getContent()
            : null;
        $imageMime = $request->hasFile('image')
            ? $request->file('image')->getMimeType()
            : null;

        $temporaryPassword = self::DEFAULT_ADMIN_PASSWORD;

        try {
            $adminId = DB::transaction(function () use ($validated, $image, $imageMime, $temporaryPassword): int {
                $adminId = DB::table('admins')->insertGetId([
                    'admin_name' => $validated['admin_name'],
                    'username' => $validated['admin_email'],
                    'admin_email' => $validated['admin_email'],
                    'phone_number' => $validated['phone_number'],
                    'last_login' => now(),
                    'status' => 'Active',
                    'image' => $image,
                    'image_mime' => $imageMime,
                ]);

                DB::table('accounts')->insert([
                    'name' => $validated['admin_name'],
                    'username' => $validated['admin_email'],
                    'password' => Hash::make($temporaryPassword),
                    'role' => 'admin',
                    'admin_id' => $adminId,
                    'must_change_password' => true,
                ]);

                return $adminId;
            });
        } catch (\Throwable $exception) {
            throw $exception;
        }

        try {
            Mail::to($validated['admin_email'])->send(new AdminCredentialsMail(
                $validated['admin_name'],
                $validated['admin_email'],
                $temporaryPassword,
            ));
        } catch (RuntimeException|TransportExceptionInterface $exception) {
            Log::error('Admin credentials email delivery failed.', [
                'admin_id' => $adminId,
                'exception' => $exception->getMessage(),
            ]);

            return $this->successRedirect($request)->with(
                'error',
                'The administrator was created, but the credentials email could not be sent. Check mail delivery and help the administrator reset their password before they sign in.',
            );
        }

        return $this->successRedirect($request)->with('success', 'Administrator account created and credentials email sent.');
    }

    public function update(Request $request, int $adminId): RedirectResponse
    {
        $this->ensureOwner($request);

        $validated = $request->validate([
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        DB::table('admins')->where('admin_id', $adminId)->update([
            'status' => $validated['status'],
        ]);

        return $this->successRedirect($request)->with('success', 'Administrator status updated.');
    }

    public function destroy(Request $request, int $adminId): RedirectResponse
    {
        $this->ensureOwner($request);

        DB::table('admins')->where('admin_id', $adminId)->delete();

        return $this->successRedirect($request)->with('success', 'Administrator account removed.');
    }

    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()?->role === 'owner', 403);
    }

    private function successRedirect(Request $request): RedirectResponse
    {
        if ($request->input('form_context') === 'admin-accounts') {
            return redirect()->route('admin.dashboard')->withFragment('admin-accounts');
        }

        return back();
    }
}
