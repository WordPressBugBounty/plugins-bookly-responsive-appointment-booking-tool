<?php
namespace Bookly\Backend\Components\Dialogs\Notification\Edit;

use Bookly\Lib;

class Dialog extends Lib\Base\Component
{
    /**
     * Notification dialog of a channel (window.BooklyNotificationDialog).
     *
     * @param string $gateway email|sms|voice|whatsapp
     */
    public static function render( $gateway )
    {
        // Images of an email come from the media library.
        $gateway === 'email' && wp_enqueue_media();

        self::enqueueScripts( array(
            'module' => array( 'js/notification-dialog.js' => $gateway === 'email' ? array( 'bookly-backend-globals', 'media-views' ) : array( 'bookly-backend-globals' ) ),
        ) );

        $titles = array(
            'email' => array( __( 'New email notification', 'bookly-responsive-appointment-booking-tool' ), __( 'Edit email notification', 'bookly-responsive-appointment-booking-tool' ) ),
            'sms' => array( __( 'New SMS notification', 'bookly-responsive-appointment-booking-tool' ), __( 'Edit SMS notification', 'bookly-responsive-appointment-booking-tool' ) ),
            'voice' => array( __( 'New voice notification', 'bookly-responsive-appointment-booking-tool' ), __( 'Edit voice notification', 'bookly-responsive-appointment-booking-tool' ) ),
            'whatsapp' => array( __( 'New WhatsApp notification', 'bookly-responsive-appointment-booking-tool' ), __( 'Edit WhatsApp notification', 'bookly-responsive-appointment-booking-tool' ) ),
        );

        wp_localize_script( 'bookly-notification-dialog.js', 'BooklyL10nNotificationDialog', array(
            'gateway' => $gateway,
            // Where a test goes unless the user types another address.
            'test_to' => $gateway === 'email' ? wp_get_current_user()->user_email : get_option( 'bookly_sms_administrator_phone' ),
            // Email design around the message in the preview; the marker stands for the message.
            'email_layout' => $gateway === 'email' && Lib\Config::sendEmailAsHtml() && Lib\Utils\EmailLayout::current() !== Lib\Utils\EmailLayout::NONE
                ? Lib\Utils\EmailLayout::wrap( '<!--bookly-email-content-->' )
                : '',
            'l10n' => array(
                'new' => $titles[ $gateway ][0],
                'edit' => $titles[ $gateway ][1],
                'name' => __( 'Name', 'bookly-responsive-appointment-booking-tool' ),
                'name_help' => __( 'Enter notification name which will be displayed in the list.', 'bookly-responsive-appointment-booking-tool' ),
                'active' => __( 'Active', 'bookly-responsive-appointment-booking-tool' ),
                'when' => __( 'When', 'bookly-responsive-appointment-booking-tool' ),
                'to' => _x( 'To', 'message recipient', 'bookly-responsive-appointment-booking-tool' ),
                'message' => __( 'Message', 'bookly-responsive-appointment-booking-tool' ),
                'type' => __( 'Type', 'bookly-responsive-appointment-booking-tool' ),
                'type_help' => __( 'Select the type of event at which the notification is sent.', 'bookly-responsive-appointment-booking-tool' ),
                'scheduled' => __( 'Scheduled notifications (require cron setup)', 'bookly-responsive-appointment-booking-tool' ),
                'unavailable' => __( 'This event is no longer offered on this site: its add-on is not active. The notification is kept as it is.', 'bookly-responsive-appointment-booking-tool' ),
                'send' => __( 'Send', 'bookly-responsive-appointment-booking-tool' ),
                'at' => _x( 'at', 'at time', 'bookly-responsive-appointment-booking-tool' ),
                'status' => __( 'Appointment status', 'bookly-responsive-appointment-booking-tool' ),
                'services' => __( 'Services', 'bookly-responsive-appointment-booking-tool' ),
                'any' => __( 'Any', 'bookly-responsive-appointment-booking-tool' ),
                'all_services' => __( 'All services', 'bookly-responsive-appointment-booking-tool' ),
                'services_n' => __( 'Services: %s', 'bookly-responsive-appointment-booking-tool' ),
                'no_service' => __( 'No service selected', 'bookly-responsive-appointment-booking-tool' ),
                'selected_n' => __( '%s selected', 'bookly-responsive-appointment-booking-tool' ),
                'select_all' => __( 'Select all', 'bookly-responsive-appointment-booking-tool' ),
                'payment_statuses' => __( 'Associated payment status', 'bookly-responsive-appointment-booking-tool' ),
                'payment_statuses_help' => __( 'Select the payment status required for this notification to be sent', 'bookly-responsive-appointment-booking-tool' ),
                'any_status' => __( 'Any status', 'bookly-responsive-appointment-booking-tool' ),
                'nothing_selected' => __( 'Nothing selected', 'bookly-responsive-appointment-booking-tool' ),
                'recipients' => __( 'Recipients', 'bookly-responsive-appointment-booking-tool' ),
                'recipients_help' => __( 'Choose who will receive this notification.', 'bookly-responsive-appointment-booking-tool' ),
                'recipient' => array(
                    'customer' => __( 'Client', 'bookly-responsive-appointment-booking-tool' ),
                    'staff' => __( 'Staff', 'bookly-responsive-appointment-booking-tool' ),
                    'admin' => __( 'Administrators', 'bookly-responsive-appointment-booking-tool' ),
                    'organizer' => __( 'Organizer', 'bookly-responsive-appointment-booking-tool' ),
                    'custom' => __( 'Custom', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'custom_help' => $gateway === 'email'
                    ? __( 'You can enter multiple email addresses (one per line)', 'bookly-responsive-appointment-booking-tool' )
                    : __( 'You can enter multiple phone numbers (one per line)', 'bookly-responsive-appointment-booking-tool' ),
                'no_recipients' => __( 'No recipients: the notification is not sent to anyone.', 'bookly-responsive-appointment-booking-tool' ),
                'subject' => __( 'Subject', 'bookly-responsive-appointment-booking-tool' ),
                'body' => __( 'Body', 'bookly-responsive-appointment-booking-tool' ),
                'text' => __( 'Text', 'bookly-responsive-appointment-booking-tool' ),
                'edit_tab' => __( 'Edit', 'bookly-responsive-appointment-booking-tool' ),
                'preview' => __( 'Preview', 'bookly-responsive-appointment-booking-tool' ),
                'preview_note' => __( 'With sample values', 'bookly-responsive-appointment-booking-tool' ),
                'bold' => __( 'Bold', 'bookly-responsive-appointment-booking-tool' ),
                'italic' => __( 'Italic', 'bookly-responsive-appointment-booking-tool' ),
                'link' => __( 'Link', 'bookly-responsive-appointment-booking-tool' ),
                'link_prompt' => __( 'Link address', 'bookly-responsive-appointment-booking-tool' ),
                'image' => __( 'Image', 'bookly-responsive-appointment-booking-tool' ),
                'attach_ics' => __( 'Attach ICS file', 'bookly-responsive-appointment-booking-tool' ),
                'attach_invoice' => __( 'Attach invoice', 'bookly-responsive-appointment-booking-tool' ),
                'template' => __( 'Template', 'bookly-responsive-appointment-booking-tool' ),
                'template_help' => __( 'Only approved templates can be sent.', 'bookly-responsive-appointment-booking-tool' ),
                'header' => __( 'Header', 'bookly-responsive-appointment-booking-tool' ),
                'variable' => __( 'Variable', 'bookly-responsive-appointment-booking-tool' ),
                'no_templates' => __( 'No templates', 'bookly-responsive-appointment-booking-tool' ),
                'template_statuses' => array(
                    'APPROVED' => __( 'Approved', 'bookly-responsive-appointment-booking-tool' ),
                    'IN_APPEAL' => __( 'In appeal', 'bookly-responsive-appointment-booking-tool' ),
                    'PENDING' => __( 'Pending', 'bookly-responsive-appointment-booking-tool' ),
                    'REJECTED' => __( 'Rejected', 'bookly-responsive-appointment-booking-tool' ),
                    'PENDING_DELETION' => __( 'Pending deletion', 'bookly-responsive-appointment-booking-tool' ),
                    'DELETED' => __( 'Deleted', 'bookly-responsive-appointment-booking-tool' ),
                    'DISABLED' => __( 'Disabled', 'bookly-responsive-appointment-booking-tool' ),
                    'PAUSED' => __( 'Paused', 'bookly-responsive-appointment-booking-tool' ),
                    'LIMIT_EXCEEDED' => __( 'Limit exceeded', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'test' => $gateway === 'voice'
                    ? __( 'Test call…', 'bookly-responsive-appointment-booking-tool' )
                    : __( 'Send test…', 'bookly-responsive-appointment-booking-tool' ),
                'test_send' => $gateway === 'voice'
                    ? __( 'Call', 'bookly-responsive-appointment-booking-tool' )
                    : __( 'Send', 'bookly-responsive-appointment-booking-tool' ),
                'test_to' => $gateway === 'email'
                    ? __( 'Email', 'bookly-responsive-appointment-booking-tool' )
                    : __( 'Phone', 'bookly-responsive-appointment-booking-tool' ),
                'test_help' => __( 'The message as it is now, saved or not, with sample data.', 'bookly-responsive-appointment-booking-tool' ),
                'save' => __( 'Save', 'bookly-responsive-appointment-booking-tool' ),
                'create' => __( 'Create', 'bookly-responsive-appointment-booking-tool' ),
                'cancel' => __( 'Cancel', 'bookly-responsive-appointment-booking-tool' ),
                'failed' => __( 'Something went wrong. Please try again.', 'bookly-responsive-appointment-booking-tool' ),
                'code_editor' => Lib\Utils\Codes::editorL10n(),
            ),
        ) );
    }
}
