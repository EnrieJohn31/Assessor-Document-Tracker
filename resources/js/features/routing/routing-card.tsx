import {
    CircleCheck,
    FileCheck,
    PackageCheck,
    Send,
    Undo2,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { registerDate } from '@/features/documents/register';
import { RoutingDialog } from '@/features/routing/routing-dialog';
import { outcomeLabel } from '@/features/routing/types';
import type { Routing, RoutingAction } from '@/features/routing/types';

const buttons: Record<
    RoutingAction,
    { label: string; icon: LucideIcon; primary?: boolean }
> = {
    forward: { label: 'Forward', icon: Send, primary: true },
    receive: { label: 'Receive', icon: PackageCheck, primary: true },
    recall: { label: 'Recall', icon: Undo2 },
    return: { label: 'Return', icon: Undo2 },
    acknowledge: { label: 'Confirm return', icon: PackageCheck, primary: true },
    complete: { label: 'Complete', icon: FileCheck },
};

function summary(routing: Routing, holder: string | null) {
    const { transfer, outcome, completed_at } = routing;

    if (completed_at) {
        return `${outcomeLabel[outcome ?? ''] ?? 'Completed'} on ${registerDate(completed_at, true)}. Last held by ${holder}.`;
    }

    if (transfer?.status === 'in_transit') {
        return `${transfer.from} sent this to ${transfer.to}. Waiting for ${transfer.to} to receive it.`;
    }

    if (transfer) {
        return `${transfer.to} returned this. Waiting for ${transfer.from} to confirm the paper is back.`;
    }

    return `${holder} has this document.`;
}

export function RoutingCard({
    documentId,
    version,
    holder,
    routing,
}: {
    documentId: number;
    version: number;
    holder: string | null;
    routing: Routing;
}) {
    const [action, setAction] = useState<RoutingAction | null>(null);
    const { transfer } = routing;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    {routing.completed_at && (
                        <CircleCheck className="size-4" aria-hidden="true" />
                    )}
                    Where it is now
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p>{summary(routing, holder)}</p>
                {transfer && (
                    <div className="space-y-1 text-sm">
                        {transfer.reasons.length > 0 && (
                            <>
                                <p className="text-muted-foreground">
                                    Reasons for the return
                                </p>
                                <ul className="list-disc pl-5">
                                    {transfer.reasons.map((reason) => (
                                        <li key={reason}>{reason}</li>
                                    ))}
                                </ul>
                            </>
                        )}
                        {transfer.note && (
                            <p className="break-words whitespace-pre-wrap">
                                <span className="text-muted-foreground">
                                    Note:
                                </span>{' '}
                                {transfer.note}
                            </p>
                        )}
                        <p className="text-muted-foreground">
                            Sent by {transfer.sent_by},{' '}
                            {registerDate(transfer.sent_at, true)}
                        </p>
                    </div>
                )}
                {routing.actions.length > 0 && (
                    <div className="flex flex-wrap gap-3">
                        {routing.actions.map((name) => {
                            const {
                                label,
                                icon: Icon,
                                primary,
                            } = buttons[name];

                            return (
                                <Button
                                    key={name}
                                    size="lg"
                                    variant={primary ? 'default' : 'outline'}
                                    onClick={() => setAction(name)}
                                >
                                    <Icon aria-hidden="true" /> {label}
                                </Button>
                            );
                        })}
                    </div>
                )}
            </CardContent>
            {action && (
                <RoutingDialog
                    key={action}
                    action={action}
                    documentId={documentId}
                    version={version}
                    routing={routing}
                    onClose={() => setAction(null)}
                />
            )}
        </Card>
    );
}
