<?php
namespace Bookly\Backend\Modules\AiAdmin\Tools;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\LocationData;
use Bookly\Lib\AiAdmin\StaffData;

/**
 * get_staff({staff_id}) — one staff member in the shape the staff actions take: profile fields
 * (set_staff), services (set_staff_services), weekly schedule (set_staff_schedule,
 * set_staff_schedule_break), special days from today on (set_staff_special_day), and what the
 * dialog offers on this site.
 */
class GetStaff extends Tool
{
    const NAME = 'get_staff';

    public function getName()
    {
        return self::NAME;
    }

    protected function description()
    {
        return 'One staff member in the shape the staff actions take: staff, services, schedule, special_days, allowed values.';
    }

    protected function parameters()
    {
        return array(
            'type'       => 'object',
            'properties' => array(
                'staff_id'    => array( 'type' => 'integer', 'description' => 'Id from list_staff.' ),
                'location_id' => array( 'type' => 'integer', 'description' => 'Id from get_staff_locations: adds the own settings of that location.' ),
            ),
            'required'   => array( 'staff_id' ),
        );
    }

    public function execute( array $arguments )
    {
        if ( ! Access::allowed( array( 'admin' ) ) ) {
            return self::json( array( 'error' => 'forbidden' ) );
        }
        $staff_id = isset( $arguments['staff_id'] ) ? (int) $arguments['staff_id'] : 0;
        if ( ! StaffData::exists( $staff_id ) ) {
            return self::json( array( 'error' => 'unknown staff_id' ) );
        }
        $profile = StaffData::profile( $staff_id );
        $result  = array(
            'staff'    => array_merge( array( 'id' => $staff_id ), $profile ),
            'services' => StaffData::services( $staff_id ),
            'schedule' => array(),
        );
        $schedule = StaffData::schedule( $staff_id );
        foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $key ) {
            $result['schedule'][ $key ] = $schedule[ $key ];
        }
        $unavailable = array();
        if ( Lib\Config::specialDaysActive() ) {
            $result['special_days'] = array();
            foreach ( StaffData::specialDays( $staff_id ) as $day ) {
                unset( $day['id'] );
                $result['special_days'][] = $day;
            }
        } else {
            $unavailable['special_days'] = 'special-days';
        }
        if ( Lib\Config::locationsActive() ) {
            $result['location_schedules'] = StaffData::ownLocations( $staff_id, 'schedule' );
            $result['location_services']  = StaffData::ownLocations( $staff_id, 'services' );
            if ( isset( $arguments['location_id'] ) ) {
                $result['location'] = self::location( $staff_id, (int) $arguments['location_id'] );
            }
        }
        $result['allowed'] = array(
            'services'          => StaffData::allowedServices(),
            'gateways'          => array_keys( Lib\Utils\Common::getGateways() ),
            'time_step_minutes' => StaffData::step(),
        );
        if ( ! Lib\Config::proActive() ) {
            foreach ( array( 'category_id', 'gateways', 'time_zone', 'working_time_limit' ) as $field ) {
                $unavailable[ $field ] = 'pro';
            }
        }
        if ( ! Lib\Config::groupBookingActive() ) {
            $unavailable['capacity'] = 'group-booking';
        }
        $result['unavailable'] = $unavailable ?: new \stdClass();

        return self::json( $result );
    }

    /**
     * Own settings of the staff member at a location: services, schedule and special days of the
     * location where its switch is on; a switched-off part is null (the general one applies there).
     *
     * @param int $staff_id
     * @param int $location_id
     * @return array
     */
    protected static function location( $staff_id, $location_id )
    {
        $links = LocationData::staffLinks( $staff_id );
        if ( ! isset( $links[ (string) $location_id ] ) ) {
            return array( 'location_id' => $location_id, 'error' => 'the staff member does not work in this location (get_staff_locations)' );
        }
        $location = array( 'location_id' => $location_id, 'services' => null, 'schedule' => null );
        if ( in_array( $location_id, StaffData::ownLocations( $staff_id, 'services' ), true ) ) {
            $location['services'] = StaffData::services( $staff_id, null, $location_id );
        }
        if ( in_array( $location_id, StaffData::ownLocations( $staff_id, 'schedule' ), true ) ) {
            $schedule = StaffData::schedule( $staff_id, null, $location_id );
            $location['schedule'] = array();
            foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $key ) {
                $location['schedule'][ $key ] = $schedule[ $key ];
            }
        }
        if ( Lib\Config::specialDaysActive() ) {
            $location['special_days'] = null;
            if ( in_array( $location_id, StaffData::ownLocations( $staff_id, 'special_days' ), true ) ) {
                $location['special_days'] = array();
                foreach ( StaffData::specialDays( $staff_id, null, $location_id ) as $day ) {
                    unset( $day['id'] );
                    $location['special_days'][] = $day;
                }
            }
        }

        return $location;
    }
}
