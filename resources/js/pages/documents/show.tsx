import { Head, Link } from '@inertiajs/react';
import { CalendarClock, PencilLine, QrCode, UserRound } from 'lucide-react';
import { useState } from 'react';
import { ChangeList } from '@/components/shared/change-list';
import type { Change } from '@/components/shared/change-list';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AssignDialog } from '@/features/documents/assign-dialog';
import { DueDateDialog } from '@/features/documents/due-date-dialog';
import { registerDate, registerStatus } from '@/features/documents/register';
import type { Choice, DocumentSummary } from '@/features/documents/register';
import { RoutingCard } from '@/features/routing/routing-card';
import { outcomeLabel } from '@/features/routing/types';
import type { Routing } from '@/features/routing/types';
import { edit, index, label } from '@/routes/documents';

type Details = DocumentSummary & {
    origin: 'internal' | 'incoming';
    sender: string | null;
    origin_office: string | null;
    section: string | null;
    assignee: string | null;
    document_type: string;
    processing_category: string;
    legacy_reference: string | null;
    lot_number: string | null;
    tax_declaration_number: string | null;
    property_location: string | null;
    remarks: string | null;
    original_due_on: string;
    work_stage: string;
    version: number;
};

type Event = {
    id: number;
    action: string;
    occurred_at: string;
    actor: string;
    office: string;
    to: string | null;
    from: string | null;
    outcome: string | null;
    reasons: string[];
    reason: string | null;
    note: string | null;
    changes: Change[];
};

function eventFacts(event: Event) {
    return [
        ['To', event.to],
        ['From', event.from],
        ['Outcome', event.outcome && outcomeLabel[event.outcome]],
        ['Reasons', event.reasons.join('; ')],
        ['Reason', event.reason],
        ['Note', event.note],
    ].filter(([, value]) => value);
}

export default function DocumentDetails({
    document: entry,
    events,
    routing,
    assignees,
    can,
}: {
    document: Details;
    events: Event[];
    routing: Routing;
    assignees: Choice[];
    can: { correct: boolean; adjust_due_date: boolean };
}) {
    const [adjusting, setAdjusting] = useState(false);
    const [assigning, setAssigning] = useState(false);
    const metadata = [
        [
            'Origin',
            entry.origin === 'incoming'
                ? 'Incoming from outside the LGU'
                : 'Prepared within the LGU',
        ],
        ['Sender or client', entry.sender],
        ['Document type', entry.document_type],
        ['Received date', registerDate(entry.received_on)],
        ['Processing category', entry.processing_category],
        ['Current due date', registerDate(entry.due_on)],
        ['Original due date', registerDate(entry.original_due_on)],
        ['Logging office', entry.origin_office],
        ['Holding office', entry.holding_office],
        ['Section', entry.section],
        ['Assigned to', entry.assignee],
        ['Work stage', registerStatus(entry.work_stage)],
        ['Legacy or outside reference', entry.legacy_reference],
        ['Lot number', entry.lot_number],
        ['Tax declaration number', entry.tax_declaration_number],
        ['Property location', entry.property_location],
    ].filter(([, value]) => value);

    return (
        <>
            <Head title={entry.tracking_number} />
            <div className="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
                    <div className="min-w-0 grow">
                        <p className="text-sm font-medium text-muted-foreground">
                            {entry.tracking_number}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words sm:text-3xl">
                            {entry.subject}
                        </h1>
                        <div className="mt-3 flex flex-wrap gap-2">
                            <Badge variant="outline">
                                {registerStatus(entry.custody_status)}
                            </Badge>
                            <Badge variant="secondary">
                                {registerStatus(entry.priority)} priority
                            </Badge>
                            {entry.overdue && (
                                <Badge variant="destructive">Overdue</Badge>
                            )}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {assignees.length > 0 && (
                            <Button
                                variant="outline"
                                onClick={() => setAssigning(true)}
                            >
                                <UserRound aria-hidden="true" />{' '}
                                {entry.assignee ? 'Reassign' : 'Assign'}
                            </Button>
                        )}
                        {can.correct && (
                            <Button variant="outline" asChild>
                                <Link href={edit(entry.id)}>
                                    <PencilLine aria-hidden="true" /> Correct
                                    details
                                </Link>
                            </Button>
                        )}
                        {can.adjust_due_date && (
                            <Button
                                variant="outline"
                                onClick={() => setAdjusting(true)}
                            >
                                <CalendarClock aria-hidden="true" /> Adjust due
                                date
                            </Button>
                        )}
                        <Button asChild>
                            <Link href={label(entry.id)}>
                                <QrCode aria-hidden="true" /> QR label
                            </Link>
                        </Button>
                    </div>
                </header>
                <RoutingCard
                    documentId={entry.id}
                    version={entry.version}
                    holder={entry.holding_office}
                    routing={routing}
                />
                <Card>
                    <CardHeader>
                        <CardTitle>Document details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                            {metadata.map(([title, value]) => (
                                <div key={title} className="min-w-0">
                                    <dt className="text-sm text-muted-foreground">
                                        {title}
                                    </dt>
                                    <dd className="mt-1 text-sm font-medium break-words">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        {entry.remarks && (
                            <div className="mt-5 border-t pt-4">
                                <h2 className="text-sm font-medium">Remarks</h2>
                                <p className="mt-1 text-sm break-words whitespace-pre-wrap">
                                    {entry.remarks}
                                </p>
                            </div>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Document history</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ol className="space-y-3">
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="flex flex-wrap justify-between gap-2 border-l-2 border-border pl-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {registerStatus(event.action)}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {event.actor} · {event.office}
                                        </p>
                                        <ChangeList changes={event.changes} />
                                        {eventFacts(event).map(
                                            ([title, value]) => (
                                                <p
                                                    key={title}
                                                    className="mt-1 break-words whitespace-pre-wrap"
                                                >
                                                    <span className="text-muted-foreground">
                                                        {title}:
                                                    </span>{' '}
                                                    {value}
                                                </p>
                                            ),
                                        )}
                                    </div>
                                    <time
                                        dateTime={event.occurred_at}
                                        className="text-muted-foreground"
                                    >
                                        {registerDate(event.occurred_at, true)}
                                    </time>
                                </li>
                            ))}
                        </ol>
                    </CardContent>
                </Card>
            </div>
            {assigning && (
                <AssignDialog
                    entry={entry}
                    assignees={assignees}
                    onClose={() => setAssigning(false)}
                />
            )}
            {adjusting && (
                <DueDateDialog
                    entry={entry}
                    onClose={() => setAdjusting(false)}
                />
            )}
        </>
    );
}

DocumentDetails.layout = {
    breadcrumbs: [{ title: 'Document Register', href: index() }],
};
