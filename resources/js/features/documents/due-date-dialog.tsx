import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { TextField } from '@/components/shared/text-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { registerDate } from '@/features/documents/register';
import { deadline } from '@/routes/documents';

export function DueDateDialog({
    entry,
    onClose,
}: {
    entry: {
        id: number;
        version: number;
        due_on: string;
        received_on: string;
    };
    onClose: () => void;
}) {
    const form = useForm({
        version: entry.version,
        due_on: entry.due_on,
        reason: '',
    });

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !form.processing) {
                    onClose();
                }
            }}
        >
            <DialogContent>
                <form
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.patch(deadline.url(entry.id), {
                            preserveScroll: true,
                            onSuccess: onClose,
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Adjust due date</DialogTitle>
                        <DialogDescription>
                            Currently due {registerDate(entry.due_on)}. The
                            original due date stays on record, and the change
                            and reason appear in the document history.
                        </DialogDescription>
                    </DialogHeader>
                    <InputError message={form.errors.version} role="alert" />
                    <TextField
                        id="new-due-date"
                        label="New due date"
                        type="date"
                        min={entry.received_on}
                        value={form.data.due_on}
                        onChange={(value) => form.setData('due_on', value)}
                        error={form.errors.due_on}
                        required
                    />
                    <TextField
                        id="due-date-reason"
                        label="Reason"
                        rows={3}
                        maxLength={500}
                        value={form.data.reason}
                        onChange={(value) => form.setData('reason', value)}
                        error={form.errors.reason}
                        required
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Saving…' : 'Save due date'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
