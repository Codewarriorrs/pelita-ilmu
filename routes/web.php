<?php

use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Pendaftaran
Route::get('/', [RegistrationController::class, 'index'])->name('home');
Route::get('/jadwal-hari-ini', \App\Http\Controllers\TodayScheduleController::class)->name('jadwal.hari-ini');
Route::get('/daftar', [RegistrationController::class, 'create'])->name('pendaftaran');
Route::post('/daftar', [RegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('daftar.store');

// Password Change Request & Unique Token Reset
Route::get('/ajukan-ubah-password', [\App\Http\Controllers\PasswordResetRequestController::class, 'showRequestForm'])
    ->name('password.request-change');
Route::post('/ajukan-ubah-password', [\App\Http\Controllers\PasswordResetRequestController::class, 'submitRequest'])
    ->middleware('throttle:10,1')
    ->name('password.request-change.submit');
Route::get('/ubah-password/{token}', [\App\Http\Controllers\PasswordResetRequestController::class, 'showResetForm'])
    ->name('password.reset-token');
Route::post('/ubah-password/{token}', [\App\Http\Controllers\PasswordResetRequestController::class, 'submitReset'])
    ->middleware('throttle:10,1')
    ->name('password.reset-token.submit');

// Redirect /admin, /adminlogin, dan /login ke panel /behindpelita
Route::redirect('/admin', '/behindpelita');
Route::redirect('/adminlogin', '/behindpelita')->name('adminlogin');
Route::redirect('/login', '/behindpelita')->name('login');

// Direct Excel Download for Rekap Presensi Matrix
Route::get('/behindpelita/rekap-presensi-matrix/export', \App\Http\Controllers\RekapPresensiExportController::class)
    ->middleware(['web', 'auth'])
    ->name('rekap-presensi.export');

// Notification Center Feed for Admin/Tentor
Route::get('/behindpelita/notifications/feed', \App\Http\Controllers\NotificationFeedController::class)
    ->middleware(['web', 'auth'])
    ->name('notifications.feed');

// Onboarding Tour Dismiss
Route::post('/behindpelita/onboarding/dismiss', function (\Illuminate\Http\Request $request) {
    if (auth()->check()) {
        auth()->user()->update(['hide_onboarding_tour' => true]);
        session()->forget('show_onboarding_tour');
        return response()->json(['success' => true]);
    }
    return response()->json(['error' => 'Unauthenticated'], 401);
})->middleware(['web', 'auth'])->name('onboarding.dismiss');

