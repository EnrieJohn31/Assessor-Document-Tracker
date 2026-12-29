import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { TextField } from '@/components/shared/text-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { RegisterSelect } from '@/features/documents/register-select';
import { outcomeLabel } from '@/features/routing/types';
import type { Routing, RoutingAction } from '@/features/routing/types';
import { store } from '@/routes/routing';

const content: Record<
    RoutingAction,
    { title: string; description: string; submit: string }
> = {
    forward: {
        title: 'Forward document',
        description:
            'Your office stays responsible until the other office confirms it has the paper.',
        submit: 'Forward',
    },
    receive: {
        title: 'Receive this document?',
        description:
            'Confirm only when you have the paper. Your office becomes responsible for it.',
        submit: 'Receive',
    },
    recall: {
        title: 'Recall this document?',
        description:
            'Confirm only when you have the paper back. The other office will no longer see this document in its list.',
        submit: 'Recall',
    },
    return: {
        title: 'Return document',
        description:
            'Choose every reason that applies, then send the paper back. The office confirms once it has the paper.',
        submit: 'Return',
    },
    acknowledge: {
        title: 'Confirm the return?',
        description:
            'Confirm only when you have the paper back. You can then correct it and forward it again.',
        submit: 'Confirm return',
    },
    complete: {
        title: 'Complete document',
        description:
            'This finishes the document and closes its record. It cannot be reopened.',
        submit: 'Complete',
    },
};

export function RoutingDialog({
    action,
    documentId,
    version,
    routing,
    onClose,
}: {
    action: RoutingAction;
    documentId: number;
    version: number;
    routing: Routing;
    onClose: () => void;
}) {
    const form = useForm<{
        version: number;
        office_id: string;
        reasons: number[];
        outcome: string;
        note: string;
    }>({ version, office_id: '', reasons: [], outcome: '', note: '' });
    const { data, errors, processing } = form;
    const { title, description, submit } = content[action];
    const heading =
        action === 'return' && routing.return_to
            ? `Return to ${routing.return_to}`
            : title;

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !processing) {
                    onClose();
                }
            }}
        >
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <form
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(store.url({ document: documentId, action }), {
                            preserveScroll: true,
                            onSuccess: onClose,
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{heading}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    <InputError message={errors.version} role="alert" />
                    {action === 'forward' && (
                        <RegisterSelect
                            id="routing-office"
                            label="Send to"
                            value={data.office_id}
                            onChange={(value) =>
                                form.setData('office_id', value)
                            }
                            choices={routing.offices.map((office) => ({
                                value: String(office.id),
                                label: `${office.code} · ${office.name}`,
                            }))}
                            placeholder="Choose an office"
                            error={errors.office_id}
                            required
                        />
                    )}
                    {action === 'return' && (
                        <fieldset
                            className="grid gap-3"
                            aria-describedby="routing-reasons-error"
                        >
                            <legend className="mb-3 text-sm font-medium">
                                Reasons
                            </legend>
                            {routing.reasons.map(({ id, name }) => (
                                <div key={id} className="flex gap-2">
                                    <Checkbox
                                        id={`reason-${id}`}
                                        checked={data.reasons.includes(id)}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'reasons',
                                                checked === true
                                                    ? [...data.reasons, id]
                                                    : data.reasons.filter(
                                                          (reason) =>
                                                              reason !== id,
                                                      ),
                                            )
                                        }
                                    />
                                    <Label htmlFor={`reason-${id}`}>
                                        {name}
                                    </Label>
                                </div>
                            ))}
                            <InputError
                                id="routing-reasons-error"
                                message={errors.reasons}
                            />
                        </fieldset>
                    )}
                    {action === 'complete' && (
                        <RegisterSelect
                            id="routing-outcome"
                            label="Outcome"
                            value={data.outcome}
                            onChange={(value) => form.setData('outcome', value)}
                            choices={Object.entries(outcomeLabel).map(
                                ([value, label]) => ({ value, label }),
                            )}
                            placeholder="Choose an outcome"
                            error={errors.outcome}
                            required
                        />
                    )}
                    {['forward', 'return', 'complete'].includes(action) && (
                        <TextField
                            id="routing-note"
                            label="Note (optional)"
                            rows={3}
                            maxLength={1000}
                            value={data.note}
                            onChange={(value) => form.setData('note', value)}
                            error={errors.note}
                        />
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={processing}
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : submit}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
