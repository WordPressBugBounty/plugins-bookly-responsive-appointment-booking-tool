<?php
namespace Bookly\Lib\Utils;

abstract class Advertisement
{
    /**
     * Texts and link of an advertisement: { texts: { content, button }, button_url }, null when it is not shown.
     *
     * @param string $internal_id
     * @return array|null
     */
    public static function data( $internal_id )
    {
        $ads = get_option( 'bookly_advertisement', array() );
        if ( ! $ads || ! is_array( $ads ) ) {
            return array(
                'texts' => array(
                    'content' => sprintf( __( 'To get access to more <a href="%s" target="_blank">features</a>, lifetime free updates and 24/7 support, upgrade to the Pro version of Bookly.', 'bookly-responsive-appointment-booking-tool' ), 'https://hub.bookly.pro/go/bookly-addon-pro' ),
                    'button' => __( 'Upgrade', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'button_url' => 'https://hub.bookly.pro/go/bookly-pricing',
            );
        }
        foreach ( $ads as $ad ) {
            if ( $ad['internal_id'] == $internal_id ) {
                return $ad;
            }
        }

        return null;
    }

    public static function render( $internal_id, $show = true, $echo = true )
    {
        if ( $show ) {
            $ad_data = self::data( $internal_id );
            if ( $ad_data ) {
                // Start output buffering.
                ob_start();
                ob_implicit_flush( 0 );

                printf( '<div class="alert alert-info"><div class="row"><div class="col-12 col-sm-8 align-content-center">%s</div><div class="col-12 col-sm-4 text-right align-self-sm-center"><a href="%s" class="btn btn-info mt-4 mt-sm-0" target="_blank">%s</a></div></div></div>', $ad_data['texts']['content'], $ad_data['button_url'], $ad_data['texts']['button'] );

                if ( ! $echo ) {
                    return ob_get_clean();
                }
                echo ob_get_clean();
            }
        }
    }

    public static function isVisible( $internal_id )
    {
        $ads = get_option( 'bookly_advertisement', array() );
        if ( ! $ads || ! is_array( $ads ) ) {
            return true;
        } else {
            foreach ( $ads as $ad ) {
                if ( $ad['internal_id'] == $internal_id ) {
                    return true;
                }
            }
        }

        return false;
    }
}