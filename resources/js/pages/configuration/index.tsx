import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { StatusMessage } from '@/components/shared/status-message';
import { TextField } from '@/components/shared/text-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { EntryDialog } from '@/features/administration/entry-dialog';
import type { Entry } from '@/features/administration/entry-dialog';
import { registerDate } from '@/features/documents/register';
import type { Choice } from '@/features/documents/register';
import { index } from '@/routes/configuration';
import {
    store as storeCategory,
    update as updateCategory,
} from '@/routes/configuration/categories';
import {
    destroy as destroyHoliday,
    store as storeHoliday,
} from '@/routes/configuration/holidays';
import {
    store as storeReason,
    update as updateReason,
} from '@/routes/configuration/reasons';
import {
    store as storeType,
    update as updateType,
} from '@/routes/configuration/types';

type Listed = { id: number; name: string; is_active: boolean };
type Category = Listed & { working_days: number };
type Holiday = { date: string; name: string };

const retiring =
    'Retired entries remain on past documents and cannot be chosen for new ones.';

function Row({
    name,
    detail,
    retired,
    children,
}: {
    name: string;
    detail?: string;
    retired?: boolean;
    children: ReactNode;
}) {
    return (
        <li className="flex flex-wrap items-center gap-x-3 gap-y-2 py-3 text-sm">
            <span className="min-w-0 font-medium break-words">{name}</span>
            {detail && <span className="text-muted-foreground">{detail}</span>}
            {retired && <Badge variant="secondary">Retired</Badge>}
            <div className="ml-auto">{children}</div>
        </li>
    );
}

