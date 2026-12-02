<?php

use App\Http\Controllers\AdminBillingController;
use App\Http\Controllers\AdminComplaintController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminMaintenanceController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AdminPasswordChangeController;
use App\Http\Controllers\AdminRoomController;
use App\Http\Controllers\AdminTenantController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayMongoWebhookController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\RegistertenantController;
use App\Http\Controllers\RevenueReportController;
use App\Http\Controllers\TenantComplaintController;
use App\Http\Controllers\TenantDashboardController;
use App\Http\Controllers\TenantInvitationController;
use App\Http\Controllers\TenantInvitationVerificationController;
use App\Http\Controllers\TenantPasswordChangeController;
use App\Http\Controllers\TenantPaymentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::view('/admin/login', 'admin.login')->name('admin.login');
Route::post('/admin/login', [LoginController::class, 'storeAdmin'])->name('admin.login.store');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::get('/password/forgot/{accountType}', [PasswordResetController::class, 'requestForm'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.request');
Route::post('/password/forgot/{accountType}', [PasswordResetController::class, 'sendOtp'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.email');
Route::get('/password/verify/{accountType}', [PasswordResetController::class, 'verifyForm'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.otp');
Route::post('/password/verify/{accountType}/resend', [PasswordResetController::class, 'resendOtp'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.otp.resend');
Route::post('/password/verify/{accountType}', [PasswordResetController::class, 'verifyOtp'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.otp.verify');
Route::get('/password/new/{accountType}', [PasswordResetController::class, 'resetForm'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.new');
Route::post('/password/new/{accountType}', [PasswordResetController::class, 'updatePassword'])
    ->whereIn('accountType', ['tenant', 'admin'])
    ->name('password.reset.update');
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1')->name('inquiries.store');
Route::get('/register', [RegistertenantController::class, 'create'])->name('register');
Route::post('/register/verify-invitation', [TenantInvitationVerificationController::class, 'store'])->middleware('throttle:5,1')->name('register.invitation.verify');
Route::post('/register', [RegistertenantController::class, 'store'])->middleware('tenant.invitation')->name('register.store');

Route::middleware('admin')->group(function () {
    Route::get('/admin/dashboard', AdminDashboardController::class)->name('admin.dashboard');
    Route::get('/admin/accounts', [AdminManagementController::class, 'index'])->name('admin.accounts');
    Route::post('/admin/accounts', [AdminManagementController::class, 'store'])->name('admin.accounts.store');
    Route::patch('/admin/accounts/{adminId}', [AdminManagementController::class, 'update'])->name('admin.accounts.update');
    Route::delete('/admin/accounts/{adminId}', [AdminManagementController::class, 'destroy'])->name('admin.accounts.destroy');
    Route::post('/admin/tenants', [AdminTenantController::class, 'store'])->name('admin.tenants.store');
    Route::post('/admin/tenants/{tenantId}/credentials-reminder', [AdminTenantController::class, 'sendCredentialsReminder'])
        ->whereNumber('tenantId')
        ->name('admin.tenants.credentials-reminder');
    Route::post('/admin/billings', [AdminBillingController::class, 'store'])->name('admin.billings.store');
    Route::patch('/admin/complaints/{complaintId}/resolved', [AdminComplaintController::class, 'markResolved'])->whereNumber('complaintId')->name('admin.complaints.resolved');
    Route::post('/admin/maintenance', [AdminMaintenanceController::class, 'store'])->name('admin.maintenance.store');
    Route::patch('/admin/maintenance/{maintenanceId}', [AdminMaintenanceController::class, 'update'])->whereNumber('maintenanceId')->name('admin.maintenance.update');
    Route::post('/admin/billings/cash-payment', [AdminBillingController::class, 'recordCashPayment'])->name('admin.billings.cash-payment');
    Route::post('/admin/advance-payments', [AdminBillingController::class, 'storeAdvancePayment'])->name('admin.advance-payments.store');
    Route::post('/admin/billings/overdue-reminders', [AdminBillingController::class, 'sendAllOverdueReminders'])->name('admin.billings.overdue-reminders');
    Route::post('/admin/billings/{billingId}/overdue-reminder', [AdminBillingController::class, 'sendOverdueReminder'])->name('admin.billings.overdue-reminder');
    Route::patch('/admin/billings/{billingId}', [AdminBillingController::class, 'update'])->name('admin.billings.update');
    Route::delete('/admin/billings/{billingId}', [AdminBillingController::class, 'destroy'])->name('admin.billings.destroy');
    Route::patch('/admin/tenants/{tenantId}', [AdminTenantController::class, 'update'])->name('admin.tenants.update');
    Route::post('/admin/rooms', [AdminRoomController::class, 'store'])->name('admin.rooms.store');
    Route::patch('/admin/rooms/{roomId}', [AdminRoomController::class, 'update'])->name('admin.rooms.update');
    Route::delete('/admin/rooms/{roomId}', [AdminRoomController::class, 'destroy'])->name('admin.rooms.destroy');
    Route::get('/admin/revenue-report/preview', [RevenueReportController::class, 'preview'])->name('admin.revenue-report.preview');
    Route::get('/admin/revenue-report/download', [RevenueReportController::class, 'download'])->name('admin.revenue-report.download');
    Route::patch('/admin/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('admin.inquiries.update');
    Route::delete('/admin/inquiries/{inquiry}', [InquiryController::class, 'destroy'])->name('admin.inquiries.destroy');
    Route::post('/admin/inquiries/{inquiry}/tenant-invitation', [TenantInvitationController::class, 'store'])->name('admin.inquiries.tenant-invitation.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/admin/password/change', [AdminPasswordChangeController::class, 'create'])
        ->name('admin.password.change');
    Route::patch('/admin/password/change', [AdminPasswordChangeController::class, 'update'])
        ->name('admin.password.change.update');
    Route::get('/tenant/password/change', [TenantPasswordChangeController::class, 'create'])
        ->middleware('tenant.active')
        ->name('tenant.password.change');
    Route::patch('/tenant/password/change', [TenantPasswordChangeController::class, 'update'])
        ->middleware('tenant.active')
        ->name('tenant.password.change.update');
    Route::patch('/profile/settings', [ProfileSettingsController::class, 'update'])->middleware('tenant.active')->name('profile.settings.update');
    Route::get('/tenant/dashboard', TenantDashboardController::class)->middleware('tenant.active')->name('tenant.dashboard');
    Route::post('/tenant/payments', [TenantPaymentController::class, 'store'])->middleware('tenant.active')->name('tenant.payments.store');
    Route::get('/tenant/payments/return', [TenantPaymentController::class, 'paymentReturn'])->middleware('tenant.active')->name('tenant.payments.return');
    Route::post('/tenant/payments/{paymentId}/check-status', [TenantPaymentController::class, 'checkStatus'])->whereNumber('paymentId')->middleware('tenant.active')->name('tenant.payments.check-status');
    Route::post('/tenant/complaints', [TenantComplaintController::class, 'store'])->middleware('tenant.active')->name('tenant.complaints.store');
    Route::put('/tenant/complaints/{complaint}', [TenantComplaintController::class, 'update'])->whereNumber('complaint')->middleware('tenant.active')->name('tenant.complaints.update');
    Route::delete('/tenant/complaints/{complaint}', [TenantComplaintController::class, 'destroy'])->whereNumber('complaint')->middleware('tenant.active')->name('tenant.complaints.destroy');
    Route::post('/logout', function () {
        $logoutRoute = in_array(request()->user()?->role, ['admin', 'owner'], true)
            ? 'admin.login'
            : 'login';

        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route($logoutRoute)->with('success', 'You have been logged out successfully.');
    })->name('logout');
});

Route::post('/webhooks/paymongo', PayMongoWebhookController::class)
    ->name('webhooks.paymongo');

Route::post('/webhook/paymongo', PayMongoWebhookController::class)
    ->name('webhook.paymongo');
