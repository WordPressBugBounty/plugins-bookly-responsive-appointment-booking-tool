<?php
namespace Bookly\Lib\Notifications;

abstract class WPML
{
    /** @var string|null */
    protected static $initial_lang;
    /** @var string|null Lang that notifications are being sent in */
    protected static $lang;

    /**
     * Get lang that notifications are being sent in, null outside switchLang() / restoreLang().
     * In wp-admin WPML String Translation translates into the admin user's language
     * regardless of switch_lang(), so this lang has to be passed explicitly.
     *
     * @return string|null
     */
    public static function getSendingLang()
    {
        return self::$lang;
    }

    /**
     * Get current WPML lang.
     *
     * @return string|null
     */
    public static function getLang()
    {
        global $sitepress;

        if ( $sitepress instanceof \SitePress ) {
            return $sitepress->get_current_language();
        }

        return null;
    }

    /**
     * Switch WPML lang.
     *
     * @param string $lang
     * @return string|null
     */
    public static function switchLang( $lang )
    {
        global $sitepress;

        if ( $sitepress instanceof \SitePress ) {
            if ( $lang != $sitepress->get_current_language() ) {
                if ( self::$initial_lang === null ) {
                    self::$initial_lang = $sitepress->get_current_language();
                }
                $sitepress->switch_lang( $lang );
                // WPML Multilingual CMS 3.9.2 // 2018-02
                // Does not overload the date translation
                $GLOBALS['wp_locale'] = new \WP_Locale();
            }
            self::$lang = $lang;

            return $lang;
        }

        return null;
    }

    /**
     * Switch WPML to default lang.
     *
     * @return string|null
     */
    public static function switchToDefaultLang()
    {
        global $sitepress;

        if ( $sitepress instanceof \SitePress ) {
            return self::switchLang( $sitepress->get_default_language() );
        }

        return null;
    }

    /**
     * Restore WPML lang.
     */
    public static function restoreLang()
    {
        if ( self::$initial_lang !== null ) {
            self::switchLang( self::$initial_lang );
            self::$initial_lang = null;
        }
        self::$lang = null;
    }
}