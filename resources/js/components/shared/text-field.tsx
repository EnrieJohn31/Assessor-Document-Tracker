import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = Omit<ComponentProps<'input'>, 'onChange' | 'value'> & {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    rows?: number;
};

/** A labelled input with its error. Pass rows for a multi-line field. */
export function TextField({
    id,
    label,
    value,
    onChange,
    error,
    rows,
    className,
    required,
    maxLength,
    ...input
}: Props) {
    const shared = {
        id,
        value,
        required,
        maxLength,
        'aria-invalid': !!error,
        'aria-describedby': error ? id + '-error' : undefined,
    };

    return (
        <div className={`grid content-start gap-2 ${className ?? ''}`}>
            <Label htmlFor={id}>{label}</Label>
            {rows ? (
                <textarea
                    {...shared}
                    rows={rows}
                    onChange={(event) => onChange(event.target.value)}
                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            ) : (
                <Input
                    {...input}
                    {...shared}
                    onChange={(event) => onChange(event.target.value)}
                />
            )}
            <InputError id={id + '-error'} message={error} />
        </div>
    );
}
