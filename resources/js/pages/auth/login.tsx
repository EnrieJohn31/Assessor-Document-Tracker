import { Form, Head } from '@inertiajs/react';
import { CircleHelp } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

export default function Login({ status }: { status?: string }) {
    return (
        <Card className="staff-access__card">
            <Head title="Staff sign-in" />

            <CardHeader className="gap-2">
                <h1 className="staff-access__title">Staff sign-in</h1>
                <CardDescription className="staff-access__description">
                    Use the username issued by your office.
                </CardDescription>
            </CardHeader>

            <CardContent>
                {status && (
                    <p role="status" className="mb-5 text-sm text-emerald-800">
                        {status}
                    </p>
                )}

                <Form
                    {...store.form()}
                    resetOnError={['password']}
                    resetOnSuccess={['password']}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label
                                    className="staff-access__label"
                                    htmlFor="username"
                                >
                                    Username
                                </Label>
                                <Input
                                    className="staff-access__input"
                                    id="username"
                                    name="username"
                                    autoComplete="username"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    maxLength={64}
                                    placeholder="Enter your username"
                                    required
                                    aria-invalid={!!errors.username}
                                    aria-describedby={
                                        errors.username
                                            ? 'username-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="username-error"
                                    role="alert"
                                    message={errors.username}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label
                                    className="staff-access__label"
                                    htmlFor="password"
                                >
                                    Password
                                </Label>
                                <PasswordInput
                                    className="staff-access__input"
                                    id="password"
                                    name="password"
                                    autoComplete="current-password"
                                    placeholder="Enter your password"
                                    required
                                    aria-invalid={!!errors.password}
                                    aria-describedby={
                                        errors.password
                                            ? 'password-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="password-error"
                                    role="alert"
                                    message={errors.password}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="staff-access__submit mt-1"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                {processing ? 'Signing in…' : 'Sign in'}
                            </Button>
                        </>
                    )}
                </Form>

                <div className="staff-access__help mt-6 flex items-start gap-2.5 pt-5">
                    <CircleHelp className="mt-0.5 size-4" aria-hidden="true" />
                    <p>
                        For account access or a password reset, contact your
                        Office Administrator.
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}
