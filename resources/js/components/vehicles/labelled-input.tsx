import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/**
 * A labelled input with its hint and its error. The id comes from the form and the name, so it is unique in the page.
 */
export function LabelledInput({
    form,
    name,
    label,
    optional = false,
    hint,
    error,
    ...input
}: Omit<ComponentProps<typeof Input>, 'form'> & {
    form: string;
    name: string;
    label: string;
    optional?: boolean;
    hint?: string;
    error?: string;
}) {
    const id = `${form}-${name}`;

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>
                {label}{' '}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        (opcional)
                    </span>
                )}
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
