import { Form } from '@inertiajs/react';
import { MapPin, Route } from 'lucide-react';
import { useState } from 'react';
import { update as recordDestination } from '@/actions/App/Http/Controllers/VehicleInspectionDestinationController';
import InputError from '@/components/input-error';
import {
    formatKm,
    OdometerInput,
    vehicleName,
} from '@/components/requisitions/vehicle-inspection-dialog';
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
import type {
    RequisitionVehicleInspection,
    VehicleInspectionDetail,
} from '@/types';

/**
 * The odometer when the vehicle gets to the destination and, days later, when it leaves to come back. The difference
 * is what was driven there, so nobody writes down each ride.
 */
export function VehicleDestinationDialog({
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
        inspection.destination_arrival_km,
    );
    const [departureKm, setDepartureKm] = useState<number | null>(
        inspection.destination_departure_km,
    );
    const isLeaving =
        inspection.destination_arrival_km !== null &&
        inspection.destination_departure_km === null;
    const localKm =
        arrivalKm !== null && departureKm !== null && departureKm >= arrivalKm
            ? departureKm - arrivalKm
            : null;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                keepOpenOnOutsideClick
                className="gap-0 overflow-hidden p-0 sm:max-w-md"
            >
                <DialogHeader className="flex-row items-center gap-4 border-b px-6 py-5 text-left">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-orange/15 text-brand-navy dark:text-brand-orange">
                        <MapPin className="size-5" />
                    </span>
                    <div className="grid gap-1">
                        <DialogTitle>Kilometraje en el destino</DialogTitle>
                        <DialogDescription>
                            {vehicleName(vehicle)}
                        </DialogDescription>
                    </div>
                </DialogHeader>

                <Form
                    {...recordDestination.form({
                        requisition: requisitionId,
                        vehicleInspection: inspection.id,
                    })}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="relative scrollbar-subtle grid max-h-[calc(100dvh-17rem)] gap-5 overflow-y-auto px-6 py-5 sm:max-h-[calc(100dvh-13rem)]">
                                <p className="text-sm text-muted-foreground">
                                    Salió con{' '}
                                    <span className="font-semibold text-foreground tabular-nums">
                                        {formatKm(inspection.departure_km)}
                                    </span>
                                    . No hace falta anotar cada vuelta: basta
                                    con lo que marca el odómetro al llegar y al
                                    irse.
                                </p>
                                <OdometerInput
                                    id="destination-arrival-km"
                                    name="destination_arrival_km"
                                    label="Al llegar al destino"
                                    defaultValue={
                                        inspection.destination_arrival_km
                                    }
                                    disabled={processing}
                                    error={errors.destination_arrival_km}
                                    onValueChange={setArrivalKm}
                                    required={false}
                                    autoFocus={!isLeaving}
                                />
                                <div className="grid gap-1.5">
                                    <OdometerInput
                                        id="destination-departure-km"
                                        name="destination_departure_km"
                                        label="Al salir del destino"
                                        defaultValue={
                                            inspection.destination_departure_km
                                        }
                                        disabled={processing}
                                        error={errors.destination_departure_km}
                                        onValueChange={setDepartureKm}
                                        required={false}
                                        autoFocus={isLeaving}
                                    />
                                    {departureKm === null && (
                                        <p className="text-sm text-muted-foreground">
                                            Déjalo vacío hasta que emprendan el
                                            regreso.
                                        </p>
                                    )}
                                </div>
                                <div className="flex items-center justify-between gap-3 rounded-xl border border-brand-orange/50 bg-brand-orange/10 px-4 py-3">
                                    <span className="flex items-center gap-2 text-sm font-medium">
                                        <Route className="size-4 shrink-0" />
                                        Movimientos en el destino
                                    </span>
                                    <span className="text-lg font-semibold whitespace-nowrap tabular-nums">
                                        {formatKm(localKm)}
                                    </span>
                                </div>
                                <InputError message={errors.requisition} />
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
                                    {processing ? <Spinner /> : <MapPin />}
                                    Guardar kilometraje
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
