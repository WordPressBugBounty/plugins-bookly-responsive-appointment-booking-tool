<?php
namespace Bookly\Backend\Components\Dialogs\Notification\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Notification;
use Bookly\Lib\DataHolders\Notification\Settings;
use Bookly\Backend\Modules\Notifications\Lib\Codes;

/**
 * Notification as one document for the notification dialog of every channel.
 *
 * The stored format stays as it was: the columns of the row, and "settings" as the JSON the
 * senders read (Lib\DataHolders\Notification\Settings). Settings keys the dialog does not
 * know are kept. The message is the stored text as is: email text is the WordPress kind
 * where an empty line starts a paragraph, wpautop() is applied when the email is sent.
 */
abstract class Model
{
    const RECIPIENTS = 'customer,staff,admin,organizer,custom';

    /** Settings keys holding numbers. */
    const NUMERIC_SETTINGS = 'option,offset_hours,offset_bidirectional_hours,at_hour,offset_before_hours,before_at_hour';

    /**
     * @param Notification $notification
     * @return array
     */
    public static function load( Notification $notification )
    {
        $recipients = array();
        foreach ( explode( ',', self::RECIPIENTS ) as $recipient ) {
            $recipients[ $recipient ] = (bool) $notification->{'getTo' . ucfirst( $recipient )}();
        }
        $settings = json_decode( (string) $notification->getSettings(), true );
        $settings = array_merge( Settings::getDefault(), is_array( $settings ) ? $settings : array() );
        foreach ( explode( ',', self::NUMERIC_SETTINGS ) as $key ) {
            if ( is_numeric( $settings[ $key ] ) ) {
                $settings[ $key ] = (int) $settings[ $key ];
            }
        }
        // A notification without a status is sent at any status, see Settings::prepare().
        if ( ! is_string( $settings['status'] ) || $settings['status'] === '' ) {
            $settings['status'] = 'any';
        }
        if ( ! is_array( $settings['services'] ) ) {
            $settings['services'] = array( 'any' => 'any', 'ids' => array() );
        }
        $settings['services'] +=array( 'any' => 'any', 'ids' => array() );
        $settings['services']['ids'] = array_values( array_map( 'strval', (array) $settings['services']['ids'] ) );
        $settings['payment_statuses'] = array_values( array_map( 'strval', (array) $settings['payment_statuses'] ) );

        return array(
            'id' => $notification->getId() ? (int) $notification->getId() : null,
            'gateway' => (string) $notification->getGateway(),
            'type' => (string) $notification->getType(),
            'name' => (string) $notification->getName(),
            'active' => (bool) $notification->getActive(),
            'recipients' => $recipients,
            'custom_recipients' => (string) $notification->getCustomRecipients(),
            'subject' => (string) $notification->getSubject(),
            'message' => (string) $notification->getMessage(),
            'attach' => array(
                'ics' => (bool) $notification->getAttachIcs(),
                'invoice' => (bool) $notification->getAttachInvoice(),
            ),
            'settings' => $settings,
        );
    }

    /**
     * New notification of the channel: the first event, to the client, enabled.
     *
     * @param string $gateway
     * @return array
     */
    public static function draft( $gateway )
    {
        $notification = new Notification();
        $notification
            ->setGateway( $gateway )
            ->setType( Notification::TYPE_NEW_BOOKING )
            ->setActive( 1 )
            ->setToCustomer( 1 )
            ->setSettings( json_encode( Settings::getDefault() ) );

        return self::load( $notification );
    }

    /**
     * Reference data for the dialog of the channel.
     *
     * @param string $gateway
     * @param string|null $current type of the notification being edited: listed even when
     *                             the site no longer offers it, so it opens as it is
     * @return array
     */
    public static function meta( $gateway, $current = null )
    {
        $types = Types::get( $gateway );
        if ( $current !== null && ! isset( $types[ $current ] ) ) {
            $type = Types::find( $gateway, $current );
            if ( $type ) {
                $type['unavailable'] = true;
                $types[ $current ] = $type;
            }
        }
        $codes = new Codes( $gateway === 'email' ? 'email' : 'sms' );
        $codes_by_type = array();
        $groups = array();
        foreach ( array_keys( $types ) as $type ) {
            $editor = Lib\Utils\CodesCatalog::forEditor( $codes->getCodes( $type ) );
            $codes_by_type[ $type ] = $editor['codes'];
            $groups = $editor['groups'];
        }

        $statuses = array( array( 'value' => 'any', 'label' => __( 'Any', 'bookly-responsive-appointment-booking-tool' ) ) );
        foreach ( Lib\Entities\CustomerAppointment::getStatuses() as $status ) {
            $statuses[] = array( 'value' => (string) $status, 'label' => Lib\Entities\CustomerAppointment::statusToString( $status ) );
        }

        $services = array();
        foreach ( Lib\Utils\Common::getServiceDataForDropDown( 's.type <> "package"' ) as $category ) {
            foreach ( $category['items'] as $service ) {
                $services[] = array( 'value' => (string) $service['id'], 'label' => $service['title'], 'group' => (string) $category['name'] );
            }
        }

        return array(
            'types' => array_values( $types ),
            'type_groups' => Types::groups(),
            'codes' => $codes_by_type,
            'code_groups' => $groups,
            'statuses' => $statuses,
            'services' => $services,
            'payment_statuses' => array(
                array( 'value' => Lib\Entities\Payment::STATUS_PENDING, 'label' => Lib\Entities\Payment::statusToString( Lib\Entities\Payment::STATUS_PENDING ) ),
                array( 'value' => Lib\Entities\Payment::STATUS_COMPLETED, 'label' => Lib\Entities\Payment::statusToString( Lib\Entities\Payment::STATUS_COMPLETED ) ),
                array( 'value' => 'no_payment', 'label' => __( 'No payment', 'bookly-responsive-appointment-booking-tool' ) ),
            ),
            'timing' => self::timingOptions(),
            'default_settings' => Settings::getDefault(),
            'invoices' => Lib\Config::invoicesActive(),
        );
    }