export default function TrackerSettings({
    document_types,
    categories,
    holidays,
    return_reasons,
    offices,
    status,
}: {
    document_types: Listed[];
    categories: Category[];
    holidays: Holiday[];
    return_reasons: (Listed & { office: string | null })[];
    offices: Choice[];
    status: string | null;
}) {
    const [entry, setEntry] = useState<Entry | null>(null);
    const [removing, setRemoving] = useState<Holiday | null>(null);
    const holiday = useForm({ date: '', name: '' });

    return (
        <>
            <Head title="Tracker Settings" />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Tracker Settings
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Manage the choices staff see when they log or return a
                        document. Changes leave existing due dates alone.
                    </p>
                </header>
                <StatusMessage message={status} />

                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                        <div className="space-y-1.5">
                            <CardTitle>Processing categories</CardTitle>
                            <CardDescription>
                                Each category sets how many working days a
                                document has.
                            </CardDescription>
                        </div>
                        <Button
                            variant="outline"
                            onClick={() =>
                                setEntry({
                                    title: 'Add processing category',
                                    description:
                                        'Staff choose this at intake to set the due date.',
                                    method: 'post',
                                    url: storeCategory.url(),
                                    values: { name: '', working_days: '' },
                                })
                            }
                        >
                            <Plus aria-hidden="true" /> Add category
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <ul className="divide-y">
                            {categories.map((category) => (
                                <Row
                                    key={category.id}
                                    name={category.name}
                                    detail={`${category.working_days} working ${category.working_days === 1 ? 'day' : 'days'}`}
                                    retired={!category.is_active}
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Edit ${category.name}`}
                                        onClick={() =>
                                            setEntry({
                                                title: 'Edit processing category',
                                                description: `A new day count applies to documents logged from now on. ${retiring}`,
                                                method: 'patch',
                                                url: updateCategory.url(
                                                    category.id,
                                                ),
                                                values: {
                                                    name: category.name,
                                                    working_days: String(
                                                        category.working_days,
                                                    ),
                                                    is_active:
                                                        category.is_active,
                                                },
                                            })
                                        }
                                    >
                                        Edit
                                    </Button>
                                </Row>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Holidays</CardTitle>
                        <CardDescription>
                            Due dates skip weekends and the dates listed here.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <form
                            className="grid gap-3 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:items-start"
                            onSubmit={(event) => {
                                event.preventDefault();
                                holiday.post(storeHoliday.url(), {
                                    preserveScroll: true,
                                    onSuccess: () => holiday.reset(),
                                });
                            }}
                        >
                            <TextField
                                id="holiday-date"
                                label="Date"
                                type="date"
                                value={holiday.data.date}
                                onChange={(value) =>
                                    holiday.setData('date', value)
                                }
                                error={holiday.errors.date}
                                required
                            />
                            <TextField
                                id="holiday-name"
                                label="Holiday name"
                                value={holiday.data.name}
                                onChange={(value) =>
                                    holiday.setData('name', value)
                                }
                                error={holiday.errors.name}
                                maxLength={255}
                                required
                            />
                            <Button
                                type="submit"
                                className="w-fit sm:mt-5.5"
                                disabled={holiday.processing}
                            >
                                Save holiday
                            </Button>
                        </form>
                        <ul className="divide-y border-t">
                            {holidays.map((entry) => (
                                <Row
                                    key={entry.date}
                                    name={entry.name}
                                    detail={registerDate(entry.date)}
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Remove ${entry.name}, ${registerDate(entry.date)}`}
                                        onClick={() => setRemoving(entry)}
                                    >
                                        Remove
                                    </Button>
                                </Row>
                            ))}
                            {holidays.length === 0 && (
                                <li className="py-6 text-center text-sm text-muted-foreground">
                                    No holidays yet. Due dates skip weekends
                                    only.
                                </li>
                            )}
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                        <CardTitle>Document types</CardTitle>
                        <Button
                            variant="outline"
                            onClick={() =>
                                setEntry({
                                    title: 'Add document type',
                                    description:
                                        'Staff choose this when they log a document.',
                                    method: 'post',
                                    url: storeType.url(),
                                    values: { name: '' },
                                })
                            }
                        >
                            <Plus aria-hidden="true" /> Add type
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <ul className="divide-y">
                            {document_types.map((type) => (
                                <Row
                                    key={type.id}
                                    name={type.name}
                                    retired={!type.is_active}
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Edit ${type.name}`}
                                        onClick={() =>
                                            setEntry({
                                                title: 'Edit document type',
                                                description: retiring,
                                                method: 'patch',
                                                url: updateType.url(type.id),
                                                values: {
                                                    name: type.name,
                                                    is_active: type.is_active,
                                                },
                                            })
                                        }
                                    >
                                        Edit
                                    </Button>
                                </Row>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                        <div className="space-y-1.5">
                            <CardTitle>Return reasons</CardTitle>
                            <CardDescription>
                                Staff check these when they send a document back
                                to its sender.
                            </CardDescription>
                        </div>
                        <Button
                            variant="outline"
                            onClick={() =>
                                setEntry({
                                    title: 'Add return reason',
                                    description:
                                        'Offer it to all offices, or only to the one that uses it.',
                                    method: 'post',
                                    url: storeReason.url(),
                                    values: { name: '', office_id: '' },
                                    offices,
                                })
                            }
                        >
                            <Plus aria-hidden="true" /> Add reason
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <ul className="divide-y">
                            {return_reasons.map((reason) => (
                                <Row
                                    key={reason.id}
                                    name={reason.name}
                                    detail={reason.office ?? 'All offices'}
                                    retired={!reason.is_active}
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Edit ${reason.name}`}
                                        onClick={() =>
                                            setEntry({
                                                title: 'Edit return reason',
                                                description: retiring,
                                                method: 'patch',
                                                url: updateReason.url(
                                                    reason.id,
                                                ),
                                                values: {
                                                    name: reason.name,
                                                    is_active: reason.is_active,
                                                },
                                            })
                                        }
                                    >
                                        Edit
                                    </Button>
                                </Row>
                            ))}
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
            <Dialog
                open={removing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setRemoving(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Remove this holiday?</DialogTitle>
                        <DialogDescription>
                            {removing &&
                                `${removing.name}, ${registerDate(removing.date)}, will count as a working day for documents logged from now on, unless it falls on a weekend.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setRemoving(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => {
                                if (removing) {
                                    router.delete(
                                        destroyHoliday.url(removing.date),
                                        { preserveScroll: true },
                                    );
                                    setRemoving(null);
                                }
                            }}
                        >
                            Remove holiday
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

TrackerSettings.layout = {
    breadcrumbs: [{ title: 'Tracker Settings', href: index() }],
};
