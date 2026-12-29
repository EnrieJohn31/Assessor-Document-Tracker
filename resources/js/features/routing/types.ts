import type { Choice } from '@/features/documents/register';

export type RoutingAction =
    'forward' | 'receive' | 'recall' | 'return' | 'acknowledge' | 'complete';

export type Routing = {
    actions: RoutingAction[];
    offices: (Choice & { code: string })[];
    reasons: Choice[];
    return_to: string | null;
    transfer: {
        status: 'in_transit' | 'return_pending';
        from: string;
        to: string;
        sent_by: string;
        sent_at: string;
        note: string | null;
        reasons: string[];
    } | null;
    outcome: string | null;
    completed_at: string | null;
};

export const outcomeLabel: Record<string, string> = {
    released: 'Released to the client',
    closed: 'Closed within the LGU',
};