    /**
     * Problems of the model, by path.
     *
     * @param array $model
     * @return array path => message
     */
    public static function validate( array $model )
    {
        $errors = array();
        $gateway = isset( $model['gateway'] ) ? $model['gateway'] : '';
        $types = Types::get( $gateway );
        if ( ! $types ) {
            $errors['gateway'] = __( 'Unknown', 'bookly-responsive-appointment-booking-tool' );

            return $errors;
        }
        $stored = empty( $model['id'] ) ? null : Notification::find( $model['id'] );
        if ( ! empty( $model['id'] ) && ! $stored ) {
            // Deleted while the dialog was open (another tab): saving must not create a new one.
            $errors['id'] = __( 'Notification not found', 'bookly-responsive-appointment-booking-tool' );

            return $errors;
        }
        $type = isset( $model['type'] ) ? $model['type'] : '';
        if ( ! isset( $types[ $type ] ) ) {
            // A type this site no longer offers (an add-on was turned off) is kept on an existing notification.
            if ( ! $stored || $stored->getType() !== $type ) {
                $errors['type'] = __( 'Unknown', 'bookly-responsive-appointment-booking-tool' );
            }
        }
        $recipients = isset( $model['recipients'] ) && is_array( $model['recipients'] ) ? $model['recipients'] : array();
        if ( ! empty( $recipients['custom'] ) ) {
            foreach ( self::customRecipients( isset( $model['custom_recipients'] ) ? $model['custom_recipients'] : '' ) as $line ) {
                $valid = $gateway === 'email'
                    ? is_email( $line )
                    : self::validPhone( $line );
                if ( ! $valid ) {
                    $errors['custom_recipients'] = $gateway === 'email'
                        ? __( 'Invalid email', 'bookly-responsive-appointment-booking-tool' ) . ': ' . $line
                        : __( 'Invalid phone number', 'bookly-responsive-appointment-booking-tool' ) . ': ' . $line;
                    break;
                }
            }
        }

        return $errors;
    }

    /**
     * A phone the notification can be sent to: digits with the usual separators, at least one digit.
     *
     * @param string $phone
     * @return bool
     */
    public static function validPhone( $phone )
    {
        return (bool) preg_match( '/^\+?[0-9 ()\-.]{5,}$/', $phone ) && (bool) preg_match( '/[0-9]/', $phone );
    }

    /**
     * Create or update the notification.
     *
     * @param array $model
     * @param string|null $text message as typed, see entity()
     * @return Notification
     */
    public static function save( array $model, $text = null )
    {
        $notification = self::entity( $model, $text );
        $notification->save();

        return $notification;
    }

    /**
     * The notification as the model describes it, not saved: the stored one with the
     * changes of the dialog, or a new one.
     *
     * @param array $model
     * @param string|null $text message as typed, before the HTML filter of the request:
     *                          SMS, voice and WhatsApp texts are not HTML, so "<3" or "a < b" stay as they are
     * @return Notification
     */
    public static function entity( array $model, $text = null )
    {
        $notification = new Notification();
        if ( ! empty( $model['id'] ) ) {
            $notification->load( $model['id'] );
        } else {
            $notification->setGateway( $model['gateway'] );
        }
        // The channel of a stored notification is the stored one, whatever the model says.
        $message = isset( $model['message'] ) ? (string) $model['message'] : '';
        if ( $text !== null && $notification->getGateway() !== 'email' ) {
            $message = (string) $text;
        }
        $type = $model['type'];
        // "option" is read only by the events with a choice of the send time (Settings::prepare()),
        // so it is kept as stored for the others.
        $settings = isset( $model['settings'] ) && is_array( $model['settings'] ) ? $model['settings'] : array();
        if ( isset( $settings['services']['ids'] ) ) {
            $settings['services']['ids'] = array_values( array_map( 'strval', (array) $settings['services']['ids'] ) );
        } elseif ( isset( $settings['services'] ) ) {
            $settings['services']['ids'] = array();
        }
        if ( isset( $settings['payment_statuses'] ) ) {
            $settings['payment_statuses'] = array_values( array_map( 'strval', (array) $settings['payment_statuses'] ) );
        }

        $recipients = isset( $model['recipients'] ) && is_array( $model['recipients'] ) ? $model['recipients'] : array();
        $notification
            ->setType( $type )
            ->setName( (string) $model['name'] )
            ->setActive( empty( $model['active'] ) ? 0 : 1 )
            // Stored as typed: the senders split the lines themselves.
            ->setCustomRecipients( isset( $model['custom_recipients'] ) ? (string) $model['custom_recipients'] : '' )
            ->setSubject( isset( $model['subject'] ) ? (string) $model['subject'] : '' )
            ->setMessage( $message )
            ->setAttachIcs( empty( $model['attach']['ics'] ) ? 0 : 1 )
            ->setAttachInvoice( empty( $model['attach']['invoice'] ) ? 0 : 1 )
            // As JSON already: the senders read it from an unsaved notification too.
            ->setSettings( json_encode( $settings ) );
        foreach ( explode( ',', self::RECIPIENTS ) as $recipient ) {
            $notification->{'setTo' . ucfirst( $recipient )}( empty( $recipients[ $recipient ] ) ? 0 : 1 );
        }

        return $notification;
    }

