<?php

use App\Http\Controllers\Settings\MfaController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\ReminderSettingsController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SessionController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/reminders', [ReminderSettingsController::class, 'edit'])->name('reminder-settings.edit');
    Route::put('settings/reminders', [ReminderSettingsController::class, 'update'])->name('reminder-settings.update');
    Route::get('settings/mfa', [MfaController::class, 'edit'])->middleware('password.confirm')->name('mfa.edit');
    Route::get('settings/sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::delete('settings/sessions', [SessionController::class, 'destroy'])->middleware('password.confirm')->name('sessions.destroy');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});
