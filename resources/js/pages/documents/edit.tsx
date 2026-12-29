import { Head, Link, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import InputError from '@/components/input-error';
import { TextField } from '@/components/shared/text-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { registerDate } from '@/features/documents/register';
import type { Choice } from '@/features/documents/register';
import { RegisterSelect } from '@/features/documents/register-select';
import { index, show, update } from '@/routes/documents';

type Details = {
    id: number;
    tracking_number: string;
    version: number;
    due_on: string;
    subject: string;
    origin: string;
    sender: string | null;
    document_type_id: number;
    processing_category_id: number;
    priority: string;
    received_on: string;
    legacy_reference: string | null;
    lot_number: string | null;
    tax_declaration_number: string | null;
    property_location: string | null;
    remarks: string | null;
};

const options = (choices: Choice[]) =>
    choices.map(({ id, name }) => ({ value: String(id), label: name }));

export default function CorrectDocument({
    document: entry,
    document_types,
    categories,
    today,
}: {
    document: Details;
    document_types: Choice[];
    categories: Choice[];
    today: string;
}) {
    const form = useForm({
        version: entry.version,
        subject: entry.subject,
        origin: entry.origin,
        sender: entry.sender ?? '',
        document_type_id: String(entry.document_type_id),
        processing_category_id: String(entry.processing_category_id),
        priority: entry.priority,
        received_on: entry.received_on,
        legacy_reference: entry.legacy_reference ?? '',
        lot_number: entry.lot_number ?? '',
        tax_declaration_number: entry.tax_declaration_number ?? '',
        property_location: entry.property_location ?? '',
        remarks: entry.remarks ?? '',
        reason: '',
    });
    const { data, errors, processing, setData } = form;

    return (
        <>
            <Head title={`Correct ${entry.tracking_number}`} />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <Link
                        href={show(entry.id)}
                        className="text-sm text-muted-foreground underline underline-offset-4"
                    >
                        {entry.tracking_number}
                    </Link>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        Correct details
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        The document history keeps the old values, the new
                        values, and your reason.
                    </p>
                </header>
                <InputError message={errors.version} role="alert" />
                <form
                    className="space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.patch(update.url(entry.id), {
                            preserveScroll: true,
                        });
                    }}
                >
                    <Card>
                        <CardHeader>
                            <CardTitle>Document details</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <TextField
                                id="subject"
                                label="Subject"
                                className="sm:col-span-2"
                                value={data.subject}
                                onChange={(value) => setData('subject', value)}
                                error={errors.subject}
                                maxLength={255}
                                required
                            />
                            <RegisterSelect
                                id="origin"
                                label="Origin"
                                value={data.origin}
                                onChange={(value) => setData('origin', value)}
                                choices={[
                                    {
                                        value: 'incoming',
                                        label: 'Incoming from outside the LGU',
                                    },
                                    {
                                        value: 'internal',
                                        label: 'Prepared within the LGU',
                                    },
                                ]}
                                error={errors.origin}
                                required
                            />
                            {data.origin === 'incoming' && (
                                <TextField
                                    id="sender"
                                    label="Sender or client"
                                    value={data.sender}
                                    onChange={(value) =>
                                        setData('sender', value)
                                    }
                                    error={errors.sender}
                                    maxLength={255}
                                    required
                                />
                            )}
                            <RegisterSelect
                                id="document-type"
                                label="Document type"
                                value={data.document_type_id}
                                onChange={(value) =>
                                    setData('document_type_id', value)
                                }
                                choices={options(document_types)}
                                error={errors.document_type_id}
                                required
                            />
                            <RegisterSelect
                                id="priority"
                                label="Priority"
                                value={data.priority}
                                onChange={(value) => setData('priority', value)}
                                choices={[
                                    { value: 'normal', label: 'Normal' },
                                    { value: 'urgent', label: 'Urgent' },
                                ]}
                                error={errors.priority}
                                required
                            />
                            <TextField
                                id="received_on"
                                label="Received date"
                                type="date"
                                max={today}
                                value={data.received_on}
                                onChange={(value) =>
                                    setData('received_on', value)
                                }
                                error={errors.received_on}
                                required
                            />
                            <RegisterSelect
                                id="processing-category"
                                label="Processing category"
                                value={data.processing_category_id}
                                onChange={(value) =>
                                    setData('processing_category_id', value)
                                }
                                choices={options(categories)}
                                error={errors.processing_category_id}
                                required
                            />
                            <p className="rounded-md border bg-muted/50 p-3 text-sm sm:col-span-2">
                                The due date stays {registerDate(entry.due_on)}{' '}
                                if you change the received date or category. An
                                Office Admin or the System Admin can adjust it
                                from the document page.
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>References and remarks</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            {(
                                [
                                    [
                                        'legacy_reference',
                                        'Legacy or outside reference',
                                        100,
                                    ],
                                    ['lot_number', 'Lot number', 100],
                                    [
                                        'tax_declaration_number',
                                        'Tax declaration number',
                                        100,
                                    ],
                                    [
                                        'property_location',
                                        'Property location',
                                        255,
                                    ],
                                ] as const
                            ).map(([field, label, maxLength]) => (
                                <TextField
                                    key={field}
                                    id={field}
                                    label={`${label} (optional)`}
                                    value={data[field]}
                                    onChange={(value) => setData(field, value)}
                                    error={errors[field]}
                                    maxLength={maxLength}
                                />
                            ))}
                            <TextField
                                id="remarks"
                                label="Remarks (optional)"
                                className="sm:col-span-2"
                                rows={3}
                                maxLength={2000}
                                value={data.remarks}
                                onChange={(value) => setData('remarks', value)}
                                error={errors.remarks}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent>
                            <TextField
                                id="reason"
                                label="Reason for the correction"
                                rows={2}
                                maxLength={500}
                                value={data.reason}
                                onChange={(value) => setData('reason', value)}
                                error={errors.reason}
                                required
                            />
                        </CardContent>
                    </Card>
                    <div className="flex flex-wrap gap-3">
                        <Button type="submit" disabled={processing}>
                            <Save aria-hidden="true" />{' '}
                            {processing ? 'Saving…' : 'Save correction'}
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={show(entry.id)}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

CorrectDocument.layout = {
    breadcrumbs: [{ title: 'Document Register', href: index() }],
};
