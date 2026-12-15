<?php defined( 'ABSPATH' ) || exit; // Exit if accessed directly
use Bookly\Backend\Components\Settings\Selects;
use Bookly\Backend\Components\Controls\Inputs;
use Bookly\Lib\Utils;

$bookly_email_sender_name = get_option( 'bookly_email_sender_name' ) == '' ?
    get_option( 'blogname' ) : get_option( 'bookly_email_sender_name' );
$bookly_email_sender = get_option( 'bookly_email_sender' ) == '' ?
    get_option( 'admin_email' ) : get_option( 'bookly_email_sender' );
$layouts = array();
foreach ( Utils\EmailLayout::options() as $layout => $title ) {
    $layouts[] = array( $layout, $title );
}
foreach ( range( 1, 23 ) as $hours ) {
    $bookly_ntf_processing_interval_values[] = array( $hours, Utils\DateTime::secondsToInterval( $hours * HOUR_IN_SECONDS ) );
}
?>
<form id="bookly-email-settings-form">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group">
                <label for="bookly-email-sender-name"><?php esc_html_e( 'Sender name', 'bookly-responsive-appointment-booking-tool' ) ?></label>
                <input id="bookly-email-sender-name" name="bookly_email_sender_name" class="form-control" type="text" value="<?php echo esc_attr( $bookly_email_sender_name ) ?>">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="form-group">
                <label for="bookly-email-sender"><?php esc_html_e( 'Sender email', 'bookly-responsive-appointment-booking-tool' ) ?></label>
                <input id="bookly-email-sender" name="bookly_email_sender" class="form-control" type="text" value="<?php echo esc_attr( $bookly_email_sender ) ?>">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <?php Selects::renderRadios( 'bookly_email_send_as', __( 'Send emails as', 'bookly-responsive-appointment-booking-tool' ), __( 'HTML allows formatting, colors, fonts, positioning, etc. With Text you must use Text mode of rich-text editors below. On some servers only text emails are sent successfully.', 'bookly-responsive-appointment-booking-tool' ),
                array( 'html' => array( 'title' => __( 'HTML', 'bookly-responsive-appointment-booking-tool' ) ), 'text' => array( 'title' => __( 'Text', 'bookly-responsive-appointment-booking-tool' ) ) )
            ) ?>
        </div>
    </div>
    <?php // HTML emails only: nested under "Send emails as", shown by email-notifications.js ?>
    <div class="row" id="bookly-email-layout-row">
        <div class="col-md-12">
            <div class="bookly:ms-4 bookly:border-s bookly:border-border bookly:ps-4 bookly:mb-4">
                <?php Selects::renderSingleValue( 'bookly_email_layout', Utils\EmailLayout::current(), __( 'Email design', 'bookly-responsive-appointment-booking-tool' ), __( 'The logo and contacts come from Settings > Company.', 'bookly-responsive-appointment-booking-tool' ), $layouts ) ?>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <?php Selects::renderRadios( 'bookly_email_reply_to_customers', __( 'Reply directly to customers', 'bookly-responsive-appointment-booking-tool' ), __( 'If this option is enabled then the email address of the customer is used as a sender email address for notifications sent to staff members and administrators.', 'bookly-responsive-appointment-booking-tool' ) ) ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <?php Selects::renderSingle( 'bookly_ntf_processing_interval', __( 'Scheduled notifications retry period', 'bookly-responsive-appointment-booking-tool' ), __( 'Set period of time when system will attempt to deliver notification to user. Notification will be discarded after period expiration.', 'bookly-responsive-appointment-booking-tool' ), $bookly_ntf_processing_interval_values ) ?>
        </div>
    </div>
    <?php Inputs::renderCsrf() ?>
</form>
