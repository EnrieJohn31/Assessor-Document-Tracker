import { Link, router } from '@inertiajs/react';
import { FilePlus2, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/documents';

function manila(value: string, format: Intl.DateTimeFormatOptions) {
    return new Intl.DateTimeFormat('en-PH', {
        ...format,
        timeZone: 'Asia/Manila',
    }).format(new Date(value));
}

export function DashboardHeader({
    title,
    note,
    loadedAt,
}: {
    title: string;
    note?: string | null;
    loadedAt: string;
}) {
    const [search, setSearch] = useState('');

    return (
        <header className="flex flex-wrap items-end justify-between gap-4 border-b pb-5">
            <div className="min-w-0">
                <h1 className="text-3xl font-semibold tracking-tight">
                    {title}
                </h1>
                <p className="mt-2 text-sm text-muted-foreground">
                    {manila(loadedAt, { dateStyle: 'full' })}
                    {note && ` · ${note}`}
                    <span className="block">
                        Updated {manila(loadedAt, { timeStyle: 'short' })}
                    </span>
                </p>
            </div>
            <div className="flex w-full flex-wrap items-center gap-3 lg:w-auto">
                <form
                    role="search"
                    className="flex min-w-0 grow gap-2 lg:w-80"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.get(
                            index.url(),
                            search.trim() ? { search: search.trim() } : {},
                        );
                    }}
                >
                    <Label htmlFor="find-document" className="sr-only">
                        Find a document
                    </Label>
                    <Input
                        id="find-document"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        maxLength={150}
                        placeholder="Tracking number, subject, sender"
                    />
                    <Button type="submit" variant="outline">
                        <Search aria-hidden="true" /> Find
                    </Button>
                </form>
                <Button asChild>
                    <Link href={create()}>
                        <FilePlus2 aria-hidden="true" /> Log document
                    </Link>
                </Button>
            </div>
        </header>
    );
}
