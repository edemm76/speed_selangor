<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\Vendor;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public / guest
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => redirect()->route('login'));

// Only for people who are NOT logged in (logged-in users are sent to their dashboard)
Route::middleware('guest:admin,vendor')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login') // max 5 attempts per minute (AppServiceProvider)
        ->name('login.attempt');

    // SSMS-UC-100 A1: applicant registration
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:register') // max 10 attempts per minute (AppServiceProvider)
        ->name('register.store');

    // SSMS-UC-100 A2: forgot / reset password (both roles)
    Route::get('/forgot-password', [PasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'store'])
        ->middleware('throttle:password')
        ->name('password.email');
    Route::get('/reset-password/{role}/{token}', [PasswordController::class, 'edit'])
        ->whereIn('role', ['vendor', 'admin'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])
        ->middleware('throttle:password')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:admin,vendor')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Vendor (Pemohon)
|--------------------------------------------------------------------------
*/

Route::prefix('vendor')
    ->name('vendor.')
    ->middleware(['auth:vendor', 'vendor.active'])
    ->group(function () {
        Route::get('/dashboard', [Vendor\DashboardController::class, 'index'])->name('dashboard');

        // SSMS-UC-300: my applications (list, detail, new, draft, submit)
        Route::get('/applications', [Vendor\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/create', [Vendor\ApplicationController::class, 'create'])->name('applications.create');
        Route::post('/applications', [Vendor\ApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{application}', [Vendor\ApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/edit', [Vendor\ApplicationController::class, 'edit'])->name('applications.edit');
        Route::put('/applications/{application}', [Vendor\ApplicationController::class, 'update'])->name('applications.update');
        Route::delete('/applications/{application}', [Vendor\ApplicationController::class, 'destroy'])->name('applications.destroy');
        Route::get('/applications/{application}/documents/{document}', [Vendor\ApplicationController::class, 'document'])
            ->name('applications.document');

        // SSMS-UC-400 A1 (applicant side): correct and resubmit after "Tindakan Diperlukan"
        Route::get('/applications/{application}/surat-keputusan', [Vendor\ApplicationController::class, 'decisionLetter'])->name('applications.letter');
        Route::get('/applications/{application}/resubmit', [Vendor\ApplicationController::class, 'resubmitForm'])->name('applications.resubmit');
        Route::put('/applications/{application}/resubmit', [Vendor\ApplicationController::class, 'resubmit'])->name('applications.resubmit.store');

        // SSMS-UC-500: notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::get('/notifications/{userNotification}', [NotificationController::class, 'show'])->name('notifications.show');

        // SSMS-UC-200: own profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });

/*
|--------------------------------------------------------------------------
| Administrator (Pegawai PBT)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth:admin')
    ->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // SSMS-UC-300: all applications, detail, status update
        Route::get('/applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
        Route::patch('/applications/{application}/status', [Admin\ApplicationController::class, 'updateStatus'])->name('applications.status');
        Route::patch('/applications/{application}/zone', [Admin\ApplicationController::class, 'updateZone'])->name('applications.zone');
        Route::get('/applications/{application}/documents/{document}', [Admin\ApplicationController::class, 'document'])
            ->name('applications.document');

        // SSMS-UC-600: application report in PDF (every report is saved)
        Route::post('/applications/{application}/reports', [Admin\ReportController::class, 'store'])->name('reports.store');
        Route::get('/reports/{report}', [Admin\ReportController::class, 'show'])->name('reports.show');
        Route::get('/applications/{application}/kertas-permohonan', [Admin\DocumentController::class, 'kertas'])->name('applications.kertas');
        Route::get('/applications/{application}/surat-keputusan', [Admin\DocumentController::class, 'letter'])->name('applications.letter');

        // Committee meeting after verification (reschedule, result)
        Route::get('/applications/{application}/meeting', [Admin\MeetingController::class, 'create'])->name('meetings.create');
        Route::post('/applications/{application}/meeting', [Admin\MeetingController::class, 'store'])->name('meetings.store');
        Route::get('/applications/{application}/meeting/reschedule', [Admin\MeetingController::class, 'reschedule'])->name('meetings.reschedule');
        Route::put('/applications/{application}/meeting/reschedule', [Admin\MeetingController::class, 'updateSchedule'])->name('meetings.reschedule.update');

        // SSMS-UC-400: verification queue, verify, request more info / forward
        Route::get('/verifications', [Admin\VerificationController::class, 'index'])->name('verifications.index');
        Route::post('/verifications/{application}/start', [Admin\VerificationController::class, 'start'])->name('verifications.start');
        Route::get('/verifications/{application}', [Admin\VerificationController::class, 'show'])->name('verifications.show');
        Route::post('/verifications/{application}', [Admin\VerificationController::class, 'store'])->name('verifications.store');

        // SSMS-UC-200: applicant list, suspend / reactivate
        // Deadline compliance table for ISO (met / not met per file), with CSV export
        Route::get('/pematuhan-tempoh', [Admin\ComplianceController::class, 'index'])->name('compliance.index');

        Route::get('/vendors', [Admin\VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/{vendor}', [Admin\VendorController::class, 'show'])->name('vendors.show');
        Route::patch('/vendors/{vendor}/suspend', [Admin\VendorController::class, 'suspend'])->name('vendors.suspend');
        Route::patch('/vendors/{vendor}/activate', [Admin\VendorController::class, 'activate'])->name('vendors.activate');

        // SSMS-UC-500: notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::get('/notifications/{userNotification}', [NotificationController::class, 'show'])->name('notifications.show');

        // SSMS-UC-200: own profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });