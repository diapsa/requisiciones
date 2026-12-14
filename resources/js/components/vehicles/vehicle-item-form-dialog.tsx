import { Form } from '@inertiajs/react';
import {
    Check,
    CircleAlert,
    CircleCheck,
    CircleX,
    Package,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/VehicleItemController';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import InputError from '@/components/input-error';
import { statusLabels } from '@/components/requisitions/vehicle-articles';
import {
    textareaClassName,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { ChoiceField } from '@/components/vehicles/choice-field';
import { LabelledInput } from '@/components/vehicles/labelled-input';
import type { VehicleArticle, VehicleItemStatus } from '@/types';

const presenceOptions: ComponentProps<
    typeof ChoiceField<'1' | '0'>
>['options'] = [
    { value: '1', label: 'Sí', icon: Check, tone: 'good' },
    { value: '0', label: 'No', icon: X, tone: 'bad' },
];

const noteClassName = 'text-sm text-muted-foreground sm:col-span-full';

type Condition = Exclude<VehicleItemStatus, 'missing'>;

const conditionOptions: ComponentProps<
    typeof ChoiceField<Condition>
>['options'] = [
    {
        value: 'good',
        label: statusLabels.good,
        icon: CircleCheck,
        tone: 'good',
    },
    {
        value: 'fair',
        label: statusLabels.fair,
        icon: CircleAlert,
        tone: 'fair',
    },
    { value: 'poor', label: statusLabels.poor, icon: CircleX, tone: 'bad' },
];

/**
 * Add something to what a vehicle carries or edit a saved article.
 */
export function VehicleItemFormDialog({
    open,
    onOpenChange,
    vehicle,
    item,
    pieceCount,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    vehicle: { id: number; model: string; plate_number: string | null };
    item?: VehicleArticle;
    /** How many pieces of the article being edited the vehicle has. */
    pieceCount: number;
}) {
    const [presence, setPresence] = useState<'1' | '0'>(
        item?.status === 'missing' ? '0' : '1',
    );
    const [condition, setCondition] = useState<Condition>(
        item && item.status !== 'missing' ? item.status : 'good',
    );
    const status = presence === '1' ? condition : 'missing';
    const [quantity, setQuantity] = useState(String(item ? pieceCount : 1));
    const addsSeveral = !item && Number(quantity) > 1;
    const removesPieces = Number(quantity) > 0 && Number(quantity) < pieceCount;
    const addedCount = item ? Number(quantity) - pieceCount : 0;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                onOpenAutoFocus={(event) => {
                    if (item) {
                        event.preventDefault();
                        (event.currentTarget as HTMLElement).focus();
                    }
                }}
                className="gap-0 overflow-hidden p-0 sm:max-w-xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Package className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {item ? 'Editar artículo' : 'Agregar artículo'}
                        </DialogTitle>
                        <DialogDescription>
                            {vehicleName(vehicle)}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...(item
                        ? update.form({ vehicle: vehicle.id, item: item.id })
                        : store.form(vehicle.id))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => {
                        const field = {
                            form: 'vehicle-item',
                            disabled: processing,
                        };

                        return (
                            <>
                                <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)] sm:grid-cols-6">
                                    <div className="sm:col-span-4">
                                        <LabelledInput
                                            {...field}
                                            name="name"
                                            label="Artículo"
                                            placeholder="Extintor"
                                            maxLength={140}
                                            required
                                            defaultValue={item?.name}
                                            error={errors.name}
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <LabelledInput
                                            {...field}
                                            name="quantity"
                                            label="Cantidad"
                                            type="number"
                                            inputMode="numeric"
                                            min={item ? pieceCount : 1}
                                            max={Math.max(20, pieceCount)}
                                            step={1}
                                            required
                                            value={quantity}
                                            onChange={(event) =>
                                                setQuantity(event.target.value)
                                            }
                                            error={errors.quantity}
                                        />
                                    </div>
                                    {removesPieces && (
                                        <p className={noteClassName}>
                                            Para quitar una pieza, dala de baja
                                            en la tabla.
                                        </p>
                                    )}
                                    {addsSeveral && (
                                        <p className={noteClassName}>
                                            Quedan juntas en el mismo artículo y
                                            cada pieza lleva su propio estado.
                                        </p>
                                    )}
                                    {addedCount > 0 && (
                                        <p className={noteClassName}>
                                            {addedCount === 1
                                                ? 'Se agregará una pieza en estado «Bueno». Después puedes cambiar su estado.'
                                                : `Se agregarán ${addedCount} piezas en estado «Bueno». Después puedes cambiar el estado de cada una.`}
                                        </p>
                                    )}
                                    {item?.number && (
                                        <div className="grid gap-0.5 border-t pt-5 sm:col-span-full">
                                            <h3 className="font-medium">
                                                Pieza #{item.number}
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Lo siguiente solo cambia esta
                                                pieza.
                                            </p>
                                        </div>
                                    )}
                                    <div className="sm:col-span-2">
                                        <ChoiceField
                                            name="is_present"
                                            label="¿Lo lleva?"
                                            options={presenceOptions}
                                            value={presence}
                                            onChange={setPresence}
                                            disabled={processing}
                                            error={
                                                presence === '0'
                                                    ? errors.status
                                                    : undefined
                                            }
                                        />
                                    </div>
                                    {presence === '1' ? (
                                        <div className="sm:col-span-4">
                                            <ChoiceField
                                                name="status"
                                                label="Estado"
                                                options={conditionOptions}
                                                value={condition}
                                                onChange={setCondition}
                                                disabled={processing}
                                                error={errors.status}
                                            />
                                        </div>
                                    ) : (
                                        <input
                                            type="hidden"
                                            name="status"
                                            value="missing"
                                        />
                                    )}
                                    {item && status !== item.status && (
                                        <ChangeReasonField
                                            id="vehicle-item-reason"
                                            disabled={processing}
                                            error={errors.reason}
                                        />
                                    )}
                                    {!addsSeveral && (
                                        <div className="sm:col-span-full">
                                            <LabelledInput
                                                {...field}
                                                name="serial_number"
                                                label="Número de serie"
                                                optional
                                                maxLength={60}
                                                defaultValue={
                                                    item?.serial_number ?? ''
                                                }
                                                error={errors.serial_number}
                                            />
                                        </div>
                                    )}
                                    <div className="grid gap-2 sm:col-span-full">
                                        <Label htmlFor="vehicle-item-comments">
                                            Comentarios{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (opcional)
                                            </span>
                                        </Label>
                                        <textarea
                                            id="vehicle-item-comments"
                                            name="comments"
                                            defaultValue={item?.comments ?? ''}
                                            placeholder="Ejemplo: vence en marzo de 2027"
                                            maxLength={1000}
                                            disabled={processing}
                                            aria-invalid={Boolean(
                                                errors.comments,
                                            )}
                                            className={textareaClassName}
                                        />
                                        <InputError message={errors.comments} />
                                    </div>
                                </div>

                                <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        onClick={() => onOpenChange(false)}
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        {item
                                            ? 'Guardar cambios'
                                            : 'Agregar artículo'}
                                    </Button>
                                </div>
                            </>
                        );
                    }}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
