import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { StatusMessage } from '@/components/shared/status-message';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { EntryDialog } from '@/features/administration/entry-dialog';
import type { Entry } from '@/features/administration/entry-dialog';
import { index, manage } from '@/routes/directory';
import {
    store as storeOffice,
    update as updateOffice,
} from '@/routes/directory/offices';
import {
    store as storeSection,
    update as updateSection,
} from '@/routes/directory/sections';

type Section = { id: number; code: string; name: string; is_active: boolean };
type Office = Section & { sections: Section[] };

const editing =
    'The code stays the same so existing records keep their reference. Retired entries remain in past records and cannot be chosen for new ones.';

export default function ManageDirectory({
    offices,
    status,
}: {
    offices: Office[];
    status: string | null;
}) {
    const [entry, setEntry] = useState<Entry | null>(null);

    return (
        <>
            <Head title="Manage offices" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
                    <div>
                        <Link
                            href={index()}
                            className="text-sm text-muted-foreground underline underline-offset-4"
                        >
                            Office Directory
                        </Link>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                            Manage offices
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Add, rename, or retire offices and their sections.
                        </p>
                    </div>
                    <Button
                        onClick={() =>
                            setEntry({
                                title: 'Add office',
                                description:
                                    'Use up to 16 letters, numbers, or hyphens for the code. It cannot be changed later.',
                                method: 'post',
                                url: storeOffice.url(),
                                values: { code: '', name: '' },
                            })
                        }
                    >
                        <Plus aria-hidden="true" /> Add office
                    </Button>
                </header>
                <StatusMessage message={status} />
                <Card className="py-0">
                    <CardContent className="px-0">
                        <ul className="divide-y">
                            {offices.map((office) => (
                                <li
                                    key={office.id}
                                    className="space-y-3 px-4 py-4 sm:px-6"
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="outline">
                                            {office.code}
                                        </Badge>
                                        <h2 className="min-w-0 font-medium break-words">
                                            {office.name}
                                        </h2>
                                        {!office.is_active && (
                                            <Badge variant="secondary">
                                                Retired
                                            </Badge>
                                        )}
                                        <div className="flex gap-2 sm:ml-auto">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                aria-label={`Edit ${office.name}`}
                                                onClick={() =>
                                                    setEntry({
                                                        title: `Edit ${office.code}`,
                                                        description: editing,
                                                        method: 'patch',
                                                        url: updateOffice.url(
                                                            office.id,
                                                        ),
                                                        values: {
                                                            name: office.name,
                                                            is_active:
                                                                office.is_active,
                                                        },
                                                    })
                                                }
                                            >
                                                Edit
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                aria-label={`Add section to ${office.name}`}
                                                onClick={() =>
                                                    setEntry({
                                                        title: `Add section to ${office.code}`,
                                                        description:
                                                            'Use up to 32 letters, numbers, or hyphens for the code. It cannot be changed later.',
                                                        method: 'post',
                                                        url: storeSection.url(
                                                            office.id,
                                                        ),
                                                        values: {
                                                            code: '',
                                                            name: '',
                                                        },
                                                    })
                                                }
                                            >
                                                Add section
                                            </Button>
                                        </div>
                                    </div>
                                    {office.sections.length > 0 && (
                                        <ul className="flex flex-wrap gap-2">
                                            {office.sections.map((section) => (
                                                <li key={section.id}>
                                                    <Button
                                                        variant="secondary"
                                                        size="sm"
                                                        className="h-auto min-h-8 whitespace-normal"
                                                        aria-label={`Edit section ${section.name}${section.is_active ? '' : ' (retired)'}`}
                                                        onClick={() =>
                                                            setEntry({
                                                                title: `Edit ${section.code}`,
                                                                description:
                                                                    editing,
                                                                method: 'patch',
                                                                url: updateSection.url(
                                                                    section.id,
                                                                ),
                                                                values: {
                                                                    name: section.name,
                                                                    is_active:
                                                                        section.is_active,
                                                                },
                                                            })
                                                        }
                                                    >
                                                        {section.name}
                                                        {!section.is_active &&
                                                            ' (retired)'}
                                                        <Pencil aria-hidden="true" />
                                                    </Button>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </li>
                            ))}
                            {offices.length === 0 && (
                                <li className="px-4 py-10 text-center text-sm text-muted-foreground">
                                    No offices yet. Add the first one.
                                </li>
                            )}
                        </ul>
                    </CardContent>
                </Card>
            </div>
            {entry && (
                <EntryDialog
                    key={entry.url}
                    entry={entry}
                    onClose={() => setEntry(null)}
                />
            )}
        </>
    );
}

ManageDirectory.layout = {
    breadcrumbs: [
        { title: 'Office Directory', href: index() },
        { title: 'Manage offices', href: manage() },
    ],
};
