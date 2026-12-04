<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;

/**
 * Description of the Holidays tab (see Components\Settings\Schema).
 */
class HolidaysSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        return array(
            Schema::daysOff( 'days_off', array(
                'days_off_help' => __( 'Days when the company does not work. Every staff member gets them as days off.', 'bookly-responsive-appointment-booking-tool' ),
            ), array( 'closed' => self::closedDays() ) ),
        );
    }

    /**
     * Days of the week off by the saved Business Hours, by day index (1 is Sunday): grey in the year preview.
     *
     * @return int[]
     */
    protected static function closedDays()
    {
        $closed = array();
        foreach ( array( 1 => 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday' ) as $index => $day ) {
            if ( (string) get_option( 'bookly_bh_' . $day . '_start' ) === '' ) {
                $closed[] = $index;
            }
        }

        return $closed;
    }
}
