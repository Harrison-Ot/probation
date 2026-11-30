export type ChecklistItem = {
    id: number;
    title: string;
    completed_at: string | null;
    sort_order: number;
};
export type ReportTask = {
    hearing_id: number | null;
    id: number;
    due_date: string;
    status: string;
    submitted_at: string | null;
    submission_method: string | null;
    checklist_items: ChecklistItem[];
    case_record?: CaseRecord;
};
export type Hearing = {
    id: number;
    scheduled_date: string;
    scheduled_time: string | null;
    status: string;
    case_record?: CaseRecord;
};
export type AuditEvent = {
    id: number;
    event_type: string;
    changed_field: string | null;
    old_value: string | null;
    new_value: string | null;
    reason: string | null;
    occurred_at: string;
};
export type CaseRecord = {
    id: number;
    reference: string;
    court_label: string;
    report_type: string;
    assignment_date: string;
    status: string;
    priority: string;
    operational_note: string | null;
    archived_at: string | null;
    report_tasks: ReportTask[];
    hearings: Hearing[];
    audit_events: AuditEvent[];
};
export type Pagination<T> = {
    data: T[];
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
};
