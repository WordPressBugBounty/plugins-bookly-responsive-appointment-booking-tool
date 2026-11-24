<?php
namespace Bookly\Lib\AiAdmin;

use Bookly\Lib;
use Bookly\Backend\Components\Dialogs\Staff\Edit\Model as StaffModel;

/**
 * Locations (Locations add-on) as the setup assistant reads and writes them: the shapes of
 * list_locations and get_staff_locations (assets/ai-setup/read_tools.yaml), which the location
 * actions take. While a proposal is checked, earlier items change the lists in State
 * ('location:rows', 'location:links'); reads fall through to the database.
 */
abstract class LocationData
{
    /** Option "Custom settings for location". */
    const PER_LOCATION_OPTION = 'bookly_locations_allow_services_per_location';

    /** Switches of a staff member at a location, as columns of bookly_staff_locations. */
    const SWITCHES = 'custom_services,custom_schedule,custom_special_days';

    /**
     * Answer of a read tool when the add-on cannot be used, or null.
     *
     * @return array|null
     */
    public static function unavailable()
    {
        if ( Lib\Config::locationsActive() ) {
            return null;
        }

        return array( 'unavailable' => Lib\Config::proActive() ? 'locations' : 'pro' );
    }

    /**
     * Error "addon_unavailable: …" for an action, or null.
     *
     * @return string|null
     */
    public static function addonError()
    {
        return Lib\Config::locationsActive() ? null : 'addon_unavailable: the Locations add-on (with Pro) is not active';
    }

    /**
     * Whether the option "Custom settings for location" is enabled (by an earlier item too).
     *
     * @param State|null $state
     * @return bool
     */
    public static function perLocation( $state = null )
    {
        $value = $state ? $state->get( 'option:' . self::PER_LOCATION_OPTION ) : get_option( self::PER_LOCATION_OPTION );

        return (bool) (int) $value;
    }

    /**
     * Switches the staff dialog offers: special days only with the Special Days add-on.
     *
     * @return string[]
     */
    public static function switches()
    {
        $switches = explode( ',', self::SWITCHES );
        if ( ! Lib\Config::specialDaysActive() ) {
            $switches = array_diff( $switches, array( 'custom_special_days' ) );
        }

        return array_values( $switches );
    }

    /**
     * Locations without staff, in their order: array( array( 'id', 'name', 'info', 'position' ) ).
     *
     * @param State|null $state
     * @return array
     */
    public static function rows( $state = null )
    {
        if ( $state && $state->has( 'location:rows' ) ) {
            return $state->get( 'location:rows' );
        }
        $rows = array();
        if ( Lib\Config::locationsActive() ) {
            foreach ( (array) Lib\Proxy\Locations::getAll() as $row ) {
                $rows[] = array(
                    'id'       => (int) $row['id'],
                    'name'     => (string) $row['name'],
                    'info'     => (string) $row['info'],
                    'position' => (int) $row['position'],
                );
            }
        }

        return $rows;
    }

    /**
     * Links of staff members to locations: array( array( 'staff_id', 'location_id', switches… ) ).
     * Ids of objects created by earlier items are "$N".
     *
     * @param State|null $state
     * @return array
     */
    public static function links( $state = null )
    {
        if ( $state && $state->has( 'location:links' ) ) {
            return $state->get( 'location:links' );
        }

        return Lib\Config::locationsActive() ? (array) Lib\Proxy\Locations::getStaffLocations( null ) : array();
    }

    /**
     * list_locations: locations in their order with the ids of their staff.
     *
     * @param State|null $state
     * @return array
     */
    public static function locations( $state = null )
    {
        $links = self::links( $state );
        $list  = array();
        foreach ( self::rows( $state ) as $row ) {
            $row['staff_ids'] = array();
            foreach ( $links as $link ) {
                if ( (string) $link['location_id'] === (string) $row['id'] ) {
                    $row['staff_ids'][] = $link['staff_id'];
                }
            }
            sort( $row['staff_ids'] );
            $list[] = $row;
        }

        return $list;
    }

    /**
     * Location by id ("$N" too) or null.
     *
     * @param mixed      $location_id
     * @param State|null $state
     * @return array|null
     */
    public static function find( $location_id, $state = null )
    {
        if ( ! is_scalar( $location_id ) ) {
            return null;
        }
        foreach ( self::locations( $state ) as $location ) {
            if ( (string) $location['id'] === (string) $location_id ) {
                return $location;
            }
        }

        return null;
    }

    /**
     * Name of a location for the card.
     *
     * @param mixed      $location_id
     * @param State|null $state
     * @return string
     */
    public static function name( $location_id, $state = null )
    {
        $location = self::find( $location_id, $state );
        if ( ! $location ) {
            return '#' . $location_id;
        }

        return $location['name'] === '' ? 'Untitled' : $location['name'];
    }

