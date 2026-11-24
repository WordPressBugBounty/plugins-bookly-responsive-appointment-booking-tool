<?php
namespace Bookly\Lib\AiAdmin\Actions;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\Format;
use Bookly\Lib\AiAdmin\LocationData;
use Bookly\Lib\AiAdmin\StaffData;
use Bookly\Lib\AiAdmin\State;

/**
 * set_location — create a location or change its name, info and staff (Locations add-on,
 * Locations → New / Edit Location) (assets/ai-setup/actions/set_location.yaml). Staff are only the
 * changes: each one is saved through the model of the staff dialog, as its Details tab does.
 */
class SetLocation implements ActionInterface
{
    /**
     * @inheritDoc
     */
    public function validate( array $args, State $state )
    {
        if ( $error = LocationData::forbidden() ) {
            return array( $error );
        }
        if ( $error = LocationData::addonError() ) {
            return array( $error );
        }
        foreach ( array_keys( $args ) as $key ) {
            if ( ! in_array( $key, array( 'location_id', 'name', 'info', 'staff' ), true ) ) {
                return array( 'arguments: unknown argument ' . $key );
            }
        }
        $is_new   = ! isset( $args['location_id'] );
        $location = null;
        if ( ! $is_new ) {
            $location = is_numeric( $args['location_id'] ) ? LocationData::find( (int) $args['location_id'], $state ) : null;
            if ( ! $location ) {
                return array( 'location_not_found: ' . wp_json_encode( $args['location_id'] ) . ' — ids from list_locations; omit location_id to create one' );
            }
        }
        $errors = array();
        if ( $is_new || array_key_exists( 'name', $args ) ) {
            $name = isset( $args['name'] ) && is_string( $args['name'] ) ? trim( $args['name'] ) : '';
            if ( $name === '' ) {
                $errors[] = 'name_required: the location name is empty';
            } elseif ( mb_strlen( $name ) > 255 ) {
                $errors[] = 'name_too_long: at most 255 characters';
            }
        }
        if ( array_key_exists( 'info', $args ) ) {
            if ( ! is_string( $args['info'] ) ) {
                $errors[] = 'info: a string, "" clears it';
            } elseif ( strlen( $args['info'] ) > 65535 ) {
                $errors[] = 'info_too_long: at most 65535 characters';
            }
        }
        list ( $add, $remove, $staff_errors ) = self::staff( $args, $location, $state );
        $errors = array_merge( $errors, $staff_errors );
        if ( ! $errors && ! $is_new ) {
            $after = self::row( $location, $args );
            if ( $after['name'] === $location['name'] && $after['info'] === $location['info'] && ! $add && ! $remove ) {
                $errors[] = 'nothing_to_change: the location already has these values';
            }
        }
        if ( $is_new ) {
            $state->created( 'location' );
        }
        if ( ! $errors ) {
            self::record( $args, $location, $add, $remove, $state );
        }

        return $errors;
    }

    /**
     * @inheritDoc
     */
    public function preview( array $args, State $state )
    {
        $is_new   = ! isset( $args['location_id'] );
        $location = $is_new ? null : LocationData::find( (int) $args['location_id'], $state );
        if ( $is_new ) {
            $state->created( 'location' );
        }
        $ref    = $is_new ? StaffData::newRef( $state ) : $location['id'];
        $old    = $is_new ? array( 'name' => '', 'info' => '', 'staff_ids' => array() ) : $location;
        $new    = self::row( $location, $args );
        $object = Format::object( 'location:' . $ref, $is_new ? $new['name'] : $old['name'], 'New location', $is_new );
        $rows   = array();
        foreach ( array( 'name' => 'Name', 'info' => 'Info' ) as $field => $fallback ) {
            if ( $old[ $field ] !== $new[ $field ] ) {
                $rule   = Access::rule( 'field:location.' . $field );
                $rows[] = array(
                    'label'  => Format::rowLabel( $object, Format::label( $rule, $fallback ), array( 'name' => $field === 'name' && $is_new ) ),
                    'before' => $old[ $field ] === '' ? '—' : $old[ $field ],
                    'after'  => $new[ $field ] === '' ? '—' : $new[ $field ],
                    'link'   => Format::link( $rule ),
                );
            }
        }
        if ( $is_new ) {
            $rule   = Access::rule( 'field:location.position' );
            $count  = count( LocationData::rows( $state ) ) + 1;
            $rows[] = array(
                'label'  => Format::rowLabel( $object, Format::label( $rule, 'Order' ) ),
                'before' => '—',
                'after'  => $count . ' / ' . $count,
                'link'   => Format::link( $rule ),
            );
        }
        list ( $add, $remove ) = self::staff( $args, $location, $state );
        $warnings = array();
        $before   = $old['staff_ids'];
        if ( $add || $remove ) {
            $links_before = array();
            foreach ( $remove as $staff_id ) {
                $links = LocationData::staffLinks( $staff_id, $state );
                $links_before[ $staff_id ] = array( 'link' => $links[ (string) $ref ], 'count' => count( $links ) );
            }
            $after  = array_merge( array_diff( $before, $remove ), $add );
            $rows[] = array(
                'label'  => Format::rowLabel( $object, 'Staff members' ),
                'before' => self::names( $before, $state ),
                'after'  => self::names( $after, $state ),
                'link'   => Format::link( Access::rule( 'field:staff_location.location_id' ) ),
            );
            $per_location = LocationData::perLocation( $state );
            foreach ( $add as $staff_id ) {
                $profile = StaffData::profile( $staff_id, $state );
                $text    = sprintf( '%s will now work in %s — clients who choose this location can book them.', StaffData::name( $staff_id, $state ), $new['name'] );
                if ( $per_location ) {
                    $text .= ' They use their general services, schedule and special days there until set_staff_location_settings switches the location to its own.';
                }
                if ( isset( $profile['visibility'] ) && $profile['visibility'] === 'archive' ) {
                    $text .= ' This staff member is archived.';
                }
                $warnings[] = $text;
            }
            foreach ( $remove as $staff_id ) {
                $warnings[] = SetStaffLocations::removedText( $staff_id, $ref, $links_before[ $staff_id ]['link'], $state );
                if ( $per_location && $links_before[ $staff_id ]['count'] === 1 ) {
                    $warnings[] = sprintf( '%s will not be bookable anywhere — with "Custom settings for location" on, a staff member without a location is hidden from booking forms, the chat and the booking wizard.', StaffData::name( $staff_id, $state ) );
                }
                if ( $warning = LocationData::upcomingWarning( $staff_id, $ref, 'they stay in the calendar with this location.', $state ) ) {
                    $warnings[] = $warning;
                }
            }
        }
        if ( ! $is_new && $old['name'] !== $new['name'] ) {
            $warnings[] = 'Booking forms, notifications and the calendar show the new name; existing appointments keep this location. WPML translations of the old name do not apply to the new one.';
        }
        self::record( $args, $location, $add, $remove, $state );

        return array( 'rows' => $rows, 'warnings' => $warnings );
    }

