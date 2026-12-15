<?php
namespace Bookly\Backend\Components\Dialogs\Notification\Edit;

use Bookly\Lib;
use Bookly\Lib\Config;
use Bookly\Lib\Entities\Notification;

/**
 * Events a notification of each channel can be sent on, and what each event offers:
 * recipients, attachments, the send time and the conditions.
 */
abstract class Types
{
    /** Send time: at the event. */
    const TIMING_INSTANT = 'instant';
    /** Send time: hours before or after the appointment, or a day before or after at an hour. */
    const TIMING_RELATIVE = 'relative';
    /** Send time: a day before or after at an hour only. */
    const TIMING_AT_TIME = 'at_time';
    /** Send time: a day before (or the same day) at an hour. */
    const TIMING_BEFORE = 'before';

    /**
     * Types of the channel on this site, in the order the dialog lists them.
     *
     * @param string $gateway email|sms|voice|whatsapp
     * @return array type => array( type, title, group, timing, recipients, attach, conditions, help )
     */
    public static function get( $gateway )
    {
        return self::build( $gateway, false );
    }

    /**
     * A type of the channel whatever is active on this site: for a notification of an event
     * the site no longer offers (its add-on was turned off).
     *
     * @param string $gateway
     * @param string $type
     * @return array|null
     */
    public static function find( $gateway, $type )
    {
        $types = self::build( $gateway, true );

        return isset( $types[ $type ] ) ? $types[ $type ] : null;
    }

    /**
     * @param string $gateway
     * @param bool $everything all types of the channel, without checking add-ons and products
     * @return array
     */
    protected static function build( $gateway, $everything )
    {
        $types = array();
        foreach ( self::rows( $gateway, $everything ) as $row ) {
            list( $type, $recipients, $timing, $attach ) = $row;
            $types[ $type ] = array(
                'type' => $type,
                'title' => Notification::getTitle( $type ),
                'group' => self::group( $type ),
                'timing' => $timing,
                'recipients' => $recipients,
                'attach' => $gateway === 'email' ? $attach : array(),
                'conditions' => self::conditions( $type ),
                'help' => $type === Notification::TYPE_NEW_BOOKING_COMBINED
                    ? __( 'This notification is sent once for a booking made by a customer and includes all cart items.', 'bookly-responsive-appointment-booking-tool' )
                    : '',
            );
        }

        return $types;
    }

    /**
     * Titles of the groups of types, in the order to list them.
     *
     * @return array
     */
    public static function groups()
    {
        return array(
            'appointments' => __( 'Appointments', 'bookly-responsive-appointment-booking-tool' ),
            'recurring' => __( 'Recurring appointments', 'bookly-responsive-appointment-booking-tool' ),
            'customers' => __( 'Customers', 'bookly-responsive-appointment-booking-tool' ),
            'staff' => __( 'Staff members', 'bookly-responsive-appointment-booking-tool' ),
            'packages' => __( 'Packages', 'bookly-responsive-appointment-booking-tool' ),
            'events' => __( 'Events', 'bookly-responsive-appointment-booking-tool' ),
            'gift_cards' => __( 'Gift cards', 'bookly-responsive-appointment-booking-tool' ),
            'waiting_list' => __( 'Waiting list', 'bookly-responsive-appointment-booking-tool' ),
        );
    }

