<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;
use Bookly\Lib;

/**
 * Description of the Appointments tab (see Components\Settings\Schema).
 */
class AppointmentsSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        $statuses = array();
        foreach ( Lib\Proxy\CustomStatuses::prepareAllStatuses( array( Lib\Entities\CustomerAppointment::STATUS_APPROVED, Lib\Entities\CustomerAppointment::STATUS_PENDING ) ) as $status ) {
            $statuses[] = array( $status, Lib\Entities\CustomerAppointment::statusToString( $status ) );
        }
        $default_status_help = __( 'Select status for newly booked appointments.', 'bookly-responsive-appointment-booking-tool' );
        if ( Lib\Config::customerGroupsActive() ) {
            $default_status_help .= ' ' . sprintf( __( 'Please note that this setting will be overridden by Customer Groups > General settings > <a href="%s" target="_blank">Default appointment status</a>.', 'bookly-responsive-appointment-booking-tool' ), Lib\Utils\Common::escAdminUrl( 'bookly-customer-groups' ) );
        }
        $customer_codes = json_decode( Codes::getJson( 'ics_for_customer' ), true );
        $staff_codes = json_decode( Codes::getJson( 'ics_for_staff' ), true );

        $groups = array(
            // Creating appointments in the admin area.
            'backend' => array(
                Schema::toggle( 'bookly_appointments_create_with_wizard', __( 'Use the booking wizard', 'bookly-responsive-appointment-booking-tool' ), __( 'If enabled, appointments are created, viewed and rescheduled in the booking wizard. It opens when you click the \'New appointment\' button, an empty calendar slot or an existing appointment. If disabled, the classic appointment form is used everywhere.', 'bookly-responsive-appointment-booking-tool' ), array( 'default' => '1' ) ),
            ),
            'statuses' => array(
                Schema::select( 'bookly_appointment_default_status', __( 'Default appointment status', 'bookly-responsive-appointment-booking-tool' ), $default_status_help, $statuses ),
                Schema::select( 'bookly_successful_payment_appointment_status', __( 'Successful payment appointment status', 'bookly-responsive-appointment-booking-tool' ), __( 'Select the status that will be automatically assigned to an appointment once its payment is successfully completed. Only appointments with the status defined in the \'Default appointment status\' setting will be affected.', 'bookly-responsive-appointment-booking-tool' ), array_merge( array( array( 'disabled', __( 'Disabled', 'bookly-responsive-appointment-booking-tool' ) ) ), $statuses ) ),
            ),
            // Descriptions of the calendar events (ICS) sent with notifications.
            'ics' => array(
                Schema::template( 'bookly_l10n_ics_customer_template', __( 'Description for customer\'s calendar', 'bookly-responsive-appointment-booking-tool' ), null, is_array( $customer_codes ) ? $customer_codes : array(), array( 'rows' => 3 ) ),
                Schema::template( 'bookly_ics_staff_template', __( 'ICS description for staff', 'bookly-responsive-appointment-booking-tool' ), null, is_array( $staff_codes ) ? $staff_codes : array(), array( 'rows' => 3 ) ),
            ),
            'codes' => array(
                Schema::select( 'bookly_appointment_end_date_method', __( 'The value returned by {appointment_end_date} placeholder', 'bookly-responsive-appointment-booking-tool' ), __( 'Choose \'Accurate date\' if you want the {appointment_end_date} placeholder to return the exact end date of the appointment. Select \'+1 day\' if you prefer the placeholder to include an additional day in the end date calculation. Please note that this setting will affect only appointments with a duration longer or equal to one day.', 'bookly-responsive-appointment-booking-tool' ), array(
                    array( 'default', __( '+1 day', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'accurate', __( 'Accurate date', 'bookly-responsive-appointment-booking-tool' ) ),
                ) ),
            ),
        );
        $groups = Proxy\Pro::prepareAppointmentsFields( $groups );

        $titles = array(
            'backend' => __( 'New appointment', 'bookly-responsive-appointment-booking-tool' ),
            'statuses' => __( 'Statuses', 'bookly-responsive-appointment-booking-tool' ),
            'ics' => __( 'Calendar files (ICS)', 'bookly-responsive-appointment-booking-tool' ),
            'codes' => __( 'Codes', 'bookly-responsive-appointment-booking-tool' ),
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
