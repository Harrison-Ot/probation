import { Link } from '@inertiajs/react';
import { calendar } from '@/routes';
import { todayLocal } from '@/components/tracker-ui';
export default function MiniCalendar({ marked = [] }: { marked?: string[] }) {
    const today = todayLocal();
    const anchor = new Date(today + 'T12:00:00+03:00');
    const year = anchor.getUTCFullYear();
    const month = anchor.getUTCMonth();
    const offset = (new Date(Date.UTC(year, month, 1)).getUTCDay() + 6) % 7;
    const days = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    return (
        <div>
            <div className="mb-5 flex items-center justify-between">
                <h2 className="font-semibold">
                    {anchor.toLocaleDateString('en-KE', {
                        month: 'long',
                        year: 'numeric',
                        timeZone: 'Africa/Nairobi',
                    })}
                </h2>
                <Link href={calendar()} className="text-xs underline">
                    Open calendar
                </Link>
            </div>
            <div className="grid grid-cols-7 gap-1 text-center text-xs">
                {['M', 'T', 'W', 'T', 'F', 'S', 'S'].map((d, i) => (
                    <span
                        key={'day' + i}
                        className="pb-3 text-muted-foreground"
                    >
                        {d}
                    </span>
                ))}
                {Array.from({ length: offset }, (_, i) => (
                    <span key={'space' + i} />
                ))}
                {Array.from({ length: days }, (_, i) => {
                    const date = `${year}-${String(month + 1).padStart(2, '0')}-${String(i + 1).padStart(2, '0')}`;
                    return (
                        <Link
                            key={date}
                            href={calendar({ query: { date, view: 'week' } })}
                            aria-label={`View week of ${date}`}
                            className={`relative flex aspect-square items-center justify-center rounded-full ${date === today ? 'bg-primary font-semibold text-primary-foreground' : 'hover:bg-muted'}`}
                        >
                            {i + 1}
                            {marked.includes(date) && (
                                <span className="absolute bottom-1 size-1 rounded-full bg-foreground" />
                            )}
                        </Link>
                    );
                })}
            </div>
        </div>
    );
}
