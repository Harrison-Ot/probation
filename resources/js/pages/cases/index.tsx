import { Form, Head, Link } from '@inertiajs/react';
import { Plus, ArrowUpRight, Search } from 'lucide-react';
import { create, index, show } from '@/routes/cases';
import {
    PageHeader,
    Panel,
    Badge,
    Empty,
    localDate,
    todayLocal,
} from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CaseRecord, Pagination } from '@/types/tracker';
export default function Cases({
    cases,
    filters,
}: {
    cases: Pagination<CaseRecord>;
    filters: {
        search?: string;
        status?: string;
        archived?: string;
        window?: string;
    };
}) {
    return (
        <>
            <Head title="Case register" />
            <PageHeader
                title="Your case register"
                description="A clear picture of every case, from assignment to submission."
                action={
                    <Button asChild>
                        <Link href={create()}>
                            <Plus size={16} />
                            New case
                        </Link>
                    </Button>
                }
            />
            <Panel>
                <Form
                    {...index.form()}
                    className="mb-6 flex flex-wrap items-end gap-3"
                >
                    <label className="min-w-48 flex-1 text-xs font-medium">
                        Search reference or court
                        <div className="relative mt-2">
                            <Search
                                className="absolute top-3.5 left-3 text-muted-foreground"
                                size={16}
                            />
                            <Input
                                name="search"
                                defaultValue={filters.search}
                                placeholder="Find a case..."
                                className="pl-10"
                            />
                        </div>
                    </label>
                    <label className="grid gap-2 text-xs font-medium">
                        Report status
                        <select
                            name="status"
                            defaultValue={filters.status ?? ''}
                        >
                            <option value="">All statuses</option>
                            {[
                                'Not started',
                                'In progress',
                                'Ready',
                                'Submitted',
                            ].map((value) => (
                                <option key={value}>{value}</option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-2 text-xs font-medium">
                        View
                        <select
                            name="archived"
                            defaultValue={filters.archived ?? '0'}
                        >
                            <option value="0">Active register</option>
                            <option value="1">Archived cases</option>
                        </select>
                    </label>
                    <label className="grid gap-2 text-xs font-medium">
                        Deadline window
                        <select
                            name="window"
                            defaultValue={filters.window ?? ''}
                        >
                            <option value="">Any date</option>
                            <option value="overdue">Overdue</option>
                            <option value="7">Next 7 days</option>
                            <option value="30">Next 30 days</option>
                        </select>
                    </label>
                    <Button variant="outline">Apply filters</Button>
                </Form>
                {cases.data.length === 0 ? (
                    <Empty text="No cases match this view. Create a case or adjust your filters." />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-left text-sm">
                            <thead>
                                <tr className="border-b text-xs text-muted-foreground">
                                    {[
                                        'Case reference',
                                        'Court / report',
                                        'Preparation due',
                                        'Next hearing',
                                        'Status',
                                        '',
                                    ].map((text, i) => (
                                        <th
                                            key={i}
                                            className="px-3 py-4 font-medium"
                                        >
                                            {text}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {cases.data.map((item) => {
                                    const task =
                                        item.report_tasks.find(
                                            (task) =>
                                                task.status !== 'Submitted',
                                        ) ?? item.report_tasks[0];
                                    const overdue =
                                        task &&
                                        task.status !== 'Submitted' &&
                                        task.due_date < todayLocal();
                                    return (
                                        <tr
                                            key={item.id}
                                            className="border-b border-border/50"
                                        >
                                            <td className="px-3 py-5">
                                                <Link
                                                    href={show(item.id)}
                                                    className="font-semibold underline-offset-4 hover:underline"
                                                >
                                                    {item.reference}
                                                </Link>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {item.priority} priority
                                                </p>
                                            </td>
                                            <td className="px-3 py-5">
                                                {item.court_label}
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {item.report_type}
                                                </p>
                                            </td>
                                            <td className="px-3 py-5">
                                                {localDate(task?.due_date)}
                                                {overdue && (
                                                    <p className="mt-1 text-xs font-medium text-red-700 dark:text-red-300">
                                                        Overdue
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-3 py-5">
                                                {localDate(
                                                    item.hearings[0]
                                                        ?.scheduled_date,
                                                )}
                                            </td>
                                            <td className="px-3 py-5">
                                                <Badge
                                                    danger={Boolean(overdue)}
                                                >
                                                    {task?.status ??
                                                        'Needs deadline'}
                                                </Badge>
                                            </td>
                                            <td>
                                                <Link
                                                    href={show(item.id)}
                                                    aria-label={`Open ${item.reference}`}
                                                >
                                                    <ArrowUpRight size={18} />
                                                </Link>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="mt-5 flex flex-wrap items-center justify-between gap-3 text-xs text-muted-foreground">
                    <span>{cases.total} cases</span>
                    <nav
                        aria-label="Case pages"
                        className="flex flex-wrap gap-2"
                    >
                        {cases.links
                            .filter((link) => link.url)
                            .map((link, i) => (
                                <Link
                                    key={i}
                                    href={link.url!}
                                    className={`rounded-lg border px-3 py-2 ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                                >
                                    {link.label
                                        .replace(/&laquo;/g, '?')
                                        .replace(/&raquo;/g, '?')}
                                </Link>
                            ))}
                    </nav>
                </div>
            </Panel>
        </>
    );
}
