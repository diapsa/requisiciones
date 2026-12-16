import { Form } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/VehicleMaintenanceController';
import { show as savedReceipt } from '@/actions/App/Http/Controllers/VehicleMaintenanceReceiptController';
import { FileField } from '@/components/file-field';
import InputError from '@/components/input-error';
import { textareaClassName } from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label, RequiredMark } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { LabelledInput } from '@/components/vehicles/labelled-input';
import { today } from '@/lib/catalogs';
import { documentFiles } from '@/lib/files';
import type { ScheduledService, VehicleMaintenance } from '@/types';

/**
 * Register what was done to a vehicle, or correct a saved maintenance. The count of each scheduled service that is
 * checked starts again from it.
 */
export function MaintenanceFormDialog({
    open,
    onOpenChange,
    vehicleId,
    vehicleName,
    maintenance,
    services,
    initialServiceId,
    types,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    vehicleId: number;
    vehicleName: string;
    maintenance?: VehicleMaintenance;
    services: ScheduledService[];
    initialServiceId?: number;
    types: { value: string; label: string }[];
}) {
    const doneServiceIds = maintenance
        ? maintenance.services.map(({ id }) => id)
        : [initialServiceId];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Wrench className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {maintenance
                                ? 'Editar mantenimiento'
                                : 'Registrar mantenimiento'}
                        </DialogTitle>
                        <DialogDescription>{vehicleName}</DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...(maintenance
                        ? update.form({
                              vehicle: vehicleId,
                              maintenance: maintenance.id,
                          })
                        : store.form(vehicleId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)] sm:grid-cols-2">
                                <fieldset className="sm:col-span-2">
                                    <legend className="mb-2 text-sm font-medium">
                                        Tipo
                                        <RequiredMark />
                                    </legend>
                                    <div className="grid grid-cols-2 gap-2">
                                        {types.map((type) => (
                                            <label
                                                key={type.value}
                                                className="flex h-10 cursor-pointer items-center justify-center rounded-lg border text-sm font-medium transition-colors hover:bg-muted/50 has-checked:border-foreground/60 has-checked:bg-muted has-focus-visible:ring-[3px] has-focus-visible:ring-ring/70"
                                            >
                                                <input
                                                    type="radio"
                                                    name="type"
                                                    value={type.value}
                                                    defaultChecked={
                                                        type.value ===
                                                        (maintenance?.type ??
                                                            'preventive')
                                                    }
                                                    disabled={processing}
                                                    className="sr-only"
                                                />
                                                {type.label}
                                            </label>
                                        ))}
                                    </div>
                                    <InputError message={errors.type} />
                                </fieldset>

                                <LabelledInput
                                    form="maintenance"
                                    name="performed_on"
                                    label="Fecha"
                                    type="date"
                                    max={today()}
                                    defaultValue={
                                        maintenance?.performed_on ?? today()
                                    }
                                    required
                                    disabled={processing}
                                    error={errors.performed_on}
                                />
                                <LabelledInput
                                    form="maintenance"
                                    name="odometer_km"
                                    label="Kilometraje"
                                    type="number"
                                    inputMode="numeric"
                                    min={0}
                                    step={1}
                                    defaultValue={maintenance?.odometer_km}
                                    required
                                    disabled={processing}
                                    error={errors.odometer_km}
                                />

                                {services.length > 0 && (
                                    <fieldset className="sm:col-span-2">
                                        <legend className="text-sm font-medium">
                                            Servicios programados que se
                                            hicieron
                                        </legend>
                                        <p className="mt-1 mb-3 text-sm text-muted-foreground">
                                            La cuenta de los que marques vuelve
                                            a empezar desde este mantenimiento.
                                        </p>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {services.map((service) => (
                                                <label
                                                    key={service.id}
                                                    className="flex min-h-10 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm transition-colors hover:bg-muted/50 has-data-[state=checked]:border-foreground/60 has-data-[state=checked]:bg-muted"
                                                >
                                                    <Checkbox
                                                        name="services[]"
                                                        value={service.id}
                                                        defaultChecked={doneServiceIds.includes(
                                                            service.id,
                                                        )}
                                                        disabled={processing}
                                                    />
                                                    <span className="wrap-anywhere">
                                                        {service.name}
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                        <InputError
                                            message={
                                                Object.entries(errors).find(
                                                    ([field]) =>
                                                        field.startsWith(
                                                            'services',
                                                        ),
                                                )?.[1]
                                            }
                                        />
                                    </fieldset>
                                )}

                                <div className="grid gap-2 sm:col-span-2">
                                    <Label
                                        htmlFor="maintenance-description"
                                        required
                                    >
                                        ¿Qué se le hizo?
                                    </Label>
                                    <textarea
                                        id="maintenance-description"
                                        name="description"
                                        defaultValue={maintenance?.description}
                                        maxLength={1000}
                                        required
                                        placeholder="Cambio de aceite y filtros"
                                        disabled={processing}
                                        aria-invalid={Boolean(
                                            errors.description,
                                        )}
                                        className={textareaClassName}
                                    />
                                    <InputError message={errors.description} />
                                </div>

                                <LabelledInput
                                    form="maintenance"
                                    name="workshop"
                                    label="Taller"
                                    maxLength={150}
                                    defaultValue={maintenance?.workshop ?? ''}
                                    disabled={processing}
                                    error={errors.workshop}
                                />
                                <LabelledInput
                                    form="maintenance"
                                    name="cost"
                                    label="Costo"
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    step="0.01"
                                    defaultValue={maintenance?.cost ?? ''}
                                    disabled={processing}
                                    error={errors.cost}
                                />
                                <div className="min-w-0 sm:col-span-2">
                                    <FileField
                                        id="maintenance-receipt"
                                        name="receipt"
                                        label="Factura o foto"
                                        accepted={documentFiles}
                                        savedUrl={
                                            maintenance?.has_receipt
                                                ? savedReceipt.url({
                                                      vehicle: vehicleId,
                                                      maintenance:
                                                          maintenance.id,
                                                  })
                                                : null
                                        }
                                        disabled={processing}
                                        error={errors.receipt}
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t bg-muted/40 px-6 py-4 sm:flex-row sm:justify-end">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <Wrench />}
                                    Guardar mantenimiento
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
