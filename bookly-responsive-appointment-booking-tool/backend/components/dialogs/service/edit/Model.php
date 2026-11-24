<?php
namespace Bookly\Backend\Components\Dialogs\Service\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Service;
use Bookly\Backend\Modules\Services\Page as ServicesPage;
use Bookly\Backend\Modules\Services\Proxy as ServicesProxy;

/**
 * Service as one document for the service dialog.
 *
 * Sections are owned by the core or by add-ons. A section missing from the model
 * is left untouched on save, a present one replaces the stored data completely.
 */
class Model
{
    /** @var array Add-on providing a service type, by type */
    protected static $type_addons = array(
        Service::TYPE_COLLABORATIVE => 'bookly-addon-collaborative-services',
        Service::TYPE_COMPOUND => 'bookly-addon-compound-services',
        Service::TYPE_PACKAGE => 'bookly-addon-packages',
    );

    /**
     * Build model of existing or new (not saved) service.
     *
     * @param Service $service
     * @return array
     */
    public static function load( Service $service )
    {
        $type = $service->getType();
        $model = array(
            'id' => $service->getId() ? (int) $service->getId() : null,
            'type' => $type,
            'general' => array(
                'title' => (string) $service->getTitle(),
                'attachment' => self::attachment( $service->getAttachmentId() ),
                'info' => (string) $service->getInfo(),
                'price' => (string) $service->getPrice(),
            ),
        );
        if ( $type !== Service::TYPE_PACKAGE ) {
            // Package takes category of its service.
            $model['general']['category_id'] = $service->getCategoryId() ? (int) $service->getCategoryId() : null;
        }
        if ( $type === Service::TYPE_SIMPLE ) {
            $model['general']['color'] = (string) $service->getColor();
            $model['time'] = array(
                'duration' => (int) $service->getDuration(),
                'slot_length' => (string) $service->getSlotLength(),
                'start_time_info' => (string) $service->getStartTimeInfo(),
                'end_time_info' => (string) $service->getEndTimeInfo(),
            );
        } elseif ( $type === Service::TYPE_COLLABORATIVE ) {
            $model['time'] = array(
                'slot_length' => (string) $service->getSlotLength(),
            );
        }
        if ( $type === Service::TYPE_SIMPLE || $type === Service::TYPE_PACKAGE ) {
            $model['staff'] = array(
                'ids' => $service->getId()
                    ? array_map( 'intval', Lib\Entities\StaffService::query()->where( 'service_id', $service->getId() )->fetchCol( 'staff_id' ) )
                    : array(),
            );
        }

        return Proxy\Shared::prepareServiceModel( $model, $service );
    }

    /**
     * Build model of a new service with default values.
     *
     * @param string $type
     * @return array
     */
    public static function draft( $type )
    {
        $service = new Service();
        $service
            ->setType( $type )
            ->setColor( self::randomColor() )
            ->setDuration( Lib\Config::getTimeSlotLength() )
            ->setWcCartInfoName( get_option( 'bookly_l10n_wc_cart_info_name' ) )
            ->setWcCartInfo( get_option( 'bookly_l10n_wc_cart_info_value' ) );

        return self::load( $service );
    }

    /**
     * Reference data for the dialog.
     *
     * @param string $type
     * @param int $duration current duration of the service, listed even when off the time slot step
     * @return array
     */
    public static function meta( $type, $duration = 0 )
    {
        $staff = array();
        foreach ( ServicesPage::getStaffDropDownData() as $category ) {
            $items = array();
            foreach ( $category['items'] as $employee ) {
                $items[] = array( 'id' => (int) $employee['id'], 'name' => $employee['full_name'] );
            }
            $staff[] = array( 'category' => $category['name'], 'items' => $items );
        }

        $categories = array();
        foreach ( Lib\Entities\Category::query()->select( 'id, name' )->sortBy( 'position' )->fetchArray() as $category ) {
            $categories[] = array( 'id' => (int) $category['id'], 'name' => $category['name'] );
        }

        $duration_options = array();
        foreach ( Lib\Utils\Common::getDurationSelectOptions( (int) $duration ) as $option ) {
            $option['value'] && $duration_options[] = array( 'value' => $option['value'], 'label' => $option['label'] );
        }

        $slot_length_options = array();
        foreach ( Lib\Config::getTimeSlotLengthOptions() as $minutes ) {
            $slot_length_options[] = array(
                'value' => (string) ( $minutes * MINUTE_IN_SECONDS ),
                'label' => Lib\Utils\DateTime::secondsToInterval( $minutes * MINUTE_IN_SECONDS ),
            );
        }

        $meta = compact( 'categories', 'staff', 'duration_options', 'slot_length_options' );
        $meta['can_upload'] = current_user_can( 'upload_files' );

        if ( in_array( $type, array( Service::TYPE_COLLABORATIVE, Service::TYPE_COMPOUND, Service::TYPE_PACKAGE ), true ) ) {
            $meta['simple_services'] = array();
            $rows = Service::query()
                ->select( 'id, title, duration, color' )
                ->where( 'type', Service::TYPE_SIMPLE )
                ->sortBy( 'position' )
                ->fetchArray();
            foreach ( $rows as $row ) {
                $meta['simple_services'][] = array(
                    'id' => (int) $row['id'],
                    'title' => $row['title'],
                    'duration' => (int) $row['duration'],
                    'color' => $row['color'],
                );
            }
        }

        return Proxy\Shared::prepareServiceMeta( $meta, $type );
    }

