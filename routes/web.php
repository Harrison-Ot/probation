<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CaseRecordController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HearingController;
use App\Http\Controllers\ReminderEventController;
use App\Http\Controllers\ReportTaskController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'mfa'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('notifications', [ReminderEventController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{reminderEvent}/retry', [ReminderEventController::class, 'retry'])->name('notifications.retry');
    Route::patch('notifications/{reminderEvent}', [ReminderEventController::class, 'update'])->name('notifications.update');
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::post('cases/{case}/reports/{reportTask}/checklist', [ChecklistItemController::class, 'store'])->scopeBindings()->name('checklist.store');
    Route::patch('cases/{case}/reports/{reportTask}/checklist/{checklistItem}', [ChecklistItemController::class, 'update'])->scopeBindings()->name('checklist.update');
    Route::post('cases/{case}/reports', [ReportTaskController::class, 'store'])->name('reports.store');
    Route::patch('cases/{case}/reports/{reportTask}', [ReportTaskController::class, 'update'])->scopeBindings()->name('reports.update');
    Route::post('cases/{case}/hearings', [HearingController::class, 'store'])->name('hearings.store');
    Route::patch('cases/{case}/hearings/{hearing}', [HearingController::class, 'update'])->scopeBindings()->name('hearings.update');
    Route::resource('cases', CaseRecordController::class)->except('destroy');
    Route::post('cases/{case}/archive', [CaseRecordController::class, 'archive'])->name('cases.archive');
});

require __DIR__.'/settings.php';
