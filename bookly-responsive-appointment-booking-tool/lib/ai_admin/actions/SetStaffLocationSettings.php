<?php
namespace Bookly\Lib\AiAdmin\Actions;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\Format;
use Bookly\Lib\AiAdmin\LocationData;
use Bookly\Lib\AiAdmin\StaffData;
use Bookly\Lib\AiAdmin\State;

/**
 * set_staff_location_settings — the "Use default settings / Use custom settings" switches of a
 * staff member in their locations, tabs Services, Schedule and Special Days of Edit staff member
 * (Locations add-on) (assets/ai-setup/actions/set_staff_location_settings.yaml). Saved through
 * the model of the staff dialog: a switch on is the location key in its section with the rows
 * stored for the location, nothing is copied from the general settings.
 */
class SetStaffLocationSettings implements ActionInterface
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
            if ( ! in_array( $key, array( 'staff_id', 'set' ), true ) ) {
                return array( 'arguments: unknown argument ' . $key );
            }
        }
        if ( ! LocationData::perLocation( $state ) ) {
            return array( 'per_location_settings_off: the option "Custom settings for location" (bookly_locations_allow_services_per_location) is disabled — enable it with set_option first' );
        }
        $staff_id = isset( $args['staff_id'] ) ? $args['staff_id'] : null;
        if ( ! StaffData::exists( $staff_id, $state ) ) {
            return array( 'staff_not_found: ' . wp_json_encode( $staff_id ) );
        }
        if ( empty( $args['set'] ) || ! is_array( $args['set'] ) ) {
            return array( 'arguments: set is a list of {location_id, custom_services?, custom_schedule?, custom_special_days?}' );
        }
        $errors   = array();
        $links    = LocationData::staffLinks( $staff_id, $state );
        $switches = explode( ',', LocationData::SWITCHES );
        $seen     = array();
        $changes  = false;
        foreach ( $args['set'] as $item ) {
            if ( ! is_array( $item ) || ! isset( $item['location_id'] ) ) {
                $errors[] = 'arguments: an item of set is {location_id, custom_services?, custom_schedule?, custom_special_days?}';
                continue;
            }
            $location_id = $item['location_id'];
            foreach ( array_keys( $item ) as $key ) {
                if ( $key !== 'location_id' && ! in_array( $key, $switches, true ) ) {
                    $errors[] = 'arguments: unknown field ' . $key . ' in set';
                }
            }
            if ( ! LocationData::exists( $location_id, $state ) ) {
                $errors[] = 'location_not_found: ' . wp_json_encode( $location_id ) . ' — ids from list_locations';
                continue;
            }
            $key = (string) $location_id;
            if ( isset( $seen[ $key ] ) ) {
                $errors[] = 'duplicate_location: ' . wp_json_encode( $location_id ) . ' appears twice in set';
                continue;
            }
            $seen[ $key ] = true;
            if ( ! isset( $links[ $key ] ) ) {
                $errors[] = 'staff_not_in_location: ' . StaffData::name( $staff_id, $state ) . ' does not work in ' . LocationData::name( $location_id, $state ) . ' — add the location with set_staff_locations first';
                continue;
            }
            $given = array_intersect( $switches, array_keys( $item ) );
            if ( ! $given ) {
                $errors[] = 'switch_value: give at least one switch for ' . LocationData::name( $location_id, $state );
                continue;
            }
            foreach ( $given as $switch ) {
                if ( ! is_bool( $item[ $switch ] ) ) {
                    $errors[] = 'switch_value: ' . $switch . ' is true or false';
                    continue;
                }
                if ( $switch === 'custom_special_days' && ! Lib\Config::specialDaysActive() ) {
                    $errors[] = 'special_days_addon_missing: custom_special_days needs the Special Days add-on';
                    continue;
                }
                if ( $switch === 'custom_services' && $item[ $switch ] && ! self::hasServices( $state ) ) {
                    $errors[] = 'custom_services_no_services: the business has no services yet';
                    continue;
                }
                if ( (bool) $links[ $key ][ $switch ] !== $item[ $switch ] ) {
                    $changes = true;
                }
            }
        }
        if ( ! $errors && ! $changes ) {
            $errors[] = 'nothing_to_change: the switches already have these values (get_staff_locations)';
        }
        if ( ! $errors ) {
            $state->set( 'location:links', self::links( $staff_id, $args['set'], $state ) );
        }

        return $errors;
    }

    /**
     * @inheritDoc
     */
    public function preview( array $args, State $state )
    {
        $staff_id = $args['staff_id'];
        $name     = StaffData::name( $staff_id, $state );
        $before   = LocationData::staffLinks( $staff_id, $state );
        $what     = array( 'custom_services' => 'Services', 'custom_schedule' => 'Schedule', 'custom_special_days' => 'Special days' );
        $rows     = array();
        $warnings = array();
        foreach ( $args['set'] as $item ) {
            $location_id = $item['location_id'];
            $location    = LocationData::name( $location_id, $state );
            $link        = $before[ (string) $location_id ];
            $changed     = false;
            foreach ( $what as $switch => $label ) {
                if ( ! isset( $item[ $switch ] ) || (bool) $link[ $switch ] === $item[ $switch ] ) {
                    continue;
                }
                $changed = true;
                $rule    = Access::rule( 'field:staff_location.' . $switch );
                $rows[]  = array(
                    'label'  => StaffData::rowLabel( $staff_id, $state, Format::label( $rule, $label . ' › Settings for' ) . ' ' . $location ),
                    'before' => self::text( $link[ $switch ] ),
                    'after'  => self::text( $item[ $switch ] ),
                    'link'   => Format::link( $rule ),
                );
                $warnings[] = $item[ $switch ]
                    ? self::onText( $switch, $staff_id, $location_id, $state )
                    : sprintf( 'In %s the general %s of %s apply again; the location\'s own rows stay saved (not used) and return when the switch is turned on.', $location, strtolower( $label ), $name );
            }
            if ( $changed && ( $warning = LocationData::upcomingWarning( $staff_id, $location_id, 'they keep their time and price; new bookings follow the new settings.', $state ) ) ) {
                $warnings[] = $warning;
            }
        }
        $state->set( 'location:links', self::links( $staff_id, $args['set'], $state ) );

        return array( 'rows' => $rows, 'warnings' => $warnings );
    }

    /**
     * @inheritDoc
     */
    public function apply( array $args )
    {
        $switches = array();
        foreach ( $args['set'] as $item ) {
            $location_id = (int) $item['location_id'];
            unset( $item['location_id'] );
            $switches[ $location_id ] = $item;
        }

        return LocationData::saveStaff( (int) $args['staff_id'], array(), array(), $switches );
    }

    /**
     * @inheritDoc
     */
    public function undo( array $snapshot )
    {
        return LocationData::undoStaff( $snapshot );
    }

    /**
     * Links with the switches of this item.
     *
     * @param mixed $staff_id
     * @param array $set
     * @param State $state
     * @return array
     */
    protected static function links( $staff_id, array $set, State $state )
    {
        $by_location = array();
        foreach ( $set as $item ) {
            $by_location[ (string) $item['location_id'] ] = $item;
        }
        $links = LocationData::links( $state );
        foreach ( $links as $i => $link ) {
            if ( (string) $link['staff_id'] === (string) $staff_id && isset( $by_location[ (string) $link['location_id'] ] ) ) {
                foreach ( explode( ',', LocationData::SWITCHES ) as $switch ) {
                    if ( isset( $by_location[ (string) $link['location_id'] ][ $switch ] ) ) {
                        $links[ $i ][ $switch ] = $by_location[ (string) $link['location_id'] ][ $switch ] ? 1 : 0;
                    }
                }
            }
        }

        return $links;
    }

    /**
     * What a switch turned on means for clients.
     *
     * @param string $switch
     * @param mixed  $staff_id
     * @param mixed  $location_id
     * @param State  $state
     * @return string
     */
    protected static function onText( $switch, $staff_id, $location_id, State $state )
    {
        $name     = StaffData::name( $staff_id, $state );
        $location = LocationData::name( $location_id, $state );
        switch ( $switch ) {
            case 'custom_services':
                $own  = is_numeric( $location_id ) ? count( StaffData::services( $staff_id, $state, (int) $location_id ) ) : 0;
                $text = sprintf( 'In %s %s performs only the services set for this location (%d now) with their own prices; the general services do not apply there.', $location, $name, $own );
                if ( ! $own ) {
                    $text .= sprintf( ' No services yet — add them with set_staff_services (location_id), otherwise %s cannot be booked in %s.', $name, $location );
                }

                return $text;
            case 'custom_schedule':
                return sprintf( 'In %s the weekly hours of %s are the location\'s own: the hours saved for this location, or the company business hours when none are saved (not the staff member\'s general schedule).', $location, $name );
            default:
                return sprintf( 'In %s only the location\'s own special days of %s apply; the general special days do not.', $location, $name );
        }
    }

    /**
     * Whether the business has a service now or one created earlier in the proposal.
     *
     * @param State $state
     * @return bool
     */
    protected static function hasServices( State $state )
    {
        if ( in_array( 'service', $state->createdItems(), true ) ) {
            return true;
        }

        return Lib\Entities\Service::query()->count() > 0;
    }

    /**
     * @param mixed $on
     * @return string
     */
    protected static function text( $on )
    {
        return $on ? 'Use custom settings' : 'Use default settings';
    }
}
