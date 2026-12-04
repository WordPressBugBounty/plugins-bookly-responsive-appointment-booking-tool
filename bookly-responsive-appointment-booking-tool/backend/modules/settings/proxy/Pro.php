<?php
namespace Bookly\Backend\Modules\Settings\Proxy;

use Bookly\Lib;

/**
 * @method static array prepareAppointmentsFields( array $groups ) Add Pro fields to the groups of the Appointments tab description: name => items.
 * @method static array prepareUrlFields( array $groups ) Add Pro fields to the groups of the URL Settings tab description: name => items.
 * @method static array prepareCustomersFields( array $groups ) Add Pro fields to the groups of the Customers tab description: name => items.
 * @method static array prepareMinimumTimeRequirementFields( array $items ) Add minimum time requirement prior to booking and canceling to the General tab description.
 */
abstract class Pro extends Lib\Base\Proxy
{

}