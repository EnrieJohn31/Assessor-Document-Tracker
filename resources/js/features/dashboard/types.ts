import type { DocumentView } from '@/features/documents/register';

export type Tally = { total: number; overdue: number };

export type Count = Tally & { view: DocumentView };

export type NamedTally = Tally & { id: number; name: string };

export type ActionDocument = {
    id: number;
    tracking_number: string;
    subject: string;
    document_type: string;
    priority: 'normal' | 'urgent';
    due_on: string;
    overdue: boolean;
    step: 'receive' | 'confirm_return' | 'mine' | 'unassigned';
    source: {
        kind: 'sent' | 'received' | 'returned' | 'assigned';
        name: string;
        at: string;
        detail: string | null;
    } | null;
};

export type AccountsSummary = {
    total: number;
    accounts: {
        id: number;
        name: string;
        office: string | null;
        problem: 'locked' | 'no_office' | 'temporary_password';
    }[];
};
