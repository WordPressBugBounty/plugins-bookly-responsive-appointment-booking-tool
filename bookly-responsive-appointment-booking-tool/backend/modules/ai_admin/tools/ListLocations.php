<?php
namespace Bookly\Backend\Modules\AiAdmin\Tools;

use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\LocationData;

/**
 * list_locations() — locations of the Locations add-on in their order: id, name, info, position
 * and the staff members who work there; the shape set_location and sync_locations_order take.
 */
class ListLocations extends Tool
{
    const NAME = 'list_locations';

    public function getName()
    {
        return self::NAME;
    }

    protected function description()
    {
        return 'Locations in their order: id, name, info, position, staff_ids.';
    }

    protected function parameters()
    {
        return array( 'type' => 'object', 'properties' => array() );
    }

    public function execute( array $arguments )
    {
        if ( ! Access::allowed( array( 'admin' ) ) ) {
            return self::json( array( 'error' => 'forbidden' ) );
        }
        if ( $unavailable = LocationData::unavailable() ) {
            return self::json( $unavailable );
        }

        return self::json( LocationData::locations() );
    }
}
