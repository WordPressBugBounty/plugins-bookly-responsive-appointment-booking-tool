<?php
namespace Bookly\Backend\Modules\Calendar\Proxy;

use Bookly\Lib;

/**
 * @method static bool canSync( array $staff_members ) Whether 2-way sync with Apple Calendar is on and one of the staff members is connected.
 * @method static void renderSyncButton( array $staff_members ) Render Apple Calendar sync button.
 */
abstract class AppleCalendar extends Lib\Base\Proxy
{

}
