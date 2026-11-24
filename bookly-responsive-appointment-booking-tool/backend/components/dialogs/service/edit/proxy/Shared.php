<?php
namespace Bookly\Backend\Components\Dialogs\Service\Edit\Proxy;

use Bookly\Lib;

/**
 * @method static array prepareServiceModel( array $model, Lib\Entities\Service $service ) Add add-on sections to the service model.
 * @method static array prepareServiceMeta( array $meta, string $type ) Add add-on reference data for the service dialog.
 * @method static array validateServiceModel( array $errors, array $model ) Validate add-on sections, errors are keyed by model path.
 * @method static Lib\Entities\Service applyServiceModel( Lib\Entities\Service $service, array $model ) Set service fields from add-on sections, no writes.
 * @method static array prepareServiceSummary( array $summary, Lib\Entities\Service $service ) Add add-on facts to the preview card of a service.
 * @method static void  saveServiceModel( Lib\Entities\Service $service, array $model, array $sync_fields ) Save add-on sections of saved service; $sync_fields — 'price' and/or 'capacity' to copy to linked staff.
 */
abstract class Shared extends Lib\Base\Proxy
{

}
