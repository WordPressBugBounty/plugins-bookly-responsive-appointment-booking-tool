<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;

/**
 * Description of the URL Settings tab (see Components\Settings\Schema).
 */
class UrlSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        $groups = array(
            // Where the booking form leads after a booking.
            'booking' => array(),
            // Links staff members get to approve an appointment.
            'approve' => array(
                Schema::text( 'bookly_url_approve_page_url', __( 'Approve appointment URL (success)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to staff after they successfully approved the appointment.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::text( 'bookly_url_approve_denied_page_url', __( 'Approve appointment URL (denied)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to staff when the approval of appointment cannot be done (due to capacity, changed status, etc.).', 'bookly-responsive-appointment-booking-tool' ) ),
            ),
            // Links clients get to cancel an appointment.
            'cancel' => array(
                Schema::text( 'bookly_url_cancel_page_url', __( 'Cancel appointment URL (success)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to clients after they successfully cancelled their appointment.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::text( 'bookly_url_cancel_denied_page_url', __( 'Cancel appointment URL (denied)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to clients when the cancellation of appointment is not available anymore.', 'bookly-responsive-appointment-booking-tool' ) ),
            ),
            // Links staff members get to reject an appointment.
            'reject' => array(
                Schema::text( 'bookly_url_reject_page_url', __( 'Reject appointment URL (success)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to staff after they successfully rejected the appointment.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::text( 'bookly_url_reject_denied_page_url', __( 'Reject appointment URL (denied)', 'bookly-responsive-appointment-booking-tool' ), __( 'Set the URL of a page that is shown to staff when the rejection of appointment cannot be done (due to changed status, etc.).', 'bookly-responsive-appointment-booking-tool' ) ),
            ),
            'waiting_list' => array(),
            'ratings' => array(),
        );
        $groups = Proxy\Pro::prepareUrlFields( $groups );
        $groups = Proxy\Shared::prepareUrlFields( $groups );

        $titles = array(
            'booking' => __( 'Booking form', 'bookly-responsive-appointment-booking-tool' ),
            'approve' => __( 'Approve appointment', 'bookly-responsive-appointment-booking-tool' ),
            'cancel' => __( 'Cancel appointment', 'bookly-responsive-appointment-booking-tool' ),
            'reject' => __( 'Reject appointment', 'bookly-responsive-appointment-booking-tool' ),
            'waiting_list' => __( 'Waiting list', 'bookly-responsive-appointment-booking-tool' ),
            'ratings' => __( 'Ratings', 'bookly-responsive-appointment-booking-tool' ),
        );
        $items = array();
        foreach ( $groups as $name => $fields ) {
            if ( $fields ) {
                $items[] = Schema::group( isset( $titles[ $name ] ) ? $titles[ $name ] : null, $fields );
            }
        }

        return $items;
    }
}
