<?php
namespace Bookly\Backend\Components\Dialogs\Customer\Edit\Proxy;

use Bookly\Lib;

/**
 * @method static array prepareL10n( array $localize )
 * @method static array prepareCustomerModel( array $model, Lib\Entities\Customer $customer ) Add add-on keys to "details" and add-on sections to the customer model.
 * @method static array prepareCustomerMeta( array $meta, Lib\Entities\Customer $customer ) Add add-on reference data for the customer dialog.
 * @method static array validateCustomerModel( array $errors, array $model ) Validate add-on keys and sections, errors are keyed by model path.
 * @method static Lib\Entities\Customer applyCustomerModel( Lib\Entities\Customer $customer, array $model ) Set customer fields from add-on keys and sections, no writes.
 * @method static void  saveCustomerModel( Lib\Entities\Customer $customer, array $model ) Save add-on sections of saved customer, inside the save transaction.
 * @method static void  savedCustomerModel( Lib\Entities\Customer $customer, array $model ) After the save is committed: what cannot be rolled back (e-mails).
 * @method static array prepareCustomerSummary( array $summary, Lib\Entities\Customer $customer ) Add add-on facts to the preview card: subtitle, tags, fields.
 */
abstract class Shared extends Lib\Base\Proxy
{

}
