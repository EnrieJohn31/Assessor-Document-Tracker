import { Link } from '@inertiajs/react';
import {
    FolderOpen,
    Inbox,
    Send,
    TriangleAlert,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { OverdueCount } from '@/features/dashboard/panel';
import type { Count } from '@/features/dashboard/types';
import { viewLabel } from '@/features/documents/register';
import type { DocumentView } from '@/features/documents/register';
import { cn } from '@/lib/utils';
import { index } from '@/routes/documents';

const icons: Partial<Record<DocumentView, LucideIcon>> = {
    to_receive: Inbox,
    mine: UserRound,
    on_hand: FolderOpen,
    sent: Send,
    overdue: TriangleAlert,
};

export function CountCards({ counts }: { counts: Count[] }) {
    return (
        <ul
            className={cn(
                'grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4',
                counts.length > 3 && 'lg:grid-cols-5',
            )}
        >
            {counts.map(({ view, total, overdue }) => {
                const Icon = icons[view];
                const late = view === 'overdue' && total > 0;

                return (
                    <li
                        key={view}
                        className="odd:last:col-span-2 sm:odd:last:col-span-1"
                    >
                        <Link
                            href={index({ query: { view } })}
                            className="flex h-full flex-col gap-1 rounded-xl border bg-card p-4 shadow-sm outline-none hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <span className="flex items-center gap-2 text-sm text-muted-foreground">
                                {Icon && (
                                    <Icon
                                        className={cn(
                                            'size-4 shrink-0',
                                            late &&
                                                'text-red-600 dark:text-red-400',
                                        )}
                                        aria-hidden="true"
                                    />
                                )}
                                {viewLabel[view]}
                            </span>
                            <span
                                className={cn(
                                    'text-3xl font-semibold',
                                    late && 'text-red-600 dark:text-red-400',
                                    total === 0 && 'text-muted-foreground',
                                )}
                            >
                                {total}
                            </span>
                            {view !== 'overdue' && (
                                <OverdueCount overdue={overdue} />
                            )}
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}
