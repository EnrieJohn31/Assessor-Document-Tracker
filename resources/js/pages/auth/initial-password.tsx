import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { update } from '@/routes/password/initial';

export default function InitialPassword() {
    return (
        <Card className="staff-access__card">
            <Head title="Set your password" />

            <CardHeader className="gap-2">
                <h1 className="staff-access__title">Set your password</h1>
                <CardDescription className="staff-access__description">
                    Replace your temporary password to access the tracker.
                </CardDescription>
            </CardHeader>

            <CardContent>
                <Form {...update.form()} resetOnSuccess className="grid gap-5">
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label
                                    className="staff-access__label"
                                    htmlFor="new-password"
                                >
                                    New password
                                </Label>
                                <PasswordInput
                                    className="staff-access__input"
                                    id="new-password"
                                    name="password"
                                    autoComplete="new-password"
                                    minLength={10}
                                    maxLength={72}
                                    required
                                    aria-invalid={!!errors.password}
                                    aria-describedby={
                                        errors.password
                                            ? 'password-guidance new-password-error'
                                            : 'password-guidance'
                                    }
                                />
                                <p
                                    className="staff-access__description text-sm"
                                    id="password-guidance"
                                >
                                    Use at least 10 characters.
                                </p>
                                <InputError
                                    id="new-password-error"
                                    role="alert"
                                    message={errors.password}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label
                                    className="staff-access__label"
                                    htmlFor="password-confirmation"
                                >
                                    Confirm new password
                                </Label>
                                <PasswordInput
                                    className="staff-access__input"
                                    id="password-confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                    aria-invalid={
                                        !!errors.password_confirmation
                                    }
                                    aria-describedby={
                                        errors.password_confirmation
                                            ? 'password-confirmation-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="password-confirmation-error"
                                    role="alert"
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="staff-access__submit mt-1"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {processing ? 'Saving…' : 'Save and continue'}
                            </Button>
                        </>
                    )}
                </Form>

                <Link
                    href={logout()}
                    as="button"
                    className="staff-access__description mt-4 cursor-pointer rounded-sm text-sm underline underline-offset-4"
                >
                    Sign out
                </Link>
            </CardContent>
        </Card>
    );
}