    /**
     * A stored duration missing from its list (the time slot step changed since) is added
     * to the list in its place, so the dialog shows what is saved and it can be chosen back.
     *
     * @param array $meta
     * @param array $model
     * @return array
     */
    public static function keepStoredDurations( array $meta, array $model )
    {
        $stored = array(
            'slot_length_options' => isset( $model['time']['slot_length'] ) ? array( $model['time']['slot_length'] ) : array(),
            'padding_options' => isset( $model['time']['padding'] ) ? array_values( (array) $model['time']['padding'] ) : array(),
        );
        foreach ( $stored as $list => $values ) {
            if ( ! isset( $meta[ $list ] ) ) {
                continue;
            }
            foreach ( $values as $value ) {
                // Not a duration: 'default', 'as_service_duration'.
                if ( ! is_numeric( $value ) ) {
                    continue;
                }
                $known = false;
                $position = count( $meta[ $list ] );
                foreach ( $meta[ $list ] as $i => $option ) {
                    if ( (string) $option['value'] === (string) $value ) {
                        $known = true;
                        break;
                    }
                    if ( $position === count( $meta[ $list ] ) && is_numeric( $option['value'] ) && $option['value'] > $value ) {
                        $position = $i;
                    }
                }
                if ( ! $known ) {
                    array_splice( $meta[ $list ], $position, 0, array( array(
                        'value' => $value,
                        'label' => Lib\Utils\DateTime::secondsToInterval( (int) $value ),
                    ) ) );
                }
            }
        }

        return $meta;
    }

    /**
     * Service types for the type picker, including types of add-ons that are not active.
     *
     * @return array
     */
    public static function types()
    {
        $active = ServicesProxy\Shared::prepareServiceTypes( array( Service::TYPE_SIMPLE => __( 'Simple', 'bookly-responsive-appointment-booking-tool' ) ) );
        $types = array( array( 'type' => Service::TYPE_SIMPLE, 'available' => true ) );
        foreach ( self::$type_addons as $type => $slug ) {
            if ( isset( $active[ $type ] ) ) {
                $types[] = array( 'type' => $type, 'available' => true );
            } elseif ( Lib\Entities\Shop::query()->where( 'slug', $slug )->where( 'visible', 1 )->count() ) {
                $types[] = array(
                    'type' => $type,
                    'available' => false,
                    'addon_url' => add_query_arg( array( 'page' => 'bookly-shop', 'addon' => $slug ), admin_url( 'admin.php' ) ),
                );
            }
        }

        return $types;
    }

    /**
     * Whether the free plan does not allow one more service.
     *
     * @return bool
     */
    public static function freeLimitReached()
    {
        return ! Lib\Config::proActive()
            && get_option( 'bookly_updated_from_legacy_version' ) != 'lite'
            && Service::query()->count() > 4;
    }

    /**
     * Validate model, errors are keyed by model path.
     *
     * @param array $model
     * @return array
     */
    public static function validate( array $model )
    {
        $errors = array();
        $types = array( Service::TYPE_SIMPLE, Service::TYPE_COLLABORATIVE, Service::TYPE_COMPOUND, Service::TYPE_PACKAGE );
        if ( ! isset( $model['type'] ) || ! in_array( $model['type'], $types, true ) ) {
            $errors['type'] = __( 'Unknown service type', 'bookly-responsive-appointment-booking-tool' );

            return $errors;
        }
        if ( empty( $model['id'] ) ) {
            if ( self::freeLimitReached() ) {
                $errors['id'] = __( 'The free version allows up to 5 services', 'bookly-responsive-appointment-booking-tool' );
            }
        } else {
            $service = Service::find( $model['id'] );
            if ( ! $service ) {
                $errors['id'] = __( 'Service not found', 'bookly-responsive-appointment-booking-tool' );
            } elseif ( $service->getType() !== $model['type'] ) {
                // Type is chosen once, on creation.
                $errors['type'] = __( 'Service type cannot be changed', 'bookly-responsive-appointment-booking-tool' );
            }
        }
        if ( $errors ) {
            // Sections are not checked against a wrong service.
            return $errors;
        }
        if ( isset( $model['general']['title'] ) && trim( (string) $model['general']['title'] ) === '' ) {
            $errors['general.title'] = __( 'Enter a title', 'bookly-responsive-appointment-booking-tool' );
        }
        if ( isset( $model['general']['price'] ) && ( ! is_numeric( $model['general']['price'] ) || $model['general']['price'] < 0 ) ) {
            $errors['general.price'] = __( 'Price must be a non-negative number', 'bookly-responsive-appointment-booking-tool' );
        }
        if ( isset( $model['time']['duration'] ) && (int) $model['time']['duration'] <= 0 ) {
            $errors['time.duration'] = __( 'Duration must be greater than zero', 'bookly-responsive-appointment-booking-tool' );
        }

        return Proxy\Shared::validateServiceModel( $errors, $model );
    }

