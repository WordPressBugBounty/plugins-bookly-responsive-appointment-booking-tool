<?php
namespace Bookly\Frontend\Modules\Booking\Proxy;

use Bookly\Lib;

/**
 * @method static \BooklyGiftCards\Lib\Entities\GiftCard findOneGiftCardByCode( string $code ) Return gift card entity.
 * @method static Lib\UserBookingData|bool validForBooking( Lib\UserBookingData $userData ) Whether the gift card set in booking data can still be applied (false if not).
 */
abstract class GiftCards extends Lib\Base\Proxy
{

}