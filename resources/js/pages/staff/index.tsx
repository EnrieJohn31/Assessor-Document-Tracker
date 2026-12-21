import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { staffRoleLabel } from '@/features/staff/types';
import type { StaffAccount } from '@/features/staff/types';
import { create, edit, index } from '@/routes/staff';

type StaffRow = StaffAccount & {
    can_manage: boolean;
    office_name: string | null;
    section_name: string | null;
};

export default function StaffIndex({
    accounts,
    search,
}: {
    accounts: {
        data: StaffRow[];
        total: number;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string;
}) {
    const [query, setQuery] = useState(search);

    return (
        <>
            <Head title="Staff Administration" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Staff Administration
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Manage staff access and office assignments.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>
                            <Plus aria-hidden="true" /> Add staff
                        </Link>
                    </Button>
                </header>

                <Card className="gap-0 overflow-hidden py-0">
                    <CardHeader className="gap-2 px-4 py-4 sm:px-6">
                        <form
                            className="flex flex-wrap items-end gap-2"
                            onSubmit={(event) => {
                                event.preventDefault();
                                router.get(
                                    index.url(),
                                    query.trim()
                                        ? { search: query.trim() }
                                        : {},
                                    { preserveState: true },
                                );
                            }}
                        >
                            <div className="grid w-full max-w-xs gap-2">
                                <Label htmlFor="staff-search">
                                    Search staff
                                </Label>
                                <Input
                                    id="staff-search"
                                    value={query}
                                    onChange={(event) =>
                                        setQuery(event.target.value)
                                    }
                                    maxLength={100}
                                    placeholder="Full name or username"
                                />
                            </div>
                            <Button type="submit" variant="outline">
                                <Search aria-hidden="true" /> Search
                            </Button>
                            {search && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => {
                                        setQuery('');
                                        router.get(index.url());
                                    }}
                                >
                                    Clear
                                </Button>
                            )}
                        </form>
                        <p className="text-sm text-muted-foreground">
                            {accounts.total}{' '}
                            {accounts.total === 1 ? 'account' : 'accounts'}
                        </p>
                    </CardHeader>
                    <CardContent className="px-0">
                        <ul className="divide-y border-t">
                            {accounts.data.map((account) => (
                                <li
                                    key={account.id}
                                    className="grid gap-2 px-4 py-4 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_auto_auto] sm:items-center sm:gap-4 sm:px-6"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words">
                                            {account.name}
                                        </p>
                                        <p className="text-sm break-all text-muted-foreground">
                                            {account.username}
                                        </p>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {account.office_name ??
                                            (account.role === 'system_admin'
                                                ? 'Municipality-wide'
                                                : 'Office not assigned')}
                                        {account.section_name && (
                                            <span className="block">
                                                {account.section_name}
                                            </span>
                                        )}
                                    </p>
                                    <div className="flex flex-wrap gap-1.5">
                                        <Badge variant="outline">
                                            {staffRoleLabel[account.role]}
                                        </Badge>
                                        {(!account.is_active ||
                                            account.is_locked ||
                                            account.must_change_password) && (
                                            <Badge variant="secondary">
                                                {!account.is_active
                                                    ? 'Suspended'
                                                    : account.is_locked
                                                      ? 'Locked'
                                                      : 'Password change required'}
                                            </Badge>
                                        )}
                                    </div>
                                    {account.can_manage && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="w-fit"
                                            asChild
                                        >
                                            <Link
                                                href={edit(account.id)}
                                                aria-label={`Manage ${account.name}`}
                                            >
                                                Manage
                                            </Link>
                                        </Button>
                                    )}
                                </li>
                            ))}
                            {!accounts.data.length && (
                                <li className="px-4 py-10 text-center text-sm text-muted-foreground">
                                    {search
                                        ? 'No staff accounts match your search.'
                                        : 'This list has no staff accounts yet.'}
                                </li>
                            )}
                        </ul>
                        {accounts.last_page > 1 && (
                            <nav
                                className="flex flex-wrap items-center gap-3 border-t px-4 py-3 text-sm sm:px-6"
                                aria-label="Staff pages"
                            >
                                {accounts.prev_page_url && (
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={accounts.prev_page_url}>
                                            Previous
                                        </Link>
                                    </Button>
                                )}
                                <span>
                                    Page {accounts.current_page} of{' '}
                                    {accounts.last_page}
                                </span>
                                {accounts.next_page_url && (
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={accounts.next_page_url}>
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

StaffIndex.layout = {
    breadcrumbs: [{ title: 'Staff Administration', href: index() }],
};
