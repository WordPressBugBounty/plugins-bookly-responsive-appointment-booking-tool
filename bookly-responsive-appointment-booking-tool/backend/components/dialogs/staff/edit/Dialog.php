<?php
namespace Bookly\Backend\Components\Dialogs\Staff\Edit;

use Bookly\Lib;

class Dialog extends Lib\Base\Component
{
    /**
     * Staff dialog: create and edit in one window. Mounted by the page script.
     * Staff Cabinet keeps using the scripts and templates of the former dialog.
     */
    public static function render()
    {
        global $wp_locale;

        wp_enqueue_media();
        // The phone field picks the country code like the customer dialog, unless it is turned off.
        $phone_country = get_option( 'bookly_cst_phone_default_country' );
        $tel_input_enabled = $phone_country != 'disabled';
        if ( $tel_input_enabled ) {
            self::enqueueStyles( array(
                'frontend' => array( 'css/intlTelInput.css' => array( 'bookly-backend-globals' ) ),
            ) );
        }
        self::enqueueScripts( array(
            'frontend' => $tel_input_enabled
                ? array( 'js/intlTelInput.min.js' => array( 'jquery' ) )
                : array(),
            'module' => array( 'js/staff-dialog.js' => array( 'bookly-backend-globals', 'media-views' ) ),
        ) );

        $days = $days_short = array();
        for ( $i = 0; $i < 7; $i++ ) {
            // Day index 1 is Sunday.
            $days[ $i + 1 ] = $wp_locale->get_weekday( $i );
            $days_short[ $i + 1 ] = $wp_locale->get_weekday_abbrev( $days[ $i + 1 ] );
        }

        wp_localize_script( 'bookly-staff-dialog.js', 'BooklyL10nStaffDialog', array(
            'format_price' => Lib\Utils\Price::formatOptions(),
            'phone_country' => $tel_input_enabled ? $phone_country : null,
            // One page of the main fields or all tabs, as the user left it.
            'full_form' => (bool) get_user_meta( get_current_user_id(), 'bookly_staff_full_form', true ),
            'l10n' => array(
                'new_staff' => __( 'New staff member', 'bookly-responsive-appointment-booking-tool' ),
                'edit_staff' => __( 'Edit staff member', 'bookly-responsive-appointment-booking-tool' ),
                'all_settings' => __( 'All settings', 'bookly-responsive-appointment-booking-tool' ),
                'main_settings' => __( 'Main settings', 'bookly-responsive-appointment-booking-tool' ),
                'working_hours' => __( 'Working hours', 'bookly-responsive-appointment-booking-tool' ),
                'multiselect' => array(
                    'all' => __( 'All', 'bookly-responsive-appointment-booking-tool' ),
                    'selected_n' => __( '%s selected', 'bookly-responsive-appointment-booking-tool' ),
                    'nothing' => __( 'Nothing selected', 'bookly-responsive-appointment-booking-tool' ),
                    'select_all' => __( 'Select all', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'preview' => array(
                    // Items opening a dialog get an ellipsis after the original text.
                    'edit' => __( 'Edit', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'duplicate' => __( 'Duplicate', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'appointments' => __( 'Appointments', 'bookly-responsive-appointment-booking-tool' ),
                    'delete' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'more' => __( 'More', 'bookly-responsive-appointment-booking-tool' ),
                    'close' => __( 'Close', 'bookly-responsive-appointment-booking-tool' ),
                    'private' => __( 'Private', 'bookly-responsive-appointment-booking-tool' ),
                    'archived' => __( 'Archived', 'bookly-responsive-appointment-booking-tool' ),
                    'wp_user' => __( 'WordPress user', 'bookly-responsive-appointment-booking-tool' ),
                    'services' => __( 'Services', 'bookly-responsive-appointment-booking-tool' ),
                    'no_services' => __( 'The staff member provides no services, so clients cannot book them.', 'bookly-responsive-appointment-booking-tool' ),
                    'show_more' => __( 'Show more', 'bookly-responsive-appointment-booking-tool' ),
                    'working_hours' => __( 'Working hours', 'bookly-responsive-appointment-booking-tool' ),
                    'no_hours' => __( 'No working hours, so clients cannot book the staff member.', 'bookly-responsive-appointment-booking-tool' ),
                    'locations' => __( 'Locations', 'bookly-responsive-appointment-booking-tool' ),
                    'integrations' => __( 'Connected', 'bookly-responsive-appointment-booking-tool' ),
                    'open_integrations' => __( 'Open integrations', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'vs_previous' => __( 'Compared with the previous 30 days', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'free_limit' => __( 'The free version allows one staff member. Upgrade to Pro to add more.', 'bookly-responsive-appointment-booking-tool' ),
                'upgrade' => __( 'Upgrade', 'bookly-responsive-appointment-booking-tool' ),
                'upgrade_url' => Lib\Utils\Common::prepareUrlReferrers( 'https://www.booking-wp-plugin.com/pricing', 'staff' ),
                'tabs' => array(
                    'details' => __( 'Details', 'bookly-responsive-appointment-booking-tool' ),
                    'services' => __( 'Services', 'bookly-responsive-appointment-booking-tool' ),
                    'schedule' => __( 'Schedule', 'bookly-responsive-appointment-booking-tool' ),
                    'special_days' => __( 'Special Days', 'bookly-responsive-appointment-booking-tool' ),
                    'days_off' => __( 'Days Off', 'bookly-responsive-appointment-booking-tool' ),
                    'integrations' => __( 'Integrations', 'bookly-responsive-appointment-booking-tool' ),
                    'advanced' => __( 'Advanced', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'has_errors' => __( 'Has errors', 'bookly-responsive-appointment-booking-tool' ),
                'needs_attention' => __( 'Needs attention', 'bookly-responsive-appointment-booking-tool' ),
                'back' => __( 'Back', 'bookly-responsive-appointment-booking-tool' ),
                'save' => __( 'Save', 'bookly-responsive-appointment-booking-tool' ),
                'create' => __( 'Create', 'bookly-responsive-appointment-booking-tool' ),
                'cancel' => __( 'Cancel', 'bookly-responsive-appointment-booking-tool' ),
                'apply' => __( 'Apply', 'bookly-responsive-appointment-booking-tool' ),
                'saved' => __( 'Settings saved.', 'bookly-responsive-appointment-booking-tool' ),
                'failed' => __( 'Failed to save the staff member.', 'bookly-responsive-appointment-booking-tool' ),
                'start_of_week' => (int) get_option( 'start_of_week' ),
                'time_format' => Lib\Utils\DateTime::convertFormat( 'time', Lib\Utils\DateTime::FORMAT_MOMENT_JS ),
                'errors' => array(
                    'full_name' => __( 'Enter a name', 'bookly-responsive-appointment-booking-tool' ),
                    'email' => __( 'Invalid email', 'bookly-responsive-appointment-booking-tool' ),
                    'price' => __( 'Price must be a non-negative number', 'bookly-responsive-appointment-booking-tool' ),
                    'interval' => __( 'The requested interval is not available', 'bookly-responsive-appointment-booking-tool' ),
                    'deposit' => __( 'Enter an amount or a percent, e.g. 10 or 50%', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity_min' => __( 'Min capacity should be at least 1.', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity' => __( 'Min capacity should not be greater than max capacity.', 'bookly-responsive-appointment-booking-tool' ),
                    'special_hours_days' => __( 'Select days', 'bookly-responsive-appointment-booking-tool' ),
                    'special_hours_overlap' => __( 'Special hours of the service overlap', 'bookly-responsive-appointment-booking-tool' ),
                    'date' => __( 'Select a date', 'bookly-responsive-appointment-booking-tool' ),
                    'duplicate_date' => __( 'Duplicate dates are not permitted.', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'details' => array(
                    'choose_image' => __( 'Image', 'bookly-responsive-appointment-booking-tool' ),
                    'remove_image' => __( 'Remove image', 'bookly-responsive-appointment-booking-tool' ),
                    'full_name' => __( 'Full name', 'bookly-responsive-appointment-booking-tool' ),
                    'email' => __( 'Email', 'bookly-responsive-appointment-booking-tool' ),
                    'phone' => __( 'Phone', 'bookly-responsive-appointment-booking-tool' ),
                    'wp_user' => __( 'User', 'bookly-responsive-appointment-booking-tool' ),
                    'wp_user_help' => __( 'If this staff member requires separate login to access personal calendar, a regular WP user needs to be created for this purpose.', 'bookly-responsive-appointment-booking-tool' )
                        . ' ' . __( 'User with "Administrator" role will have access to calendars and settings of all staff members, user with another role will have access only to personal calendar and settings.', 'bookly-responsive-appointment-booking-tool' )
                        . ' ' . __( 'If you leave this field blank, this staff member will not be able to access personal calendar using WP backend.', 'bookly-responsive-appointment-booking-tool' ),
                    'no_user' => __( 'Not linked', 'bookly-responsive-appointment-booking-tool' ),
                    'info' => __( 'Info', 'bookly-responsive-appointment-booking-tool' ),
                    'info_help' => sprintf( __( 'This text can be inserted into notifications with %s code', 'bookly-responsive-appointment-booking-tool' ), '{staff_info}' ),
                    'color' => __( 'Color', 'bookly-responsive-appointment-booking-tool' ),
                    'color_help' => __( 'Color of the staff member in the calendar.', 'bookly-responsive-appointment-booking-tool' ),
                    'visibility' => __( 'Visibility', 'bookly-responsive-appointment-booking-tool' ),
                    'visibility_help' => __( 'To make staff member invisible to your customers set the visibility to "Private".', 'bookly-responsive-appointment-booking-tool' ),
                    'visibility_public' => __( 'Public', 'bookly-responsive-appointment-booking-tool' ),
                    'visibility_private' => __( 'Private', 'bookly-responsive-appointment-booking-tool' ),
                    'visibility_archive' => __( 'Archive', 'bookly-responsive-appointment-booking-tool' ),
                    'create_user' => __( 'Create WordPress user', 'bookly-responsive-appointment-booking-tool' ),
                    'category' => __( 'Category', 'bookly-responsive-appointment-booking-tool' ),
                    'uncategorized' => __( 'Uncategorized', 'bookly-responsive-appointment-booking-tool' ),
                    'archive_title' => __( 'Archiving Staff', 'bookly-responsive-appointment-booking-tool' ),
                    'archive_text' => __( 'You are going to archive item which is involved in upcoming appointments. Please double check and edit appointments before this item archive if needed.', 'bookly-responsive-appointment-booking-tool' ),
                    'archive' => __( 'Archive', 'bookly-responsive-appointment-booking-tool' ),
                    'archive_edit' => __( 'Edit appointments', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'integrations' => array(
                    'connected' => __( 'Connected', 'bookly-responsive-appointment-booking-tool' ),
                    'access_lost' => __( 'No access', 'bookly-responsive-appointment-booking-tool' ),
                    'connect' => __( 'Connect', 'bookly-responsive-appointment-booking-tool' ),
                    'reconnect' => __( 'Connect again', 'bookly-responsive-appointment-booking-tool' ),
                    'disconnect' => __( 'Disconnect', 'bookly-responsive-appointment-booking-tool' ),
                    'disconnect_confirm' => __( 'Disconnect now? Appointments stop syncing at once.', 'bookly-responsive-appointment-booking-tool' ),
                    'leave_unsaved' => __( 'You have unsaved changes; connecting leaves this page and they will be lost. Continue?', 'bookly-responsive-appointment-booking-tool' ),
                    'failed' => __( 'Something went wrong. Please try again.', 'bookly-responsive-appointment-booking-tool' ),
                    'settings' => __( 'Settings', 'bookly-responsive-appointment-booking-tool' ),
                    'calendar' => __( 'Calendar', 'bookly-responsive-appointment-booking-tool' ),
                    'calendar_help' => __( 'When you connect a calendar all future and past events will be synchronized according to the selected synchronization mode. This may take a few minutes. Please wait.', 'bookly-responsive-appointment-booking-tool' ),
                    'select_calendar' => __( '-- Select calendar --', 'bookly-responsive-appointment-booking-tool' ),
                    'calendar_taken' => __( 'This calendar is already connected to another staff member', 'bookly-responsive-appointment-booking-tool' ),
                    'google' => array(
                        'title' => 'Google Calendar',
                        'description' => __( 'Synchronize staff member appointments with Google Calendar.', 'bookly-responsive-appointment-booking-tool' ),
                        'not_configured' => __( 'Google Calendar is not set up yet.', 'bookly-responsive-appointment-booking-tool' ),
                        'access_lost' => __( 'Google has revoked access, so appointments are not synchronized. Connect the Google account again; the selected calendar is kept if the account can still use it.', 'bookly-responsive-appointment-booking-tool' ),
                        'copied' => __( 'The calendar was connected on another site address, so appointments are not synchronized here. Connect the Google account again to synchronize them on this site; the selected calendar is kept if the account can still use it.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_pending' => __( 'Sending appointments to Google Calendar: %d left. The nearest ones go first, the rest are sent in the background.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_wait_rate' => __( 'Google Calendar has limited the number of requests for a while: %d appointments are left. Sending goes on automatically.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_wait_error' => __( 'Google Calendar could not be reached: %d appointments are left. Sending is tried again automatically.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_rejected' => __( 'Google Calendar did not accept %d appointments. They are sent again when they are changed, and once a day.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_wait_calendar' => __( 'Google Calendar does not find the selected calendar, or this account can no longer write to it: %d appointments are left. Select another calendar or give the account access again.', 'bookly-responsive-appointment-booking-tool' ),
                        /* translators: %d: number of appointments */
                        'sync_wait_stalled' => __( 'Sending to Google Calendar has not moved for a while: %d appointments are left. The site may be unable to run background tasks (see Tools > Site Health).', 'bookly-responsive-appointment-booking-tool' ),
                        'sync_push' => __( 'Send now', 'bookly-responsive-appointment-booking-tool' ),
                    ),
                    'outlook' => array(
                        'title' => 'Outlook Calendar',
                        'description' => __( 'Synchronize staff member appointments with Outlook Calendar.', 'bookly-responsive-appointment-booking-tool' ),
                        'not_configured' => __( 'Outlook Calendar is not set up yet.', 'bookly-responsive-appointment-booking-tool' ),
                    ),
                    'apple' => array(
                        'title' => 'Apple Calendar',
                        'description' => __( 'Synchronize staff member appointments with Apple Calendar.', 'bookly-responsive-appointment-booking-tool' ),
                        'email' => __( 'iCloud email', 'bookly-responsive-appointment-booking-tool' ),
                        'password' => __( 'App-specific password', 'bookly-responsive-appointment-booking-tool' ),
                        'password_help' => sprintf( __( 'Generate an app-specific password at %s', 'bookly-responsive-appointment-booking-tool' ), '<a href="https://appleid.apple.com/" target="_blank">appleid.apple.com</a>' ),
                    ),
                    'zoom' => array(
                        'title' => 'Zoom',
                        'description' => __( 'This setting allows to set up personal Zoom account for staff member', 'bookly-responsive-appointment-booking-tool' ),
                        'account' => __( 'Account', 'bookly-responsive-appointment-booking-tool' ),
                        'default' => __( 'Default', 'bookly-responsive-appointment-booking-tool' ),
                        'personal' => __( 'Personal account', 'bookly-responsive-appointment-booking-tool' ),
                        'default_only' => __( 'Meetings are created in the account from the settings. A personal account needs Zoom OAuth set up.', 'bookly-responsive-appointment-booking-tool' ),
                        'failed' => __( 'Zoom connection failed', 'bookly-responsive-appointment-booking-tool' ),
                    ),
                    'icalendar' => array(
                        'title' => __( 'ICalendar feed', 'bookly-responsive-appointment-booking-tool' ),
                        'description' => __( 'If enabled, you\'ll get the ICalendar feed URL which can be used in other calendars for displaying staff member appointments.', 'bookly-responsive-appointment-booking-tool' ),
                        'enabled' => __( 'Enabled', 'bookly-responsive-appointment-booking-tool' ),
                        'url' => __( 'ICalendar feed URL', 'bookly-responsive-appointment-booking-tool' ),
                        'days' => __( 'Sync appointments history (past and future)', 'bookly-responsive-appointment-booking-tool' ),
                        'days_before' => __( 'Past days', 'bookly-responsive-appointment-booking-tool' ),
                        'days_after' => __( 'Future days', 'bookly-responsive-appointment-booking-tool' ),
                        'days_help' => __( 'Specify how many days of past and future calendar data you wish to display. If you enter 0 in either field, past or future appointments will not be displayed.', 'bookly-responsive-appointment-booking-tool' ),
                    ),
                ),
                'advanced' => array(
                    'time_zone' => __( 'Timezone', 'bookly-responsive-appointment-booking-tool' ),
                    'time_zone_help' => __( 'The staff member\'s schedule will be considered to be in the selected time zone. This time zone will also be used for the dates and times in notifications sent to the staff member', 'bookly-responsive-appointment-booking-tool' ),
                    'time_zone_default' => __( 'Default', 'bookly-responsive-appointment-booking-tool' ),
                    'time_zone_search' => __( 'Search city or region', 'bookly-responsive-appointment-booking-tool' ),
                    'nothing_found' => __( 'Nothing found.', 'bookly-responsive-appointment-booking-tool' ),
                    'working_time_limit' => __( 'Limit working hours per day', 'bookly-responsive-appointment-booking-tool' ),
                    'working_time_limit_help' => __( 'This setting allows limiting the total time occupied by bookings per day for staff member. Padding time is not included.', 'bookly-responsive-appointment-booking-tool' ),
                    'unlimited' => __( 'Unlimited', 'bookly-responsive-appointment-booking-tool' ),
                    'gateways' => __( 'Available payment methods', 'bookly-responsive-appointment-booking-tool' ),
                    'gateways_help' => __( 'Methods clients can pay with for appointments of this staff member.', 'bookly-responsive-appointment-booking-tool' ),
                    'gateways_default' => __( 'Default', 'bookly-responsive-appointment-booking-tool' ),
                    'gateways_custom' => __( 'Custom', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'services' => array(
                    'add' => __( 'Add services…', 'bookly-responsive-appointment-booking-tool' ),
                    'add_title' => __( 'Add services', 'bookly-responsive-appointment-booking-tool' ),
                    'add_selected' => __( 'Add', 'bookly-responsive-appointment-booking-tool' ),
                    'search' => __( 'Search services', 'bookly-responsive-appointment-booking-tool' ),
                    'uncategorized' => __( 'Uncategorized', 'bookly-responsive-appointment-booking-tool' ),
                    'empty' => __( 'The staff member provides no services yet, so clients cannot book them.', 'bookly-responsive-appointment-booking-tool' ),
                    'no_services' => __( 'No services found. Please add services.', 'bookly-responsive-appointment-booking-tool' ),
                    'services_url' => Lib\Utils\Common::escAdminUrl( \Bookly\Backend\Modules\Services\Page::pageSlug() ),
                    'all_added' => __( 'All services are added.', 'bookly-responsive-appointment-booking-tool' ),
                    'nothing_found' => __( 'Nothing found.', 'bookly-responsive-appointment-booking-tool' ),
                    'price' => __( 'Price', 'bookly-responsive-appointment-booking-tool' ),
                    'own_price' => __( 'Own price', 'bookly-responsive-appointment-booking-tool' ),
                    'rating' => __( 'Rating', 'bookly-responsive-appointment-booking-tool' ),
                    'remove' => __( 'Remove', 'bookly-responsive-appointment-booking-tool' ),
                    'includes' => __( 'Includes %s', 'bookly-responsive-appointment-booking-tool' ),
                    'select_category' => __( 'Select all in category', 'bookly-responsive-appointment-booking-tool' ),
                    'deposit' => _x( 'Deposit', 'portion of the payment', 'bookly-responsive-appointment-booking-tool' ),
                    'deposit_help' => __( 'Amount or percent of the price, e.g. 10 or 50%.', 'bookly-responsive-appointment-booking-tool' ),
                    'deposit_badge' => __( 'Deposit %s', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity' => __( 'Capacity (min and max)', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity_min' => __( 'Minimum capacity', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity_max' => __( 'Maximum capacity', 'bookly-responsive-appointment-booking-tool' ),
                    'capacity_as_in' => __( 'as in %s', 'bookly-responsive-appointment-booking-tool' ),
                    'own_capacity' => __( 'Capacity %s', 'bookly-responsive-appointment-booking-tool' ),
                    'special_hours' => __( 'Special hours', 'bookly-responsive-appointment-booking-tool' ),
                    'special_hours_help' => __( 'Another price for the service at these hours.', 'bookly-responsive-appointment-booking-tool' ),
                    'special_hours_badge' => __( 'Special hours: %d', 'bookly-responsive-appointment-booking-tool' ),
                    'add_special_hours' => __( 'add special period', 'bookly-responsive-appointment-booking-tool' ),
                    'remove_special_hours' => __( 'Delete special hours', 'bookly-responsive-appointment-booking-tool' ),
                    'to' => __( 'to', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'availability' => array(
                    'days_off_help' => __( 'Days when the staff member does not work.', 'bookly-responsive-appointment-booking-tool' ),
                    'calendar_help' => __( 'Click a day or drag across several days to make them days off or working days.', 'bookly-responsive-appointment-booking-tool' ),
                    'no_days_off' => __( 'No days off.', 'bookly-responsive-appointment-booking-tool' ),
                    'every_year' => __( 'Repeat every year', 'bookly-responsive-appointment-booking-tool' ),
                    'yearly' => __( 'Every year', 'bookly-responsive-appointment-booking-tool' ),
                    'n_days' => __( '%d days', 'bookly-responsive-appointment-booking-tool' ),
                    'company' => __( 'Company day off', 'bookly-responsive-appointment-booking-tool' ),
                    'except_years' => __( 'except %s', 'bookly-responsive-appointment-booking-tool' ),
                    'remove' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ),
                    // translators: %d - number of past days folded under this line
                    'past_days' => __( 'Past days (%d)', 'bookly-responsive-appointment-booking-tool' ),
                    'prev_year' => __( 'Previous year', 'bookly-responsive-appointment-booking-tool' ),
                    'next_year' => __( 'Next year', 'bookly-responsive-appointment-booking-tool' ),
                    'day_off' => __( 'Day off', 'bookly-responsive-appointment-booking-tool' ),
                    'special_days_help' => __( 'Days with other working hours than the week.', 'bookly-responsive-appointment-booking-tool' ),
                    // The button opens a picker, hence the ellipsis after the original text.
                    'add_special_days' => __( 'Add special day', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'no_special_days' => __( 'No special days.', 'bookly-responsive-appointment-booking-tool' ),
                    'date' => __( 'Date', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'schedule' => array(
                    'days' => $days,
                    'days_short' => $days_short,
                    'off' => __( 'OFF', 'bookly-responsive-appointment-booking-tool' ),
                    'next_day' => __( 'next day', 'bookly-responsive-appointment-booking-tool' ),
                    'to' => __( 'to', 'bookly-responsive-appointment-booking-tool' ),
                    'break' => __( 'Break', 'bookly-responsive-appointment-booking-tool' ),
                    'add_break' => __( 'add break', 'bookly-responsive-appointment-booking-tool' ),
                    'remove_break' => __( 'Delete break', 'bookly-responsive-appointment-booking-tool' ),
                    'copy_to_all' => __( 'Copy to all days', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'locations' => array(
                    'title' => __( 'Locations', 'bookly-responsive-appointment-booking-tool' ),
                    'help' => __( 'Select locations where the services are provided.', 'bookly-responsive-appointment-booking-tool' ),
                    'nothing' => __( 'No locations selected', 'bookly-responsive-appointment-booking-tool' ),
                    'selected_n' => __( '%s selected', 'bookly-responsive-appointment-booking-tool' ),
                    'chip_services' => __( 'Services', 'bookly-responsive-appointment-booking-tool' ),
                    'chip_schedule' => __( 'Working hours', 'bookly-responsive-appointment-booking-tool' ),
                    'search' => __( 'Search locations', 'bookly-responsive-appointment-booking-tool' ),
                    'no_results' => __( 'No locations found.', 'bookly-responsive-appointment-booking-tool' ),
                    'settings_for' => __( 'Settings for', 'bookly-responsive-appointment-booking-tool' ),
                    'all' => __( 'All locations', 'bookly-responsive-appointment-booking-tool' ),
                    'own' => __( 'Own settings', 'bookly-responsive-appointment-booking-tool' ),
                    'own_group' => __( 'Own settings · %d', 'bookly-responsive-appointment-booking-tool' ),
                    'default_group' => __( 'Default settings · %d', 'bookly-responsive-appointment-booking-tool' ),
                    'use_default' => __( 'Use default settings', 'bookly-responsive-appointment-booking-tool' ),
                    'customize' => __( 'Use custom settings', 'bookly-responsive-appointment-booking-tool' ),
                    'own_services' => __( 'Services in %s differ from all locations.', 'bookly-responsive-appointment-booking-tool' ),
                    'default_services' => __( '%s uses the services of all locations.', 'bookly-responsive-appointment-booking-tool' ),
                    'own_schedule' => __( 'Working hours in %s differ from all locations.', 'bookly-responsive-appointment-booking-tool' ),
                    'default_schedule' => __( '%s uses the working hours of all locations.', 'bookly-responsive-appointment-booking-tool' ),
                    'chip_special_days' => __( 'Special days', 'bookly-responsive-appointment-booking-tool' ),
                    'own_special_days' => __( 'Special days in %s differ from all locations.', 'bookly-responsive-appointment-booking-tool' ),
                    'default_special_days' => __( '%s uses the special days of all locations.', 'bookly-responsive-appointment-booking-tool' ),
                ),
            ),
        ) );
    }
}
