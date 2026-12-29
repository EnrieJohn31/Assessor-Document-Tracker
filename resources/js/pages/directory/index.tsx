import { Head, Link, usePage } from '@inertiajs/react';
import { Pencil, Search, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, manage } from '@/routes/directory';

type Section = {
    code: string;
    name: string;
};

type Office = {
    code: string;
    name: string;
    sections: Section[];
};

export default function OfficeDirectory({ offices }: { offices: Office[] }) {
    const canManage = usePage().props.auth.user.role === 'system_admin';
    const [search, setSearch] = useState('');
    const searchInput = useRef<HTMLInputElement>(null);
    const term = search.trim().toLowerCase();
    const matches = offices.filter(({ code, name, sections }) =>
        [
            code,
            name,
            ...sections.flatMap((section) => [section.code, section.name]),
        ].some((value) => value.toLowerCase().includes(term)),
    );

    function clearSearch() {
        setSearch('');
        searchInput.current?.focus();
    }

    return (
        <>
            <Head title="Office Directory" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-5">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Office Directory
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Look up municipal offices, their codes, and their
                            sections.
                        </p>
                    </div>
                    {canManage && (
                        <Button variant="outline" asChild>
                            <Link href={manage()}>
                                <Pencil aria-hidden="true" /> Manage offices
                            </Link>
                        </Button>
                    )}
                </header>

                <Card className="gap-0 overflow-hidden py-0">
                    <CardHeader className="gap-3 px-4 py-4 sm:px-6">
                        <Label htmlFor="office-search">
                            Search the directory
                        </Label>
                        <div className="relative max-w-md">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                ref={searchInput}
                                id="office-search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Office name, code, or section"
                                className="h-10 pr-11 pl-9"
                            />
                            {search && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Clear search"
                                    onClick={clearSearch}
                                    className="absolute top-1/2 right-1 size-8 -translate-y-1/2"
                                >
                                    <X aria-hidden="true" />
                                </Button>
                            )}
                        </div>
                        <p
                            aria-live="polite"
                            className="text-sm text-muted-foreground"
                        >
                            {term
                                ? `${matches.length} of ${offices.length}`
                                : offices.length}{' '}
                            {offices.length === 1 ? 'office' : 'offices'}
                        </p>
                    </CardHeader>

                    <CardContent className="px-0">
                        <table className="w-full border-t border-border text-left text-sm">
                            <caption className="sr-only">
                                Active municipal offices and sections
                            </caption>
                            <thead className="bg-muted/55 text-muted-foreground">
                                <tr>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium sm:px-6"
                                    >
                                        Office
                                    </th>
                                    <th
                                        scope="col"
                                        className="py-3 pr-3 font-medium sm:pr-6"
                                    >
                                        Code
                                    </th>
                                    <th
                                        scope="col"
                                        className="py-3 pr-4 font-medium sm:pr-6"
                                    >
                                        Sections
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {matches.map((office) => (
                                    <tr key={office.code} className="align-top">
                                        <th
                                            scope="row"
                                            className="px-4 py-3 font-medium sm:px-6"
                                        >
                                            {office.name}
                                        </th>
                                        <td className="py-3 pr-3 sm:pr-6">
                                            <Badge variant="outline">
                                                {office.code}
                                            </Badge>
                                        </td>
                                        <td className="py-3 pr-4 sm:pr-6">
                                            {office.sections.length ? (
                                                <ul className="flex flex-wrap gap-1.5">
                                                    {office.sections.map(
                                                        (section) => (
                                                            <li
                                                                key={
                                                                    section.code
                                                                }
                                                            >
                                                                <Badge
                                                                    variant="secondary"
                                                                    className="text-left whitespace-normal"
                                                                >
                                                                    {
                                                                        section.name
                                                                    }
                                                                </Badge>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            ) : (
                                                <span
                                                    className="text-muted-foreground"
                                                    aria-label="No sections listed"
                                                >
                                                    —
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {matches.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-10 text-center text-muted-foreground"
                                        >
                                            {term
                                                ? 'No offices match your search.'
                                                : 'No active offices are listed.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

OfficeDirectory.layout = {
    breadcrumbs: [{ title: 'Office Directory', href: index() }],
};
