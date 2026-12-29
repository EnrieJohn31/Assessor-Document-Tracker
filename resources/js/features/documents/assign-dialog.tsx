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
import type { Choice } from '@/features/documents/register';
import { RegisterSelect } from '@/features/documents/register-select';
import { assign } from '@/routes/documents';

export function AssignDialog({
    entry,
    assignees,
    onClose,
}: {
    entry: { id: number; version: number; assignee: string | null };
    assignees: Choice[];
    onClose: () => void;
}) {
    const form = useForm({
        version: entry.version,
        assigned_to: '',
        note: '',
    });
    const reassigning = entry.assignee !== null;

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
                        form.patch(assign.url(entry.id), {
                            preserveScroll: true,
                            onSuccess: onClose,
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>
                            {reassigning
                                ? 'Reassign document'
                                : 'Assign document'}
                        </DialogTitle>
                        <DialogDescription>
                            {reassigning
                                ? `Assigned to ${entry.assignee}. Your office keeps the document, and the change and note appear in its history.`
                                : 'Choose who in your office will work on this document.'}
                        </DialogDescription>
                    </DialogHeader>
                    <InputError message={form.errors.version} role="alert" />
                    <RegisterSelect
                        id="assign-to"
                        label="Assign to"
                        value={form.data.assigned_to}
                        onChange={(value) => form.setData('assigned_to', value)}
                        choices={assignees.map(({ id, name }) => ({
                            value: String(id),
                            label: name,
                        }))}
                        placeholder="Choose a staff member"
                        error={form.errors.assigned_to}
                        required
                    />
                    <TextField
                        id="assign-note"
                        label={reassigning ? 'Note' : 'Note (optional)'}
                        rows={3}
                        maxLength={1000}
                        value={form.data.note}
                        onChange={(value) => form.setData('note', value)}
                        error={form.errors.note}
                        required={reassigning}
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
                            {form.processing
                                ? 'Saving…'
                                : reassigning
                                  ? 'Reassign'
                                  : 'Assign'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
