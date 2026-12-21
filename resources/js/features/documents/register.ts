export type Choice = { id: number; name: string };

export type Office = Choice & { code: string; sections: Choice[] };

export type DocumentSummary = {
    id: number;
    tracking_number: string;
    subject: string;
    priority: 'normal' | 'urgent';
    custody_status: string;
    received_on: string;
    due_on: string;
    holding_office: string | null;
    overdue: boolean;
};

export function registerDate(value: string, includeTime = false) {
    return new Intl.DateTimeFormat('en-PH', {
        dateStyle: 'medium',
        ...(includeTime ? { timeStyle: 'short' } : {}),
        timeZone: 'Asia/Manila',
    }).format(
        new Date(value.length === 10 ? value + 'T00:00:00+08:00' : value),
    );
}

export function registerStatus(value: string) {
    return value.charAt(0).toUpperCase() + value.slice(1).replaceAll('_', ' ');
}
