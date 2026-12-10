import { ClipboardCheck, Wrench } from 'lucide-react';
import { PageTabs } from '@/components/page-tabs';
import { index as inspections } from '@/routes/vehicles/inspections';
import { index as maintenances } from '@/routes/vehicles/maintenances';

/**
 * The two parts of a vehicle's record: what is done to it and how it was found on each trip.
 */
export function VehicleTabs({ vehicleId }: { vehicleId: number }) {
    return (
        <PageTabs
            label="Expediente del vehículo"
            tabs={[
                {
                    title: 'Mantenimiento',
                    href: maintenances(vehicleId),
                    icon: Wrench,
                },
                {
                    title: 'Revisiones',
                    href: inspections(vehicleId),
                    icon: ClipboardCheck,
                },
            ]}
        />
    );
}
