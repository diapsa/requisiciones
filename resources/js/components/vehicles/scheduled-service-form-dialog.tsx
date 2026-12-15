import { Form } from '@inertiajs/react';
import { RequiredMark } from '@/components/ui/label';
import { CalendarClock } from 'lucide-react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/ScheduledServiceController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { LabelledInput } from '@/components/vehicles/labelled-input';
import { today } from '@/lib/catalogs';
import type { ScheduledService } from '@/types';

const commonServices = [
    'Cambio de aceite',
    'Afinación',
    'Frenos',
    'Rotación de llantas',
    'Alineación y balanceo',
    'Cambio de llantas',
    'Batería',
];

/**
 * Schedule a service of a vehicle: what it is, how often it is due and when it was last done.
 */
export function ScheduledServiceFormDialog({
    open,
    onOpenChange,
    vehicleId,
    vehicleName,
    currentKm,
    service,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    vehicleId: number;
    vehicleName: string;
    currentKm: number | null;
    service?: ScheduledService;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-xl"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <CalendarClock className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>
                            {service
                                ? 'Editar servicio programado'
                                : 'Programar servicio'}
                        </DialogTitle>
                        <DialogDescription>{vehicleName}</DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...(service
                        ? update.form({
                              vehicle: vehicleId,
                              scheduled_service: service.id,
                          })
                        : store.form(vehicleId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-6 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <div>
                                    <LabelledInput
                                        form="service"
                                        name="name"
                                        label="Servicio"
                                        list="service-suggestions"
                                        placeholder="Ej. Cambio de aceite"
                                        maxLength={100}
                                        defaultValue={service?.name}
                                        required
                                        disabled={processing}
                                        error={errors.name}
                                    />
                                    <datalist id="service-suggestions">
                                        {commonServices.map((name) => (
                                            <option key={name} value={name} />
                                        ))}
                                    </datalist>
                                </div>

                                <fieldset>
                                    <legend className="text-sm font-semibold">
                                        ¿Cada cuánto toca?
                                        <RequiredMark />
                                    </legend>
                                    <p className="mt-1 mb-3 text-sm text-muted-foreground">
                                        Llena uno o los dos. Se avisa con lo que
                                        se cumpla primero.
                                    </p>
                                    <div className="grid grid-cols-2 gap-4">
                                        <LabelledInput
                                            form="service"
                                            name="interval_km"
                                            label="Kilómetros"
                                            type="number"
                                            inputMode="numeric"
                                            min={1000}
                                            step={1}
                                            placeholder="Ej. 10000"
                                            defaultValue={
                                                service?.interval_km ?? ''
                                            }
                                            disabled={processing}
                                            error={errors.interval_km}
                                        />
                                        <LabelledInput
                                            form="service"
                                            name="interval_months"
                                            label="Meses"
                                            type="number"
                                            inputMode="numeric"
                                            min={1}
                                            max={120}
                                            step={1}
                                            placeholder="Ej. 6"
                                            defaultValue={
                                                service?.interval_months ?? ''
                                            }
                                            disabled={processing}
                                            error={errors.interval_months}
                                        />
                                    </div>
                                </fieldset>

                                <fieldset>
                                    <legend className="text-sm font-semibold">
                                        ¿Cuándo se hizo por última vez?
                                    </legend>
                                    <p className="mt-1 mb-3 text-sm text-muted-foreground">
                                        {service
                                            ? 'Si después se registró un mantenimiento con este servicio, se cuenta desde ese.'
                                            : 'Si no lo sabes, pon la fecha de hoy y el kilometraje actual: la cuenta empieza ahora.'}
                                    </p>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <LabelledInput
                                            form="service"
                                            name="baseline_on"
                                            label="Fecha"
                                            type="date"
                                            max={today()}
                                            defaultValue={
                                                service?.baseline_on ?? today()
                                            }
                                            required
                                            disabled={processing}
                                            error={errors.baseline_on}
                                        />
                                        <LabelledInput
                                            form="service"
                                            name="baseline_km"
                                            label="Kilometraje"
                                            type="number"
                                            inputMode="numeric"
                                            min={0}
                                            step={1}
                                            defaultValue={
                                                service?.baseline_km ??
                                                currentKm ??
                                                ''
                                            }
                                            required
                                            disabled={processing}
                                            error={errors.baseline_km}
                                        />
                                    </div>
                                </fieldset>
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
                                    {processing ? (
                                        <Spinner />
                                    ) : (
                                        <CalendarClock />
                                    )}
                                    {service
                                        ? 'Guardar cambios'
                                        : 'Programar servicio'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
