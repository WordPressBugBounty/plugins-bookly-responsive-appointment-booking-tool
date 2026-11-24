<?php
namespace Bookly\Lib\AiAdmin\Actions;

use Bookly\Backend\Components\Dialogs\Service\Edit\Model as ServiceModel;
use Bookly\Lib;
use Bookly\Lib\AiAdmin\Access;
use Bookly\Lib\AiAdmin\Format;
use Bookly\Lib\AiAdmin\Knowledge;
use Bookly\Lib\AiAdmin\StaffData;
use Bookly\Lib\AiAdmin\Services\ServiceAction;
use Bookly\Lib\AiAdmin\Services\ServiceData;
use Bookly\Lib\AiAdmin\State;

/**
 * set_service_sub_services — steps of a compound / collaborative service or the service of a
 * package, the full ordered list (assets/ai-setup/actions/set_service_sub_services.yaml).
 */
class SetServiceSubServices extends ServiceAction implements ActionInterface
{
    protected function name()
    {
        return 'set_service_sub_services';
    }

    /**
     * @inheritDoc
     */
    public function validate( array $args, State $state )
    {
        if ( $error = $this->forbidden() ) {
            return array( $error );
        }
        $id = isset( $args['service_id'] ) ? self::id( $args['service_id'] ) : 0;
        if ( ! self::exists( $id, $state ) ) {
            return array( 'service_not_found: ' . wp_json_encode( isset( $args['service_id'] ) ? $args['service_id'] : null ) );
        }
        $type = self::current( $state, $id, 'type' );
        if ( ! in_array( $type, array( 'compound', 'collaborative', 'package' ), true ) ) {
            return array( 'type_without_steps: a ' . $type . ' service has no steps' );
        }
        $field = $type === Lib\Entities\Service::TYPE_PACKAGE ? 'package_service' : 'sub_services';
        $rule = Access::rule( 'field:service.' . $field );
        if ( ! $rule || empty( $rule['edit'] ) || ! Access::allowed( $rule['edit'] ) ) {
            return array( 'forbidden: ' . $field . ' cannot be changed by the assistant' );
        }
        $addon = ServiceData::typeAddon( $type );
        if ( ! Access::addonActive( $addon ) ) {
            return array( 'addon_inactive: steps of a ' . $type . ' service need the ' . $addon . ' add-on' );
        }
        $steps = isset( $args['steps'] ) && is_array( $args['steps'] ) ? array_values( $args['steps'] ) : array();
        if ( ! $steps ) {
            return array( 'empty_steps: give at least one step' );
        }
        if ( $type === Lib\Entities\Service::TYPE_PACKAGE && ( count( $steps ) !== 1 || ! isset( $steps[0]['service_id'] ) ) ) {
            return array( 'package_one_service: a package has exactly one step {service_id}' );
        }
        $stored_spare = array();
        foreach ( self::current( $state, $id, 'steps' ) as $step ) {
            if ( isset( $step['spare_time'] ) ) {
                $stored_spare[] = (int) $step['spare_time'];
            }
        }
        $errors = array();
        foreach ( $steps as $i => $step ) {
            if ( is_array( $step ) && array_key_exists( 'service_id', $step ) && count( $step ) === 1 ) {
                $sub_id = self::id( $step['service_id'] );
                if ( $sub_id === $id || ! self::exists( $sub_id, $state ) || self::current( $state, $sub_id, 'type' ) !== Lib\Entities\Service::TYPE_SIMPLE ) {
                    $errors[] = sprintf( 'step_not_simple: step %d — %s is not a simple service other than this one', $i + 1, wp_json_encode( $step['service_id'] ) );
                }
            } elseif ( is_array( $step ) && array_key_exists( 'spare_time', $step ) && count( $step ) === 1 ) {
                if ( $type !== Lib\Entities\Service::TYPE_COMPOUND ) {
                    $errors[] = sprintf( 'spare_time_not_compound: step %d — spare time exists only in a compound service', $i + 1 );
                } elseif ( ! ServiceData::spareTimeAllowed( $step['spare_time'], $stored_spare ) ) {
                    $errors[] = sprintf( 'spare_time_not_in_list: step %d — %s, see get_service.allowed.spare_time', $i + 1, wp_json_encode( $step['spare_time'] ) );
                }
            } else {
                $errors[] = sprintf( 'step_not_simple: step %d is {service_id} or {spare_time}', $i + 1 );
            }
        }
        if ( ! $errors ) {
            $this->record( $id, $type, $this->normalize( $steps ), $state );
        }

        return $errors;
    }

