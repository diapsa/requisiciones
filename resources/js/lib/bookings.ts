import type { Booking } from '@/types';

/**
 * The booking that leaves no room for a trip: one on any of its days, the first and the last included. What should
 * already be back only warns. The server checks the same (ListBookings::blocking).
 */
export function blockingBooking(
    bookings: Booking[],
    startsOn: string,
    endsOn: string,
): Booking | undefined {
    return bookings.find(
        (booking) =>
            !booking.is_overdue &&
            booking.starts_on <= endsOn &&
            booking.ends_on >= startsOn,
    );
}
