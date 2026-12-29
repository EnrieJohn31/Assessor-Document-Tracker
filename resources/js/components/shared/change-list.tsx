import { registerDate, registerStatus } from '@/features/documents/register';

export type Change = {
    field: string;
    before: string | number | null;
    after: string | number | null;
};

function display(value: Change['before']) {
    if (value === null || value === '') {
        return 'None';
    }

    const text = String(value);

    return /^\d{4}-\d{2}-\d{2}$/.test(text) ? registerDate(text) : text;
}

export function ChangeList({ changes }: { changes: Change[] }) {
    if (changes.length === 0) {
        return null;
    }

    return (
        <ul className="mt-1 space-y-1 text-sm">
            {changes.map(({ field, before, after }) => (
                <li key={field} className="break-words">
                    <span className="text-muted-foreground">
                        {registerStatus(field)}:
                    </span>{' '}
                    {display(before)} <span aria-hidden="true">→</span>
                    <span className="sr-only">changed to</span> {display(after)}
                </li>
            ))}
        </ul>
    );
}
