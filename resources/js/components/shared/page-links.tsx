import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export type Paginated<T> = {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export function PageLinks({
    pages,
    label,
}: {
    pages: Paginated<unknown>;
    label: string;
}) {
    if (pages.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="flex flex-wrap items-center gap-3 border-t px-4 py-3 text-sm sm:px-6"
            aria-label={label}
        >
            {pages.prev_page_url && (
                <Button variant="outline" size="sm" asChild>
                    <Link href={pages.prev_page_url}>Previous</Link>
                </Button>
            )}
            <span>
                Page {pages.current_page} of {pages.last_page}
            </span>
            {pages.next_page_url && (
                <Button variant="outline" size="sm" asChild>
                    <Link href={pages.next_page_url}>Next</Link>
                </Button>
            )}
        </nav>
    );
}
