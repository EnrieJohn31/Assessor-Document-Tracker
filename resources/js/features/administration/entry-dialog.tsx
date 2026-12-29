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
import type { Choice } from '@/features/documents/register';
import { RegisterSelect } from '@/features/documents/register-select';

type Values = {
    code?: string;
    name: string;
    office_id?: string;
    working_days?: string;
    is_active?: boolean;
};

/** The fields shown are the keys present in values. */
export type Entry = {
    title: string;
    description: string;
    method: 'post' | 'patch';
    url: string;
    values: Values;
    offices?: Choice[];
};

export function EntryDialog({
    entry,
    onClose,
}: {
    entry: Entry;
    onClose: () => void;
}) {
    const form = useForm<Values>(entry.values);
    const { data, errors, processing } = form;

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !processing) {
                    onClose();
                }
            }}
        >
            <DialogContent>
                <form
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(entry.method, entry.url, {
                            preserveScroll: true,
                            onSuccess: onClose,
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{entry.title}</DialogTitle>
                        <DialogDescription>
                            {entry.description}
                        </DialogDescription>
                    </DialogHeader>
                    {data.code !== undefined && (
                        <TextField
                            id="entry-code"
                            label="Code"
                            value={data.code}
                            onChange={(value) => form.setData('code', value)}
                            error={errors.code}
                            autoCapitalize="characters"
                            spellCheck={false}
                            maxLength={32}
                            required
                        />
                    )}
                    <TextField
                        id="entry-name"
                        label="Name"
                        value={data.name}
                        onChange={(value) => form.setData('name', value)}
                        error={errors.name}
                        maxLength={255}
                        required
                    />
                    {data.office_id !== undefined && (
                        <RegisterSelect
                            id="entry-office"
                            label="Offered to"
                            value={data.office_id}
                            onChange={(value) =>
                                form.setData('office_id', value)
                            }
                            placeholder="All offices"
                            choices={(entry.offices ?? []).map(
                                ({ id, name }) => ({
                                    value: String(id),
                                    label: name,
                                }),
                            )}
                            error={errors.office_id}
                        />
                    )}
                    {data.working_days !== undefined && (
                        <TextField
                            id="entry-days"
                            label="Working days"
                            type="number"
                            min={1}
                            max={365}
                            value={data.working_days}
                            onChange={(value) =>
                                form.setData('working_days', value)
                            }
                            error={errors.working_days}
                            required
                        />
                    )}
                    {data.is_active !== undefined && (
                        <div className="grid gap-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="entry-active"
                                    checked={data.is_active}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'is_active',
                                            checked === true,
                                        )
                                    }
                                    aria-describedby="entry-active-error"
                                />
                                <Label htmlFor="entry-active">
                                    Active. Clear this to retire the entry.
                                </Label>
                            </div>
                            <InputError
                                id="entry-active-error"
                                message={errors.is_active}
                            />
                        </div>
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
                            {processing ? 'Saving…' : 'Save'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
