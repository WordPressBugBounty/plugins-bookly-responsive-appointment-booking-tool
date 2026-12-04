<?php defined( 'ABSPATH' ) || exit; // Exit if accessed directly
use Bookly\Lib\Utils\Common;
use Bookly\Backend\Components;
use Bookly\Backend\Modules as Backend;
use Bookly\Backend\Modules\Calendar\Proxy;

/**
 * @var bool $has_staff
 */
?>
<div id="bookly-tbs" class="wrap bookly-css-root bookly-main-page-wrap">
    <?php Components\PageHeader\Renderer::render( $self::pageSlug(), __( 'Calendar', 'bookly-responsive-appointment-booking-tool' ) ) ?>
    <?php if ( $has_staff ) : ?>
        <div id="bookly-calendar-page"></div>
        <?php Components\Dialogs\Appointment\Edit\Dialog::render() ?>
        <?php Components\Dialogs\Appointment\Card\Dialog::render() ?>
        <?php Components\Dialogs\Appointment\Delete\Dialog::render() ?>
        <?php Components\Dialogs\Queue\Dialog::render() ?>
        <?php Proxy\Shared::renderAddOnsComponents() ?>
    <?php else : ?>
        <div class="bookly:card">
            <div class="bookly:card-body">
                <?php if ( Bookly\Lib\Config::proActive() ) : ?>
                    <?php Components\Notices\Proxy\Pro::renderWelcome() ?>
                <?php else : ?>
                    <div class="m-3">
                        <div class="h1"><?php esc_html_e( 'Welcome to Bookly and thank you for your choice!', 'bookly-responsive-appointment-booking-tool' ) ?></div>
                        <h4><?php esc_html_e( 'Bookly will simplify the booking process for your customers. This plugin creates another touchpoint to convert your visitors into customers. With Bookly your clients can see your availability, pick the services you provide, book them online and much more.', 'bookly-responsive-appointment-booking-tool' ) ?></h4>
                        <p><?php esc_html_e( 'To start using Bookly, you need to set up the services you provide and specify the staff members who will provide those services.', 'bookly-responsive-appointment-booking-tool' ) ?></p>
                        <ol>
                            <li><?php esc_html_e( 'Add a staff member (you can add only one service provider with a free version of Bookly).', 'bookly-responsive-appointment-booking-tool' ) ?></li>
                            <li><?php esc_html_e( 'Add services you provide (up to five with a free version of Bookly) and assign them to a staff member.', 'bookly-responsive-appointment-booking-tool' ) ?></li>
                            <li><?php esc_html_e( 'Go to Posts/Pages and click on the \'Add Bookly booking form\' button in the page editor to publish the booking form on your website.', 'bookly-responsive-appointment-booking-tool' ) ?></li>
                        </ol>
                        <p><?php printf( __( 'Bookly can boost your sales and scale together with your business. Get more features and remove the limits by upgrading to the paid version with the <a href="%s" target="_blank">Bookly Pro add-on</a>, which allows you to use a vast number of additional features and settings for booking services, install other add-ons for Bookly, and includes six months of customer support.', 'bookly-responsive-appointment-booking-tool' ), Common::prepareUrlReferrers( 'https://www.booking-wp-plugin.com/pricing', 'welcome' ) ) ?></p>
                        <hr>
                        <a class="btn btn-success" href="<?php echo Common::escAdminUrl( Backend\Staff\Ajax::pageSlug() ) ?>">
                            <?php esc_html_e( 'Add Staff Members', 'bookly-responsive-appointment-booking-tool' ) ?>
                        </a>
                        <a class="btn btn-success" href="<?php echo Common::escAdminUrl( Backend\Services\Ajax::pageSlug() ) ?>">
                            <?php esc_html_e( 'Add Services', 'bookly-responsive-appointment-booking-tool' ) ?>
                        </a>
                        <a class="btn btn-success" href="<?php echo Common::prepareUrlReferrers( 'https://www.booking-wp-plugin.com/pricing', 'welcome' ) ?>" target="_blank">
                            <?php esc_html_e( 'Try Bookly Pro add-on', 'bookly-responsive-appointment-booking-tool' ) ?>
                        </a>
                        <a class="btn btn-success" href="<?php echo Common::escAdminUrl( Backend\CloudProducts\Page::pageSlug() ) ?>">
                            <?php esc_html_e( 'Bookly Cloud', 'bookly-responsive-appointment-booking-tool' ) ?>
                        </a>
                    </div>
                <?php endif ?>
            </div>
        </div>
    <?php endif ?>
</div>