    /**
     * Validate working day with breaks: { start, end, breaks: [ { start, end } ] }, start null is a day off.
     *
     * @param array $errors
     * @param string $path model path of the day
     * @param array $day
     * @return array
     */
    public static function validateWorkingDay( array $errors, $path, array $day )
    {
        if ( ! isset( $day['start'] ) || $day['start'] === '' ) {
            return $errors;
        }
        $start = self::timeToSeconds( $day['start'] );
        $end = self::timeToSeconds( isset( $day['end'] ) ? $day['end'] : '' );
        if ( $end === null || $end <= $start || $end - $start > DAY_IN_SECONDS ) {
            $errors[ $path . '.end' ] = __( 'The requested interval is not available', 'bookly-responsive-appointment-booking-tool' );

            return $errors;
        }
        $intervals = array();
        foreach ( isset( $day['breaks'] ) ? (array) $day['breaks'] : array() as $index => $break ) {
            $break_start = self::timeToSeconds( $break['start'] );
            $break_end = self::timeToSeconds( $break['end'] );
            $available = $break_start !== null && $break_end !== null
                && $break_start < $break_end && $break_start >= $start && $break_end <= $end;
            foreach ( $intervals as $interval ) {
                if ( $break_start < $interval[1] && $break_end > $interval[0] ) {
                    $available = false;
                }
            }
            if ( $available ) {
                $intervals[] = array( $break_start, $break_end );
            } else {
                $errors[ $path . '.breaks.' . $index ] = __( 'The requested interval is not available', 'bookly-responsive-appointment-booking-tool' );
            }
        }

        return $errors;
    }

    /**
     * Times of day for working hours and breaks, "to" values go up to the end of the next day.
     *
     * @return array
     */
    public static function timeOptions()
    {
        $options = array();
        $step = Lib\Config::getTimeSlotLength();
        for ( $time = 0; $time <= 2 * DAY_IN_SECONDS; $time += $step ) {
            $label = Lib\Utils\DateTime::formatTime( $time );
            $options[] = array(
                'value' => Lib\Utils\DateTime::buildTimeString( $time ),
                'label' => $time >= DAY_IN_SECONDS ? $label . ' (' . __( 'next day', 'bookly-responsive-appointment-booking-tool' ) . ')' : $label,
            );
        }

        return $options;
    }

