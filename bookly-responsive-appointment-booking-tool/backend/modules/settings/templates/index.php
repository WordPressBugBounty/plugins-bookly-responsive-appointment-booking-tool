<?php defined( 'ABSPATH' ) || exit; // Exit if accessed directly
use Bookly\Backend\Components;
?>
<div id="bookly-tbs" class="wrap bookly-css-root bookly-main-page-wrap">
    <?php Components\PageHeader\Renderer::render( $self::pageSlug(), __( 'Settings', 'bookly-responsive-appointment-booking-tool' ) ) ?>

    <?php // The menu and the tabs are drawn by the settings form (settings.js) ?>
    <div id="bookly-settings-page"></div>
</div>
