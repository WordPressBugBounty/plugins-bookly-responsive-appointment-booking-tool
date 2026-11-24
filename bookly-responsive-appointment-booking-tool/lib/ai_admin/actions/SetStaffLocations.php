<?php
namespace Bookly\Lib\AiAdmin\Actions;

use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\Format;
use Bookly\Lib\AiAdmin\LocationData;
use Bookly\Lib\AiAdmin\StaffData;
use Bookly\Lib\AiAdmin\State;

/**
 * set_staff_locations — the locations a staff member works in, Details tab of Edit staff member
 * (Locations add-on) (assets/ai-setup/actions/set_staff_locations.yaml): only the changes, "add"
 * and "remove"; saved through the model of the staff dialog.
 */
class SetStaffLocations implements ActionInterface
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
            if ( ! in_array( $key, array( 'staff_id', 'add', 'remove' ), true ) ) {
                return array( 'arguments: unknown argument ' . $key );
            }
        }
        $staff_id = isset( $args['staff_id'] ) ? $args['staff_id'] : null;
        if ( ! StaffData::exists( $staff_id, $state ) ) {
            return array( 'staff_not_found: ' . wp_json_encode( $staff_id ) );
        }
        $add    = isset( $args['add'] ) ? $args['add'] : array();
        $remove = isset( $args['remove'] ) ? $args['remove'] : array();
        if ( ! is_array( $add ) || ! is_array( $remove ) ) {
            return array( 'arguments: add and remove are lists of location ids' );
        }
        $errors = array();
        $links  = LocationData::staffLinks( $staff_id, $state );
        $seen   = array();
        foreach ( array( 'add' => $add, 'remove' => $remove ) as $list => $ids ) {
            foreach ( $ids as $location_id ) {
                if ( ! LocationData::exists( $location_id, $state ) ) {
                    $errors[] = 'location_not_found: ' . wp_json_encode( $location_id ) . ' — ids from list_locations';
                    continue;
                }
                $key = (string) $location_id;
                if ( isset( $seen[ $key ] ) ) {
                    $errors[] = 'duplicate_location: ' . wp_json_encode( $location_id ) . ' appears twice in add and remove';
                    continue;
                }
                $seen[ $key ] = true;
                if ( $list === 'add' && isset( $links[ $key ] ) ) {
                    $errors[] = 'already_in_location: ' . StaffData::name( $staff_id, $state ) . ' already works in ' . LocationData::name( $location_id, $state );
                } elseif ( $list === 'remove' && ! isset( $links[ $key ] ) ) {
                    $errors[] = 'not_in_location: ' . StaffData::name( $staff_id, $state ) . ' does not work in ' . LocationData::name( $location_id, $state ) . ' (get_staff_locations)';
                }
            }
        }
        if ( ! $errors && ! $add && ! $remove ) {
            $errors[] = 'nothing_to_change: give add or remove';
        }
        if ( ! $errors ) {
            $state->set( 'location:links', self::links( $staff_id, $add, $remove, $state ) );
        }

        return $errors;
    }

    /**
     * @inheritDoc
     */
    public function preview( array $args, State $state )
    {
        $staff_id = $args['staff_id'];
        $add      = isset( $args['add'] ) ? $args['add'] : array();
        $remove   = isset( $args['remove'] ) ? $args['remove'] : array();
        $name     = StaffData::name( $staff_id, $state );
        $before   = LocationData::staffLinks( $staff_id, $state );
        $rule     = Access::rule( 'field:staff_location.location_id' );
        $warnings = array();

        $state->set( 'location:links', self::links( $staff_id, $add, $remove, $state ) );
        $after = LocationData::staffLinks( $staff_id, $state );

        foreach ( $add as $location_id ) {
            $text = sprintf( '%s will now work in %s — clients who choose this location can book them.', $name, LocationData::name( $location_id, $state ) );
            if ( LocationData::perLocation( $state ) ) {
                $text .= ' They use their general services, schedule and special days there until set_staff_location_settings switches the location to its own.';
            }
            $warnings[] = $text;
        }
        foreach ( $remove as $location_id ) {
            $warnings[] = self::removedText( $staff_id, $location_id, $before[ (string) $location_id ], $state );
            if ( $warning = LocationData::upcomingWarning( $staff_id, $location_id, 'they stay in the calendar with this location.', $state ) ) {
                $warnings[] = $warning;
            }
        }
        if ( $remove && ! $after && LocationData::perLocation( $state ) ) {
            $warnings[] = sprintf( '%s will not be bookable anywhere — with "Custom settings for location" on, a staff member without a location is hidden from booking forms, the chat and the booking wizard.', $name );
        }

        return array(
            'rows'     => array( array(
                'label'  => StaffData::rowLabel( $staff_id, $state, Format::label( $rule, 'Locations' ) ),
                'before' => self::names( array_keys( $before ), $state ),
                'after'  => self::names( array_keys( $after ), $state ),
                'link'   => Format::link( $rule ),
            ) ),
            'warnings' => $warnings,
        );
    }

    /**
     * @inheritDoc
     */
    public function apply( array $args )
    {
        return LocationData::saveStaff(
            (int) $args['staff_id'],
            isset( $args['add'] ) ? $args['add'] : array(),
            isset( $args['remove'] ) ? $args['remove'] : array()
        );
    }

    /**
     * @inheritDoc
     */
    public function undo( array $snapshot )
    {
        return LocationData::undoStaff( $snapshot );
    }

    /**
     * All links after the change: removed ones go with their switches, added ones start with all off.
     *
     * @param mixed $staff_id
     * @param array $add
     * @param array $remove
     * @param State $state
     * @return array
     */
    protected static function links( $staff_id, array $add, array $remove, State $state )
    {
        $remove = array_map( 'strval', $remove );
        $links  = array();
        foreach ( LocationData::links( $state ) as $link ) {
            if ( (string) $link['staff_id'] !== (string) $staff_id || ! in_array( (string) $link['location_id'], $remove, true ) ) {
                $links[] = $link;
            }
        }
        foreach ( $add as $location_id ) {
            $links[] = array(
                'staff_id'            => $staff_id,
                'location_id'         => $location_id,
                'custom_services'     => 0,
                'custom_schedule'     => 0,
                'custom_special_days' => 0,
            );
        }

        return $links;
    }

    /**
     * What a staff member leaving a location loses there.
     *
     * @param mixed $staff_id
     * @param mixed $location_id
     * @param array $link
     * @param State $state
     * @return string
     */
    public static function removedText( $staff_id, $location_id, array $link, State $state )
    {
        $text = sprintf( '%s stops working in %s — clients can no longer book them there.', StaffData::name( $staff_id, $state ), LocationData::name( $location_id, $state ) );
        $on   = array();
        foreach ( array( 'custom_services' => 'services', 'custom_schedule' => 'schedule', 'custom_special_days' => 'special days' ) as $switch => $what ) {
            if ( ! empty( $link[ $switch ] ) ) {
                $on[] = $what;
            }
        }
        if ( $on ) {
            $text .= sprintf( ' Their own %s in this location are switched back to the default settings (the saved rows stay but are not used; adding the location back starts with "Use default settings").', implode( ', ', $on ) );
        }
        $own = is_numeric( $location_id ) ? count( StaffData::services( $staff_id, $state, (int) $location_id ) ) : 0;
        if ( $own ) {
            $text .= sprintf( ' %d own service price(s) for this location stay saved.', $own );
        }

        return $text;
    }

    /**
     * Location names joined, or "—".
     *
     * @param array $ids
     * @param State $state
     * @return string
     */
    protected static function names( array $ids, State $state )
    {
        $names = array();
        foreach ( $ids as $id ) {
            $names[] = LocationData::name( $id, $state );
        }

        return $names ? implode( ', ', $names ) : '—';
    }
}
