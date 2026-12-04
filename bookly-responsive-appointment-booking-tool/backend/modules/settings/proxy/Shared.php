<?php
namespace Bookly\Backend\Modules\Settings\Proxy;

use Bookly\Lib;

/**
 * @method static void  enqueueAssets() Enqueue assets for Settings page.
 * @method static array prepareCalendarAppointmentCodes( array $codes, string $participants ) Prepare codes for appointment description displayed in calendar.
 * @method static array prepareCodes( array $codes, string $section )
 * @method static array preparePaymentGateways( array $gateways ) Add payment gateway cards to the Payments tab description: slug => Components\Settings\Schema::gateway().
 * @method static array prepareSchemaTabs( array $tabs ) Add tabs of the settings form: tab => Components\Settings\Schema description; the menu item is the tab of the Settings submenu (Lib\Proxy\Shared::buildHeaderSubmenus).
 * @method static array prepareUrlFields( array $groups ) Add fields of add-ons to the groups of the URL Settings tab description: name => items.
 * @method static array prepareAdditionalFields( array $items ) Add groups of add-ons to the Additional tab description.
 * @method static array saveSettings( array $alert, string $tab, array $params ) Save add-on settings.
 */
abstract class Shared extends Lib\Base\Proxy
{

}