<?php

namespace App\Http\Controllers\Settings;

use App\Actions\GenerateReminders;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReminderSettingsRequest;
use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReminderSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/reminders', ['settings' => Setting::forUser($request->user()), 'emailVerified' => $request->user()->hasVerifiedEmail(), 'deliveryFailures' => ReminderEvent::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id))->where('status', 'Failed')->with('caseRecord:id,reference')->latest('id')->limit(20)->get(['id', 'case_id', 'channel', 'attempts', 'failure_category'])]);
    }

    public function update(ReminderSettingsRequest $request, GenerateReminders $generator): RedirectResponse
    {
        abort_if($request->boolean('email_enabled') && ! $request->user()->hasVerifiedEmail(), 422, 'Verify your email before enabling delivery.');
        DB::transaction(function () use ($request, $generator): void {
            $settings = Setting::forUser($request->user());
            $data = $request->validated();
            $data['report_offsets'] = array_map('intval', $data['report_offsets']);
            $data['hearing_offsets'] = array_map('intval', $data['hearing_offsets']);
            $data['verified_destination'] = $request->boolean('email_enabled') ? $request->user()->email : null;
            $settings->update($data);
            ReminderEvent::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id))->where('status', 'Pending')->update(['status' => 'Cancelled']);
            foreach (CaseRecord::where('owner_id', $request->user()->id)->whereNull('archived_at')->get() as $case) {
                $generator->forCase($case);
            }
        });

        return back();
    }
}