    /**
     * @param array $steps
     * @return array
     */
    protected function normalize( array $steps )
    {
        $result = array();
        foreach ( array_values( $steps ) as $step ) {
            $result[] = isset( $step['service_id'] )
                ? array( 'service_id' => self::id( $step['service_id'] ) )
                : array( 'spare_time' => (int) $step['spare_time'] );
        }

        return $result;
    }

    /**
     * @param int|string $id
     * @param string     $type
     * @param array      $steps
     * @param State      $state
     */
    protected function record( $id, $type, array $steps, State $state )
    {
        self::setCurrent( $state, $id, 'steps', $steps );
        if ( $type === Lib\Entities\Service::TYPE_PACKAGE ) {
            $simple_id = $steps[0]['service_id'];
            foreach ( explode( ',', self::PACKAGE_COPY ) as $field ) {
                self::setCurrent( $state, $id, $field, self::current( $state, $simple_id, $field ) );
            }
            $providers = self::current( $state, $id, 'staff_ids' );
            $simple_staff = self::current( $state, $simple_id, 'staff_ids' );
            if ( array_diff( $providers, $simple_staff ) ) {
                $all = array_unique( array_merge( $simple_staff, $providers ) );
                $ordered = array();
                foreach ( array_keys( ServiceData::staff() ) as $staff_id ) {
                    if ( in_array( $staff_id, $all ) ) {
                        $ordered[] = $staff_id;
                    }
                }
                self::setCurrent( $state, $simple_id, 'staff_ids', $ordered );
            }
        }
    }

    /**
     * Steps as text, numbered: titles with durations, spare time as length. Not joined with "→":
     * on the card the arrow means "before → after".
     *
     * @param State $state
     * @param array $steps
     * @return string
     */
    protected function stepsText( State $state, array $steps )
    {
        $texts = array();
        foreach ( $steps as $i => $step ) {
            $texts[] = ( $i + 1 ) . '. ' . ( isset( $step['service_id'] )
                ? self::serviceTitle( $state, $step['service_id'] ) . ' (' . Lib\Utils\DateTime::secondsToInterval( (int) self::current( $state, self::id( $step['service_id'] ), 'duration' ) ) . ')'
                : __( 'Spare time', 'bookly-responsive-appointment-booking-tool' ) . ' ' . Lib\Utils\DateTime::secondsToInterval( $step['spare_time'] ) );
        }

        return $texts ? implode( ', ', $texts ) : '—';
    }

    /**
     * Total length of the steps: the sum for compound, the longest step for collaborative.
     *
     * @param State  $state
     * @param string $type
     * @param array  $steps
     * @return int
     */
    protected function total( State $state, $type, array $steps )
    {
        $lengths = array();
        foreach ( $steps as $step ) {
            $lengths[] = isset( $step['service_id'] ) ? (int) self::current( $state, self::id( $step['service_id'] ), 'duration' ) : (int) $step['spare_time'];
        }
        if ( ! $lengths ) {
            return 0;
        }

        return $type === Lib\Entities\Service::TYPE_COMPOUND ? array_sum( $lengths ) : max( $lengths );
    }