    /**
     * @param string $time H:i[:s], hours may exceed 24
     * @return int|null
     */
    protected static function timeToSeconds( $time )
    {
        if ( ! is_string( $time ) || ! preg_match( '/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $time, $match ) ) {
            return null;
        }

        return $match[1] * HOUR_IN_SECONDS + $match[2] * MINUTE_IN_SECONDS + ( isset( $match[3] ) ? (int) $match[3] : 0 );
    }

    /**
     * Save valid model: all of it or nothing.
     *
     * @param array $model
     * @param bool $sync_to_staff copy the changed price and capacity to linked staff
     * @return Service
     * @throws \Exception when a query failed; nothing is saved then
     */
    public static function save( array $model, $sync_to_staff )
    {
        $service = new Service();
        $is_new = empty( $model['id'] );
        if ( $is_new ) {
            $service
                ->setType( $model['type'] )
                ->setColor( self::randomColor() )
                ->setDuration( Lib\Config::getTimeSlotLength() )
                ->setWcCartInfoName( get_option( 'bookly_l10n_wc_cart_info_name' ) )
                ->setWcCartInfo( get_option( 'bookly_l10n_wc_cart_info_value' ) );
        } else {
            $service->load( $model['id'] );
        }
        $before = array(
            'price' => $service->getPrice(),
            'capacity' => array( $service->getCapacityMin(), $service->getCapacityMax() ),
        );

        self::apply( $service, $model );
        $service = Proxy\Shared::applyServiceModel( $service, $model );

        // Only the fields changed in this save go to staff, so a staff member keeps own values of the others.
        $sync_fields = array();
        if ( $sync_to_staff && ! $is_new ) {
            if ( (float) $before['price'] != (float) $service->getPrice() ) {
                $sync_fields[] = 'price';
            }
            if ( $before['capacity'] != array( $service->getCapacityMin(), $service->getCapacityMax() ) ) {
                $sync_fields[] = 'capacity';
            }
        }

        $transaction = Lib\Utils\Transaction::start();
        $service->save();
        if ( $is_new ) {
            ServicesProxy\Shared::serviceCreated( $service );
        } elseif ( $service->getType() === Service::TYPE_SIMPLE ) {
            Lib\Entities\SubService::query()->delete()->where( 'service_id', $service->getId() )->execute();
        }
        if ( isset( $model['staff'] ) ) {
            self::saveStaff( $service, $model['staff'], $sync_fields );
        }
        Proxy\Shared::saveServiceModel( $service, $model, $sync_fields );
        $transaction->commit();

        return $service;
    }

    /**
     * Set core fields of service.
     *
     * @param Service $service
     * @param array $model
     */
    protected static function apply( Service $service, array $model )
    {
        if ( isset( $model['general'] ) ) {
            $general = $model['general'];
            $service
                ->setTitle( (string) $general['title'] )
                ->setAttachmentId( empty( $general['attachment']['id'] ) ? null : (int) $general['attachment']['id'] )
                ->setInfo( (string) $general['info'] )
                ->setPrice( $general['price'] );
            if ( array_key_exists( 'category_id', $general ) ) {
                $service->setCategoryId( $general['category_id'] ? (int) $general['category_id'] : null );
            }
            if ( ! empty( $general['color'] ) ) {
                $service->setColor( $general['color'] );
            }
        }
        if ( isset( $model['time'] ) ) {
            $time = $model['time'];
            isset( $time['duration'] ) && $service->setDuration( (int) $time['duration'] );
            isset( $time['slot_length'] ) && $service->setSlotLength( (string) $time['slot_length'] );
            isset( $time['start_time_info'] ) && $service->setStartTimeInfo( $time['start_time_info'] === '' ? null : $time['start_time_info'] );
            isset( $time['end_time_info'] ) && $service->setEndTimeInfo( $time['end_time_info'] === '' ? null : $time['end_time_info'] );
        }
    }

    /**
     * Link staff members to service.
     *
     * @param Service $service
     * @param array $staff
     * @param array $sync_fields 'price' and/or 'capacity' to copy to the general settings of all linked staff
     */
    protected static function saveStaff( Service $service, array $staff, array $sync_fields )
    {
        $staff_ids = isset( $staff['ids'] ) ? array_map( 'intval', (array) $staff['ids'] ) : array();
        if ( empty( $staff_ids ) ) {
            Lib\Entities\StaffService::query()->delete()->where( 'service_id', $service->getId() )->execute();

            return;
        }
        Lib\Entities\StaffService::query()->delete()->where( 'service_id', $service->getId() )->whereNotIn( 'staff_id', $staff_ids )->execute();
        if ( $service->getType() === Service::TYPE_SIMPLE ) {
            if ( $sync_fields ) {
                // Prices and capacity set for a location are the staff member's exceptions and stay as they are.
                $query = Lib\Entities\StaffService::query()->update()->where( 'service_id', $service->getId() )->where( 'location_id', null );
                if ( in_array( 'price', $sync_fields ) ) {
                    $query->set( 'price', $service->getPrice() );
                }
                if ( in_array( 'capacity', $sync_fields ) ) {
                    $query->set( 'capacity_min', $service->getCapacityMin() )->set( 'capacity_max', $service->getCapacityMax() );
                }
                $query->execute();
            }
            $new_staff_ids = Lib\Entities\StaffService::query()
                ->where( 'service_id', $service->getId() )
                ->fetchColDiff( 'staff_id', $staff_ids );
            foreach ( $new_staff_ids as $staff_id ) {
                $staff_service = new Lib\Entities\StaffService();
                $staff_service
                    ->setStaffId( $staff_id )
                    ->setServiceId( $service->getId() )
                    ->setPrice( $service->getPrice() )
                    ->setCapacityMin( $service->getCapacityMin() )
                    ->setCapacityMax( $service->getCapacityMax() )
                    ->save();
            }
        }
    }

    /**
     * @return string
     */
    protected static function randomColor()
    {
        return sprintf( '#%06X', mt_rand( 0, 0x64FFFF ) );
    }

    /**
     * @param int|null $attachment_id
     * @return array|null
     */
    protected static function attachment( $attachment_id )
    {
        if ( ! $attachment_id ) {
            return null;
        }

        return array(
            'id' => (int) $attachment_id,
            'url' => Lib\Utils\Common::getAttachmentUrl( $attachment_id, 'thumbnail' ) ?: null,
        );
    }
}