    /**
     * Links of one staff member, in the order of the locations.
     *
     * @param mixed      $staff_id
     * @param State|null $state
     * @return array location_id => link
     */
    public static function staffLinks( $staff_id, $state = null )
    {
        $by_location = array();
        foreach ( self::links( $state ) as $link ) {
            if ( (string) $link['staff_id'] === (string) $staff_id ) {
                $by_location[ (string) $link['location_id'] ] = $link;
            }
        }
        $list = array();
        foreach ( self::rows( $state ) as $row ) {
            if ( isset( $by_location[ (string) $row['id'] ] ) ) {
                $list[ (string) $row['id'] ] = $by_location[ (string) $row['id'] ];
            }
        }

        return $list;
    }

    /**
     * get_staff_locations.locations.
     *
     * @param mixed      $staff_id
     * @param State|null $state
     * @return array
     */
    public static function staffLocations( $staff_id, $state = null )
    {
        $list = array();
        foreach ( self::staffLinks( $staff_id, $state ) as $location_id => $link ) {
            $item = array( 'location_id' => is_numeric( $location_id ) ? (int) $location_id : $location_id, 'name' => self::name( $location_id, $state ) );
            foreach ( self::switches() as $switch ) {
                $item[ $switch ] = (bool) $link[ $switch ];
            }
            $item['own_services'] = is_numeric( $location_id ) ? count( StaffData::services( $staff_id, $state, (int) $location_id ) ) : 0;
            $list[] = $item;
        }

        return $list;
    }

    /**
     * Ids of the staff member's locations where a switch acts (the option is on and the switch is set).
     *
     * @param mixed      $staff_id
     * @param string     $switch custom_services | custom_schedule | custom_special_days
     * @param State|null $state
     * @return array
     */
    public static function ownLocations( $staff_id, $switch, $state = null )
    {
        $ids = array();
        if ( ! Lib\Config::locationsActive() || ! self::perLocation( $state ) ) {
            return $ids;
        }
        foreach ( self::staffLinks( $staff_id, $state ) as $location_id => $link ) {
            if ( $link[ $switch ] ) {
                $ids[] = is_numeric( $location_id ) ? (int) $location_id : $location_id;
            }
        }

        return $ids;
    }

    /**
     * Upcoming appointments of a staff member at a location (statuses that hold time).
     *
     * @param int $staff_id
     * @param int $location_id
     * @return array array( 'count', 'first' => Y-m-d[] )
     */
    public static function upcoming( $staff_id, $location_id )
    {
        $rows = Lib\Entities\Appointment::query( 'a' )
            ->select( 'a.start_date' )
            ->innerJoin( 'CustomerAppointment', 'ca', 'ca.appointment_id = a.id' )
            ->where( 'a.staff_id', (int) $staff_id )
            ->where( 'a.location_id', (int) $location_id )
            ->whereGt( 'a.start_date', current_time( 'mysql' ) )
            ->whereIn( 'ca.status', Lib\Proxy\CustomStatuses::prepareBusyStatuses( array(
                Lib\Entities\CustomerAppointment::STATUS_PENDING,
                Lib\Entities\CustomerAppointment::STATUS_APPROVED,
            ) ) )
            ->groupBy( 'a.id' )
            ->sortBy( 'a.start_date' )
            ->fetchCol( 'a.start_date' );
        $first = array();
        foreach ( array_slice( $rows, 0, 3 ) as $date ) {
            $first[] = substr( $date, 0, 10 );
        }

        return array( 'count' => count( $rows ), 'first' => $first );
    }

    /**
     * Card warning about upcoming appointments, or null.
     *
     * @param mixed  $staff_id
     * @param mixed  $location_id
     * @param string $what what keeps the appointments as they are
     * @param State  $state
     * @return string|null
     */
    public static function upcomingWarning( $staff_id, $location_id, $what, State $state )
    {
        if ( ! is_numeric( $staff_id ) || ! is_numeric( $location_id ) ) {
            return null;
        }
        $upcoming = self::upcoming( $staff_id, $location_id );
        if ( ! $upcoming['count'] ) {
            return null;
        }

        return sprintf(
            '%s has %d upcoming appointment(s) in %s (from %s): %s',
            StaffData::name( $staff_id, $state ),
            $upcoming['count'],
            self::name( $location_id, $state ),
            implode( ', ', $upcoming['first'] ),
            $what
        );
    }

    /**
     * Error "forbidden: …" when the current user is not a Bookly admin, or null.
     *
     * @return string|null
     */
    public static function forbidden()
    {
        return Access::allowed( array( 'admin' ) ) ? null : 'forbidden: only a Bookly admin changes locations';
    }

    /**
     * A location id the item may refer to: an existing one or "$N" of a location created earlier.
     *
     * @param mixed $location_id
     * @param State $state
     * @return bool
     */
    public static function exists( $location_id, State $state )
    {
        return self::find( $location_id, $state ) !== null;
    }

    /* ------------------------------------------------------------------ writes through the staff dialog */

