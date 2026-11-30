import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { store, update, index, show } from '@/routes/cases';
import {
    PageHeader,
    Panel,
    ErrorSummary,
    todayLocal,
} from '@/components/tracker-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { CaseRecord } from '@/types/tracker';
export default function CaseForm({
    caseRecord,
}: {
    caseRecord: CaseRecord | null;
}) {
    const [due, setDue] = useState('');
    const [hearing, setHearing] = useState('');
    const warning = Boolean(due && hearing && due > hearing);
    return (
        <>
            <Head title={caseRecord ? 'Edit case' : 'New case'} />
            <PageHeader
                title={
                    caseRecord ? 'Edit case' : 'A new case. A clear next step.'
                }
                description="Record operational references and dates. Keep personal case details out of notes."
            />
            <Panel>
                <Form
                    {...(caseRecord
                        ? update.form(caseRecord.id)
                        : store.form())}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <ErrorSummary errors={errors} />
                            <div className="grid gap-5 md:grid-cols-2">
                                {(
                                    [
                                        {
                                            name: 'reference',
                                            label: 'Case reference',
                                            max: 80,
                                        },
                                        {
                                            name: 'court_label',
                                            label: 'Court',
                                            max: 150,
                                        },
                                        {
                                            name: 'report_type',
                                            label: 'Report type',
                                            max: 80,
                                        },
                                        {
                                            name: 'assignment_date',
                                            label: 'Assignment date',
                                            type: 'date',
                                        },
                                    ] as const
                                ).map((field) => (
                                    <label
                                        key={field.name}
                                        className="grid gap-2 text-sm font-medium"
                                    >
                                        {field.label}
                                        <Input
                                            name={field.name}
                                            type={
                                                'type' in field
                                                    ? field.type
                                                    : 'text'
                                            }
                                            maxLength={
                                                'max' in field
                                                    ? field.max
                                                    : undefined
                                            }
                                            defaultValue={
                                                caseRecord?.[field.name] ??
                                                (field.name ===
                                                'assignment_date'
                                                    ? todayLocal()
                                                    : '')
                                            }
                                            required
                                            aria-invalid={Boolean(
                                                errors[field.name],
                                            )}
                                        />
                                        {errors[field.name] && (
                                            <span className="text-xs text-red-700">
                                                {errors[field.name]}
                                            </span>
                                        )}
                                    </label>
                                ))}
                                <label className="grid gap-2 text-sm font-medium">
                                    Priority
                                    <select
                                        name="priority"
                                        defaultValue={
                                            caseRecord?.priority ?? 'Normal'
                                        }
                                    >
                                        {['Normal', 'High', 'Urgent'].map(
                                            (value) => (
                                                <option key={value}>
                                                    {value}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </label>
                                <label className="grid gap-2 text-sm font-medium">
                                    Case status
                                    <select
                                        name="status"
                                        defaultValue={
                                            caseRecord?.status ?? 'Active'
                                        }
                                    >
                                        <option>Active</option>
                                        {caseRecord && <option>Closed</option>}
                                    </select>
                                </label>
                            </div>
                            <label className="grid gap-2 text-sm font-medium">
                                Operational note{' '}
                                <span className="text-xs font-normal text-muted-foreground">
                                    Optional. Brief workflow notes only; no
                                    names, IDs or sensitive histories.
                                </span>
                                <textarea
                                    name="operational_note"
                                    maxLength={2000}
                                    defaultValue={
                                        caseRecord?.operational_note ?? ''
                                    }
                                />
                            </label>
                            {!caseRecord && (
                                <div className="space-y-5 rounded-2xl bg-muted/50 p-5">
                                    <h2 className="font-semibold">
                                        Plan the next steps
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        Add at least a preparation deadline or a
                                        hearing. Hearing time can remain
                                        unknown.
                                    </p>
                                    <div className="grid gap-5 md:grid-cols-3">
                                        <label className="grid gap-2 text-sm">
                                            Preparation deadline
                                            <Input
                                                name="due_date"
                                                type="date"
                                                onChange={(event) =>
                                                    setDue(event.target.value)
                                                }
                                            />
                                        </label>
                                        <label className="grid gap-2 text-sm">
                                            Hearing date
                                            <Input
                                                name="hearing_date"
                                                type="date"
                                                onChange={(event) =>
                                                    setHearing(
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </label>
                                        <label className="grid gap-2 text-sm">
                                            Hearing time / Nairobi
                                            <Input
                                                name="hearing_time"
                                                type="time"
                                            />
                                        </label>
                                    </div>
                                    {warning && (
                                        <label className="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                                            <input
                                                type="checkbox"
                                                name="deadline_warning_confirmed"
                                                value="1"
                                                className="size-5 shrink-0"
                                                required
                                            />
                                            The preparation deadline is after
                                            the hearing. I have reviewed and
                                            intentionally selected these dates.
                                        </label>
                                    )}
                                </div>
                            )}
                            {caseRecord && (
                                <label className="grid gap-2 text-sm font-medium">
                                    Reason if correcting the assignment date
                                    <textarea name="reason" maxLength={1000} />
                                </label>
                            )}
                            {caseRecord && (
                                <p className="text-sm text-muted-foreground">
                                    Change hearing dates through adjournment and
                                    report deadlines on the case detail screen
                                    so their history is preserved.
                                </p>
                            )}
                            <div className="flex gap-3">
                                <Button disabled={processing}>
                                    {processing ? 'Saving...' : 'Save case'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link
                                        href={
                                            caseRecord
                                                ? show(caseRecord.id)
                                                : index()
                                        }
                                    >
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Panel>
        </>
    );
}
