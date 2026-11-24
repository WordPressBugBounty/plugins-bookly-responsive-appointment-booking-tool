<?php
namespace Bookly\Lib\AiAdmin\Actions;

use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\Format;
use Bookly\Lib\AiAdmin\LocationData;
use Bookly\Lib\AiAdmin\State;

/**
 * sync_locations_order — the order of locations in the booking forms, filters and lists
 * (Locations → Order…) (assets/ai-setup/actions/sync_locations_order.yaml).
 */
class SyncLocationsOrder implements ActionInterface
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
        $ids = isset( $args['location_ids'] ) && is_array( $args['location_ids'] ) ? array_values( $args['location_ids'] ) : array();
        if ( ! $ids ) {
            return array( 'location_ids: every location of list_locations in the new order' );
        }
        $errors = array();
        foreach ( $ids as $id ) {
            if ( ! LocationData::exists( $id, $state ) ) {
                $errors[] = 'location_not_found: ' . wp_json_encode( $id );
            }
        }
        $given = array_map( 'strval', $ids );
        $all   = self::order( $state );
        if ( ! $errors && ( count( array_unique( $given ) ) !== count( $given ) || array_diff( $all, $given ) || array_diff( $given, $all ) ) ) {
            $missing  = array_diff( $all, $given );
            $errors[] = 'not_full_list: location_ids is every location exactly once' . ( $missing ? ' — missing ' . implode( ', ', $missing ) : '' );
        }
        if ( ! $errors && $given === $all ) {
            $errors[] = 'nothing_to_change: this is the current order';
        }
        if ( ! $errors ) {
            self::record( $given, $state );
        }

        return $errors;
    }

    /**
     * @inheritDoc
     */
    public function preview( array $args, State $state )
    {
        $before = self::order( $state );
        $after  = array_map( 'strval', array_values( $args['location_ids'] ) );
        $rule   = Access::rule( 'field:location.position' );
        $text   = array( 'before' => array(), 'after' => array() );
        foreach ( $after as $i => $id ) {
            $moved                 = array_search( $id, $before, true ) !== $i;
            $text['after'][]       = ( $i + 1 ) . '. ' . LocationData::name( $id, $state ) . ( $moved ? ' *' : '' );
            $text['before'][]      = ( $i + 1 ) . '. ' . LocationData::name( $before[ $i ], $state );
        }
        self::record( $after, $state );

        return array(
            'rows'     => array( array(
                'label'  => Format::label( $rule, 'Order' ),
                'before' => implode( ', ', $text['before'] ),
                'after'  => implode( ', ', $text['after'] ),
                'link'   => Format::link( $rule ),
            ) ),
            'warnings' => array(),
        );
    }

    /**
     * @inheritDoc
     */
    public function apply( array $args )
    {
        $snapshot = array( 'positions' => array() );
        foreach ( LocationData::rows() as $row ) {
            $snapshot['positions'][ $row['id'] ] = $row['position'];
        }
        // As the "Locations order" dialog saves it: position = index in the list.
        $positions = array();
        foreach ( array_values( $args['location_ids'] ) as $position => $location_id ) {
            $positions[ (int) $location_id ] = $position;
        }
        Lib\Proxy\Locations::updateLocationsPosition( $positions );
        $snapshot['after'] = $positions;

        return $snapshot;
    }

    /**
     * @inheritDoc
     */
    public function undo( array $snapshot )
    {
        if ( empty( $snapshot['positions'] ) ) {
            return true;
        }
        // Only when the order is still the one the assistant wrote.
        foreach ( LocationData::rows() as $row ) {
            if ( isset( $snapshot['after'][ $row['id'] ] ) && $snapshot['after'][ $row['id'] ] !== $row['position'] ) {
                return false;
            }
        }
        Lib\Proxy\Locations::updateLocationsPosition( $snapshot['positions'] );

        return true;
    }

    /**
     * Location ids in the current order, as strings.
     *
     * @param State $state
     * @return string[]
     */
    protected static function order( State $state )
    {
        $ids = array();
        foreach ( LocationData::rows( $state ) as $row ) {
            $ids[] = (string) $row['id'];
        }

        return $ids;
    }

    /**
     * @param string[] $ids
     * @param State    $state
     */
    protected static function record( array $ids, State $state )
    {
        $by_id = array();
        foreach ( LocationData::rows( $state ) as $row ) {
            $by_id[ (string) $row['id'] ] = $row;
        }
        $rows = array();
        foreach ( $ids as $position => $id ) {
            $row             = $by_id[ $id ];
            $row['position'] = $position;
            $rows[]          = $row;
        }
        $state->set( 'location:rows', $rows );
    }
}
