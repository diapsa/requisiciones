import { CalendarX2, TriangleAlert } from 'lucide-react';
import { blockingBooking } from '@/lib/bookings';
import { formatDateRange } from '@/lib/catalogs';
import { cn } from '@/lib/utils';
import type { Booking, TripDates } from '@/types';

/**
 * Who has a vehicle or an equipment occupied, one per line. With the dates of a trip, only what matters to it: the
 * booking that blocks it and what should already be back, which only warns.
 */
export function BookingNotes({
    bookings,
    trip,
    className,
}: {
    bookings: Booking[];
    trip?: TripDates;
    className?: string;
}) {
    const blocking =
        trip && blockingBooking(bookings, trip.starts_on, trip.ends_on);
    const shown = trip
        ? bookings.filter(
              (booking) => booking.is_overdue || booking === blocking,
          )
        : bookings;

    if (shown.length === 0) {
        return null;
    }

    return (
        <ul className={cn('grid gap-1 text-sm', className)}>
            {shown.map((booking) => {
                const Icon = booking.is_overdue ? TriangleAlert : CalendarX2;

                return (
                    <li
                        key={booking.number}
                        className={cn(
                            'flex items-start gap-1.5',
                            booking.is_overdue
                                ? 'text-amber-700 dark:text-amber-300'
                                : trip
                                  ? 'text-destructive-foreground'
                                  : 'text-muted-foreground',
                        )}
                    >
                        <Icon
                            aria-hidden="true"
                            className="mt-0.5 size-4 shrink-0"
                        />
                        <span className="wrap-anywhere">
                            {booking.is_overdue
                                ? `Debía regresar el ${formatDateRange(booking.ends_on, booking.ends_on)} y no se ha registrado su regreso`
                                : `Ocupado ${formatDateRange(booking.starts_on, booking.ends_on)}`}
                            {booking.requester && ` · ${booking.requester}`}
                        </span>
                    </li>
                );
            })}
        </ul>
    );
}
