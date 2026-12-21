import { Head, Link, router } from '@inertiajs/react';
import { FilePlus2, Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { registerDate, registerStatus } from '@/features/documents/register';
import type { DocumentSummary, Office } from '@/features/documents/register';
import { create, index, show } from '@/routes/documents';

type Filters = { search: string; view: string; office: number | null };

export default function DocumentRegister({
    documents,
    filters,
    offices,
}: {
    documents: {
        data: DocumentSummary[];
        total: number;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: Filters;
    offices: Omit<Office, 'sections'>[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [view, setView] = useState(filters.view);
    const [office, setOffice] = useState(
        filters.office === null ? 'all' : String(filters.office),
    );

    return (
        <>
            <Head title="Document Register" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Document Register
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Log documents and look up tracking numbers,
                            deadlines, and labels.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>
                            <FilePlus2 aria-hidden="true" /> Log document
                        </Link>
                    </Button>
                </header>

                <Card className="gap-0 py-0">
                    <CardHeader className="gap-3 px-4 py-4 sm:px-6">
                        <form
                            className="flex flex-wrap items-end gap-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                router.get(
                                    index.url(),
                                    {
                                        ...(search.trim()
                                            ? { search: search.trim() }
                                            : {}),
                                        ...(view !== 'all' ? { view } : {}),
                                        ...(office !== 'all' ? { office } : {}),
                                    },
                                    { preserveState: true },
                                );
                            }}
                        >
                            <div className="grid w-full max-w-xs gap-2">
                                <Label htmlFor="document-search">
                                    Search documents
                                </Label>
                                <Input
                                    id="document-search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    maxLength={150}
                                    placeholder="Tracking number, subject, sender, lot or TD"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="document-view">View</Label>
                                <Select value={view} onValueChange={setView}>
                                    <SelectTrigger id="document-view">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            All visible
                                        </SelectItem>
                                        <SelectItem value="mine">
                                            Assigned to me
                                        </SelectItem>
                                        <SelectItem value="overdue">
                                            Overdue
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            {offices.length > 0 && (
                                <div className="grid gap-2">
                                    <Label htmlFor="document-office">
                                        Holding office
                                    </Label>
                                    <Select
                                        value={office}
                                        onValueChange={setOffice}
                                    >
                                        <SelectTrigger
                                            id="document-office"
                                            className="max-w-60"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">
                                                All offices
                                            </SelectItem>
                                            {offices.map((entry) => (
                                                <SelectItem
                                                    key={entry.id}
                                                    value={String(entry.id)}
                                                >
                                                    {entry.code} · {entry.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                            <Button type="submit" variant="outline">
                                <Search aria-hidden="true" /> Apply
                            </Button>
                        </form>
                        <p className="text-sm text-muted-foreground">
                            {documents.total}{' '}
                            {documents.total === 1 ? 'document' : 'documents'}
                        </p>
                    </CardHeader>
                    <CardContent className="px-0">
                        <ul className="divide-y border-t">
                            {documents.data.map((document) => (
                                <li key={document.id}>
                                    <Link
                                        href={show(document.id)}
                                        className="grid gap-2 px-4 py-4 outline-none hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset sm:px-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,0.7fr)] lg:items-center lg:gap-5"
                                    >
                                        <div className="min-w-0">
                                            <p className="font-medium break-words">
                                                {document.subject}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {document.tracking_number}
                                            </p>
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {document.holding_office}
                                        </p>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-sm">
                                                Due{' '}
                                                {registerDate(document.due_on)}
                                            </span>
                                            {document.overdue && (
                                                <Badge variant="destructive">
                                                    Overdue
                                                </Badge>
                                            )}
                                            {document.priority === 'urgent' && (
                                                <Badge variant="secondary">
                                                    Urgent
                                                </Badge>
                                            )}
                                            <Badge variant="outline">
                                                {registerStatus(
                                                    document.custody_status,
                                                )}
                                            </Badge>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                            {documents.data.length === 0 && (
                                <li className="px-4 py-10 text-center text-sm text-muted-foreground">
                                    No documents match this view.
                                </li>
                            )}
                        </ul>
                        {documents.last_page > 1 && (
                            <nav
                                className="flex flex-wrap items-center gap-3 border-t px-4 py-3 text-sm sm:px-6"
                                aria-label="Document pages"
                            >
                                {documents.prev_page_url && (
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={documents.prev_page_url}>
                                            Previous
                                        </Link>
                                    </Button>
                                )}
                                <span>
                                    Page {documents.current_page} of{' '}
                                    {documents.last_page}
                                </span>
                                {documents.next_page_url && (
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={documents.next_page_url}>
                                            Next
                                        </Link>
                                    </Button>
                                )}
                            </nav>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

DocumentRegister.layout = {
    breadcrumbs: [{ title: 'Document Register', href: index() }],
};
