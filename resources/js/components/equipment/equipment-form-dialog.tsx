import { Form } from '@inertiajs/react';
import { useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/EquipmentController';
import { EquipmentIcon } from '@/components/equipment/equipment-icon';
import { ChangeReasonField } from '@/components/equipment/change-reason-field';
import { LabelledSelect } from '@/components/equipment/labelled-select';
import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { today } from '@/lib/catalogs';
import type { EquipmentDetail, EquipmentFormOptions } from '@/types';

/**
 * Register an equipment or edit a saved one. Its articles are added afterwards, on its own page.
 */
export function EquipmentFormDialog({
    open,
    onOpenChange,
    equipment,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    equipment?: EquipmentDetail;
    options: EquipmentFormOptions;
}) {
    const cities = options.businessUnits.map(({ id, name }) => ({
        value: String(id),
        label: name,
    }));
    const [condition, setCondition] = useState<string>(
        equipment?.condition ?? 'good',
    );
    const [isActive, setIsActive] = useState(equipment?.is_active ?? true);
    const needsReason =
        equipment !== undefined &&
        (condition !== equipment.condition || isActive !== equipment.is_active);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <EquipmentIcon className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {equipment ? 'Editar equipo' : 'Nuevo equipo'}
                        </DialogTitle>
                        <DialogDescription>
                            {equipment
                                ? `Cambia los datos de ${equipment.name}.`
                                : 'Al guardarlo podrás agregar los artículos que incluye.'}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...(equipment ? update.form(equipment.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => {
                        const field = {
                            form: 'equipment',
                            disabled: processing,
                        };

                        return (
                            <>
                                <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)] sm:grid-cols-2">
                                    <LabelledInput
                                        {...field}
                                        name="name"
                                        label="Nombre"
                                        placeholder="UP15000"
                                        maxLength={100}
                                        required
                                        defaultValue={equipment?.name}
                                        error={errors.name}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="description"
                                        label="Descripción"
                                        placeholder="Equipo de ultrasonido"
                                        maxLength={150}
                                        required
                                        defaultValue={equipment?.description}
                                        error={errors.description}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="brand"
                                        label="Marca"
                                        optional
                                        maxLength={100}
                                        defaultValue={equipment?.brand ?? ''}
                                        error={errors.brand}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="model"
                                        label="Modelo"
                                        optional
                                        maxLength={100}
                                        defaultValue={equipment?.model ?? ''}
                                        error={errors.model}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="serial_number"
                                        label="Número de serie"
                                        optional
                                        maxLength={60}
                                        defaultValue={
                                            equipment?.serial_number ?? ''
                                        }
                                        error={errors.serial_number}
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
                                    <LabelledSelect
                                        {...field}
                                        name="business_unit_id"
                                        label="Ciudad"
                                        options={cities}
                                        defaultValue={
                                            equipment &&
                                            String(equipment.business_unit_id)
                                        }
                                        error={errors.business_unit_id}
                                    />
                                    <LabelledSelect
                                        {...field}
                                        name="place"
                                        label="Lugar"
                                        options={options.places}
                                        defaultValue={equipment?.place}
                                        error={errors.place}
                                    />
                                    <LabelledSelect
                                        {...field}
                                        name="case_business_unit_id"
                                        label="Dónde está el maletín"
                                        options={cities}
                                        emptyLabel="Sin maletín"
                                        defaultValue={
                                            equipment?.case_business_unit_id
                                                ? String(
                                                      equipment.case_business_unit_id,
                                                  )
                                                : undefined
                                        }
                                        error={errors.case_business_unit_id}
                                    />
                                    <LabelledInput
                                        {...field}
                                        name="purchased_on"
                                        label="Fecha de compra"
                                        optional
                                        type="date"
                                        max={today()}
                                        defaultValue={
                                            equipment?.purchased_on ?? ''
                                        }
                                        error={errors.purchased_on}
                                    />
                                    <div className="sm:col-span-2">
                                        <LabelledInput
                                            {...field}
                                            name="supplier"
                                            label="Proveedor"
                                            optional
                                            maxLength={150}
                                            defaultValue={
                                                equipment?.supplier ?? ''
                                            }
                                            error={errors.supplier}
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <LabelledInput
                                            {...field}
                                            name="calibration"
                                            label="Calibración"
                                            optional
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                                            hint={
                                                equipment?.has_calibration
                                                    ? 'Ya hay un archivo guardado. Si eliges otro, lo reemplaza.'
                                                    : 'PDF, JPG, PNG o WEBP de hasta 10 MB.'
                                            }
                                            error={errors.calibration}
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="equipment-comments">
                                            Comentarios{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (opcional)
                                            </span>
                                        </Label>
                                        <textarea
                                            id="equipment-comments"
                                            name="comments"
                                            defaultValue={
                                                equipment?.comments ?? ''
                                            }
                                            maxLength={1000}
                                            disabled={processing}
                                            aria-invalid={Boolean(
                                                errors.comments,
                                            )}
                                            className={textareaClassName}
                                        />
                                        <InputError message={errors.comments} />
                                    </div>
                                    <div className="flex items-start gap-3 sm:col-span-2">
                                        <Checkbox
                                            id="equipment-is-active"
                                            name="is_active"
                                            value="1"
                                            checked={isActive}
                                            onCheckedChange={(checked) =>
                                                setIsActive(checked === true)
                                            }
                                            disabled={processing}
                                            aria-describedby="equipment-is-active-hint"
                                        />
                                        <div className="grid gap-1">
                                            <Label htmlFor="equipment-is-active">
                                                Activo
                                            </Label>
                                            <p
                                                id="equipment-is-active-hint"
                                                className="text-sm text-muted-foreground"
                                            >
                                                Solo los equipos activos se
                                                pueden elegir en una
                                                requisición.
                                            </p>
                                        </div>
                                    </div>
                                    {needsReason && (
                                        <ChangeReasonField
                                            id="equipment-reason"
                                            label="¿Por qué cambias la condición o si está activo?"
                                            disabled={processing}
                                            error={errors.reason}
                                        />
                                    )}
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
                                        {equipment
                                            ? 'Guardar cambios'
                                            : 'Crear equipo'}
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
