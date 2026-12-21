import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarDays, Save } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { registerDate } from '@/features/documents/register';
import type { Choice, Office } from '@/features/documents/register';
import { RegisterSelect } from '@/features/documents/register-select';
import { create, index, preview, store } from '@/routes/documents';

const options = (choices: Choice[]) =>
    choices.map(({ id, name }) => ({ value: String(id), label: name }));

export default function LogDocument(props: {
    offices: Office[];
    assignees: Record<string, Choice[]>;
    document_types: Choice[];
    categories: (Choice & { working_days: number })[];
    all_offices: boolean;
    today: string;
    submission_key: string;
}) {
    const form = useForm({
        submission_key: props.submission_key,
        office_id: props.all_offices ? '' : String(props.offices[0]?.id ?? ''),
        received_on: props.today,
        origin: 'incoming',
        sender: '',
        subject: '',
        document_type_id: '',
        processing_category_id: '',
        priority: 'normal',
        section_id: '',
        assigned_to: '',
        legacy_reference: '',
        lot_number: '',
        tax_declaration_number: '',
        property_location: '',
        remarks: '',
    });
    const { data, errors, processing, setData } = form;
    const { received_on, processing_category_id } = data;
    const previewKey = received_on + '/' + processing_category_id;
    const [deadline, setDeadline] = useState<{ key: string; due?: string }>({
        key: '',
    });
    const selectedOffice = props.offices.find(
        ({ id }) => String(id) === data.office_id,
    );
    const assignees = props.assignees[data.office_id] ?? [];

    useEffect(() => {
        if (!received_on || !processing_category_id) {
            return;
        }

        const controller = new AbortController();
        const params = new URLSearchParams({
            received_on,
            processing_category_id,
        });
        void fetch(preview.url() + '?' + params, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => {
                if (!response.ok || response.redirected) {
                    throw new Error('Preview unavailable');
                }

                const result: { due_on: string } = await response.json();
                setDeadline({ key: previewKey, due: result.due_on });
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setDeadline({ key: previewKey });
                }
            });

        return () => controller.abort();
    }, [previewKey, received_on, processing_category_id]);

    function changeOffice(value: string) {
        setData((current) => ({
            ...current,
            office_id: value,
            section_id: '',
            assigned_to: '',
        }));
    }

    return (
        <>
            <Head title="Log document" />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Log document
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Register the document before routing it. The system
                        assigns a tracking number when you save.
                    </p>
                </header>
                <InputError message={errors.submission_key} role="alert" />
                <form
                    className="space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(store.url(), { preserveScroll: true });
                    }}
                >
                    <Card>
                        <CardHeader>
                            <CardTitle>Document details</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="subject">Subject</Label>
                                <Input
                                    id="subject"
                                    value={data.subject}
                                    onChange={(event) =>
                                        setData('subject', event.target.value)
                                    }
                                    required
                                    maxLength={255}
                                    aria-invalid={!!errors.subject}
                                    aria-describedby={
                                        errors.subject
                                            ? 'subject-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="subject-error"
                                    message={errors.subject}
                                />
                            </div>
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
                            <div className="grid gap-2">
                                <Label htmlFor="received_on">
                                    Received date
                                </Label>
                                <Input
                                    id="received_on"
                                    type="date"
                                    value={received_on}
                                    max={props.today}
                                    onChange={(event) =>
                                        setData(
                                            'received_on',
                                            event.target.value,
                                        )
                                    }
                                    required
                                    aria-invalid={!!errors.received_on}
                                    aria-describedby={
                                        errors.received_on
                                            ? 'received-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="received-error"
                                    message={errors.received_on}
                                />
                            </div>
                            {data.origin === 'incoming' && (
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="sender">
                                        Sender or client
                                    </Label>
                                    <Input
                                        id="sender"
                                        value={data.sender}
                                        onChange={(event) =>
                                            setData(
                                                'sender',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        maxLength={255}
                                        aria-invalid={!!errors.sender}
                                        aria-describedby={
                                            errors.sender
                                                ? 'sender-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="sender-error"
                                        message={errors.sender}
                                    />
                                </div>
                            )}
                            <RegisterSelect
                                id="document-type"
                                label="Document type"
                                value={data.document_type_id}
                                onChange={(value) =>
                                    setData('document_type_id', value)
                                }
                                choices={options(props.document_types)}
                                placeholder="Choose document type"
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
                            <RegisterSelect
                                id="processing-category"
                                label="Processing category"
                                value={processing_category_id}
                                onChange={(value) =>
                                    setData('processing_category_id', value)
                                }
                                choices={props.categories.map((entry) => ({
                                    value: String(entry.id),
                                    label: `${entry.name} · ${entry.working_days} working days`,
                                }))}
                                placeholder="Choose processing category"
                                error={errors.processing_category_id}
                                required
                            />
                            <div
                                aria-live="polite"
                                className="flex items-start gap-3 rounded-md border bg-muted/50 p-3 text-sm"
                            >
                                <CalendarDays
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <div>
                                    <p className="font-medium">Due date</p>
                                    <p className="mt-1 text-muted-foreground">
                                        {!received_on || !processing_category_id
                                            ? 'Choose a received date and category.'
                                            : deadline.key !== previewKey
                                              ? 'Calculating…'
                                              : deadline.due
                                                ? registerDate(deadline.due)
                                                : 'Preview unavailable. The date is calculated when you save.'}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Office and assignment</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            {props.all_offices ? (
                                <RegisterSelect
                                    id="logging-office"
                                    label="Logging office"
                                    value={data.office_id}
                                    onChange={changeOffice}
                                    choices={options(props.offices)}
                                    placeholder="Choose logging office"
                                    error={errors.office_id}
                                    required
                                />
                            ) : (
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="logging-office">
                                        Logging office
                                    </Label>
                                    <Input
                                        id="logging-office"
                                        readOnly
                                        value={selectedOffice?.name ?? ''}
                                    />
                                    <InputError message={errors.office_id} />
                                </div>
                            )}
                            <RegisterSelect
                                id="section"
                                label="Section (optional)"
                                value={data.section_id}
                                onChange={(value) =>
                                    setData('section_id', value)
                                }
                                choices={options(
                                    selectedOffice?.sections ?? [],
                                )}
                                placeholder="No section"
                                disabled={!selectedOffice?.sections.length}
                                error={errors.section_id}
                            />
                            <RegisterSelect
                                id="assignee"
                                label="Assign to (optional)"
                                value={data.assigned_to}
                                onChange={(value) =>
                                    setData('assigned_to', value)
                                }
                                choices={options(assignees)}
                                placeholder="Unassigned"
                                disabled={assignees.length === 0}
                                error={errors.assigned_to}
                            />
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
                                <div key={field} className="grid gap-2">
                                    <Label htmlFor={field}>
                                        {label} (optional)
                                    </Label>
                                    <Input
                                        id={field}
                                        value={data[field]}
                                        onChange={(event) =>
                                            setData(field, event.target.value)
                                        }
                                        maxLength={maxLength}
                                        aria-invalid={!!errors[field]}
                                        aria-describedby={
                                            errors[field]
                                                ? field + '-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id={field + '-error'}
                                        message={errors[field]}
                                    />
                                </div>
                            ))}
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="remarks">
                                    Remarks (optional)
                                </Label>
                                <textarea
                                    id="remarks"
                                    rows={3}
                                    maxLength={2000}
                                    value={data.remarks}
                                    onChange={(event) =>
                                        setData('remarks', event.target.value)
                                    }
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    aria-invalid={!!errors.remarks}
                                    aria-describedby={
                                        errors.remarks
                                            ? 'remarks-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="remarks-error"
                                    message={errors.remarks}
                                />
                            </div>
                        </CardContent>
                    </Card>
                    <div className="flex flex-wrap gap-3">
                        <Button type="submit" disabled={processing}>
                            <Save aria-hidden="true" />{' '}
                            {processing ? 'Saving…' : 'Save document'}
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={index()}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

LogDocument.layout = {
    breadcrumbs: [
        { title: 'Document Register', href: index() },
        { title: 'Log document', href: create() },
    ],
};
