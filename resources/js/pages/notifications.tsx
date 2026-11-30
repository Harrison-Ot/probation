import { Form, Head, Link } from '@inertiajs/react';
import { update } from '@/routes/notifications';
import { show } from '@/routes/cases';
import {
    PageHeader,
    Panel,
    Empty,
    Badge,
    localDate,
    ErrorSummary,
} from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
import type { CaseRecord, Pagination } from '@/types/tracker';
type Reminder = {
    id: number;
    subject_type: string;
    target_date: string;
    acknowledged_at: string | null;
    case_record: CaseRecord;
};
export default function Notifications({
    reminders,
}: {
    reminders: Pagination<Reminder>;
}) {
    return (
        <>
            <Head title="Notifications" />
            <PageHeader
                title="A nudge at the right time."
                description="Your private in-app alerts. Acknowledging an alert does not resolve an overdue report."
            />
            <div className="space-y-4">
                {reminders.data.length === 0 ? (
                    <Panel>
                        <Empty text="No alerts to review right now." />
                    </Panel>
                ) : (
                    reminders.data.map((event) => (
                        <Panel key={event.id}>
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <Badge>
                                        {event.acknowledged_at
                                            ? 'Acknowledged'
                                            : 'Needs attention'}
                                    </Badge>
                                    <h2 className="mt-3 font-semibold">
                                        {event.subject_type === 'report'
                                            ? 'Report preparation'
                                            : 'Court hearing'}{' '}
                                        / {event.case_record.reference}
                                    </h2>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {event.case_record.court_label} /{' '}
                                        {localDate(event.target_date)}
                                    </p>
                                    <Link
                                        href={show(event.case_record.id)}
                                        className="mt-3 inline-block text-sm underline"
                                    >
                                        Review case
                                    </Link>
                                </div>
                                {!event.acknowledged_at && (
                                    <div className="flex flex-wrap gap-2">
                                        <Form {...update.form(event.id)}>
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="acknowledge"
                                            />
                                            <Button variant="outline">
                                                Acknowledge
                                            </Button>
                                        </Form>
                                        <Form
                                            {...update.form(event.id)}
                                            className="flex gap-2"
                                        >
                                            {({ errors, processing }) => (
                                                <>
                                                    <ErrorSummary
                                                        errors={errors}
                                                    />
                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="snooze"
                                                    />
                                                    <input
                                                        type="hidden"
                                                        name="hours"
                                                        value="1"
                                                    />
                                                    <Button
                                                        variant="outline"
                                                        disabled={processing}
                                                    >
                                                        Snooze 1 hour
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    </div>
                                )}
                            </div>
                        </Panel>
                    ))
                )}
            </div>
            <nav
                aria-label="Notification pages"
                className="mt-6 flex flex-wrap gap-2"
            >
                {reminders.links
                    .filter((link) => link.url)
                    .map((link, i) => (
                        <Link
                            key={i}
                            href={link.url!}
                            className="rounded-lg border p-3 text-sm"
                        >
                            {link.label
                                .replace(/&laquo;/g, '<')
                                .replace(/&raquo;/g, '>')}
                        </Link>
                    ))}
            </nav>
        </>
    );
}
