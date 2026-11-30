import { Form, Head, Link } from '@inertiajs/react';
import { retry } from '@/routes/notifications';
import { show } from '@/routes/cases';
import { update } from '@/routes/reminder-settings';
import { Panel, ErrorSummary } from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
type Settings = {
    report_offsets: number[];
    hearing_offsets: number[];
    preferred_time: string;
    quiet_start: string;
    quiet_end: string;
    email_enabled: boolean;
    snooze_hours: number;
};
export default function Reminders({
    settings,
    emailVerified,
    deliveryFailures,
}: {
    settings: Settings;
    emailVerified: boolean;
    deliveryFailures: {
        id: number;
        attempts: number;
        channel: string;
        failure_category: string;
        case_record: { id: number; reference: string };
    }[];
}) {
    return (
        <div className="space-y-6">
            <Head title="Reminder preferences" />
            <h2 className="text-2xl font-semibold">
                A rhythm that works for you.
            </h2>
            <p className="text-sm text-muted-foreground">
                In-app alerts always stay on. Dates and times use
                Africa/Nairobi. Overdue banners remain visible even when alerts
                are acknowledged or snoozed.
            </p>
            <Panel>
                <Form {...update.form()} className="space-y-5">
                    {({ errors, processing, recentlySuccessful }) => (
                        <>
                            <ErrorSummary errors={errors} />
                            <label className="grid gap-2 text-sm">
                                Report offsets (days before, separated by
                                commas)
                                <Input
                                    name="report_offsets"
                                    defaultValue={settings.report_offsets.join(
                                        ', ',
                                    )}
                                    required
                                />
                            </label>
                            <label className="grid gap-2 text-sm">
                                Hearing offsets (days before)
                                <Input
                                    name="hearing_offsets"
                                    defaultValue={settings.hearing_offsets.join(
                                        ', ',
                                    )}
                                    required
                                />
                            </label>
                            {(
                                [
                                    {
                                        name: 'preferred_time',
                                        label: 'Preferred sending time',
                                    },
                                    {
                                        name: 'quiet_start',
                                        label: 'Quiet hours start',
                                    },
                                    {
                                        name: 'quiet_end',
                                        label: 'Quiet hours end',
                                    },
                                ] as const
                            ).map((field) => (
                                <label
                                    key={field.name}
                                    className="grid gap-2 text-sm"
                                >
                                    {field.label}
                                    <Input
                                        name={field.name}
                                        type="time"
                                        defaultValue={settings[
                                            field.name
                                        ].slice(0, 5)}
                                        required
                                    />
                                </label>
                            ))}
                            <label className="grid gap-2 text-sm">
                                Maximum snooze (hours, 1 to 24)
                                <Input
                                    name="snooze_hours"
                                    type="number"
                                    min={1}
                                    max={24}
                                    defaultValue={settings.snooze_hours}
                                    required
                                />
                            </label>
                            <label className="grid gap-2 text-sm">
                                Generic email reminders
                                <select
                                    name="email_enabled"
                                    defaultValue={
                                        settings.email_enabled ? '1' : '0'
                                    }
                                >
                                    <option value="0">Off - in-app only</option>
                                    <option value="1" disabled={!emailVerified}>
                                        On - verified account email
                                    </option>
                                </select>
                            </label>
                            <p className="text-xs text-muted-foreground">
                                {emailVerified
                                    ? 'Account email is verified. Email contains no case reference, notes or names.'
                                    : 'Verify the account email before enabling email reminders.'}{' '}
                                Actual email delivery also requires a configured
                                mail provider.
                            </p>
                            <Button disabled={processing}>
                                Save preferences
                            </Button>
                            {recentlySuccessful && (
                                <p role="status" className="text-sm">
                                    Preferences saved.
                                </p>
                            )}
                        </>
                    )}
                </Form>
            </Panel>
            {deliveryFailures.length > 0 && (
                <Panel title="Delivery failures">
                    <p className="mb-4 text-sm text-muted-foreground">
                        Correct the mail provider or destination before
                        retrying. Current dates and status are checked again
                        before delivery.
                    </p>
                    <div className="space-y-3">
                        {deliveryFailures.map((event) => (
                            <div
                                key={event.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4"
                            >
                                <div>
                                    <Link
                                        href={show(event.case_record.id)}
                                        className="text-sm font-medium underline"
                                    >
                                        {event.case_record.reference}
                                    </Link>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {event.channel} /{' '}
                                        {event.failure_category.replaceAll(
                                            '_',
                                            ' ',
                                        )}{' '}
                                        / {event.attempts} attempts
                                    </p>
                                </div>
                                <Form {...retry.form(event.id)}>
                                    <Button variant="outline">
                                        Retry delivery
                                    </Button>
                                </Form>
                            </div>
                        ))}
                    </div>
                </Panel>
            )}
        </div>
    );
}