    /**
     * Lines of the custom recipients, trimmed, without empty ones.
     *
     * @param string|array $value
     * @return string[]
     */
    protected static function customRecipients( $value )
    {
        $lines = is_array( $value ) ? $value : preg_split( '/\r\n|\r|\n/', (string) $value );

        return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
    }

    /**
     * Choices of the send time, as the former dialog listed them.
     *
     * @return array
     */
    protected static function timingOptions()
    {
        $before = __( 'before', 'bookly-responsive-appointment-booking-tool' );
        $after = __( 'after', 'bookly-responsive-appointment-booking-tool' );
        $interval = function ( $hours ) {
            return Lib\Utils\DateTime::secondsToInterval( abs( $hours ) * HOUR_IN_SECONDS );
        };
        $months = function ( $n ) {
            return sprintf( _n( '%d month', '%d months', $n, 'bookly-responsive-appointment-booking-tool' ), $n );
        };

        $offset_hours = array();
        foreach ( array_merge( range( 1, 24 ), range( 48, 336, 24 ), array( 504, 672 ) ) as $hour ) {
            $offset_hours[] = array( 'value' => $hour, 'label' => $interval( $hour ) );
        }
        $offset_hours[] = array( 'value' => 720, 'label' => sprintf( _n( '%d day', '%d days', 30, 'bookly-responsive-appointment-booking-tool' ), 30 ) );

        $days_before = array(
            array( 'value' => -8760, 'label' => '1 ' . __( 'year', 'bookly-responsive-appointment-booking-tool' ) . ' ' . $before ),
            array( 'value' => -4380, 'label' => $months( 6 ) . ' ' . $before ),
            array( 'value' => -2920, 'label' => $months( 4 ) . ' ' . $before ),
            array( 'value' => -2190, 'label' => $months( 3 ) . ' ' . $before ),
            array( 'value' => -1460, 'label' => $months( 2 ) . ' ' . $before ),
        );
        foreach ( array_merge( array( -672, -504 ), range( -336, -24, 24 ) ) as $hour ) {
            $days_before[] = array( 'value' => $hour, 'label' => $interval( $hour ) . ' ' . $before );
        }
        $same_day = array( 'value' => 0, 'label' => __( 'on the same day', 'bookly-responsive-appointment-booking-tool' ) );
        $days_after = array();
        foreach ( array_merge( range( 24, 336, 24 ), array( 504, 672 ) ) as $hour ) {
            $days_after[] = array( 'value' => $hour, 'label' => $interval( $hour ) . ' ' . $after );
        }
        foreach ( array( 2 => 1460, 3 => 2190, 4 => 2920, 6 => 4380 ) as $n => $hour ) {
            $days_after[] = array( 'value' => $hour, 'label' => $months( $n ) . ' ' . $after );
        }
        $days_after[] = array( 'value' => 8760, 'label' => '1 ' . __( 'year', 'bookly-responsive-appointment-booking-tool' ) . ' ' . $after );

        $hours = array();
        foreach ( range( 0, 23 ) as $hour ) {
            $hours[] = array( 'value' => $hour, 'label' => Lib\Utils\DateTime::formatTime( $hour * HOUR_IN_SECONDS ) );
        }

        // The agenda goes out before the day only: the former list ended with the same day.
        $agenda_days = array_slice( $days_before, 5 );
        $agenda_days[] = $same_day;

        return array(
            'offset_hours' => $offset_hours,
            'perform' => array(
                array( 'value' => 'before', 'label' => $before ),
                array( 'value' => 'after', 'label' => $after ),
            ),
            'offset_bidirectional_hours' => array_merge( $days_before, array( $same_day ), $days_after ),
            'offset_before_hours' => $agenda_days,
            'hours' => $hours,
        );
    }
}
