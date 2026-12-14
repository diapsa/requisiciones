import { ConditionPicker } from '@/components/equipment/condition-picker';
import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EquipmentCondition, EquipmentConditionOption } from '@/types';

/**
 * Whether it cannot be taken to a service: it is broken or lost.
 */
export function isUnusable(condition?: EquipmentCondition): boolean {
    return condition === 'poor' || condition === 'missing';
}

type CheckProps = {
    legend: string;
    hint?: string;
    conditions: EquipmentConditionOption[];
    value?: EquipmentCondition;
    onChange: (condition: EquipmentCondition) => void;
    /** Whether what happened has to be explained. */
    needsComment: boolean;
    errors: Record<string, string>;
    disabled: boolean;
};

/**
 * How the equipment itself is, with the notes about it.
 */
export function EquipmentCheck({
    needsComment,
    errors,
    disabled,
    ...picker
}: CheckProps) {
    return (
        <div className="grid gap-3">
            <ConditionPicker
                {...picker}
                name="condition"
                disabled={disabled}
                error={errors.condition}
            />
            <div className="grid gap-2">
                <Label htmlFor="equipment-check-notes">
                    Observaciones{' '}
                    {!needsComment && (
                        <span className="font-normal text-muted-foreground">
                            (opcional)
                        </span>
                    )}
                </Label>
                <textarea
                    id="equipment-check-notes"
                    name="notes"
                    maxLength={1000}
                    required={needsComment}
                    disabled={disabled}
                    aria-invalid={Boolean(errors.notes)}
                    className={textareaClassName}
                />
                <InputError message={errors.notes} />
            </div>
        </div>
    );
}

/**
 * How one article is and, when it is wrong, what happened to it.
 */
export function ArticleCheck({
    id,
    needsComment,
    errors,
    disabled,
    ...picker
}: CheckProps & { id: number }) {
    const commentId = `article-comment-${id}`;
    const commentError = errors[`items.${id}.comment`];

    return (
        <div className="grid gap-3">
            <ConditionPicker
                {...picker}
                name={`items[${id}][condition]`}
                disabled={disabled}
                error={
                    errors[`items.${id}.condition`] ??
                    errors[`items.${id}.taken`]
                }
            />
            {needsComment && (
                <div className="grid gap-2">
                    <Label htmlFor={commentId}>¿Qué pasó?</Label>
                    <Input
                        id={commentId}
                        name={`items[${id}][comment]`}
                        maxLength={500}
                        required
                        disabled={disabled}
                        autoComplete="off"
                        aria-invalid={Boolean(commentError)}
                    />
                    <InputError message={commentError} />
                </div>
            )}
        </div>
    );
}

/**
 * "Batería · Serie BT-0021", or just "Batería" while its serial number has not been written down.
 */
export function articleLabel({
    name,
    serial_number,
}: {
    name: string;
    serial_number: string | null;
}): string {
    return serial_number ? `${name} · Serie ${serial_number}` : name;
}
