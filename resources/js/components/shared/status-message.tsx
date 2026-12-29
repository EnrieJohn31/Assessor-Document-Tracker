export function StatusMessage({ message }: { message: string | null }) {
    return message ? (
        <p
            role="status"
            className="rounded-md border bg-muted px-4 py-3 text-sm"
        >
            {message}
        </p>
    ) : null;
}
