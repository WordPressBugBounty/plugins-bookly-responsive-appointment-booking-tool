<?php
namespace Bookly\Backend\Modules\AiAdmin\Tools;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\LocationData;

/**
 * get_staff_locations( staff_id ) — the locations a staff member works in with the "own settings"
 * switches of each pair; the shape set_staff_locations and set_staff_location_settings take.
 */
class GetStaffLocations extends Tool
{
    const NAME = 'get_staff_locations';

    public function getName()
    {
        return self::NAME;
    }

    protected function description()
    {
        return 'Locations of one staff member with the own-settings switches of each.';
    }

    protected function parameters()
    {
        return array(
            'type'       => 'object',
            'properties' => array( 'staff_id' => array( 'type' => 'integer' ) ),
            'required'   => array( 'staff_id' ),
        );
    }

    public function execute( array $arguments )
    {
        if ( ! Access::allowed( array( 'admin' ) ) ) {
            return self::json( array( 'error' => 'forbidden' ) );
        }
        if ( $unavailable = LocationData::unavailable() ) {
            return self::json( $unavailable );
        }
        $staff_id = isset( $arguments['staff_id'] ) ? (int) $arguments['staff_id'] : 0;
        if ( ! Lib\Entities\Staff::query()->where( 'id', $staff_id )->count() ) {
            return self::json( array( 'error' => 'unknown staff_id' ) );
        }

        return self::json( array( 'staff_id' => $staff_id, 'locations' => LocationData::staffLocations( $staff_id ) ) );
    }
}
