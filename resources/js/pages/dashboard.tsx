import { Head, Link, usePoll } from '@inertiajs/react';
import {
    Plus,
    ArrowUpRight,
    AlertCircle,
    CalendarDays,
    Clock3,
    FolderOpen,
} from 'lucide-react';
import { create, show } from '@/routes/cases';
import { calendar } from '@/routes';
import {
    PageHeader,
    Panel,
    Badge,
    Empty,
    localDate,
} from '@/components/tracker-ui';
import MiniCalendar from '@/components/mini-calendar';
import { Button } from '@/components/ui/button';
import type {
    CaseRecord,
    ReportTask,
    Hearing,
    AuditEvent,
} from '@/types/tracker';
type Props = {
    health: {
        issues: string[];
        external_alert_configured: boolean;
        heartbeats: Record<string, string>;
        failed_jobs: number;
        failed_reminders: number;
        oldest_queue_age: number;
    };
    overdue: ReportTask[];
    dueSoon: ReportTask[];
    upcomingReports: ReportTask[];
    upcomingHearings: Hearing[];
    hearingsThisWeek: number;
    missingDeadlines: CaseRecord[];
    activeCases: number;
    recentChanges: (AuditEvent & { case_record: CaseRecord })[];
};
export default function Dashboard(p: Props) {
    usePoll(60000, { only: ['health'] });
    const stats = [
        { label: 'Active cases', value: p.activeCases, icon: FolderOpen },
        {
            label: 'Reports overdue',
            value: p.overdue.length,
            icon: AlertCircle,
        },
        { label: 'Reports in 7 days', value: p.dueSoon.length, icon: Clock3 },
        {
            label: 'Hearings in 7 days',
            value: p.hearingsThisWeek,
            icon: CalendarDays,
        },
    ];
    return (
        <>
            <Head title="Overview" />
            <PageHeader
                eyebrow="A LITTLE CLARITY, EVERY DAY"
                title="Your day, in view."
                description="Preparation, court dates and the next right step."
                action={
                    <Button asChild>
                        <Link href={create()}>
                            <Plus size={16} />
                            New case
                        </Link>
                    </Button>
                }
            />
            <div
                className="mb-6 rounded-2xl border bg-card p-4 text-sm"
                role="status"
            >
                <p className="font-semibold">
                    Processing health:{' '}
                    {p.health.issues.length
                        ? 'needs attention'
                        : 'local checks current'}
                </p>
                {p.health.issues.map((issue) => (
                    <p
                        key={issue}
                        className="mt-1 text-xs text-muted-foreground"
                    >
                        {issue}
                    </p>
                ))}
                <p className="mt-2 text-xs text-muted-foreground">
                    {p.health.external_alert_configured
                        ? 'External alert destination configured.'
                        : 'Independent external monitoring is pending.'}
                </p>
            </div>
            <details className="mb-6 rounded-xl border bg-card p-4 text-xs text-muted-foreground">
                <summary className="cursor-pointer">Processing details</summary>
                <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                    {[
                        ['Scheduler', 'scheduler'],
                        ['Worker', 'worker'],
                        ['Last email delivery', 'delivery'],
                        ['Verified local restore', 'backup'],
                    ].map(([label, key]) => (
                        <div key={key}>
                            <dt className="font-medium text-foreground">
                                {label}
                            </dt>
                            <dd className="mt-1">
                                {p.health.heartbeats[key]
                                    ? new Date(
                                          p.health.heartbeats[key].replace(
                                              ' ',
                                              'T',
                                          ) + 'Z',
                                      ).toLocaleString('en-KE', {
                                          timeZone: 'Africa/Nairobi',
                                      })
                                    : 'Not recorded'}
                            </dd>
                        </div>
                    ))}
                    <div>
                        <dt>Oldest queued work</dt>
                        <dd>{p.health.oldest_queue_age} seconds</dd>
                    </div>
                    <div>
                        <dt>Failed jobs / reminder events</dt>
                        <dd>
                            {p.health.failed_jobs} / {p.health.failed_reminders}
                        </dd>
                    </div>
                </dl>
            </details>
            <div className="mb-7 grid grid-cols-2 gap-3 xl:grid-cols-4">
                {stats.map((stat, index) => (
                    <div
                        key={stat.label}
                        className={`rounded-2xl border p-5 ${index === 0 ? 'border-primary bg-primary text-primary-foreground' : 'border-border/60 bg-card'}`}
                    >
                        <div className="flex items-start justify-between gap-3">
                            <p className="text-xs opacity-70">{stat.label}</p>
                            <stat.icon size={18} className="opacity-60" />
                        </div>
                        <p className="mt-5 text-4xl font-semibold">
                            {stat.value}
                        </p>
                        <p className="mt-2 text-[10px] opacity-60">
                            {index === 0
                                ? 'In your current register'
                                : 'Africa/Nairobi calendar dates'}
                        </p>
                    </div>
                ))}
            </div>
            <div className="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
                <div className="space-y-6">
                    <Panel title="Needs your attention">
                        {p.overdue.length === 0 ? (
                            <Empty text="No overdue reports. Keep up the steady progress." />
                        ) : (
                            p.overdue.map((task) => (
                                <TaskRow key={task.id} task={task} overdue />
                            ))
                        )}
                    </Panel>
                    <Panel title="Coming up this week">
                        {p.dueSoon.length === 0 ? (
                            <Empty text="No reports due in the next seven days." />
                        ) : (
                            p.dueSoon.map((task) => (
                                <TaskRow key={task.id} task={task} />
                            ))
                        )}
                    </Panel>
                    <Panel title="The next 30 days">
                        {p.upcomingReports.length === 0 &&
                        p.upcomingHearings.length === 0 ? (
                            <Empty text="Your upcoming work will appear here." />
                        ) : (
                            <div className="space-y-3">
                                {p.upcomingReports.map((task) => (
                                    <TaskRow key={'r' + task.id} task={task} />
                                ))}
                                {p.upcomingHearings.map((hearing) => (
                                    <Link
                                        key={'h' + hearing.id}
                                        href={show(hearing.case_record!.id)}
                                        className="flex items-center justify-between gap-4 rounded-xl border p-4"
                                    >
                                        <div>
                                            <p className="text-sm font-medium">
                                                {hearing.case_record?.reference}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Court hearing /{' '}
                                                {
                                                    hearing.case_record
                                                        ?.court_label
                                                }
                                            </p>
                                        </div>
                                        <span className="text-xs">
                                            {localDate(hearing.scheduled_date)}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </Panel>
                </div>
                <div className="space-y-6">
                    <Panel>
                        <MiniCalendar
                            marked={[
                                ...p.upcomingReports.map((t) => t.due_date),
                                ...p.upcomingHearings.map(
                                    (h) => h.scheduled_date,
                                ),
                            ]}
                        />
                    </Panel>
                    <Panel title="Next court appearance">
                        {p.upcomingHearings[0] ? (
                            <div className="space-y-3">
                                <Badge>Court hearing</Badge>
                                <p className="text-2xl font-semibold">
                                    {localDate(
                                        p.upcomingHearings[0].scheduled_date,
                                    )}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {p.upcomingHearings[0].scheduled_time?.slice(
                                        0,
                                        5,
                                    ) ?? 'Time not specified'}{' '}
                                    /{' '}
                                    {
                                        p.upcomingHearings[0].case_record
                                            ?.court_label
                                    }
                                </p>
                                <Button asChild variant="outline">
                                    <Link
                                        href={show(
                                            p.upcomingHearings[0].case_record!
                                                .id,
                                        )}
                                    >
                                        Open case
                                        <ArrowUpRight size={15} />
                                    </Link>
                                </Button>
                            </div>
                        ) : (
                            <Empty text="No hearing in the next 30 days." />
                        )}
                    </Panel>
                    <Panel title="Cases needing a preparation deadline">
                        {p.missingDeadlines.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Every active case has an unfinished report task.
                            </p>
                        ) : (
                            p.missingDeadlines.map((item) => (
                                <Link
                                    key={item.id}
                                    href={show(item.id)}
                                    className="mb-2 block rounded-xl bg-muted p-3 text-sm"
                                >
                                    {item.reference}
                                    <span className="mt-1 block text-xs text-muted-foreground">
                                        Review the next report deadline
                                    </span>
                                </Link>
                            ))
                        )}
                    </Panel>
                    <Panel title="Recent changes">
                        <ol className="space-y-4">
                            {p.recentChanges.map((event) => (
                                <li
                                    key={event.id}
                                    className="border-l-2 border-primary/30 pl-3"
                                >
                                    <Link
                                        href={show(event.case_record.id)}
                                        className="text-sm font-medium"
                                    >
                                        {event.case_record.reference}
                                    </Link>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {event.event_type
                                            .replaceAll('.', ' ')
                                            .replaceAll('_', ' ')}
                                    </p>
                                    <p className="mt-1 text-[10px] text-muted-foreground">
                                        {localDate(event.occurred_at)}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    </Panel>
                    <p className="px-2 text-xs leading-relaxed text-muted-foreground">
                        Dates display in Africa/Nairobi.{' '}
                        <Link href={calendar()} className="underline">
                            View the full calendar
                        </Link>
                        .
                    </p>
                </div>
            </div>
        </>
    );
}
function TaskRow({
    task,
    overdue = false,
}: {
    task: ReportTask;
    overdue?: boolean;
}) {
    return (
        <Link
            href={show(task.case_record!.id)}
            className="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border/50 p-4 last:mb-0 hover:bg-muted/50"
        >
            <div>
                <p className="text-sm font-semibold">
                    {task.case_record?.reference}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                    {task.case_record?.court_label} /{' '}
                    {task.case_record?.report_type}
                </p>
            </div>
            <div className="text-right">
                <Badge danger={overdue}>
                    {overdue ? 'Overdue' : task.status}
                </Badge>
                <p className="mt-2 text-xs text-muted-foreground">
                    {localDate(task.due_date)}
                </p>
            </div>
        </Link>
    );
}
