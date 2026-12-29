import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useId } from 'react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/card';
import type { Tally } from '@/features/dashboard/types';
import { cn } from '@/lib/utils';

type Href = NonNullable<InertiaLinkProps['href']>;

export const rowStyle =
    'outline-none hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset';

export function Panel({
    title,
    description,
    footer,
    children,
}: {
    title: string;
    description?: string;
    footer?: { label: string; href: Href } | null;
    children: ReactNode;
}) {
    const id = useId();

    return (
        <section aria-labelledby={id}>
            <Card className="gap-0 overflow-hidden py-0">
                <div className="border-b px-4 py-3 sm:px-5">
                    <h2 id={id} className="font-semibold">
                        {title}
                    </h2>
                    {description && (
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {children}
                {footer && (
                    <Link
                        href={footer.href}
                        className={cn(
                            rowStyle,
                            'border-t px-4 py-3 text-sm font-medium sm:px-5',
                        )}
                    >
                        {footer.label}
                    </Link>
                )}
            </Card>
        </section>
    );
}

export function OverdueCount({ overdue }: { overdue: number }) {
    return overdue > 0 ? (
        <span className="text-sm text-red-600 dark:text-red-400">
            {overdue} overdue
        </span>
    ) : null;
}

/** One line of a breakdown. It opens the matching list, unless there is nothing in it. */
export function TallyRow({
    label,
    note,
    href,
    total,
    overdue,
}: Tally & { label: string; note?: string | null; href: Href }) {
    const content = (
        <>
            <span className="min-w-0 break-words">
                {label}
                {note && (
                    <span className="block text-muted-foreground">{note}</span>
                )}
            </span>
            <span className="flex shrink-0 items-center gap-3">
                <OverdueCount overdue={overdue} />
                <span className="min-w-5 text-right font-medium tabular-nums">
                    {total}
                </span>
            </span>
        </>
    );
    const layout =
        'flex items-center justify-between gap-3 px-4 py-2.5 text-sm sm:px-5';

    return (
        <li>
            {total > 0 ? (
                <Link href={href} className={cn(rowStyle, layout)}>
                    {content}
                </Link>
            ) : (
                <div className={cn(layout, 'text-muted-foreground')}>
                    {content}
                </div>
            )}
        </li>
    );
}
