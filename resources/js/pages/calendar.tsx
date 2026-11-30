import { Head, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { calendar } from '@/routes';
import { show } from '@/routes/cases';
import {
    PageHeader,
    Panel,
    Empty,
    localDate,
    todayLocal,
    Badge,
} from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
type Event = {
    id: string;
    case_id: number;
    reference: string;
    court: string;
    date: string;
    type: string;
    time: string | null;
};
export default function Calendar({
    events,
    date,
    view,
    start,
    end,
}: {
    events: Event[];
    date: string;
    view: 'month' | 'week';
    start: string;
    end: string;
}) {
    const anchor = new Date(date + 'T12:00:00Z');
    const navigate = (direction: number) => {
        const next = new Date(anchor);
        if (view === 'month') {
            next.setUTCDate(1);
            next.setUTCMonth(next.getUTCMonth() + direction);
        } else next.setUTCDate(next.getUTCDate() + 7 * direction);
        return calendar({
            query: { date: next.toISOString().slice(0, 10), view },
        });
    };
    const days = [];
    for (
        let day = new Date(start + 'T12:00:00Z');
        day.toISOString().slice(0, 10) <= end;
        day.setUTCDate(day.getUTCDate() + 1)
    ) {
        days.push(day.toISOString().slice(0, 10));
    }
    return (
        <>
            <Head title="Calendar" />
            <PageHeader
                title="Make room for what?s next."
                description="Report preparation and court appearances, together. Africa/Nairobi."
            />
            <Panel>
                <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold">
                        {anchor.toLocaleDateString('en-KE', {
                            month: 'long',
                            year: 'numeric',
                            timeZone: 'Africa/Nairobi',
                        })}
                    </h2>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link
                                href={navigate(-1)}
                                aria-label="Previous period"
                            >
                                <ChevronLeft size={16} />
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link
                                href={calendar({
                                    query: { date: todayLocal(), view },
                                })}
                            >
                                Today
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={navigate(1)} aria-label="Next period">
                                <ChevronRight size={16} />
                            </Link>
                        </Button>
                        {(['month', 'week'] as const).map((mode) => (
                            <Button
                                key={mode}
                                variant={view === mode ? 'default' : 'outline'}
                                asChild
                            >
                                <Link
                                    href={calendar({
                                        query: { date, view: mode },
                                    })}
                                >
                                    {mode === 'month' ? 'Month' : 'Week'}
                                </Link>
                            </Button>
                        ))}
                    </div>
                </div>
                <div className="hidden overflow-x-auto md:block">
                    <div className="grid min-w-[650px] grid-cols-7 border-t border-l">
                        {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(
                            (label) => (
                                <div
                                    key={label}
                                    className="border-r border-b p-3 text-xs font-medium text-muted-foreground"
                                >
                                    {label}
                                </div>
                            ),
                        )}
                        {days.map((day) => (
                            <div
                                key={day}
                                className={`min-h-28 border-r border-b p-2 ${day === todayLocal() ? 'bg-primary/10' : ''}`}
                            >
                                <span
                                    className={`inline-flex size-7 items-center justify-center rounded-full text-xs ${day === todayLocal() ? 'bg-primary text-primary-foreground' : ''}`}
                                >
                                    {Number(day.slice(-2))}
                                </span>
                                {events
                                    .filter((event) => event.date === day)
                                    .map((event) => (
                                        <Link
                                            key={event.id}
                                            href={show(event.case_id)}
                                            className={`mt-2 block rounded-md border-l-2 p-2 text-[10px] ${event.type === 'Report due' ? 'border-primary bg-primary/10' : 'border-foreground/40 bg-muted'}`}
                                        >
                                            <span className="block font-semibold">
                                                {event.reference}
                                            </span>
                                            {event.type}
                                            {event.time
                                                ? ' / ' + event.time.slice(0, 5)
                                                : ''}
                                        </Link>
                                    ))}
                            </div>
                        ))}
                    </div>
                </div>
                <div className="mt-6">
                    <h2 className="mb-4 font-semibold">
                        Events in this period
                    </h2>
                    {events.length === 0 ? (
                        <Empty text="No preparation deadlines or hearings in this period." />
                    ) : (
                        <ul className="grid gap-3 lg:grid-cols-2">
                            {events.map((event) => (
                                <li key={event.id}>
                                    <Link
                                        href={show(event.case_id)}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4"
                                    >
                                        <div>
                                            <p className="text-sm font-medium">
                                                {event.reference}
                                            </p>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {event.court}
                                            </p>
                                            <p className="mt-2 text-xs">
                                                {localDate(event.date)}
                                                {event.time
                                                    ? ' / ' +
                                                      event.time.slice(0, 5)
                                                    : ''}
                                            </p>
                                        </div>
                                        <Badge>{event.type}</Badge>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </Panel>
        </>
    );
}
