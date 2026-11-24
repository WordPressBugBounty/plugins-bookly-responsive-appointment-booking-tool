<?php
namespace Bookly\Backend\Components\Dialogs\Staff\Edit\Proxy;

use Bookly\Lib;

/**
 * @method static array editStaffAdvanced( array $data, Lib\Entities\Staff $staff ) Prepare edit staff form.
 * @method static array preUpdateStaffAdvanced( array $data, Lib\Entities\Staff $staff, array $parameters ) Do stuff before staff update.
 * @method static void  renderStaffDetails( Lib\Entities\Staff $staff ) Render Details tab of staff edit form.
 * @method static array preUpdateStaffDetails( array $data, Lib\Entities\Staff $staff, array $parameters ) Update staff settings in add-ons.
 * @method static void  updateStaffDetails( Lib\Entities\Staff $staff, array $parameters ) Update staff settings in add-ons.
 * @method static array updateStaffAdvanced( array $data, Lib\Entities\Staff $staff, array $params ) Update staff settings in add-ons.
 * @method static void  updateStaffSchedule( array $_post ) Update staff schedule settings in add-ons.
 * @method static void  updateStaffSpecialDays( array $_post ) Update staff special days settings in add-ons.
 * @method static void  updateStaffServices( array $_post ) Update staff services settings in add-ons.
 * @method static void  renderStaffServiceLabels() Render column header for controls on Services tab.
 * @method static void  renderStaffService( int $staff_id, Lib\Entities\Service $service, array $services_data, array $attributes = array() ) Render controls for staff on Services tab.
 * @method static void  renderStaffServiceTail( int $staff_id, Lib\Entities\Service $service, int $location_id, $attributes = array() ) Render controls for Staff on tab services.
 * @method static array prepareStaffModel( array $model, Lib\Entities\Staff $staff ) Add add-on sections to the staff model.
 * @method static array prepareStaffModelLocation( array $sections, Lib\Entities\Staff $staff, int $location_id ) Add add-on sections per location with the stored settings of the location (Model::loadLocation()).
 * @method static array prepareStaffMeta( array $meta, Lib\Entities\Staff $staff ) Add add-on reference data for the staff dialog.
 * @method static array restrictStaffModel( array $model, Lib\Entities\Staff $own ) Drop add-on sections a staff member may not change in own profile.
 * @method static array prepareStaffVisibilities( array $values ) Add visibility values of add-ons.
 * @method static array validateStaffModel( array $errors, array $model ) Validate add-on sections, errors are keyed by model path.
 * @method static Lib\Entities\Staff applyStaffModel( Lib\Entities\Staff $staff, array $model ) Set staff fields from add-on sections, no writes.
 * @method static array prepareStaffServiceModel( array $row, array $stored, Lib\Entities\Staff $staff, int|null $location_id ) Add add-on fields to a row of the services section; $stored is the staff service row with the service type.
 * @method static Lib\Entities\StaffService applyStaffServiceModel( Lib\Entities\StaffService $staff_service, array $row ) Set staff service fields of add-ons from a row of the services section, no writes.
 * @method static void  saveStaffModel( Lib\Entities\Staff $staff, array $model ) Save add-on sections of saved staff member.
 * @method static void  savedStaffModel( Lib\Entities\Staff $staff, array $model ) After the save is committed: what cannot be rolled back (e-mails).
 * @method static array prepareStaffSummary( array $summary, Lib\Entities\Staff $staff ) Add add-on facts to the preview card: subtitle, locations, integrations.
 * @method static array|null staffIntegrationAction( array|null $result, Lib\Entities\Staff $staff, string $integration, string $action, array $data ) Run an immediate action of an integration (connect, disconnect, list calendars); null if not handled.
 */
abstract class Shared extends Lib\Base\Proxy
{

}