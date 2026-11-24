<?php
namespace Bookly\Lib\Utils;

/**
 * Booking figures of the staff and service preview cards: bookings and new customers
 * of the last 30 days and the next 30 days, each pair in one tile.
 *
 * A new customer is one whose first booking (with the staff member, of the service)
 * starts in the range.
 */
abstract class BookingStats
{
    /**
     * Ranges of appointment start dates: [ from, to ), site time.
     *
     * @return array [ 'last' => [ from, to ], 'next' => [ from, to ] ]
     */
    public static function ranges()
    {
        $now = current_time( 'mysql' );

        return array(
            'last' => array( date_create( $now )->modify( '-30 days' )->format( 'Y-m-d H:i:s' ), $now ),
            'next' => array( $now, date_create( $now )->modify( '+30 days' )->format( 'Y-m-d H:i:s' ) ),
        );
    }

    /**
     * New customers of each range.
     *
     * @param \Bookly\Lib\Query $bookings bookings that count, appointments joined as `a`
     * @return array [ 'last' => int, 'next' => int ]
     */
    public static function newCustomers( \Bookly\Lib\Query $bookings )
    {
        $ranges = self::ranges();
        $firsts = $bookings
            ->groupBy( 'ca.customer_id' )
            ->havingRaw( 'MIN(a.start_date) >= %s AND MIN(a.start_date) < %s', array( $ranges['last'][0], $ranges['next'][1] ) )
            ->fetchCol( 'MIN(a.start_date) AS first' );

        $counts = array( 'last' => 0, 'next' => 0 );
        foreach ( $firsts as $first ) {
            $counts[ $first < $ranges['next'][0] ? 'last' : 'next' ]++;
        }

        return $counts;
    }

    /**
     * @param array $counts [ 'last' => { bookings, customers }, 'next' => { bookings, customers } ]
     * @return array [ { label, lines: [ { label, value } ] } ]
     */
    public static function tiles( array $counts )
    {
        $tiles = array();
        foreach ( array(
            'bookings' => __( 'Bookings', 'bookly-responsive-appointment-booking-tool' ),
            'customers' => __( 'New customers', 'bookly-responsive-appointment-booking-tool' ),
        ) as $key => $label ) {
            $tiles[] = array(
                'label' => $label,
                'lines' => array(
                    array( 'label' => __( 'Last 30 days', 'bookly-responsive-appointment-booking-tool' ), 'value' => (int) $counts['last'][ $key ] ),
                    array( 'label' => __( 'Next 30 days', 'bookly-responsive-appointment-booking-tool' ), 'value' => (int) $counts['next'][ $key ] ),
                ),
            );
        }

        return $tiles;
    }
}
