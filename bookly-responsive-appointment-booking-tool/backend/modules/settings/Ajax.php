<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Lib;
use Bookly\Backend\Components\Settings\Schema;

class Ajax extends Page
{
    /**
     * Save tabs of the Svelte settings form: tabs => array( tab => values ).
     * Every tab is checked first, and nothing is saved if any value is wrong.
     * Each tab is saved with Page::saveTab(), so add-ons save it as with the classic form.
     */
    public static function settingsSave()
    {
        $tabs = self::parameter( 'tabs' );
        $schema = self::schemaTabs();
        if ( ! is_array( $tabs ) || empty( $tabs ) ) {
            wp_send_json_error( array( 'message' => __( 'Nothing to save.', 'bookly-responsive-appointment-booking-tool' ) ) );
        }
        $errors = array();
        foreach ( $tabs as $tab => $values ) {
            if ( ! isset( $schema[ $tab ] ) || ! is_array( $values ) ) {
                wp_send_json_error( array( 'message' => __( 'Nothing to save.', 'bookly-responsive-appointment-booking-tool' ) ) );
            }
            $tab_errors = Schema::validate( $schema[ $tab ], $values );
            if ( $tab_errors ) {
                $errors[ $tab ] = $tab_errors;
            }
        }
        if ( $errors ) {
            wp_send_json_error( compact( 'errors' ) );
        }

        $alert = array( 'success' => array(), 'error' => array() );
        foreach ( $tabs as $tab => $values ) {
            $tab_alert = self::saveTab( $tab, Schema::toParams( $schema[ $tab ], $values ) );
            foreach ( array( 'success', 'error' ) as $type ) {
                if ( ! empty( $tab_alert[ $type ] ) ) {
                    $alert[ $type ] = array_merge( $alert[ $type ], $tab_alert[ $type ] );
                }
            }
        }
        $alert['success'] = array_values( array_unique( $alert['success'] ) );
        $alert['error'] = array_values( array_unique( $alert['error'] ) );

        wp_send_json_success( array( 'alert' => $alert, 'tabs' => self::schemaData() ) );
    }

    public static function sendSmtpTest()
    {
        ob_start();
        $status = Lib\Utils\Mail::sendSmtp(
            self::parameter( 'to' ),
            'Test subject',
            'Test message',
            array(
                'is_html' => Lib\Config::sendEmailAsHtml(),
                'from' => array(
                    'email' => get_option( 'bookly_email_sender' ),
                    'name' => get_option( 'bookly_email_sender_name' ),
                ),
            ),
            array(),
            self::parameter( 'host' ),
            self::parameter( 'port' ),
            self::parameter( 'user' ),
            self::parameter( 'password' ),
            self::parameter( 'secure' ),
            4
        );
        $result = ob_get_clean();

        wp_send_json_success( array( 'result' => $result, 'status' => $status ) );
    }
}