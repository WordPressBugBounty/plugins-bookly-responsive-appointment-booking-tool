<?php
namespace Bookly\Backend\Modules\News;

use Bookly\Lib;

class Page extends Lib\Base\Component
{
    /**
     * Render page.
     */
    public static function render()
    {
        self::enqueueScripts( array(
            'module' => array(
                'js/news-feed.js' => array( 'bookly-backend-globals' ),
                'js/news.js' => array( 'bookly-news-feed.js' ),
            ),
        ) );

        wp_localize_script( 'bookly-news-feed.js', 'BooklyL10nNews', array(
            'l10n' => array(
                'empty' => __( 'No news yet', 'bookly-responsive-appointment-booking-tool' ),
                'load_failed' => __( 'Couldn\'t load news', 'bookly-responsive-appointment-booking-tool' ),
                'new' => __( 'New', 'bookly-responsive-appointment-booking-tool' ),
                'show_more' => __( 'Show more', 'bookly-responsive-appointment-booking-tool' ),
                'try_again' => __( 'Try again', 'bookly-responsive-appointment-booking-tool' ),
            ),
        ) );

        self::renderTemplate( 'index' );
    }

    /**
     * @return int
     */
    public static function getNewsCount()
    {
        if ( isset ( $_REQUEST['page'] ) && $_REQUEST['page'] === self::pageSlug() ) {
            return 0;
        }
        
        return Lib\Entities\News::query()
            ->where( 'seen', 0 )
            ->count();
    }

    /**
     * Show 'News' submenu with counter inside Bookly main menu
     */
    public static function addBooklyMenuItem()
    {
        $news = __( 'News', 'bookly-responsive-appointment-booking-tool' );
        if ( get_option( 'bookly_gen_badge_consider_news' ) ) {
            $count = self::getNewsCount();
            add_submenu_page( 'bookly-menu', $news, sprintf( '%s <span class="update-plugins count-%d"><span class="update-count">%d</span></span>', $news, $count, $count ), Lib\Utils\Common::getRequiredCapability(),
                self::pageSlug(), function () { Page::render(); } );
        } else {
            add_submenu_page( 'bookly-menu', $news, $news, Lib\Utils\Common::getRequiredCapability(),
                self::pageSlug(), function () { Page::render(); } );
        }
    }

}