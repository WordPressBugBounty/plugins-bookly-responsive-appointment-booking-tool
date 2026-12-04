<?php defined( 'ABSPATH' ) || exit; // Exit if accessed directly
use Bookly\Backend\Components\PageHeader\Renderer as PageHeaderRenderer;
?>
<div class="wrap bookly-css-root bookly-main-page-wrap">
    <?php PageHeaderRenderer::render( $self::pageSlug(), __( 'News', 'bookly-responsive-appointment-booking-tool' ) ) ?>
    <div id="bookly-news-feed"></div>
</div>
