import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/documents';
import '../../../css/document-label.css';

export default function DocumentLabel({
    document_id,
    tracking_number,
    qr_image,
}: {
    document_id: number;
    tracking_number: string;
    qr_image: string;
}) {
    return (
        <main className="document-label-page mx-auto max-w-md space-y-6 p-6 sm:pt-14">
            <Head title={`QR label · ${tracking_number}`} />
            <header className="print:hidden">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Print QR label
                </h1>
                <p className="mt-2 text-sm text-muted-foreground">
                    Print at actual size. Use the same label whenever you
                    reprint this document.
                </p>
            </header>
            <section
                className="document-label mx-auto flex w-fit flex-col items-center gap-2 rounded-md border bg-white p-4 text-center text-black"
                aria-label="Printable QR label"
            >
                <img
                    className="document-label-image block size-40"
                    width={160}
                    height={160}
                    src={qr_image}
                    alt={`Scan the document QR for ${tracking_number}`}
                />
                <p className="font-mono text-sm font-semibold">
                    {tracking_number}
                </p>
            </section>
            <div className="flex flex-wrap justify-center gap-3 print:hidden">
                <Button onClick={() => window.print()}>
                    <Printer aria-hidden="true" /> Print label
                </Button>
                <Button variant="outline" asChild>
                    <Link href={show(document_id)}>Back to document</Link>
                </Button>
            </div>
        </main>
    );
}
