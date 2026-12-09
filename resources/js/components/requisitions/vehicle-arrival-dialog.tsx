import { Form } from '@inertiajs/react';
import { Flag, Route } from 'lucide-react';
import { useState } from 'react';
import { update as recordArrival } from '@/actions/App/Http/Controllers/VehicleInspectionArrivalController';
import InputError from '@/components/input-error';
import {
    formatKm,
    OdometerInput,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type {
    RequisitionVehicleInspection,
    VehicleInspectionDetail,
} from '@/types';

/**
 * The odometer when the vehicle comes back; the distance driven shows as it is typed.
 */
export function VehicleArrivalDialog({
    open,
    onOpenChange,
    requisitionId,
    vehicle,
    inspection,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    requisitionId: number;
    vehicle: RequisitionVehicleInspection['vehicle'];
    inspection: VehicleInspectionDetail;
}) {
    const [arrivalKm, setArrivalKm] = useState<number | null>(
        inspection.arrival_km,
    );
    const distanceKm =
        arrivalKm !== null &&
        inspection.departure_km !== null &&
        arrivalKm >= inspection.departure_km
            ? arrivalKm - inspection.departure_km
            : null;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-md"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <Flag className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Registrar llegada</DialogTitle>
                        <DialogDescription>
                            {vehicleName(vehicle)}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...recordArrival.form({
                        requisition: requisitionId,
                        vehicleInspection: inspection.id,
                    })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 px-6 py-5">
                                <p className="text-sm text-muted-foreground">
                                    Salió con{' '}
                                    <span className="font-semibold text-foreground tabular-nums">
                                        {formatKm(inspection.departure_km)}
                                    </span>
                                    . Escribe lo que marca el odómetro al
                                    regresar.
                                </p>
                                <OdometerInput
                                    id="arrival-km"
                                    name="arrival_km"
                                    label="Kilometraje de llegada"
                                    defaultValue={inspection.arrival_km}
                                    disabled={processing}
                                    error={errors.arrival_km}
                                    onValueChange={setArrivalKm}
                                    autoFocus
                                />
                                <div className="flex items-center justify-between rounded-xl border border-brand-orange/50 bg-brand-orange/10 px-4 py-3">
                                    <span className="flex items-center gap-2 text-sm font-medium">
                                        <Route className="size-4" />
                                        Recorrido
                                    </span>
                                    <span className="text-lg font-semibold tabular-nums">
                                        {formatKm(distanceKm)}
                                    </span>
                                </div>
                                <InputError message={errors.requisition} />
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
                                    {processing ? <Spinner /> : <Flag />}
                                    Guardar llegada
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
