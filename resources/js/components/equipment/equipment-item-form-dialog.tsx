import { Form } from '@inertiajs/react';
import { Package } from 'lucide-react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/EquipmentItemController';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import { LabelledSelect } from '@/components/equipment/labelled-select';
import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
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
import { LabelledInput } from '@/components/vehicles/labelled-input';
import type {
    EquipmentArticle,
    EquipmentDetail,
    EquipmentFormOptions,
} from '@/types';

/**
 * Add an article to an equipment or edit a saved one. A new one starts where the equipment is kept.
 */
export function EquipmentItemFormDialog({
    open,
    onOpenChange,
    equipment,
    item,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    equipment: EquipmentDetail;
    item?: EquipmentArticle;
    options: EquipmentFormOptions;
}) {
    const cities = options.businessUnits.map(({ id, name }) => ({
        value: String(id),
        label: name,
    }));
    const [condition, setCondition] = useState<string>(
        item?.condition ?? 'good',
    );
    const [quantity, setQuantity] = useState(String(item?.quantity ?? 1));
    const needsReason =
        item !== undefined &&
        (condition !== item.condition || Number(quantity) !== item.quantity);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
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
                        <DialogDescription>{equipment.name}</DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...(item
                        ? update.form({
                              equipment: equipment.id,
                              item: item.id,
                          })
                        : store.form(equipment.id))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => {
                        const field = {
                            form: 'equipment-item',
                            disabled: processing,
                        };

                        return (
                            <>
                                <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)] sm:grid-cols-2">
                                    <div className="sm:col-span-2">
                                        <LabelledInput
                                            {...field}
                                            name="name"
                                            label="Artículo"
                                            placeholder="Base de cargador"
                                            maxLength={150}
                                            required
                                            defaultValue={item?.name}
                                            error={errors.name}
                                        />
                                    </div>
                                    <LabelledInput
                                        {...field}
                                        name="quantity"
                                        label="Cantidad"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        max={9999}
                                        step={1}
                                        required
                                        value={quantity}
                                        onChange={(event) =>
                                            setQuantity(event.target.value)
                                        }
                                        error={errors.quantity}
                                    />
                                    <LabelledSelect
                                        {...field}
                                        name="condition"
                                        label="Condición"
                                        options={options.conditions}
                                        defaultValue={condition}
                                        onChange={setCondition}
                                        error={errors.condition}
                                    />
                                    {needsReason && (
                                        <ChangeReasonField
                                            id="equipment-item-reason"
                                            disabled={processing}
                                            error={errors.reason}
                                        />
                                    )}
                                    <LabelledSelect
                                        {...field}
                                        name="business_unit_id"
                                        label="Ciudad"
                                        options={cities}
                                        defaultValue={String(
                                            item?.business_unit_id ??
                                                equipment.business_unit_id,
                                        )}
                                        error={errors.business_unit_id}
                                    />
                                    <LabelledSelect
                                        {...field}
                                        name="place"
                                        label="Lugar"
                                        options={options.places}
                                        defaultValue={
                                            item?.place ?? equipment.place
                                        }
                                        error={errors.place}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="brand"
                                        label="Marca"
                                        optional
                                        maxLength={100}
                                        defaultValue={item?.brand ?? ''}
                                        error={errors.brand}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="model"
                                        label="Modelo"
                                        optional
                                        maxLength={100}
                                        defaultValue={item?.model ?? ''}
                                        error={errors.model}
                                    />
                                    <div className="sm:col-span-2">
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
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="equipment-item-comments">
                                            Comentarios{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (opcional)
                                            </span>
                                        </Label>
                                        <textarea
                                            id="equipment-item-comments"
                                            name="comments"
                                            defaultValue={item?.comments ?? ''}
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