    /**
     * Change the locations of a staff member and their switches through the model of the staff
     * dialog, as its Save does: details.location_ids and the location keys of the sections.
     *
     * @param int   $staff_id
     * @param array $add      location ids that join, with switches off
     * @param array $remove   location ids that leave (the link goes with its switches)
     * @param array $switches location_id => array( switch => bool ) for locations the staff member keeps or joins
     * @return array snapshot for undoStaff(), or array( 'error' => … )
     */
    public static function saveStaff( $staff_id, array $add, array $remove, array $switches = array() )
    {
        $staff = Lib\Entities\Staff::find( (int) $staff_id, false );
        if ( ! $staff ) {
            return array( 'error' => 'staff_not_found: ' . $staff_id );
        }
        $model   = StaffModel::load( $staff );
        $old     = $model;
        $partial = array( 'id' => (int) $staff_id );
        if ( $add || $remove ) {
            $ids = array_map( 'intval', (array) $model['details']['location_ids'] );
            $ids = array_values( array_unique( array_merge( array_diff( $ids, array_map( 'intval', $remove ) ), array_map( 'intval', $add ) ) ) );
            $model['details']['location_ids'] = $ids;
            $partial['details']               = $model['details'];
        }
        $sections = array( 'custom_services' => 'services', 'custom_schedule' => 'schedule', 'custom_special_days' => 'special_days' );
        foreach ( $switches as $location_id => $set ) {
            foreach ( $set as $switch => $on ) {
                $section = $sections[ $switch ];
                if ( ! isset( $model[ $section ] ) ) {
                    return array( 'error' => 'model_section_missing: the staff dialog has no ' . $section );
                }
                $key = (string) (int) $location_id;
                if ( $on && ! isset( $model[ $section ][ $key ] ) ) {
                    // The location's own rows as they are stored: nothing is copied from the general ones.
                    $stored = StaffModel::loadLocation( $staff, (int) $location_id );
                    $model[ $section ][ $key ] = isset( $stored[ $section ] ) ? $stored[ $section ] : array();
                } elseif ( ! $on ) {
                    unset( $model[ $section ][ $key ] );
                }
                $partial[ $section ] = $model[ $section ];
            }
        }
        if ( count( $partial ) === 1 ) {
            return array( 'staff_id' => (int) $staff_id, 'before' => array(), 'after' => array() );
        }
        if ( $errors = StaffModel::validate( $partial ) ) {
            return array( 'error' => 'staff_model: ' . implode( '; ', $errors ) );
        }
        $snapshot = array( 'staff_id' => (int) $staff_id, 'before' => array(), 'after' => array() );
        foreach ( array_keys( $partial ) as $section ) {
            if ( $section !== 'id' ) {
                $snapshot['before'][ $section ] = $old[ $section ];
            }
        }
        // A location that leaves takes its switches with it: undo returns them.
        foreach ( array( 'services', 'schedule', 'special_days' ) as $section ) {
            if ( isset( $old[ $section ] ) && ! isset( $snapshot['before'][ $section ] ) && array_intersect( array_map( 'strval', $remove ), array_keys( (array) $old[ $section ] ) ) ) {
                $snapshot['before'][ $section ] = $old[ $section ];
            }
        }
        // A location turned to its own schedule without stored hours gets them on save; undo removes them.
        $snapshot['created_schedule'] = array();
        if ( isset( $partial['schedule'] ) ) {
            foreach ( array_keys( $partial['schedule'] ) as $key ) {
                if ( $key !== StaffModel::DEFAULT_LOCATION && ! isset( $old['schedule'][ $key ] )
                    && ! Lib\Entities\StaffScheduleItem::query()->where( 'staff_id', (int) $staff_id )->where( 'location_id', (int) $key )->count() ) {
                    $snapshot['created_schedule'][] = (int) $key;
                }
            }
        }
        $staff = StaffModel::save( $partial );
        $saved = StaffModel::load( $staff );
        foreach ( array_keys( $snapshot['before'] ) as $section ) {
            $snapshot['after'][ $section ] = $saved[ $section ];
        }

        return $snapshot;
    }

    /**
     * Restore the sections saveStaff() changed, only if they still have the values it wrote.
     *
     * @param array $snapshot
     * @return bool
     */
    public static function undoStaff( array $snapshot )
    {
        if ( empty( $snapshot['staff_id'] ) || empty( $snapshot['before'] ) ) {
            return true;
        }
        $staff = Lib\Entities\Staff::find( $snapshot['staff_id'], false );
        if ( ! $staff ) {
            return false;
        }
        $current = StaffModel::load( $staff );
        foreach ( $snapshot['after'] as $section => $value ) {
            if ( ! isset( $current[ $section ] ) || $current[ $section ] != $value ) {
                return false;
            }
        }
        StaffModel::save( array_merge( array( 'id' => (int) $staff->getId() ), $snapshot['before'] ) );
        if ( ! empty( $snapshot['created_schedule'] ) ) {
            Lib\Entities\StaffScheduleItem::query()
                ->delete()
                ->where( 'staff_id', (int) $staff->getId() )
                ->whereIn( 'location_id', $snapshot['created_schedule'] )
                ->execute();
        }

        return true;
    }
}
