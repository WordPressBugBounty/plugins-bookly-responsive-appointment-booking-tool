<?php
namespace Bookly\Lib\Proxy;

use Bookly\Lib;
use BooklyLocations\Lib\Entities\Location;

/**
 * @method static void            addBooklyMenuItem() Add 'Locations' to Bookly menu.
 * @method static Lib\Slots\Staff addServices( Lib\Slots\Staff $staff, int $staff_id, int $service_id )
 * @method static Location|false  findById( int $location_id ) Find location by id
 * @method static Location[]      findByStaffId( int $staff_id ) Find locations by staff id.
 * @method static Location[]      getAll() Get all locations
 * @method static array           prepareLocationsForCombinedServices( array $locations, array $services ) Prepare Location Ids for combined services.
 * @method static int             prepareStaffLocationId( int $location_id, int $staff_id ) Prepare StaffService Location Id.
 * @method static int             prepareStaffScheduleLocationId( int $location_id, int $staff_id ) Prepare StaffService Location Id.
 * @method static int             prepareStaffSpecialDaysLocationId( int $location_id, int $staff_id ) Prepare StaffSpecialDays Location Id.
 * @method static Lib\Query       prepareStaffServiceQuery( Lib\Query $query ) Prepare StaffService Query.
 * @method static Lib\Query       prepareAppointmentsQuery( Lib\Query $query ) Prepare appointments Query.
 * @method static Lib\Query       prepareWorkingSchedule( Lib\Query $working_schedule, array $staff_ids ) Prepare working schedule for Finder
 * @method static Lib\Query       prepareSpecialDays( Lib\Query $special_days, array $staff_ids, \DateTime $start_date, \DateTime $end_date ) Prepare special days for Finder
 * @method static bool            servicesPerLocationAllowed() Get allow-services-per-location option.
 * @method static array           beforeDelete( array $location_ids ) Before deleting locations
 * @method static array           getStaffLocations( int|null $staff_id ) Links of staff members to locations (all when $staff_id is null): array( array( 'staff_id', 'location_id', 'custom_services', 'custom_schedule', 'custom_special_days' ) ), ints.
 * @method static int             saveLocation( int|null $location_id, array $fields ) Create (null id, placed last) or update a location with 'name' / 'info' of $fields. Returns the location id.
 * @method static void            deleteLocation( int $location_id ) Delete a location (its staff links go with it).
 * @method static void            updateLocationsPosition( array $positions ) Set positions: array( location_id => position ).
 */
abstract class Locations extends Lib\Base\Proxy
{

}