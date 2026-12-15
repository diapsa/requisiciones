import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
import { Label } from '@/components/ui/label';

/**
 * Why something of the equipment changes, for its history.
 */
export function ChangeReasonField({
    id,
    label = '¿Por qué lo cambias?',
    placeholder,
    disabled,
    error,
}: {
    id: string;
    label?: string;
    placeholder?: string;
    disabled: boolean;
    error?: string;
}) {
    return (
        <div className="grid gap-2 sm:col-span-full">
            <Label htmlFor={id} required>
                {label}
            </Label>
            <textarea
                id={id}
                name="reason"
                placeholder={placeholder}
                maxLength={500}
                required
                disabled={disabled}
                aria-invalid={Boolean(error)}
                className={textareaClassName}
            />
            <InputError message={error} />
        </div>
    );
}
