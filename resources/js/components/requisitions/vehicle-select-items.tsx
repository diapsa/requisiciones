import { SelectItem } from '@/components/ui/select';
import { blockingBooking } from '@/lib/bookings';
import { formatDateRange } from '@/lib/catalogs';
import type { TripDates, VehicleOption } from '@/types';

/**
 * The vehicles of a select. The ones another trip has occupied on the same days cannot be chosen and say who has them.
 */
export function VehicleSelectItems({
    vehicles,
    trip,
    value,
}: {
    vehicles: VehicleOption[];
    trip: TripDates;
    /** The one already chosen: it stays, because a form does not submit a disabled option. */
    value: string;
}) {
    return vehicles.map((vehicle) => {
        const booking = blockingBooking(
            vehicle.bookings,
            trip.starts_on,
            trip.ends_on,
        );

        return (
            <SelectItem
                key={vehicle.id}
                value={String(vehicle.id)}
                disabled={booking !== undefined && String(vehicle.id) !== value}
            >
                {vehicle.model}
                {vehicle.plate_number && ` · ${vehicle.plate_number}`}
                {booking &&
                    ` · Ocupado ${formatDateRange(booking.starts_on, booking.ends_on)} (${booking.requester})`}
            </SelectItem>
        );
    });
}
