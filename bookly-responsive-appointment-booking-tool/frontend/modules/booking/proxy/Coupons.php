<?php
namespace Bookly\Frontend\Modules\Booking\Proxy;

use Bookly\Lib;

/**
 * @method static void renderPaymentStep( Lib\UserBookingData $userData ) Render coupons block for Payment step.
 * @method static \BooklyCoupons\Lib\Entities\Coupon findOneByCode( string $code ) Return coupon entity.
 * @method static void claim( integer $id ) Claim coupon
 * @method static Lib\UserBookingData|bool validForBooking( Lib\UserBookingData $userData ) Whether the coupon set in booking data can still be applied (false if not).
 */
abstract class Coupons extends Lib\Base\Proxy
{

}