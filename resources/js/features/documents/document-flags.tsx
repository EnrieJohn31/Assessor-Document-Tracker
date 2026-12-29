import { Badge } from '@/components/ui/badge';

const attention =
    'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200';

/** Marks late and urgent documents in words and color. Pass today to say how late a document is. */
export function DocumentFlags({
    document,
    today,
}: {
    document: { due_on: string; overdue: boolean; priority: string };
    today?: string;
}) {
    const daysLate = today
        ? (Date.parse(today) - Date.parse(document.due_on)) / 86_400_000
        : 0;

    return (
        <>
            {document.overdue && (
                <Badge variant="destructive">
                    {daysLate > 0
                        ? `${daysLate} ${daysLate === 1 ? 'day' : 'days'} overdue`
                        : 'Overdue'}
                </Badge>
            )}
            {document.due_on === today && (
                <Badge className={attention}>Due today</Badge>
            )}
            {document.priority === 'urgent' && (
                <Badge className={attention}>Urgent</Badge>
            )}
        </>
    );
}
