import type { ReactNode } from 'react';
import { CalendarDays } from 'lucide-react';
export function PageHeader({
    eyebrow = 'YOUR WORKSPACE',
    title,
    description,
    action,
}: {
    eyebrow?: string;
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="mb-8 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p className="mb-3 text-[10px] font-semibold tracking-[0.2em] text-muted-foreground">
                    {eyebrow}
                </p>
                <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                    {title}
                </h1>
                {description && (
                    <p className="mt-3 text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {action}
        </div>
    );
}
export function Panel({
    title,
    children,
    className = '',
}: {
    title?: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={`rounded-2xl border border-border/70 bg-card p-5 sm:p-6 ${className}`}
        >
            {title && <h2 className="mb-5 text-lg font-semibold">{title}</h2>}
            {children}
        </section>
    );
}
export function Badge({
    children,
    danger = false,
}: {
    children: ReactNode;
    danger?: boolean;
}) {
    return (
        <span
            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${danger ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200' : 'bg-primary/15 text-foreground'}`}
        >
            {children}
        </span>
    );
}
export function Empty({ text }: { text: string }) {
    return (
        <div className="flex flex-col items-center gap-3 py-10 text-center text-sm text-muted-foreground">
            <CalendarDays className="text-primary" size={30} />
            <p>{text}</p>
        </div>
    );
}
export function localDate(value: string | null | undefined) {
    return value
        ? new Date(value.slice(0, 10) + 'T12:00:00+03:00').toLocaleDateString(
              'en-KE',
              {
                  day: 'numeric',
                  month: 'short',
                  year: 'numeric',
                  timeZone: 'Africa/Nairobi',
              },
          )
        : 'Not set';
}
export function todayLocal() {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Africa/Nairobi',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
}
export function ErrorSummary({ errors }: { errors: Record<string, string> }) {
    const messages = Object.values(errors);
    return messages.length > 0 ? (
        <div
            role="alert"
            className="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-800"
        >
            <p className="font-semibold">Please check the following</p>
            <ul className="mt-2 list-disc pl-5">
                {messages.map((message, i) => (
                    <li key={i}>{message}</li>
                ))}
            </ul>
        </div>
    ) : null;
}
