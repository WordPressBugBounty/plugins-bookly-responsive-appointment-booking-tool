<?php
namespace Bookly\Backend\Modules\Settings\Proxy;

use Bookly\Lib;

/**
 * @method static array preSaveSettings( array $alert, array $params ) Pre-save Google Calendar settings.
 * @method static array prepareSyncFields( array $fields ) Synchronization fields of the Google Calendar tab: the sync mode select first (Components\Settings\Schema).
 */
abstract class AdvancedGoogleCalendar extends Lib\Base\Proxy
{

}