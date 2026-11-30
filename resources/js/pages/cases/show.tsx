import { useState } from 'react';
import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Pencil, Archive, Check } from 'lucide-react';
import { archive, edit } from '@/routes/cases';
import { update as updateReport, store as storeReport } from '@/routes/reports';
import {
    store as storeHearing,
    update as updateHearing,
} from '@/routes/hearings';
import {
    update as updateChecklist,
    store as storeChecklist,
} from '@/routes/checklist';
import {
    PageHeader,
    Panel,
    Badge,
    Empty,
    ErrorSummary,
    localDate,
    todayLocal,
} from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CaseRecord, ReportTask } from '@/types/tracker';
export default function CaseDetail({
    caseRecord: record,
}: {
    caseRecord: CaseRecord;
}) {
    const [newDue, setNewDue] = useState('');
    const [newHearingDate, setNewHearingDate] = useState('');
    const latestPreparation = record.report_tasks
        .filter((task) => task.status !== 'Submitted')
        .map((task) => task.due_date)
        .sort()
        .at(-1);
    const activeHearing = record.hearings.find(
        (hearing) => hearing.status === 'Scheduled',
    );
    return (
        <>
            <Head title={record.reference} />
            <PageHeader
                eyebrow="CASE WORKSPACE"
                title={record.reference}
                description={`${record.court_label} / ${record.report_type}`}
                action={
                    <div className="flex gap-3">
                        <Button asChild variant="outline">
                            <Link href={edit(record.id)}>
                                <Pencil size={15} />
                                Edit case
                            </Link>
                        </Button>
                        <Form {...archive.form(record.id)}>
                            <Button variant="outline">
                                <Archive size={15} />
                                {record.archived_at ? 'Restore' : 'Archive'}
                            </Button>
                        </Form>
                    </div>
                }
            />
            {record.archived_at && (
                <p className="mb-6 rounded-xl bg-muted p-4 text-sm">
                    Archived. Restore this case before changing its workflow.
                </p>
            )}
            <div className="mb-6 flex flex-wrap gap-3">
                <Badge>{record.status}</Badge>
                <Badge danger={record.priority === 'Urgent'}>
                    {record.priority} priority
                </Badge>
                <span className="self-center text-xs text-muted-foreground">
                    Assigned {localDate(record.assignment_date)}
                </span>
            </div>
            <div className="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
                <div className="space-y-6">
                    {record.report_tasks.map((task) => (
                        <ReportPanel
                            key={task.id}
                            record={record}
                            task={task}
                        />
                    ))}
                    {!record.archived_at &&
                        !record.report_tasks.some(
                            (task) => task.status !== 'Submitted',
                        ) && (
                            <Panel title="Add a preparation deadline">
                                <Form
                                    {...storeReport.form(record.id)}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <ErrorSummary errors={errors} />
                                            <input
                                                name="status"
                                                type="hidden"
                                                value="Not started"
                                            />
                                            <label className="grid gap-2 text-sm">
                                                Preparation deadline
                                                <Input
                                                    name="due_date"
                                                    onChange={(event) =>
                                                        setNewDue(
                                                            event.target.value,
                                                        )
                                                    }
                                                    type="date"
                                                    required
                                                />
                                            </label>
                                            {activeHearing &&
                                                newDue >
                                                    activeHearing.scheduled_date && (
                                                    <DeadlineWarning />
                                                )}
                                            <Button disabled={processing}>
                                                <Plus size={16} />
                                                Create report task
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </Panel>
                        )}
                    {!record.archived_at &&
                        !record.hearings.some(
                            (hearing) => hearing.status === 'Scheduled',
                        ) && (
                            <Panel title="Schedule a hearing">
                                <Form
                                    {...storeHearing.form(record.id)}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <ErrorSummary errors={errors} />
                                            <label className="grid gap-2 text-sm">
                                                Hearing date
                                                <Input
                                                    name="scheduled_date"
                                                    onChange={(event) =>
                                                        setNewHearingDate(
                                                            event.target.value,
                                                        )
                                                    }
                                                    type="date"
                                                    required
                                                />
                                            </label>
                                            <label className="grid gap-2 text-sm">
                                                Hearing time / Nairobi
                                                (optional)
                                                <Input
                                                    name="scheduled_time"
                                                    type="time"
                                                />
                                            </label>
                                            <label className="grid gap-2 text-sm">
                                                Reason or scheduling note
                                                <textarea
                                                    name="reason"
                                                    required
                                                    maxLength={1000}
                                                />
                                            </label>
                                            {latestPreparation &&
                                                newHearingDate &&
                                                latestPreparation >
                                                    newHearingDate && (
                                                    <p
                                                        role="alert"
                                                        className="rounded-xl bg-amber-50 p-4 text-sm text-amber-950"
                                                    >
                                                        The existing preparation
                                                        deadline is after this
                                                        hearing. Review the
                                                        report deadline above
                                                        before proceeding.
                                                    </p>
                                                )}
                                            <Button disabled={processing}>
                                                Add hearing
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </Panel>
                        )}
                    <Panel title="Hearing history">
                        {record.hearings.length === 0 && (
                            <Empty text="No hearing has been recorded." />
                        )}
                        {record.hearings.map((hearing) => (
                            <div
                                key={hearing.id}
                                className="border-b py-5 first:pt-0 last:border-0"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {localDate(hearing.scheduled_date)}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {hearing.scheduled_time
                                                ? hearing.scheduled_time.slice(
                                                      0,
                                                      5,
                                                  ) + ' / Africa/Nairobi'
                                                : 'Time not specified'}
                                        </p>
                                    </div>
                                    <Badge>{hearing.status}</Badge>
                                </div>
                                {hearing.status === 'Scheduled' &&
                                    !record.archived_at && (
                                        <details className="mt-4">
                                            <summary className="cursor-pointer text-sm underline underline-offset-4">
                                                Adjourn or update hearing
                                            </summary>
                                            <Form
                                                {...updateHearing.form([
                                                    record.id,
                                                    hearing.id,
                                                ])}
                                                className="mt-4 space-y-4"
                                            >
                                                {({ errors, processing }) => (
                                                    <>
                                                        <ErrorSummary
                                                            errors={errors}
                                                        />
                                                        <label className="grid gap-2 text-sm">
                                                            Hearing action
                                                            <select name="status">
                                                                <option>
                                                                    Adjourned
                                                                </option>
                                                                <option>
                                                                    Completed
                                                                </option>
                                                                <option>
                                                                    Cancelled
                                                                </option>
                                                            </select>
                                                        </label>
                                                        <label className="grid gap-2 text-sm">
                                                            Replacement hearing
                                                            date (adjournment)
                                                            <Input
                                                                type="date"
                                                                name="scheduled_date"
                                                            />
                                                        </label>
                                                        <label className="grid gap-2 text-sm">
                                                            Replacement time ?
                                                            Nairobi (optional)
                                                            <Input
                                                                type="time"
                                                                name="scheduled_time"
                                                            />
                                                        </label>
                                                        <label className="grid gap-2 text-sm">
                                                            Reviewed preparation
                                                            deadline
                                                            (adjournment)
                                                            <Input
                                                                type="date"
                                                                name="due_date"
                                                            />
                                                        </label>
                                                        <label className="grid gap-2 text-sm">
                                                            Reason
                                                            <textarea
                                                                name="reason"
                                                                required
                                                                maxLength={1000}
                                                            />
                                                        </label>
                                                        <label className="flex items-center gap-3 text-sm">
                                                            <input
                                                                type="checkbox"
                                                                name="deadline_reviewed"
                                                                value="1"
                                                            />
                                                            I reviewed the
                                                            preparation deadline
                                                            for this
                                                            adjournment.
                                                        </label>
                                                        <Button
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Save hearing change
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                        </details>
                                    )}
                            </div>
                        ))}
                    </Panel>
                </div>
                <div className="space-y-6">
                    <Panel title="Operational note">
                        <p className="text-sm leading-relaxed whitespace-pre-wrap text-muted-foreground">
                            {record.operational_note || 'No operational note.'}
                        </p>
                    </Panel>
                    <Panel title="Change history">
                        {record.audit_events.length === 0 ? (
                            <Empty text="Changes will appear here." />
                        ) : (
                            <ol className="space-y-5">
                                {record.audit_events.map((event) => (
                                    <li
                                        key={event.id}
                                        className="border-l-2 border-primary/40 pl-4"
                                    >
                                        <p className="text-sm font-medium">
                                            {event.event_type
                                                .replaceAll('.', ' ')
                                                .replaceAll('_', ' ')}
                                        </p>
                                        {event.changed_field && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {event.changed_field.replaceAll(
                                                    '_',
                                                    ' ',
                                                )}
                                                : {event.old_value ?? '-'} to{' '}
                                                {event.new_value ?? '-'}
                                            </p>
                                        )}
                                        {event.reason && (
                                            <p className="mt-2 text-sm">
                                                {event.reason}
                                            </p>
                                        )}
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            {new Date(
                                                event.occurred_at,
                                            ).toLocaleString('en-KE', {
                                                timeZone: 'Africa/Nairobi',
                                            })}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </Panel>
                </div>
            </div>
        </>
    );
}
function ReportPanel({
    record,
    task,
}: {
    record: CaseRecord;
    task: ReportTask;
}) {
    const [dueDate, setDueDate] = useState(task.due_date);
    const hearing = record.hearings.find((item) => item.id === task.hearing_id);
    const locked = Boolean(record.archived_at) || task.status === 'Submitted';
    const overdue = task.status !== 'Submitted' && task.due_date < todayLocal();
    return (
        <Panel>
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-xs text-muted-foreground">
                        PREPARATION DEADLINE
                    </p>
                    <h2 className="mt-2 text-2xl font-semibold">
                        {localDate(task.due_date)}
                    </h2>
                </div>
                <Badge danger={overdue}>
                    {overdue ? 'Overdue / ' + task.status : task.status}
                </Badge>
            </div>
            <h3 className="mb-4 text-sm font-semibold">
                Your preparation checklist
            </h3>
            <div className="space-y-2">
                {task.checklist_items.map((item) => (
                    <Form
                        key={item.id}
                        {...updateChecklist.form([record.id, task.id, item.id])}
                        className="flex items-center gap-3 rounded-xl bg-muted/50 p-3"
                    >
                        <input
                            type="hidden"
                            name="completed"
                            value={item.completed_at ? '0' : '1'}
                        />
                        <input
                            type="hidden"
                            name="sort_order"
                            value={item.sort_order}
                        />
                        <Input
                            aria-label="Checklist prompt"
                            name="title"
                            defaultValue={item.title}
                            maxLength={150}
                            readOnly={locked}
                            className={`flex-1 border-0 bg-transparent shadow-none ${item.completed_at ? 'text-muted-foreground line-through' : ''}`}
                        />
                        <Button
                            disabled={locked}
                            size="icon"
                            variant="outline"
                            aria-label={
                                item.completed_at
                                    ? 'Mark incomplete'
                                    : 'Save prompt and mark complete'
                            }
                        >
                            {item.completed_at ? (
                                <Check size={16} />
                            ) : (
                                <span className="size-4 rounded-full border" />
                            )}
                        </Button>
                    </Form>
                ))}
            </div>
            {!locked && (
                <details className="mt-4">
                    <summary className="cursor-pointer text-xs text-muted-foreground">
                        Add a checklist prompt
                    </summary>
                    <Form
                        {...storeChecklist.form([record.id, task.id])}
                        className="mt-3 flex gap-2"
                    >
                        <input type="hidden" name="completed" value="0" />
                        <Input
                            name="title"
                            aria-label="New checklist prompt"
                            placeholder="A helpful next step..."
                            required
                            maxLength={150}
                        />
                        <Button aria-label="Add checklist prompt">
                            <Plus size={16} />
                        </Button>
                    </Form>
                </details>
            )}
            {task.submitted_at && (
                <p className="mt-5 rounded-xl bg-primary/10 p-4 text-sm">
                    Submitted{' '}
                    {new Date(task.submitted_at).toLocaleString('en-KE', {
                        timeZone: 'Africa/Nairobi',
                    })}{' '}
                    / {task.submission_method}
                </p>
            )}
            {!record.archived_at && (
                <details className="mt-6 border-t pt-5">
                    <summary className="cursor-pointer text-sm font-semibold">
                        {task.status === 'Submitted'
                            ? 'Reopen report with a reason'
                            : 'Update progress or deadline'}
                    </summary>
                    <Form
                        {...updateReport.form([record.id, task.id])}
                        transform={(data) => ({
                            ...data,
                            submitted_at: data.submitted_at
                                ? new Date(
                                      String(data.submitted_at) + '+03:00',
                                  ).toISOString()
                                : null,
                        })}
                        className="mt-5 space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <ErrorSummary errors={errors} />
                                <label className="grid gap-2 text-sm">
                                    Report status
                                    <select
                                        name="status"
                                        defaultValue={
                                            task.status === 'Submitted'
                                                ? 'In progress'
                                                : task.status
                                        }
                                    >
                                        {[
                                            'Not started',
                                            'In progress',
                                            'Ready',
                                            ...(task.status === 'Submitted'
                                                ? []
                                                : ['Submitted']),
                                        ].map((value) => (
                                            <option key={value}>{value}</option>
                                        ))}
                                    </select>
                                </label>
                                <label className="grid gap-2 text-sm">
                                    Preparation deadline
                                    <Input
                                        type="date"
                                        name="due_date"
                                        defaultValue={task.due_date}
                                        onChange={(event) =>
                                            setDueDate(event.target.value)
                                        }
                                        required
                                    />
                                </label>
                                {hearing &&
                                    dueDate > hearing.scheduled_date && (
                                        <DeadlineWarning />
                                    )}
                                <label className="grid gap-2 text-sm">
                                    Reason for a deadline change or reopening
                                    <textarea name="reason" maxLength={1000} />
                                </label>
                                {task.status !== 'Submitted' && (
                                    <>
                                        <label className="grid gap-2 text-sm">
                                            Submission time / Nairobi (when
                                            submitting)
                                            <Input
                                                type="datetime-local"
                                                name="submitted_at"
                                            />
                                        </label>
                                        <label className="grid gap-2 text-sm">
                                            Submission method (when submitting)
                                            <Input
                                                name="submission_method"
                                                maxLength={100}
                                                placeholder="e.g. Official filing"
                                            />
                                        </label>
                                    </>
                                )}
                                <Button disabled={processing}>
                                    Save report update
                                </Button>
                            </>
                        )}
                    </Form>
                </details>
            )}
        </Panel>
    );
}

function DeadlineWarning() {
    return (
        <label className="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
            <input
                type="checkbox"
                name="deadline_warning_confirmed"
                value="1"
            />
            The preparation deadline is after the hearing. I have reviewed and
            intentionally selected these dates.
        </label>
    );
}
