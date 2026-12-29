import { Link } from '@inertiajs/react';
import {
    CircleCheck,
    CircleDashed,
    PackageCheck,
    Undo2,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Panel, rowStyle } from '@/features/dashboard/panel';
import type { ActionDocument } from '@/features/dashboard/types';
import { DocumentFlags } from '@/features/documents/document-flags';
import { registerDate, viewLabel } from '@/features/documents/register';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/documents';

const steps: Record<
    ActionDocument['step'],
    { label: string; icon: LucideIcon }
> = {
    receive: { label: 'Receive', icon: PackageCheck },
    confirm_return: { label: 'Confirm return', icon: Undo2 },
    mine: { label: 'Assigned to you', icon: UserRound },
    unassigned: { label: viewLabel.unassigned, icon: CircleDashed },
};

const cameFrom: Record<
    NonNullable<ActionDocument['source']>['kind'],
    string
> = {
    sent: 'Sent by',
    received: 'Received from',
    returned: 'Returned by',
    assigned: 'Assigned by',
};

export function ActionList({
    total,
    documents,
    today,
}: {
    total: number;
    documents: ActionDocument[];
    today: string;
}) {
    return (
        <Panel
            title={viewLabel.needs_action}
            footer={
                total > documents.length
                    ? {
                          label: `Show all ${total}`,
                          href: index({ query: { view: 'needs_action' } }),
                      }
                    : null
            }
        >
            {documents.length === 0 ? (
                <div className="flex gap-3 px-4 py-6 text-sm sm:px-5">
                    <CircleCheck
                        className="size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div>
                        <p className="font-medium">
                            Nothing needs your action right now.
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            Documents sent to your office or assigned to you
                            will appear here.
                        </p>
                    </div>
                </div>
            ) : (
                <ul className="divide-y">
                    {documents.map((document) => (
                        <ActionRow
                            key={document.id}
                            document={document}
                            today={today}
                        />
                    ))}
                </ul>
            )}
        </Panel>
    );
}

function ActionRow({
    document,
    today,
}: {
    document: ActionDocument;
    today: string;
}) {
    const { label, icon: Icon } = steps[document.step];
    const { source } = document;

    return (
        <li>
            <Link
                href={show(document.id)}
                className={cn(
                    rowStyle,
                    'grid gap-x-5 gap-y-2 px-4 py-4 sm:grid-cols-[9.5rem_minmax(0,1fr)_auto] sm:px-5',
                )}
            >
                <p className="flex items-center gap-2 self-start text-sm font-medium">
                    <Icon className="size-4 shrink-0" aria-hidden="true" />
                    {label}
                </p>
                <div className="min-w-0 text-sm">
                    <p className="text-base leading-snug font-medium break-words">
                        {document.subject}
                    </p>
                    <p className="mt-0.5 text-muted-foreground">
                        {document.tracking_number} · {document.document_type}
                    </p>
                    {source && (
                        <p className="mt-1 text-muted-foreground">
                            {cameFrom[source.kind]} {source.name},{' '}
                            {registerDate(source.at)}
                        </p>
                    )}
                    {source?.detail && (
                        <p className="mt-0.5 line-clamp-2 break-words">
                            {source.detail}
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap items-center gap-2 self-start text-sm sm:flex-col sm:items-end">
                    <span className="text-muted-foreground">
                        Due {registerDate(document.due_on)}
                    </span>
                    <DocumentFlags document={document} today={today} />
                </div>
            </Link>
        </li>
    );
}
