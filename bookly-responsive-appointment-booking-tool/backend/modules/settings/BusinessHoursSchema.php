<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;

/**
 * Description of the Business Hours tab (see Components\Settings\Schema).
 */
class BusinessHoursSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        return array(
            Schema::note(
                '<p>' . esc_html__( 'Please note, the business hours below work as a template for all new staff members. To render a list of available time slots the system takes into account only staff members\' schedule, not the company business hours. Be sure to check the schedule of your staff members if you have some unexpected behavior of the booking system.', 'bookly-responsive-appointment-booking-tool' ) . '</p>'
                . '<p>' . esc_html__( 'Please note that business hours you set here will be used as visible hours in Calendar for all staff members if you enable "Show only business hours in the calendar" in Settings > Calendar.', 'bookly-responsive-appointment-booking-tool' ) . '</p>'
            ),
            Schema::weekHours( 'business_hours', 'bookly_bh_' ),
        );
    }
}
