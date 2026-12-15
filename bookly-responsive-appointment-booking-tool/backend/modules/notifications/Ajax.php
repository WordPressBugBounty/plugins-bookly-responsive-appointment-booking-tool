<?php
namespace Bookly\Backend\Modules\Notifications;

use Bookly\Lib;

class Ajax extends Lib\Base\Ajax
{
    /**
     * Save general settings for notifications.
     */
    public static function saveGeneralSettingsForNotifications()
    {
        update_option( 'bookly_email_send_as', self::parameter( 'bookly_email_send_as' ) );
        $layout = self::parameter( 'bookly_email_layout' );
        if ( array_key_exists( $layout, Lib\Utils\EmailLayout::options() ) ) {
            update_option( 'bookly_email_layout', $layout );
        }
        update_option( 'bookly_email_reply_to_customers', self::parameter( 'bookly_email_reply_to_customers' ) );
        update_option( 'bookly_email_sender', self::parameter( 'bookly_email_sender' ) );
        update_option( 'bookly_email_sender_name', self::parameter( 'bookly_email_sender_name' ) );
        update_option( 'bookly_ntf_processing_interval', (int) self::parameter( 'bookly_ntf_processing_interval' ) );

        wp_send_json_success();
    }

    /**
     * Load tab data for email notifications page.
     */
    public static function emailNotificationsLoadTab()
    {
        $tab = self::parameter( 'tab', 'notifications' );

        switch ( $tab ) {
            case 'settings' :
                $response = array(
                    'html' => self::renderTemplate( '_settings', array(), false ),
                );
                break;
            case 'logs' :
                $response = array(
                    'html' => Proxy\Pro::renderLogs(),
                    'datatables' => Proxy\Pro::getLogsSettings(),
                );
                break;
            default:
                $datatables = Lib\Utils\Tables::getSettings( Lib\Utils\Tables::EMAIL_NOTIFICATIONS );
                $response = array(
                    'html' => self::renderTemplate( '_notifications', compact( 'datatables' ), false ),
                );
                break;
        }

        wp_send_json_success( $response );
    }
}