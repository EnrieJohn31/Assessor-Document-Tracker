import { Head, Link, router, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { requestCredentials } from '@/features/staff/credentials';
import type { Credentials } from '@/features/staff/credentials';
import type { OfficeChoice, StaffAccount } from '@/features/staff/types';
import {
    index,
    reset,
    status as accountStatus,
    store,
    unlock,
    update,
} from '@/routes/staff';

type Props = {
    account: StaffAccount | null;
    offices: OfficeChoice[];
    can_assign_admin: boolean;
    status: string | null;
};

export default function StaffForm({
    account,
    offices,
    can_assign_admin,
    status,
}: Props) {
    const [credentials, setCredentials] = useState<Credentials | null>(null);
    const [confirmation, setConfirmation] = useState<
        'reset' | 'suspend' | null
    >(null);
    const [working, setWorking] = useState(false);
    const [apiErrors, setApiErrors] = useState<Record<string, string>>({});
    const form = useForm({
        name: account?.name ?? '',
        username: account?.username ?? '',
        email: account?.email ?? '',
        role: account?.role ?? 'staff',
        office_id:
            account?.office_id ?? (offices.length === 1 ? offices[0].id : null),
        section_id:
            offices
                .flatMap(({ sections }) => sections)
                .find(({ id }) => id === account?.section_id)?.id ?? null,
    });
    const office = offices.find(({ id }) => id === form.data.office_id);
    const errors = { ...form.errors, ...apiErrors } as Record<string, string>;
    const busy = working || form.processing;
    const title = account ? 'Manage staff account' : 'Add staff';

    async function issuePassword(url: string, data?: object) {
        setWorking(true);
        setApiErrors({});

        try {
            const result = await requestCredentials(url, data);

            if (result.credentials) {
                setCredentials(result.credentials);
                setConfirmation(null);

                if (account) {
                    router.reload({ only: ['account'] });
                }
            } else {
                setApiErrors(result.errors);
                setConfirmation(null);
            }
        } catch {
            setApiErrors({
                profile:
                    'Connection lost. Refresh the staff list to check whether the action completed.',
            });
            setConfirmation(null);
        } finally {
            setWorking(false);
        }
    }

    function setActive(active: boolean) {
        if (!account) {
            return;
        }

        setConfirmation(null);
        setWorking(true);
        router.patch(
            accountStatus.url(account.id),
            { is_active: active },
            {
                preserveScroll: true,
                onFinish: () => setWorking(false),
            },
        );
    }

    function closeCredentials() {
        setCredentials(null);

        if (!account) {
            router.visit(index.url());
        }
    }

    return (
        <>
            <Head title={title} />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="border-b pb-5">
                    <Link
                        href={index()}
                        className="text-sm text-muted-foreground underline underline-offset-4"
                    >
                        Staff Administration
                    </Link>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    {account && (
                        <p className="mt-2 text-sm text-muted-foreground">
                            {account.name} · {account.username}
                        </p>
                    )}
                </header>
                {status && (
                    <p
                        role="status"
                        className="rounded-md border bg-muted px-4 py-3 text-sm"
                    >
                        {status}
                    </p>
                )}
                <InputError message={errors.profile} role="alert" />

                <Card>
                    <CardHeader>
                        <CardTitle>Account and office assignment</CardTitle>
                        <CardDescription>
                            {account
                                ? 'Changes to an account end its existing sessions.'
                                : 'The staff member will receive a temporary password after the account is created.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            className="grid gap-5 sm:grid-cols-2"
                            onSubmit={(event) => {
                                event.preventDefault();

                                if (account) {
                                    form.transform(
                                        ({
                                            name,
                                            email,
                                            role,
                                            office_id,
                                            section_id,
                                        }) => ({
                                            name,
                                            email,
                                            role,
                                            office_id,
                                            section_id,
                                        }),
                                    );
                                    form.patch(update.url(account.id), {
                                        preserveScroll: true,
                                    });
                                } else {
                                    void issuePassword(store.url(), form.data);
                                }
                            }}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="staff-name">Full name</Label>
                                <Input
                                    id="staff-name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    required
                                    aria-invalid={!!errors.name}
                                    aria-describedby={
                                        errors.name
                                            ? 'staff-name-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="staff-name-error"
                                    message={errors.name}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="staff-username">Username</Label>
                                <Input
                                    id="staff-username"
                                    value={form.data.username}
                                    onChange={(event) =>
                                        form.setData(
                                            'username',
                                            event.target.value,
                                        )
                                    }
                                    readOnly={!!account}
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    required
                                    aria-invalid={!!errors.username}
                                    aria-describedby={
                                        errors.username
                                            ? 'staff-username-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="staff-username-error"
                                    message={errors.username}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="staff-email">
                                    Contact email (optional)
                                </Label>
                                <Input
                                    id="staff-email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={!!errors.email}
                                    aria-describedby={
                                        errors.email
                                            ? 'staff-email-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="staff-email-error"
                                    message={errors.email}
                                />
                            </div>
                            {can_assign_admin && (
                                <div className="grid gap-2">
                                    <Label htmlFor="staff-role">Role</Label>
                                    <Select
                                        value={form.data.role}
                                        onValueChange={(role) => {
                                            if (
                                                role === 'office_admin' ||
                                                role === 'staff'
                                            ) {
                                                form.setData('role', role);
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="staff-role"
                                            className="w-full"
                                            aria-invalid={!!errors.role}
                                            aria-describedby={
                                                errors.role
                                                    ? 'staff-role-error'
                                                    : undefined
                                            }
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="staff">
                                                Staff
                                            </SelectItem>
                                            <SelectItem value="office_admin">
                                                Office Admin
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        id="staff-role-error"
                                        message={errors.role}
                                    />
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="staff-office">Office</Label>
                                <Select
                                    value={office ? String(office.id) : ''}
                                    onValueChange={(id) =>
                                        form.setData({
                                            ...form.data,
                                            office_id: Number(id),
                                            section_id: null,
                                        })
                                    }
                                    disabled={!can_assign_admin}
                                >
                                    <SelectTrigger
                                        id="staff-office"
                                        className="w-full"
                                        aria-invalid={!!errors.office_id}
                                        aria-describedby={
                                            errors.office_id
                                                ? 'staff-office-error'
                                                : undefined
                                        }
                                    >
                                        <SelectValue placeholder="Choose an office" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {offices.map((choice) => (
                                            <SelectItem
                                                key={choice.id}
                                                value={String(choice.id)}
                                            >
                                                {choice.code} · {choice.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="staff-office-error"
                                    message={errors.office_id}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="staff-section">
                                    Section (optional)
                                </Label>
                                <Select
                                    value={
                                        office?.sections.some(
                                            ({ id }) =>
                                                id === form.data.section_id,
                                        )
                                            ? String(form.data.section_id)
                                            : 'none'
                                    }
                                    onValueChange={(id) =>
                                        form.setData(
                                            'section_id',
                                            id === 'none' ? null : Number(id),
                                        )
                                    }
                                    disabled={!office?.sections.length}
                                >
                                    <SelectTrigger
                                        id="staff-section"
                                        className="w-full"
                                        aria-invalid={!!errors.section_id}
                                        aria-describedby={
                                            errors.section_id
                                                ? 'staff-section-error'
                                                : undefined
                                        }
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            No section
                                        </SelectItem>
                                        {office?.sections.map((section) => (
                                            <SelectItem
                                                key={section.id}
                                                value={String(section.id)}
                                            >
                                                {section.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="staff-section-error"
                                    message={errors.section_id}
                                />
                            </div>
                            <div className="flex flex-wrap gap-2 sm:col-span-2">
                                <Button
                                    type="submit"
                                    disabled={busy || !office}
                                >
                                    {account
                                        ? 'Save changes'
                                        : 'Create staff account'}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Back to staff</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {account && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Account access</CardTitle>
                            <CardDescription>
                                {!account.is_active
                                    ? 'Suspended'
                                    : account.is_locked
                                      ? 'Locked after failed attempts'
                                      : account.must_change_password
                                        ? 'Password change required'
                                        : 'Active'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                disabled={busy}
                                onClick={() => setConfirmation('reset')}
                            >
                                <KeyRound aria-hidden="true" /> Reset password
                            </Button>
                            {account.is_active ? (
                                <Button
                                    variant="destructive"
                                    disabled={busy}
                                    onClick={() => setConfirmation('suspend')}
                                >
                                    Suspend account
                                </Button>
                            ) : (
                                <Button
                                    variant="outline"
                                    disabled={busy}
                                    onClick={() => setActive(true)}
                                >
                                    Reactivate account
                                </Button>
                            )}
                            {account.is_locked && (
                                <Button
                                    variant="outline"
                                    disabled={busy}
                                    onClick={() =>
                                        router.post(
                                            unlock.url(account.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Unlock account
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
            <Dialog
                open={confirmation !== null}
                onOpenChange={(open) => {
                    if (!open && !working) {
                        setConfirmation(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {confirmation === 'reset'
                                ? 'Reset this password?'
                                : 'Suspend this account?'}
                        </DialogTitle>
                        <DialogDescription>
                            {confirmation === 'reset'
                                ? 'This ends existing sessions and issues a temporary password.'
                                : 'This ends existing sessions and blocks new sign-ins.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            disabled={working}
                            onClick={() => setConfirmation(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant={
                                confirmation === 'suspend'
                                    ? 'destructive'
                                    : 'default'
                            }
                            disabled={working}
                            onClick={() => {
                                if (confirmation === 'reset' && account) {
                                    void issuePassword(reset.url(account.id));
                                }

                                if (confirmation === 'suspend') {
                                    setActive(false);
                                }
                            }}
                        >
                            {confirmation === 'reset'
                                ? 'Issue temporary password'
                                : 'Suspend account'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
            <Dialog
                open={credentials !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        closeCredentials();
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Temporary password</DialogTitle>
                        <DialogDescription>
                            Give these credentials directly to the staff member.
                            The password is shown once and must be changed at
                            sign-in.
                        </DialogDescription>
                    </DialogHeader>
                    <dl className="space-y-3 text-sm">
                        <div>
                            <dt className="text-muted-foreground">Username</dt>
                            <dd className="font-medium">
                                {credentials?.username}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Temporary password
                            </dt>
                            <dd className="mt-1 rounded-md border bg-muted p-3 font-mono break-all select-all">
                                {credentials?.temporary_password}
                            </dd>
                        </div>
                    </dl>
                    <DialogFooter>
                        <Button onClick={closeCredentials}>Done</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

StaffForm.layout = {
    breadcrumbs: [{ title: 'Staff Administration', href: index() }],
};
