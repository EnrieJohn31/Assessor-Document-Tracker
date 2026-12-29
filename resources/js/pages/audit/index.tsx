import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { ChangeList } from '@/components/shared/change-list';
import type { Change } from '@/components/shared/change-list';
import { PageLinks } from '@/components/shared/page-links';
import type { Paginated } from '@/components/shared/page-links';
import { TextField } from '@/components/shared/text-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { auditAction, auditTarget } from '@/features/administration/audit';
import { registerDate, registerStatus } from '@/features/documents/register';
import { RegisterSelect } from '@/features/documents/register-select';
import { index } from '@/routes/audit';

type AuditEntry = {
    id: number;
    action: string;
    actor: string | null;
    actor_office: string | null;
    target: string | null;
    changes: Change[];
    occurred_at: string;
};

type Filters = {
    search: string;
    area: string | null;
    from: string | null;
    to: string | null;
};

export default function AuditLog({
    entries,
    filters,
    areas,
}: {
    entries: Paginated<AuditEntry>;
    filters: Filters;
    areas: string[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [area, setArea] = useState(filters.area ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const filtered =
        filters.search || filters.area || filters.from || filters.to;

    return (
        <>
            <Head title="Audit Log" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Audit Log
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Review changes to staff accounts, offices, and tracker
                        settings. Document changes appear in each
                        document&apos;s history.
                    </p>
                </header>
                <Card className="gap-0 py-0">
                    <CardHeader className="gap-3 px-4 py-4 sm:px-6">
                        <form
                            className="flex flex-wrap items-end gap-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                router.get(
                                    index.url(),
                                    Object.fromEntries(
                                        Object.entries({
                                            search: search.trim(),
                                            area,
                                            from,
                                            to,
                                        }).filter(([, value]) => value),
                                    ),
                                    { preserveState: true },
                                );
                            }}
                        >
                            <TextField
                                id="audit-search"
                                label="Search"
                                value={search}
                                onChange={setSearch}
                                maxLength={100}
                                placeholder="Staff, office, or setting"
                                className="w-full max-w-xs"
                            />
                            <RegisterSelect
                                id="audit-area"
                                label="Area"
                                value={area}
                                onChange={setArea}
                                placeholder="All areas"
                                choices={areas.map((value) => ({
                                    value,
                                    label: registerStatus(value),
                                }))}
                            />
                            <TextField
                                id="audit-from"
                                label="From"
                                type="date"
                                value={from}
                                max={to || undefined}
                                onChange={setFrom}
                            />
                            <TextField
                                id="audit-to"
                                label="To"
                                type="date"
                                value={to}
                                min={from || undefined}
                                onChange={setTo}
                            />
                            <Button type="submit" variant="outline">
                                <Search aria-hidden="true" /> Apply
                            </Button>
                            {filtered && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => router.get(index.url())}
                                >
                                    Clear
                                </Button>
                            )}
                        </form>
                        <p className="text-sm text-muted-foreground">
                            {entries.total}{' '}
                            {entries.total === 1 ? 'entry' : 'entries'}
                        </p>
                    </CardHeader>
                    <CardContent className="px-0">
                        <ul className="divide-y border-t">
                            {entries.data.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex flex-wrap justify-between gap-x-6 gap-y-2 px-4 py-4 text-sm sm:px-6"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {auditAction(entry.action)}
                                        </p>
                                        {entry.target && (
                                            <p className="break-words">
                                                {auditTarget(entry.target)}
                                            </p>
                                        )}
                                        <ChangeList changes={entry.changes} />
                                    </div>
                                    <div className="text-muted-foreground sm:text-right">
                                        <p>
                                            {entry.actor ?? 'System'}
                                            {entry.actor_office &&
                                                ` · ${entry.actor_office}`}
                                        </p>
                                        <time dateTime={entry.occurred_at}>
                                            {registerDate(
                                                entry.occurred_at,
                                                true,
                                            )}
                                        </time>
                                    </div>
                                </li>
                            ))}
                            {entries.data.length === 0 && (
                                <li className="px-4 py-10 text-center text-sm text-muted-foreground">
                                    {filtered
                                        ? 'No entries match these filters.'
                                        : 'No changes have been recorded yet.'}
                                </li>
                            )}
                        </ul>
                        <PageLinks pages={entries} label="Audit log pages" />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AuditLog.layout = {
    breadcrumbs: [{ title: 'Audit Log', href: index() }],
};
