<?php
namespace Bookly\Backend\Modules\Settings\Proxy;

use Bookly\Lib;

/**
 * @method static array prepareToggleOptions( array $options ) Add option to enable PayPal Payments Standard.
 * @method static array prepareSetUpFields( array $items ) Add fields to set up the selected PayPal mode to the PayPal card description. */
abstract class PaypalPaymentsStandard extends Lib\Base\Proxy
{

}