    /**
     * Rows of the channel: type, recipients, send time, attachments. The same sets the
     * channels offered before, add-on by add-on.
     *
     * @param string $gateway
     * @param bool $everything
     * @return array
     */
    protected static function rows( $gateway, $everything = false )
    {
        $all = array( 'customer', 'staff', 'admin', 'custom' );
        $appointment_attach = array( 'ics', 'invoice' );
        $pro = $everything || Config::proActive();
        $recurring = $everything || Config::recurringAppointmentsActive();
        $packages = $everything || Config::packagesActive();
        $events = $everything || Config::eventsActive();
        $gift_cards = $everything || Config::giftCardsActive();
        $waiting_list = $everything || Config::waitingListActive();
        $mobile_staff_cabinet = $everything || self::mobileStaffCabinet();

        $rows = array();
        switch ( $gateway ) {
            case 'email':
                $rows[] = array( Notification::TYPE_NEW_BOOKING, $all, self::TIMING_INSTANT, $appointment_attach );
                $recurring && $rows[] = array( Notification::TYPE_NEW_BOOKING_RECURRING, $all, self::TIMING_INSTANT, $appointment_attach );
                $pro && $rows[] = array( Notification::TYPE_NEW_BOOKING_COMBINED, array( 'customer', 'custom' ), self::TIMING_INSTANT, $appointment_attach );
                $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED, $all, self::TIMING_INSTANT, $appointment_attach );
                $recurring && $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING, $all, self::TIMING_INSTANT, $appointment_attach );
                $packages && $rows[] = array( Notification::TYPE_NEW_PACKAGE, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_PACKAGE_DELETED, $all, self::TIMING_INSTANT, array() );
                $events && $rows[] = array( Notification::TYPE_NEW_EVENT, array( 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, array() );
                $events && $rows[] = array( Notification::TYPE_NEW_ATTENDEES, array( 'customer', 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, $appointment_attach );
                $events && $rows[] = array( Notification::TYPE_ATTENDEE_DELETED, array( 'customer', 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_NEW_WP_USER, array( 'customer' ), self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_STAFF_NEW_WP_USER, array( 'staff' ), self::TIMING_INSTANT, array() );
                $gift_cards && $rows[] = array( Notification::TYPE_NEW_GIFT_CARD, $all, self::TIMING_INSTANT, array() );
                $mobile_staff_cabinet && $rows[] = array( Notification::TYPE_MOBILE_SC_GRANT_ACCESS_TOKEN, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_STAFF_WAITING_LIST, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_FREE_PLACE_WAITING_LIST, $all, self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_VERIFY_EMAIL, array( 'customer' ), self::TIMING_INSTANT, array() );
                if ( $pro ) {
                    $rows[] = array( Notification::TYPE_APPOINTMENT_REMINDER, $all, self::TIMING_RELATIVE, $appointment_attach );
                    $rows[] = array( Notification::TYPE_LAST_CUSTOMER_APPOINTMENT, $all, self::TIMING_RELATIVE, array( 'ics' ) );
                    $rows[] = array( Notification::TYPE_CUSTOMER_BIRTHDAY, array( 'customer', 'custom' ), self::TIMING_AT_TIME, array() );
                    $rows[] = array( Notification::TYPE_STAFF_DAY_AGENDA, array( 'staff', 'admin', 'custom' ), self::TIMING_BEFORE, array() );
                }
                break;
            case 'sms':
                $rows[] = array( Notification::TYPE_NEW_BOOKING, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_NEW_BOOKING_RECURRING, $all, self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_NEW_BOOKING_COMBINED, array( 'customer', 'custom' ), self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_NEW_PACKAGE, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_PACKAGE_DELETED, $all, self::TIMING_INSTANT, array() );
                $events && $rows[] = array( Notification::TYPE_NEW_EVENT, array( 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, array() );
                $events && $rows[] = array( Notification::TYPE_NEW_ATTENDEES, array( 'customer', 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, array() );
                $events && $rows[] = array( Notification::TYPE_ATTENDEE_DELETED, array( 'customer', 'staff', 'admin', 'custom', 'organizer' ), self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_NEW_WP_USER, array( 'customer' ), self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_STAFF_NEW_WP_USER, array( 'staff' ), self::TIMING_INSTANT, array() );
                $gift_cards && $rows[] = array( Notification::TYPE_NEW_GIFT_CARD, $all, self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_STAFF_WAITING_LIST, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_FREE_PLACE_WAITING_LIST, $all, self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_VERIFY_PHONE, array( 'customer' ), self::TIMING_INSTANT, array() );
                $mobile_staff_cabinet && $rows[] = array( Notification::TYPE_MOBILE_SC_GRANT_ACCESS_TOKEN, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_APPOINTMENT_REMINDER, $all, self::TIMING_RELATIVE, array() );
                $rows[] = array( Notification::TYPE_LAST_CUSTOMER_APPOINTMENT, $all, self::TIMING_RELATIVE, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_BIRTHDAY, array( 'customer', 'custom' ), self::TIMING_AT_TIME, array() );
                $rows[] = array( Notification::TYPE_STAFF_DAY_AGENDA, array( 'staff', 'admin', 'custom' ), self::TIMING_BEFORE, array() );
                break;
            case 'voice':
                $rows[] = array( Notification::TYPE_NEW_BOOKING, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_NEW_BOOKING_RECURRING, $all, self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_NEW_BOOKING_COMBINED, array( 'customer', 'custom' ), self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_NEW_PACKAGE, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_PACKAGE_DELETED, $all, self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_NEW_WP_USER, array( 'customer' ), self::TIMING_INSTANT, array() );
                $gift_cards && $rows[] = array( Notification::TYPE_NEW_GIFT_CARD, $all, self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_STAFF_WAITING_LIST, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_FREE_PLACE_WAITING_LIST, $all, self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_VERIFY_PHONE, array( 'customer' ), self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_APPOINTMENT_REMINDER, $all, self::TIMING_RELATIVE, array() );
                $rows[] = array( Notification::TYPE_LAST_CUSTOMER_APPOINTMENT, $all, self::TIMING_RELATIVE, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_BIRTHDAY, array( 'customer', 'custom' ), self::TIMING_AT_TIME, array() );
                $rows[] = array( Notification::TYPE_STAFF_DAY_AGENDA, array( 'staff', 'admin', 'custom' ), self::TIMING_BEFORE, array() );
                break;
            case 'whatsapp':
                $rows[] = array( Notification::TYPE_NEW_BOOKING, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_NEW_BOOKING_RECURRING, $all, self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_NEW_BOOKING_COMBINED, array( 'customer', 'custom' ), self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED, $all, self::TIMING_INSTANT, array() );
                $recurring && $rows[] = array( Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_NEW_PACKAGE, $all, self::TIMING_INSTANT, array() );
                $packages && $rows[] = array( Notification::TYPE_PACKAGE_DELETED, $all, self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_NEW_WP_USER, array( 'customer' ), self::TIMING_INSTANT, array() );
                $pro && $rows[] = array( Notification::TYPE_STAFF_NEW_WP_USER, array( 'staff' ), self::TIMING_INSTANT, array() );
                $gift_cards && $rows[] = array( Notification::TYPE_NEW_GIFT_CARD, $all, self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_STAFF_WAITING_LIST, array( 'staff', 'admin', 'custom' ), self::TIMING_INSTANT, array() );
                $waiting_list && $rows[] = array( Notification::TYPE_FREE_PLACE_WAITING_LIST, $all, self::TIMING_INSTANT, array() );
                $rows[] = array( Notification::TYPE_APPOINTMENT_REMINDER, $all, self::TIMING_RELATIVE, array() );
                $rows[] = array( Notification::TYPE_LAST_CUSTOMER_APPOINTMENT, $all, self::TIMING_RELATIVE, array() );
                $pro && $rows[] = array( Notification::TYPE_CUSTOMER_BIRTHDAY, array( 'customer', 'custom' ), self::TIMING_AT_TIME, array() );
                $rows[] = array( Notification::TYPE_STAFF_DAY_AGENDA, array( 'staff', 'admin', 'custom' ), self::TIMING_BEFORE, array() );
                break;
        }

        return $rows;
    }

    /**
     * Conditions the type is filtered by.
     *
     * @param string $type
     * @return string[] status|services|payment_statuses
     */
    protected static function conditions( $type )
    {
        switch ( $type ) {
            case Notification::TYPE_NEW_BOOKING:
            case Notification::TYPE_NEW_BOOKING_RECURRING:
            case Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED:
            case Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING:
            case Notification::TYPE_APPOINTMENT_REMINDER:
                return array( 'status', 'services' );
            case Notification::TYPE_NEW_ATTENDEES:
                return array( 'payment_statuses' );
        }

        return array();
    }

    /**
     * @param string $type
     * @return string
     */
    protected static function group( $type )
    {
        switch ( $type ) {
            case Notification::TYPE_NEW_BOOKING_RECURRING:
            case Notification::TYPE_CUSTOMER_APPOINTMENT_STATUS_CHANGED_RECURRING:
                return 'recurring';
            case Notification::TYPE_CUSTOMER_NEW_WP_USER:
            case Notification::TYPE_CUSTOMER_BIRTHDAY:
            case Notification::TYPE_VERIFY_EMAIL:
            case Notification::TYPE_VERIFY_PHONE:
                return 'customers';
            case Notification::TYPE_STAFF_NEW_WP_USER:
            case Notification::TYPE_STAFF_DAY_AGENDA:
            case Notification::TYPE_MOBILE_SC_GRANT_ACCESS_TOKEN:
                return 'staff';
            case Notification::TYPE_NEW_PACKAGE:
            case Notification::TYPE_PACKAGE_DELETED:
                return 'packages';
            case Notification::TYPE_NEW_EVENT:
            case Notification::TYPE_NEW_ATTENDEES:
            case Notification::TYPE_ATTENDEE_DELETED:
                return 'events';
            case Notification::TYPE_NEW_GIFT_CARD:
                return 'gift_cards';
            case Notification::TYPE_STAFF_WAITING_LIST:
            case Notification::TYPE_FREE_PLACE_WAITING_LIST:
                return 'waiting_list';
        }

        return 'appointments';
    }

    /**
     * @return bool
     */
    protected static function mobileStaffCabinet()
    {
        return Config::proActive()
            && get_option( 'bookly_cloud_token' ) != ''
            && Lib\Cloud\API::getInstance()->account->productActive( Lib\Cloud\Account::PRODUCT_MOBILE_STAFF_CABINET );
    }
}
