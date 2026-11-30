<?php

namespace App\Http\Controllers;

use App\Actions\RecordAudit;
use App\Actions\ReminderIsCurrent;
use App\Models\ReminderEvent;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReminderEventController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('notifications', ['reminders' => ReminderEvent::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('archived_at'))->where('channel', 'in_app')->where('status', 'Sent')->where(fn ($q) => $q->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now()))->with('caseRecord:id,reference,court_label')->orderByDesc('sent_at')->paginate(20)]);
    }

    public function retry(Request $request, ReminderEvent $reminderEvent): RedirectResponse
    {
        Gate::authorize('update', $reminderEvent->caseRecord);
        abort_unless($reminderEvent->status === 'Failed', 422);
        if (! app(ReminderIsCurrent::class)->check($reminderEvent)) {
            $reminderEvent->update(['status' => 'Cancelled']);

            return back();
        }
        $reminderEvent->update(['status' => 'Pending', 'scheduled_at' => now(), 'failure_category' => null]);
        RecordAudit::write($request->user()->id, $reminderEvent->caseRecord, 'reminder.retry_requested');

        return back();
    }

    public function update(Request $request, ReminderEvent $reminderEvent): RedirectResponse
    {
        Gate::authorize('update', $reminderEvent->caseRecord);
        abort_unless($reminderEvent->channel === 'in_app', 404);
        $settings = Setting::forUser($request->user());
        $data = $request->validate(['action' => ['required', Rule::in(['acknowledge', 'snooze'])], 'hours' => ['required_if:action,snooze', 'nullable', 'integer', 'min:1', 'max:'.$settings->snooze_hours]]);
        if ($data['action'] === 'acknowledge') {
            $reminderEvent->update(['acknowledged_at' => now(), 'snoozed_until' => null]);
        } else {
            abort_if($reminderEvent->acknowledged_at !== null, 422);
            $reminderEvent->update(['snoozed_until' => now()->addHours((int) $data['hours'])]);
        }

        return back();
    }
}
