import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export function RegisterSelect({
    id,
    label,
    value,
    onChange,
    choices,
    placeholder,
    error,
    required,
    disabled,
}: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    choices: { value: string; label: string }[];
    placeholder?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Select
                value={value || (required ? '' : 'none')}
                onValueChange={(choice) =>
                    onChange(choice === 'none' ? '' : choice)
                }
                required={required}
                disabled={disabled}
            >
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={!!error}
                    aria-describedby={error ? id + '-error' : undefined}
                >
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    {!required && (
                        <SelectItem value="none">
                            {placeholder ?? 'None'}
                        </SelectItem>
                    )}
                    {choices.map((choice) => (
                        <SelectItem key={choice.value} value={choice.value}>
                            {choice.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError id={id + '-error'} message={error} />
        </div>
    );
}