    /**
     * @inheritDoc
     */
    public function apply( array $args )
    {
        $is_new = ! isset( $args['location_id'] );
        $fields = array();
        if ( array_key_exists( 'name', $args ) ) {
            $fields['name'] = trim( $args['name'] );
        }
        if ( array_key_exists( 'info', $args ) ) {
            $fields['info'] = $args['info'];
        }
        $snapshot = array( 'staff' => array() );
        if ( $is_new ) {
            $snapshot['created_id'] = Lib\Proxy\Locations::saveLocation( null, $fields );
            $location_id            = $snapshot['created_id'];
        } else {
            $location_id = (int) $args['location_id'];
            $location    = LocationData::find( $location_id );
            if ( ! $location ) {
                return array( 'error' => 'location_not_found: ' . $location_id );
            }
            $snapshot['location_id'] = $location_id;
            $snapshot['before']      = array( 'name' => $location['name'], 'info' => $location['info'] );
            if ( $fields ) {
                Lib\Proxy\Locations::saveLocation( $location_id, $fields );
            }
            $after             = LocationData::find( $location_id );
            $snapshot['after'] = array( 'name' => $after['name'], 'info' => $after['info'] );
        }
        $changes = array();
        foreach ( isset( $args['staff']['add'] ) ? $args['staff']['add'] : array() as $staff_id ) {
            $changes[] = array( (int) $staff_id, array( $location_id ), array() );
        }
        foreach ( isset( $args['staff']['remove'] ) ? $args['staff']['remove'] : array() as $staff_id ) {
            $changes[] = array( (int) $staff_id, array(), array( $location_id ) );
        }
        foreach ( $changes as $change ) {
            $result = LocationData::saveStaff( $change[0], $change[1], $change[2] );
            if ( isset( $result['error'] ) ) {
                $this->undo( $snapshot );

                return $result;
            }
            $snapshot['staff'][] = $result;
        }

        return $snapshot;
    }

    /**
     * @inheritDoc
     */
    public function undo( array $snapshot )
    {
        $done = true;
        foreach ( array_reverse( isset( $snapshot['staff'] ) ? $snapshot['staff'] : array() ) as $staff ) {
            $done = LocationData::undoStaff( $staff ) && $done;
        }
        if ( ! empty( $snapshot['created_id'] ) ) {
            // A location that already has appointments stays.
            if ( Lib\Entities\Appointment::query()->where( 'location_id', $snapshot['created_id'] )->count() ) {
                return false;
            }
            Lib\Proxy\Locations::deleteLocation( $snapshot['created_id'] );

            return $done;
        }
        if ( ! empty( $snapshot['location_id'] ) && isset( $snapshot['before'] ) ) {
            $current = LocationData::find( $snapshot['location_id'] );
            if ( ! $current || $current['name'] !== $snapshot['after']['name'] || $current['info'] !== $snapshot['after']['info'] ) {
                return false;
            }
            if ( $snapshot['before'] !== $snapshot['after'] ) {
                Lib\Proxy\Locations::saveLocation( $snapshot['location_id'], $snapshot['before'] );
            }
        }

        return $done;
    }

