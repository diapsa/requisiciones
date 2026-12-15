import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/**
 * A labelled input with its hint and its error, marked with an asterisk when it is required. The id comes from the form and the name, so it is unique in the page.
 */
export function LabelledInput({
    form,
    name,
    label,
    hint,
    error,
    ...input
}: Omit<ComponentProps<typeof Input>, 'form'> & {
    form: string;
    name: string;
    label: string;
    hint?: string;
    error?: string;
}) {
    const id = `${form}-${name}`;

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id} required={input.required}>
                {label}
            </Label>
            <Input
                id={id}
                name={name}
                autoComplete="off"
                aria-invalid={Boolean(error)}
                aria-describedby={error ? `${id}-error` : undefined}
                {...input}
            />
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
