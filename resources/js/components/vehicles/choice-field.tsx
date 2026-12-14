import type { LucideIcon } from 'lucide-react';
import InputError from '@/components/input-error';
import { Label, RequiredMark } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/** The color of an answer once it is chosen, the same as the badges of the table. */
const tones = {
    good: 'has-checked:border-emerald-500/60 has-checked:bg-emerald-500/15 has-checked:text-emerald-800 dark:has-checked:text-emerald-300',
    fair: 'has-checked:border-amber-500/60 has-checked:bg-amber-500/20 has-checked:text-amber-900 dark:has-checked:text-amber-300',
    bad: 'has-checked:border-red-500/60 has-checked:bg-red-500/15 has-checked:text-red-800 dark:has-checked:text-red-300',
};

/**
 * A field of a form with a few answers in sight, as tall as an input. One of them is always chosen, so it is required.
 */
export function ChoiceField<Value extends string>({
    name,
    label,
    options,
    value,
    onChange,
    disabled,
    error,
}: {
    name: string;
    label: string;
    options: {
        value: Value;
        label: string;
        icon: LucideIcon;
        tone: keyof typeof tones;
    }[];
    value: Value;
    onChange: (value: Value) => void;
    disabled: boolean;
    error?: string;
}) {
    const labelId = `${name}-label`;

    return (
        <div className="grid content-start gap-2">
            <Label id={labelId} asChild>
                <span>
                    {label}
                    <RequiredMark />
                </span>
            </Label>
            <div
                role="radiogroup"
                aria-labelledby={labelId}
                className="grid auto-cols-fr grid-flow-col gap-2"
            >
                {options.map((option) => (
                    <label
                        key={option.value}
                        className={cn(
                            'flex h-9 cursor-pointer items-center justify-center gap-1.5 rounded-md border border-input px-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/70',
                            tones[option.tone],
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={value === option.value}
                            onChange={() => onChange(option.value)}
                            disabled={disabled}
                            className="sr-only"
                        />
                        <option.icon aria-hidden="true" className="size-4" />
                        {option.label}
                    </label>
                ))}
            </div>
            <InputError message={error} />
        </div>
    );
}
