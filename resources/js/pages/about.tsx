import { Head } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { about } from '@/routes';

const developers = [
    { name: 'Vicente Enrilito', role: 'Head Developer' },
    { name: 'Enrie John Edem', role: 'Programmer' },
];

export default function About() {
    return (
        <>
            <Head title="About" />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
                <header className="flex items-center gap-4 border-b pb-5">
                    <AppLogoIcon className="size-16 shrink-0" />
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            About
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            The Cortes Document Tracker records the documents
                            handled by the offices of the Municipality of
                            Cortes, which office has each one, and when it is
                            due.
                        </p>
                    </div>
                </header>
                <section aria-labelledby="developers-title">
                    <Card className="gap-4">
                        <CardHeader>
                            <h2
                                id="developers-title"
                                className="text-lg font-semibold"
                            >
                                Developers
                            </h2>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y">
                                {developers.map(({ name, role }) => (
                                    <li
                                        key={name}
                                        className="py-3 first:pt-0 last:pb-0"
                                    >
                                        <p className="font-medium">{name}</p>
                                        <p className="text-sm text-muted-foreground">
                                            {role}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </section>
            </div>
        </>
    );
}

About.layout = {
    breadcrumbs: [{ title: 'About', href: about() }],
};
