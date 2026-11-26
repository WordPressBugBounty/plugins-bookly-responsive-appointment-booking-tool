<?php
namespace Bookly\Lib;

abstract class FormSession
{
    /**
     * @return string
     */
    public static function createSession()
    {
        $form_session = new Entities\FormSession();
        $form_session->save();

        return $form_session->getToken();
    }

    /**
     * @param $token
     * @return array|mixed
     */
    public static function loadSession( $token )
    {
        $result = Entities\FormSession::query()
            ->where( 'token', $token )
            ->fetchVar( 'value' );

        return $result ? json_decode( $result, true ) : array();
    }

    /**
     * Load a session only for the browser that owns it (see visitorHash()).
     * The token travels in requests and return URLs, so the token alone must not open someone's session.
     *
     * @param mixed $token
     * @return array  empty when there is no such session or it belongs to another browser
     */
    public static function loadOwnSession( $token )
    {
        $data = is_string( $token ) && $token !== '' ? self::loadSession( $token ) : array();
        $hash = self::visitorHash();

        return $hash !== null && isset( $data['owner'] ) && is_string( $data['owner'] ) && hash_equals( $data['owner'], $hash )
            ? $data
            : array();
    }

    /**
     * @param mixed $token
     * @return bool
     */
    public static function isOwnSession( $token )
    {
        return (bool) self::loadOwnSession( $token );
    }

    /**
     * Hash of the secret this browser keeps in an HttpOnly cookie. A session stores the hash
     * under "owner" to be bound to the browser that created it.
     *
     * @param bool $create  set the cookie when the browser has none (must run before any output)
     * @return string|null
     */
    public static function visitorHash( $create = false )
    {
        $name = 'bookly-visitor-' . COOKIEHASH;
        $secret = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
        if ( ! is_string( $secret ) || ! preg_match( '/^[A-Za-z0-9]{32}$/', $secret ) ) {
            if ( ! $create || headers_sent() ) {
                return null;
            }
            $secret = wp_generate_password( 32, false );
            $_COOKIE[ $name ] = $secret;
            // header() instead of setcookie(): SameSite needs PHP 7.3 there.
            header( 'Set-Cookie: ' . $name . '=' . $secret . '; Path=/; HttpOnly; SameSite=Lax' . ( is_ssl() ? '; Secure' : '' ), false );
        }

        return hash( 'sha256', $secret );
    }

    /**
     * @param $token
     * @param $value
     * @param int $expire Expire in minutes
     * @return void
     */
    public static function saveSession( $token, $value, $expire = 30 )
    {
        try {
            Entities\FormSession::query()
                ->update()
                ->set( 'value', json_encode( $value ) )
                ->set( 'expire', date_create( current_time( 'mysql' ) )->modify( '+' . $expire . ' minutes' )->format( 'Y-m-d H:i:s' ) )
                ->where( 'token', $token )
                ->execute();
        } catch ( \Exception $e ) {
        }
    }

    /**
     * @param $token
     * @return void
     */
    public static function clearSession( $token )
    {
        try {
            Entities\FormSession::query()
                ->delete()
                ->where( 'token', $token )
                ->execute();
        } catch ( \Exception $e ) {
        }
    }

    /**
     * @return void
     */
    public static function clearExpiredSessions()
    {
        Entities\FormSession::query()
            ->delete()
            ->whereLt( 'expire', current_time( 'mysql' ) )
            ->execute();
    }
}