    /**
     * @inheritDoc
     */
    public function preview( array $args, State $state )
    {
        $id = self::id( $args['service_id'] );
        $type = self::current( $state, $id, 'type' );
        $steps = $this->normalize( $args['steps'] );
        $before = self::current( $state, $id, 'steps' );
        $field = $type === Lib\Entities\Service::TYPE_PACKAGE ? 'package_service' : 'sub_services';
        $rule = Access::rule( 'field:service.' . $field );
        $rows = array( array(
            'label' => self::rowLabel( $state, $id, Format::label( $rule, $field ) ),
            'before' => $this->stepsText( $state, $before ),
            'after' => $this->stepsText( $state, $steps ),
            'link' => Format::link( $rule ),
        ) );
        if ( $type === Lib\Entities\Service::TYPE_PACKAGE ) {
            $simple_id = $steps[0]['service_id'];
            foreach ( explode( ',', self::PACKAGE_COPY ) as $copy ) {
                $old = self::current( $state, $id, $copy );
                $new = self::current( $state, $simple_id, $copy );
                if ( $old !== $new ) {
                    $copy_rule = Access::rule( 'field:service.' . $copy );
                    $rows[] = array(
                        'label' => self::rowLabel( $state, $id, Format::label( $copy_rule, $copy ) ),
                        'before' => $this->copyText( $copy, $old ),
                        'after' => $this->copyText( $copy, $new ),
                    );
                }
            }
            $added = array_diff( self::current( $state, $id, 'staff_ids' ), self::current( $state, $simple_id, 'staff_ids' ) );
            if ( $added ) {
                $rows[] = array(
                    'label' => self::rowLabel( $state, $simple_id, __( 'Added', 'bookly-responsive-appointment-booking-tool' ) ),
                    'before' => '—',
                    'after' => self::staffNames( $added ) . ' (' . Format::price( self::current( $state, $simple_id, 'price' ) ) . ')',
                );
            }
            // Staff rows of the package take the capacity of the staff member's row of the new service.
            if ( is_int( $id ) ) {
                $simple_rows = array();
                if ( is_int( $simple_id ) ) {
                    foreach ( Lib\Entities\StaffService::query()->where( 'service_id', $simple_id )->where( 'location_id', null )->fetchArray() as $simple_row ) {
                        $simple_rows[ $simple_row['staff_id'] ] = $simple_row;
                    }
                }
                $default = self::current( $state, $simple_id, 'capacity_min' ) . '–' . self::current( $state, $simple_id, 'capacity_max' );
                foreach ( Lib\Entities\StaffService::query()->where( 'service_id', $id )->where( 'location_id', null )->fetchArray() as $row ) {
                    $old_capacity = $row['capacity_min'] . '–' . $row['capacity_max'];
                    $new_capacity = isset( $simple_rows[ $row['staff_id'] ] )
                        ? $simple_rows[ $row['staff_id'] ]['capacity_min'] . '–' . $simple_rows[ $row['staff_id'] ]['capacity_max']
                        : $default;
                    if ( $old_capacity !== $new_capacity ) {
                        $rows[] = array(
                            'label' => StaffData::rowLabel( (int) $row['staff_id'], $state, Knowledge::label( 'Services' ), array( 'item' => self::title( $state, $id ) ) ),
                            'before' => Format::price( $row['price'] ) . ', ' . $old_capacity,
                            'after' => Format::price( $row['price'] ) . ', ' . $new_capacity,
                        );
                    }
                }
            }
        } else {
            $total_before = $this->total( $state, $type, $before );
            $rows[] = array(
                'label' => self::rowLabel( $state, $id, __( 'Duration', 'bookly-responsive-appointment-booking-tool' ) ),
                'before' => $total_before ? Lib\Utils\DateTime::secondsToInterval( $total_before ) : '—',
                'after' => Lib\Utils\DateTime::secondsToInterval( $this->total( $state, $type, $steps ) ),
            );
        }
        $this->record( $id, $type, $steps, $state );

        return array( 'rows' => $rows, 'warnings' => array() );
    }

    /**
     * @param string $field
     * @param mixed  $value
     * @return string
     */
    protected function copyText( $field, $value )
    {
        if ( $field === 'category_id' ) {
            $category = $value === null ? null : Lib\Entities\Category::find( $value );

            return $category ? $category->getName() : __( 'Uncategorized', 'bookly-responsive-appointment-booking-tool' );
        }
        if ( in_array( $field, array( 'duration', 'padding_left', 'padding_right' ), true ) ) {
            return (int) $value ? Lib\Utils\DateTime::secondsToInterval( (int) $value ) : __( 'OFF', 'bookly-responsive-appointment-booking-tool' );
        }

        return (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function apply( array $args )
    {
        $service = Lib\Entities\Service::find( $args['service_id'], false );
        $steps = $this->normalize( $args['steps'] );
        // Saved through the model of the edit dialog, as the dialog saves the steps.
        $model = ServiceModel::load( $service );
        $loaded = $model;
        $skip = array();
        if ( $service->getType() === Lib\Entities\Service::TYPE_PACKAGE ) {
            if ( ! isset( $model['package'] ) ) {
                return array( 'error' => 'model_section_missing: the package dialog has no package section' );
            }
            $model['package']['service_id'] = $steps[0]['service_id'];
            // The package's staff rows take the capacity of the new service, its Providers start
            // performing that service too.
            $sections = isset( $model['staff'] ) ? array( 'package', 'staff' ) : array( 'package' );
            if ( (int) $model['package']['size'] < 1 ) {
                // A new package gets its size by a later item (set_service).
                $skip[] = 'package.size';
            }
        } else {
            if ( ! array_key_exists( 'sub_services', $model ) ) {
                return array( 'error' => 'model_section_missing: the service dialog has no steps' );
            }
            $model['sub_services'] = $steps;
            $sections = array( 'sub_services' );
        }

        return self::saveModel( $service, $model, $loaded, $sections, false, $skip );
    }

    /**
     * @inheritDoc
     */
    public function undo( array $snapshot )
    {
        if ( isset( $snapshot['before']['package'] ) && empty( $snapshot['before']['package']['service_id'] ) ) {
            // A package without a service cannot be saved through the model: its link is removed.
            unset( $snapshot['before']['package'] );
            if ( self::undoModel( $snapshot ) ) {
                Lib\Entities\SubService::query()->delete()->where( 'service_id', $snapshot['service_id'] )->execute();
            }

            return;
        }
        self::undoModel( $snapshot );
    }
}
