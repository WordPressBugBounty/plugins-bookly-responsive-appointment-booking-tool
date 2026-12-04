<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Lib;
use Bookly\Lib\Entities\CustomerAppointment;
use Bookly\Backend\Components\Settings\Schema;

/**
 * Description of the Calendar tab (see Components\Settings\Schema).
 */
class CalendarSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        $colors = array();
        $statuses = array(
            CustomerAppointment::STATUS_PENDING => get_option( 'bookly_appointment_status_pending_color' ),
            CustomerAppointment::STATUS_APPROVED => get_option( 'bookly_appointment_status_approved_color' ),
            CustomerAppointment::STATUS_CANCELLED => get_option( 'bookly_appointment_status_cancelled_color' ),
            CustomerAppointment::STATUS_REJECTED => get_option( 'bookly_appointment_status_rejected_color' ),
        );
        foreach ( Lib\Proxy\Shared::prepareColorsStatuses( $statuses ) as $status => $color ) {
            $colors[ $status ] = array( CustomerAppointment::statusToString( $status ), $color );
        }
        if ( Lib\Config::proActive() ) {
            $colors['mixed'] = array( CustomerAppointment::statusToString( 'mixed' ), get_option( 'bookly_appointment_status_mixed_color' ) );
        }

        $group_booking = Lib\Config::groupBookingActive();

        return array(
            Schema::group( __( 'View', 'bookly-responsive-appointment-booking-tool' ), array(
                Schema::toggle( 'bookly_cal_show_only_business_days', __( 'Show only business days in the calendar', 'bookly-responsive-appointment-booking-tool' ), __( 'If this setting is enabled then only business days will be visible in the calendar according to the company\'s business hours settings', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cal_show_only_business_hours', __( 'Show only business hours in the calendar', 'bookly-responsive-appointment-booking-tool' ), __( 'If this setting is enabled then the visible hours in the calendar will be limited to the company\'s business hours', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cal_show_only_staff_with_appointments', __( 'Show only staff members with appointments in Day view', 'bookly-responsive-appointment-booking-tool' ), __( 'If this setting is enabled then only staff members who have associated appointments will be displayed in the Day view', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cal_show_new_appointments_badge', __( 'Show new appointments notifications', 'bookly-responsive-appointment-booking-tool' ), __( 'If enabled, you will see an indicator near \'Calendar\' for newly created appointments', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_legacy_calendar', __( 'Legacy mode', 'bookly-responsive-appointment-booking-tool' ), __( 'If enabled, the calendar will use Legacy mode, which improves compatibility with older browsers.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cal_scrollable_calendar', __( 'Scrollable calendar', 'bookly-responsive-appointment-booking-tool' ), __( 'If enabled, the backend calendar will occupy part of the screen and remain scrollable. If disabled, it will take up more space and scroll along with the entire page.', 'bookly-responsive-appointment-booking-tool' ), array( 'default' => '1' ) ),
                Schema::select( 'bookly_cal_month_view_style', __( 'Month view style', 'bookly-responsive-appointment-booking-tool' ), __( 'Select the style for displaying appointments in Month view', 'bookly-responsive-appointment-booking-tool' ), array(
                    array( 'classic', __( 'Classic', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'minimalistic', __( 'Minimalistic', 'bookly-responsive-appointment-booking-tool' ) ),
                ), array( 'visible_if' => array( 'bookly_cal_scrollable_calendar' => '0' ) ) ),
            ) ),
            Schema::group( __( 'Colors', 'bookly-responsive-appointment-booking-tool' ), array(
                Schema::select( 'bookly_cal_coloring_mode', __( 'Coloring mode', 'bookly-responsive-appointment-booking-tool' ), __( 'If you select "By service", then the color will be taken from the service settings. If you select "By status", then the color will depend on the appointment status', 'bookly-responsive-appointment-booking-tool' ), array(
                    array( 'service', __( 'By service', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'status', __( 'By status', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'staff', __( 'By staff', 'bookly-responsive-appointment-booking-tool' ) ),
                ) ),
                Schema::colors( 'status', null, null, $colors, array( 'visible_if' => array( 'bookly_cal_coloring_mode' => 'status' ) ) ),
            ) ),
            Schema::group( __( 'Appointment text', 'bookly-responsive-appointment-booking-tool' ), array(
                Schema::template(
                    'bookly_cal_one_participant',
                    $group_booking ? __( 'Appointment with one participant', 'bookly-responsive-appointment-booking-tool' ) : null,
                    null,
                    self::codes( 'calendar_one_participant' )
                ),
                // Without Group Booking there are no appointments with many participants, the text is kept as is.
                Schema::template(
                    'bookly_cal_many_participants',
                    __( 'Appointment with many participants', 'bookly-responsive-appointment-booking-tool' ),
                    null,
                    self::codes( 'calendar_many_participants' ),
                    $group_booking ? array() : array( 'hidden' => true )
                ),
            ), array( 'description' => __( 'What an appointment shows in the calendar.', 'bookly-responsive-appointment-booking-tool' ) ) ),
        );
    }

    /**
     * @param string $section
     * @return array
     */
    protected static function codes( $section )
    {
        $codes = json_decode( Codes::getJson( $section ), true );

        return is_array( $codes ) ? $codes : array();
    }
}
