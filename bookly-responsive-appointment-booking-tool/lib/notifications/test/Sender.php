<?php
namespace Bookly\Lib\Notifications\Test;

use Bookly\Lib\Entities\Notification;
use Bookly\Lib\Notifications\Base;
use Bookly\Lib\Notifications\Assets\Item;
use Bookly\Lib\Notifications\Assets\Test\Codes;

abstract class Sender extends Base\Sender
{
    /**
     * Send one notification, saved or not, with sample data to the given address or phone,
     * the way its first recipient would get it: the client, otherwise staff, otherwise administrators.
     *
     * @param Notification $notification
     * @param string $to email address or phone number
     * @return bool
     */
    public static function sendNotification( Notification $notification, $to )
    {
        $codes = Proxy\Shared::buildCodes( new Codes(), $notification );
        if ( $notification->getToCustomer() ) {
            $recipient = self::RECIPIENT_CLIENT;
        } elseif ( $notification->getToStaff() ) {
            $recipient = self::RECIPIENT_STAFF;
        } elseif ( $notification->getToAdmin() ) {
            $recipient = self::RECIPIENT_ADMINS;
        } else {
            $recipient = self::RECIPIENT_CLIENT;
        }

        switch ( $notification->getGateway() ) {
            case 'email':
                // Attachments are built from a booking; codes of other types have none.
                $attachments = $codes instanceof Item\Codes ? new Item\Attachments( $codes ) : null;

                return static::_sendEmailTo( $recipient, $to, $notification, $codes, $attachments );
            case 'sms':
                return static::_sendSmsTo( $recipient, $to, $notification, $codes );
            case 'voice':
                return static::_callTo( $recipient, $to, $notification, $codes );
            case 'whatsapp':
                return static::_sendWhatsAppMessageTo( $recipient, $to, $notification, $codes );
        }

        return false;
    }
}
