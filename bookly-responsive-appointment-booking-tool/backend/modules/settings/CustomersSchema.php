<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;

/**
 * Description of the Customers tab (see Components\Settings\Schema).
 */
class CustomersSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        $groups = array(
            // WordPress user accounts of customers.
            'accounts' => array(),
            'phone' => array(
                Schema::country( 'bookly_cst_phone_default_country', __( 'Phone field default country', 'bookly-responsive-appointment-booking-tool' ), __( 'Select default country for the phone field in the \'Details\' step of booking. You can also let Bookly determine the country based on the IP address of the client.', 'bookly-responsive-appointment-booking-tool' ), array(
                    array( 'disabled', __( 'Disabled', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'auto', __( 'Guess country by user\'s IP address', 'bookly-responsive-appointment-booking-tool' ) ),
                ), array( 'dial_code' => 'bookly_cst_default_country_code' ) ),
                Schema::text( 'bookly_cst_default_country_code', __( 'Default country code', 'bookly-responsive-appointment-booking-tool' ), __( 'Your clients must have their phone numbers in international format in order to receive text messages. However you can specify a default country code that will be used as a prefix for all phone numbers that do not start with "+" or "00". E.g. if you enter "1" as the default country code and a client enters their phone as "(600) 555-2222" the resulting phone number to send the SMS to will be "+1600555222".', 'bookly-responsive-appointment-booking-tool' ) ),
            ),
            // The Details step of the booking form.
            'details' => array(
                Schema::toggle( 'bookly_cst_remember_in_cookie', __( 'Remember personal information in cookies', 'bookly-responsive-appointment-booking-tool' ), __( 'If this setting is enabled then returning customers will have their personal information fields filled in at the Details step with the data previously saved in cookies.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cst_allow_duplicates', __( 'Allow duplicate customers', 'bookly-responsive-appointment-booking-tool' ), __( 'If enabled, a new user will be created if any of the registration data during the booking is different.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::toggle( 'bookly_cst_show_update_details_dialog', __( 'Show confirmation dialog before updating customer\'s data', 'bookly-responsive-appointment-booking-tool' ), __( 'If this option is enabled and customer enters contact info different from the previous order, a warning message will appear asking to update the data.', 'bookly-responsive-appointment-booking-tool' ) ),
                Schema::select( 'bookly_cst_verify_customer_details', __( 'Verify customer\'s contact information at Details step', 'bookly-responsive-appointment-booking-tool' ), __( 'Select when to send a notification with a verification code to the customer by SMS or email.', 'bookly-responsive-appointment-booking-tool' ), array(
                    array( '0', __( 'OFF', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'always_phone', __( 'Always verify phone', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'always_email', __( 'Always verify email', 'bookly-responsive-appointment-booking-tool' ) ),
                    array( 'on_update', __( 'Only if data is different from the previous order', 'bookly-responsive-appointment-booking-tool' ) ),
                ) ),
            ),
            'address' => array(),
            // Limit of appointments per customer.
            'limits' => array(),
        );
        $groups = Proxy\Pro::prepareCustomersFields( $groups );

        $titles = array(
            'accounts' => __( 'User accounts', 'bookly-responsive-appointment-booking-tool' ),
            'phone' => __( 'Phone', 'bookly-responsive-appointment-booking-tool' ),
            'details' => __( 'Details step', 'bookly-responsive-appointment-booking-tool' ),
            'address' => __( 'Address', 'bookly-responsive-appointment-booking-tool' ),
            'limits' => __( 'Appointments limit', 'bookly-responsive-appointment-booking-tool' ),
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
