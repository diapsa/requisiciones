import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';

const good = 'has-checked:bg-emerald-700 has-checked:text-white';
const bad =
    'has-checked:bg-red-700 has-checked:text-white dark:has-checked:bg-red-800';

/** The color of each answer once it is chosen, like a traffic light. */
const checkedTones: Record<string, string> = {
    good,
    fair: 'has-checked:bg-amber-400 has-checked:text-amber-950',
    poor: bad,
    missing: bad,
    /** Whether an article was received. */
    '1': good,
    '0': bad,
};

/**
 * A few answers as buttons side by side: one tap per article.
 */
export function ConditionPicker<Value extends string>({
    name,
    legend,
    hint,
    conditions,
    value,
    onChange,
    disabled,
    error,
}: {
    name: string;
    legend: string;
    hint?: string;
    conditions: { value: Value; label: string }[];
    value?: Value;
    onChange: (value: Value) => void;
    disabled: boolean;
    error?: string;
}) {
    return (
        <fieldset className="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-4">
            <legend className="sr-only">{legend}</legend>
            <div aria-hidden="true" className="grid gap-0.5 text-sm">
                <span className="font-medium wrap-anywhere">{legend}</span>
                {hint && <span className="text-muted-foreground">{hint}</span>}
            </div>
            <div className="flex gap-1 rounded-lg border bg-muted/40 p-1">
                {conditions.map((condition) => (
                    <label
                        key={condition.value}
                        className={cn(
                            'flex flex-auto cursor-pointer items-center justify-center rounded-md px-3 py-1.5 text-sm whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/70',
                            checkedTones[condition.value],
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={condition.value}
                            checked={value === condition.value}
                            onChange={() => onChange(condition.value)}
                            required
                            disabled={disabled}
                            className="sr-only"
                        />
                        {condition.label}
                    </label>
                ))}
            </div>
            <InputError message={error} className="sm:col-span-2" />
        </fieldset>
    );
}