    /**
     * Name and info after the change.
     *
     * @param array|null $location
     * @param array      $args
     * @return array
     */
    protected static function row( $location, array $args )
    {
        $row = $location ?: array( 'name' => '', 'info' => '' );
        if ( isset( $args['name'] ) && is_string( $args['name'] ) ) {
            $row['name'] = trim( $args['name'] );
        }
        if ( isset( $args['info'] ) && is_string( $args['info'] ) ) {
            $row['info'] = $args['info'];
        }

        return $row;
    }

    /**
     * Staff to add and remove, with the errors of the staff argument.
     *
     * @param array      $args
     * @param array|null $location null for a new location
     * @param State      $state
     * @return array array( add, remove, errors )
     */
    protected static function staff( array $args, $location, State $state )
    {
        if ( ! isset( $args['staff'] ) ) {
            return array( array(), array(), array() );
        }
        $staff = $args['staff'];
        if ( ! is_array( $staff ) || ! $staff || array_diff( array_keys( $staff ), array( 'add', 'remove' ) ) ) {
            return array( array(), array(), array( 'arguments: staff is {add?, remove?}, at least one' ) );
        }
        $add    = isset( $staff['add'] ) ? $staff['add'] : array();
        $remove = isset( $staff['remove'] ) ? $staff['remove'] : array();
        if ( ! is_array( $add ) || ! is_array( $remove ) ) {
            return array( array(), array(), array( 'arguments: staff.add and staff.remove are lists of staff ids' ) );
        }
        $current = array_map( 'strval', $location ? $location['staff_ids'] : array() );
        $errors  = array();
        $seen    = array();
        foreach ( array( 'add' => $add, 'remove' => $remove ) as $list => $ids ) {
            foreach ( $ids as $staff_id ) {
                if ( ! StaffData::exists( $staff_id, $state ) ) {
                    $errors[] = 'staff_not_found: ' . wp_json_encode( $staff_id ) . ' — ids from list_staff';
                    continue;
                }
                $key = (string) $staff_id;
                if ( isset( $seen[ $key ] ) ) {
                    $errors[] = $seen[ $key ] === $list
                        ? 'staff_already_in_location: ' . wp_json_encode( $staff_id ) . ' is repeated in staff.' . $list
                        : 'duplicate_staff: ' . wp_json_encode( $staff_id ) . ' is both in staff.add and staff.remove';
                    continue;
                }
                $seen[ $key ] = $list;
                if ( $list === 'add' && in_array( $key, $current, true ) ) {
                    $errors[] = 'staff_already_in_location: ' . StaffData::name( $staff_id, $state ) . ' already works there (staff_ids of list_locations)';
                } elseif ( $list === 'remove' && ! in_array( $key, $current, true ) ) {
                    $errors[] = 'staff_not_in_location: ' . StaffData::name( $staff_id, $state ) . ( $location ? ' does not work there (staff_ids of list_locations)' : ' — a new location has no staff to remove' );
                }
            }
        }

        return array( $add, $remove, $errors );
    }

    /**
     * Record the location and its staff for the next items.
     *
     * @param array      $args
     * @param array|null $location
     * @param array      $add
     * @param array      $remove
     * @param State      $state
     */
    protected static function record( array $args, $location, array $add, array $remove, State $state )
    {
        $row  = self::row( $location, $args );
        $rows = LocationData::rows( $state );
        if ( $location ) {
            foreach ( $rows as $i => $item ) {
                if ( (string) $item['id'] === (string) $location['id'] ) {
                    $rows[ $i ]['name'] = $row['name'];
                    $rows[ $i ]['info'] = $row['info'];
                }
            }
            $id = $location['id'];
        } else {
            $id     = StaffData::newRef( $state );
            $rows[] = array( 'id' => $id, 'name' => $row['name'], 'info' => $row['info'], 'position' => count( $rows ) );
        }
        $remove = array_map( 'strval', $remove );
        $links  = array();
        foreach ( LocationData::links( $state ) as $link ) {
            if ( (string) $link['location_id'] !== (string) $id || ! in_array( (string) $link['staff_id'], $remove, true ) ) {
                $links[] = $link;
            }
        }
        foreach ( $add as $staff_id ) {
            $links[] = array( 'staff_id' => $staff_id, 'location_id' => $id, 'custom_services' => 0, 'custom_schedule' => 0, 'custom_special_days' => 0 );
        }
        $state->set( 'location:rows', $rows );
        $state->set( 'location:links', $links );
    }

    /**
     * Staff names joined, or "—".
     *
     * @param array $ids
     * @param State $state
     * @return string
     */
    protected static function names( array $ids, State $state )
    {
        $names = array();
        foreach ( $ids as $id ) {
            $names[] = StaffData::name( $id, $state );
        }

        return $names ? implode( ', ', $names ) : '—';
    }
}
