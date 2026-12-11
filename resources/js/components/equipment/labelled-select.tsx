import { useState } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { EquipmentOption } from '@/types';

/** A select item cannot have an empty value, so the choice that sends nothing uses this one. */
const NONE = 'none';

/**
 * A labelled select with its error. An optional one adds a first choice that sends nothing.
 */
export function LabelledSelect({
    form,
    name,
    label,
    options,
    defaultValue,
    emptyLabel,
    onChange,
    disabled,
    error,
}: {
    form: string;
    name: string;
    label: string;
    options: EquipmentOption[];
    defaultValue?: string;
    /** What the choice that sends nothing says; without it the select is required. */
    emptyLabel?: string;
    onChange?: (value: string) => void;
    disabled: boolean;
    error?: string;
}) {
    const id = `${form}-${name}`;
    const [value, setValue] = useState(
        defaultValue ?? (emptyLabel ? NONE : ''),
    );

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>
                {label}{' '}
                {emptyLabel && (
                    <span className="font-normal text-muted-foreground">
                        (opcional)
                    </span>
                )}
            </Label>
            <input
                type="hidden"
                name={name}
                value={value === NONE ? '' : value}
            />
            <Select
                value={value}
                onValueChange={(newValue) => {
                    setValue(newValue);
                    onChange?.(newValue);
                }}
                disabled={disabled}
            >
                <SelectTrigger
                    id={id}
                    className="w-full"
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : undefined}
                >
                    <SelectValue placeholder="Elige una opción" />
                </SelectTrigger>
                <SelectContent>
                    {emptyLabel && (
                        <SelectItem value={NONE}>{emptyLabel}</SelectItem>
                    )}
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}
