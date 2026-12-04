<?php
namespace Bookly\Backend\Components\Dialogs\Customer\Edit;

use Bookly\Lib;

class Dialog extends Lib\Base\Component
{
    /**
     * Render customer dialog: the edit window and the preview card (window.BooklyCustomerDialog).
     *
     * @param bool $show_wp_users whether the dialog shows the WordPress user of the customer
     */
    public static function render( $show_wp_users = true )
    {
        $tel_input_enabled = get_option( 'bookly_cst_phone_default_country' ) != 'disabled';
        // The media library is there only in wp-admin: on the site the dialog has no photo.
        is_admin() && wp_enqueue_media();
        self::enqueueStyles(
            $tel_input_enabled
                ? array( 'frontend' => array( 'css/intlTelInput.css' => array( 'bookly-backend-globals' ) ), )
                : array( 'alias' => array( 'bookly-backend-globals' ) )
        );

        self::enqueueScripts( array(
            'frontend' => $tel_input_enabled
                ? array( 'js/intlTelInput.min.js' => array( 'jquery' ) )
                : array(),
            'module' => array( 'js/customer-dialog.js' => is_admin() ? array( 'bookly-backend-globals', 'media-views' ) : array( 'bookly-backend-globals' ) ),
        ) );

        wp_localize_script( 'bookly-customer-dialog.js', 'BooklyL10nCustomerDialog', Proxy\Shared::prepareL10n( array(
            'media' => is_admin(),
            'wp_users' => (bool) $show_wp_users,
            'start_of_week' => (int) get_option( 'start_of_week' ),
            'l10n' => array(
                'editCustomer' => __( 'Edit customer', 'bookly-responsive-appointment-booking-tool' ),
                'newCustomer' => __( 'New customer', 'bookly-responsive-appointment-booking-tool' ),
                'selectUser' => __( 'User', 'bookly-responsive-appointment-booking-tool' ),
                'firstName' => __( 'First name', 'bookly-responsive-appointment-booking-tool' ),
                'lastName' => __( 'Last name', 'bookly-responsive-appointment-booking-tool' ),
                'fullName' => __( 'Full name', 'bookly-responsive-appointment-booking-tool' ),
                'phone' => __( 'Phone', 'bookly-responsive-appointment-booking-tool' ),
                'email' => __( 'Email', 'bookly-responsive-appointment-booking-tool' ),
                'notes' => __( 'Notes', 'bookly-responsive-appointment-booking-tool' ),
                'notes_help' => sprintf( __( 'This text can be inserted into notifications with %s code', 'bookly-responsive-appointment-booking-tool' ), '{client_note}' ),
                'save' => __( 'Save', 'bookly-responsive-appointment-booking-tool' ),
                'create' => __( 'Create', 'bookly-responsive-appointment-booking-tool' ),
                'cancel' => __( 'Cancel', 'bookly-responsive-appointment-booking-tool' ),
                'required' => __( 'Required', 'bookly-responsive-appointment-booking-tool' ),
                'failed' => __( 'Something went wrong. Please try again.', 'bookly-responsive-appointment-booking-tool' ),
                'no_result_found' => __( 'No results found', 'bookly-responsive-appointment-booking-tool' ),
                'search' => __( 'Search', 'bookly-responsive-appointment-booking-tool' ),
                'show_more' => __( 'Show more', 'bookly-responsive-appointment-booking-tool' ),
                'image' => __( 'Image', 'bookly-responsive-appointment-booking-tool' ),
                'delete' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ),
                'remove' => __( 'Remove', 'bookly-responsive-appointment-booking-tool' ),
                'clear' => __( 'Clear', 'bookly-responsive-appointment-booking-tool' ),
                'select_date' => __( 'Select date', 'bookly-responsive-appointment-booking-tool' ),
                'month' => __( 'Month', 'bookly-responsive-appointment-booking-tool' ),
                'year' => __( 'Year', 'bookly-responsive-appointment-booking-tool' ),
                'no_year' => __( 'No year', 'bookly-responsive-appointment-booking-tool' ),
                'add_tag' => __( 'Add tag', 'bookly-responsive-appointment-booking-tool' ) . '…',
                // The dialog deleting customers, the texts of the former one.
                'delete_customers' => array(
                    'title' => __( 'Delete customers', 'bookly-responsive-appointment-booking-tool' ),
                    'question' => __( 'You are going to delete customers, are you sure?', 'bookly-responsive-appointment-booking-tool' ),
                    'question_with_bookings' => __( 'You are going to delete customers with existing bookings. Notifications will not be sent to them.', 'bookly-responsive-appointment-booking-tool' ),
                    'with_bookings' => __( 'Delete customers with existing bookings', 'bookly-responsive-appointment-booking-tool' ),
                    'with_wp_users' => __( 'Delete customers\' WordPress accounts if there are any', 'bookly-responsive-appointment-booking-tool' ),
                    'remember' => __( 'Remember my choice', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'preview' => array(
                    // Items opening a dialog get an ellipsis after the original text.
                    'edit' => __( 'Edit', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'new_appointment' => __( 'New appointment', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'appointments' => __( 'Appointments', 'bookly-responsive-appointment-booking-tool' ),
                    'payments' => __( 'Payments', 'bookly-responsive-appointment-booking-tool' ),
                    'delete' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'more' => __( 'More', 'bookly-responsive-appointment-booking-tool' ),
                    'close' => __( 'Close', 'bookly-responsive-appointment-booking-tool' ),
                    'wp_user' => __( 'WordPress user', 'bookly-responsive-appointment-booking-tool' ),
                    'notes' => __( 'Notes', 'bookly-responsive-appointment-booking-tool' ),
                    'download' => __( 'Download', 'bookly-responsive-appointment-booking-tool' ),
                    'upcoming' => __( 'Upcoming', 'bookly-responsive-appointment-booking-tool' ),
                    'past' => __( 'Past', 'bookly-responsive-appointment-booking-tool' ),
                    /* translators: %d: number of all bookings in the list */
                    'show_all' => __( 'Show all (%d)', 'bookly-responsive-appointment-booking-tool' ),
                    /* translators: %s: date the customer was added */
                    'since' => __( 'Customer since %s', 'bookly-responsive-appointment-booking-tool' ),
                ),
            ),
        ) ) );
    }

    /**
     * Query for select WordPress users
     *
     * @return string
     */
    public static function getWPUsersQuery()
    {
        global $wpdb;

        $query = 'SELECT SQL_CALC_FOUND_ROWS ID, user_email, display_name, um.* FROM ' . $wpdb->users . ' AS u
            LEFT JOIN (
                SELECT user_id,
                GROUP_CONCAT( IF(meta_key = \'first_name\', meta_value, NULL) ) AS \'first_name\',
                GROUP_CONCAT( IF(meta_key = \'last_name\', meta_value, NULL) ) AS \'last_name\',
                GROUP_CONCAT( IF(meta_key = \'billing_phone\', meta_value, NULL) ) AS \'phone\'
                FROM ' . $wpdb->usermeta . ' GROUP BY user_id
            ) AS um ON (um.user_id = u.ID)';
        if ( is_multisite() ) {
            $query .= ' INNER JOIN ' . $wpdb->usermeta . ' AS usermeta ON ( u.ID = usermeta.user_id ) WHERE usermeta.meta_key = \'' . $wpdb->prefix . 'capabilities\'';
        }

        return $query;
    }
}
