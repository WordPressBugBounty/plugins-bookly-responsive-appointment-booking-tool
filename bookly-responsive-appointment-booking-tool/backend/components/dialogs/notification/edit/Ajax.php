<?php
namespace Bookly\Backend\Components\Dialogs\Notification\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Notification;

class Ajax extends Lib\Base\Ajax
{
    /**
     * Notification model and reference data for the dialog.
     */
    public static function getNotificationModel()
    {
        $notification = Notification::find( self::parameter( 'id' ) );
        if ( ! $notification ) {
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'notification' => Model::load( $notification ),
            'meta' => Model::meta( $notification->getGateway(), $notification->getType() ),
        ) );
    }

    /**
     * Model of a new notification of the channel.
     */
    public static function getNotificationDraft()
    {
        $gateway = self::parameter( 'gateway' );
        if ( ! in_array( $gateway, array( 'email', 'sms', 'voice', 'whatsapp' ), true ) ) {
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'notification' => Model::draft( $gateway ),
            'meta' => Model::meta( $gateway ),
        ) );
    }

    /**
     * WhatsApp templates of the Cloud account.
     */
    public static function getWhatsappTemplates()
    {
        $list = Lib\Cloud\API::getInstance()->getProduct( Lib\Cloud\Account::PRODUCT_WHATSAPP )->getTemplates();
        if ( Lib\Cloud\API::getInstance()->getErrors() ) {
            wp_send_json_error( array( 'message' => current( Lib\Cloud\API::getInstance()->getErrors() ) ) );
        }

        wp_send_json_success( $list );
    }

    /**
     * Create or update a notification from the model.
     */
    public static function saveNotificationModel()
    {
        $model = self::parameter( 'notification' );
        if ( ! is_array( $model ) ) {
            wp_send_json_error();
        }
        $errors = Model::validate( $model );
        if ( $errors ) {
            wp_send_json_error( compact( 'errors' ) );
        }

        try {
            $notification = Model::save( $model, self::text() );
        } catch ( \Exception $e ) {
            Lib\Utils\Log::error( $e->getMessage(), $e->getFile(), $e->getLine() );
            wp_send_json_error();
        }

        wp_send_json_success( array( 'notification' => Model::load( $notification ) ) );
    }

    /**
     * Send the notification as the dialog has it, saved or not, with sample data.
     */
    public static function sendTestNotification()
    {
        $model = self::parameter( 'notification' );
        $to = trim( (string) self::parameter( 'to' ) );
        if ( ! is_array( $model ) ) {
            wp_send_json_error();
        }
        $errors = Model::validate( $model );
        if ( isset( $errors['gateway'] ) || isset( $errors['id'] ) || isset( $errors['type'] ) ) {
            wp_send_json_error( array( 'message' => current( $errors ) ) );
        }
        if ( $model['gateway'] === 'email' ? ! is_email( $to ) : ! Model::validPhone( $to ) ) {
            wp_send_json_error( array( 'message' => $model['gateway'] === 'email'
                ? __( 'Invalid email', 'bookly-responsive-appointment-booking-tool' )
                : __( 'Invalid phone number', 'bookly-responsive-appointment-booking-tool' ) ) );
        }

        try {
            $sent = Lib\Notifications\Test\Sender::sendNotification( Model::entity( $model, self::text() ), $to );
        } catch ( \Exception $e ) {
            Lib\Utils\Log::error( $e->getMessage(), $e->getFile(), $e->getLine() );
            $sent = false;
        }

        if ( $sent ) {
            wp_send_json_success( array( 'message' => sprintf( $model['gateway'] === 'voice'
                ? __( 'Calling %s', 'bookly-responsive-appointment-booking-tool' )
                : __( 'Sent to %s', 'bookly-responsive-appointment-booking-tool' ), $to ) ) );
        }
        $cloud_error = $model['gateway'] === 'email' ? '' : current( Lib\Cloud\API::getInstance()->getErrors() );
        wp_send_json_error( array( 'message' => $cloud_error ?: __( 'Failed', 'bookly-responsive-appointment-booking-tool' ) ) );
    }

    /**
     * Message as typed, for the channels whose text is not HTML.
     *
     * @return string|null
     */
    protected static function text()
    {
        $model = self::unfilteredParameter( 'notification' );

        return is_array( $model ) && isset( $model['message'] ) && is_string( $model['message'] ) ? $model['message'] : null;
    }
}
