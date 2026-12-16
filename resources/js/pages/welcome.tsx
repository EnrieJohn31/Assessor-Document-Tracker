import { Head, Link } from '@inertiajs/react';
import { buttonVariants } from '@/components/ui/button';
import { login } from '@/routes';

export default function Welcome() {
    return (
        <main className="mx-auto flex min-h-screen max-w-3xl flex-col items-start justify-center gap-5 p-8">
            <Head title="Cortes Document Tracker" />
            <h1 className="text-3xl font-semibold">Cortes Document Tracker</h1>
            <p className="text-muted-foreground">
                Municipality of Cortes, Bohol
            </p>
            <Link href={login()} className={buttonVariants()}>
                Staff sign-in
            </Link>
        </main>
    );
}
