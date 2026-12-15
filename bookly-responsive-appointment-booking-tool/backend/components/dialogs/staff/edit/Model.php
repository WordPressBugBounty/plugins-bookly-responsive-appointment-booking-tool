<?php
namespace Bookly\Backend\Components\Dialogs\Staff\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Holiday;
use Bookly\Lib\Entities\Staff;
use Bookly\Backend\Components\Dialogs\Service\Edit\Model as ServiceModel;

/**
 * Staff member as one document for the staff dialog.
 *
 * Sections are owned by the core or by add-ons. A section missing from the model
 * is left untouched on save, a present one replaces the stored data completely.
 * Sections per location (services, schedule) are keyed by location id, "default"
 * being the settings of no location; a location without its key uses the default.
 */
class Model
{
    const DEFAULT_LOCATION = 'default';

    /** @var array Fields of details a staff member may change in own profile */
    protected static $own_details = array( 'full_name', 'email', 'phone', 'info', 'color', 'attachment' );

    /** @var array Day index (1 is Sunday) => name of the company business hours option */
    protected static $week = array( 1 => 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday' );

    /**
     * Build model of existing or new (not saved) staff member.
     *
     * @param Staff $staff
     * @return array
     */
    public static function load( Staff $staff )
    {
        $model = array(
            'id' => $staff->getId() ? (int) $staff->getId() : null,
            'details' => array(
                'full_name' => (string) $staff->getFullName(),
                'email' => (string) $staff->getEmail(),
                'phone' => (string) $staff->getPhone(),
                'info' => (string) $staff->getInfo(),
                'color' => (string) $staff->getColor(),
                'attachment' => self::attachment( $staff->getAttachmentId() ),
            ),
            'services' => array( self::DEFAULT_LOCATION => self::loadServices( $staff, null ) ),
            'schedule' => array( self::DEFAULT_LOCATION => self::loadSchedule( $staff, null ) ),
            'days_off' => self::loadDaysOff( $staff ),
        );
        if ( Lib\Utils\Common::isCurrentUserAdmin() ) {
            // Fields beyond own profile: a staff member does not get them at all.
            $model['details']['visibility'] = (string) $staff->getVisibility();
            $model['details']['wp_user_id'] = $staff->getWpUserId() ? (int) $staff->getWpUserId() : null;
        }

        return Proxy\Shared::prepareStaffModel( $model, $staff );
    }

    /**
     * Build model of a new staff member with default values.
     *
     * @return array
     */
    public static function draft()
    {
        $staff = new Staff();
        $staff->setColor( self::randomColor() );

        return self::load( $staff );
    }

    /**
     * Reference data for the dialog.
     *
     * @param Staff $staff
     * @return array
     */
    public static function meta( Staff $staff )
    {
        $types = array( Lib\Entities\Service::TYPE_SIMPLE );
        if ( Lib\Config::packagesActive() ) {
            $types[] = Lib\Entities\Service::TYPE_PACKAGE;
        }
        $categories = array();
        foreach ( Lib\Entities\Category::query()->select( 'id, name' )->sortBy( 'position' )->fetchArray() as $category ) {
            $categories[] = array( 'id' => (int) $category['id'], 'name' => $category['name'] );
        }
        $packages = array();
        if ( Lib\Config::packagesActive() ) {
            // Package goes with the service it consists of.
            foreach ( Lib\Entities\SubService::query()->select( 'service_id, sub_service_id' )->where( 'type', Lib\Entities\SubService::TYPE_SERVICE )->fetchArray() as $row ) {
                $packages[ $row['service_id'] ] = (int) $row['sub_service_id'];
            }
        }
        $services = array();
        $rows = Lib\Entities\Service::query( 's' )
            ->select( 's.id, s.title, s.type, s.category_id, s.price, s.duration, s.color, s.capacity_min, s.capacity_max' )
            ->leftJoin( 'Category', 'c', 'c.id = s.category_id' )
            ->whereIn( 's.type', $types )
            ->sortBy( 'c.position, s.position' )
            ->fetchArray();
        foreach ( $rows as $row ) {
            $services[] = array(
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'type' => $row['type'],
                'category_id' => $row['category_id'] ? (int) $row['category_id'] : null,
                'price' => (string) $row['price'],
                'duration' => (int) $row['duration'],
                'duration_label' => Lib\Utils\DateTime::secondsToInterval( $row['duration'] ),
                'color' => $row['color'],
                'capacity_min' => (int) $row['capacity_min'],
                'capacity_max' => (int) $row['capacity_max'],
                'sub_service_id' => isset( $packages[ $row['id'] ] ) ? $packages[ $row['id'] ] : null,
            );
        }

        $meta = array(
            'categories' => $categories,
            'services' => $services,
            'time_options' => ServiceModel::timeOptions(),
            'date_picker' => Lib\Utils\DateTime::datePickerOptions(),
            'today' => Lib\Slots\DatePoint::now()->format( 'Y-m-d' ),
            'is_admin' => Lib\Utils\Common::isCurrentUserAdmin(),
            'can_upload' => current_user_can( 'upload_files' ),
        );
        if ( $meta['is_admin'] ) {
            $meta['wp_users'] = self::wpUsers( $staff->getId() );
        }

        return Proxy\Shared::prepareStaffMeta( $meta, $staff );
    }

    /**
     * Whether the free plan does not allow one more staff member.
     *
     * @return bool
     */
    public static function freeLimitReached()
    {
        return ! Lib\Config::proActive() && Staff::query()->count() > 0;
    }

    /**
     * Drop what the current user may not change: a staff member edits only own profile
     * and only some fields of it.
     *
     * @param array $model
     * @param Staff|null $own staff member of the current user, null for admin
     * @return array
     */
    public static function restrict( array $model, $own = null )
    {
        if ( $own === null ) {
            return $model;
        }
        $model['id'] = (int) $own->getId();
        if ( isset( $model['details'] ) ) {
            $model['details'] = array_intersect_key( (array) $model['details'], array_flip( self::$own_details ) );
        }

        return Proxy\Shared::restrictStaffModel( $model, $own );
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
        if ( empty( $model['id'] ) ) {
            if ( self::freeLimitReached() ) {
                $errors['id'] = __( 'The free version allows one staff member', 'bookly-responsive-appointment-booking-tool' );
            }
        } elseif ( ! Staff::find( $model['id'] ) ) {
            $errors['id'] = __( 'Staff member not found', 'bookly-responsive-appointment-booking-tool' );
        }
        if ( $errors ) {
            return $errors;
        }

        if ( isset( $model['details'] ) ) {
            $details = $model['details'];
            if ( isset( $details['full_name'] ) && trim( (string) $details['full_name'] ) === '' ) {
                $errors['details.full_name'] = __( 'Enter a name', 'bookly-responsive-appointment-booking-tool' );
            }
            if ( isset( $details['email'] ) && ! self::validEmails( $details['email'] ) ) {
                $errors['details.email'] = __( 'Invalid email', 'bookly-responsive-appointment-booking-tool' );
            }
            if ( isset( $details['visibility'] ) && ! in_array( $details['visibility'], self::visibilities( $model ), true ) ) {
                $errors['details.visibility'] = __( 'Unknown visibility', 'bookly-responsive-appointment-booking-tool' );
            }
            if ( ! empty( $details['wp_user_id'] ) ) {
                $taken = Staff::query()->where( 'wp_user_id', (int) $details['wp_user_id'] );
                if ( ! empty( $model['id'] ) ) {
                    $taken->whereNot( 'id', (int) $model['id'] );
                }
                if ( $taken->count() ) {
                    $errors['details.wp_user_id'] = __( 'This user is already linked to another staff member', 'bookly-responsive-appointment-booking-tool' );
                }
            }
        }

        if ( isset( $model['services'] ) ) {
            foreach ( (array) $model['services'] as $location => $rows ) {
                foreach ( (array) $rows as $index => $row ) {
                    if ( ! isset( $row['price'] ) || ! is_numeric( $row['price'] ) || $row['price'] < 0 ) {
                        $errors[ 'services.' . $location . '.' . $index . '.price' ] = __( 'Price must be a non-negative number', 'bookly-responsive-appointment-booking-tool' );
                    }
                }
            }
        }

        if ( isset( $model['schedule'] ) ) {
            foreach ( (array) $model['schedule'] as $location => $days ) {
                foreach ( (array) $days as $index => $day ) {
                    $errors = ServiceModel::validateWorkingDay( $errors, 'schedule.' . $location . '.' . $index, (array) $day );
                }
            }
        }

        if ( isset( $model['days_off'] ) ) {
            foreach ( (array) $model['days_off'] as $index => $day ) {
                if ( ! isset( $day['date'] ) || ! self::isDate( $day['date'] ) ) {
                    $errors[ 'days_off.' . $index ] = __( 'Select a date', 'bookly-responsive-appointment-booking-tool' );
                }
            }
        }

        return Proxy\Shared::validateStaffModel( $errors, $model );
    }

    /**
     * Save valid model: all of it or nothing.
     *
     * @param array $model
     * @return Staff
     * @throws \Exception when a query failed; nothing is saved then
     */
    public static function save( array $model )
    {
        $staff = new Staff();
        if ( empty( $model['id'] ) ) {
            $staff->setColor( self::randomColor() );
        } else {
            $staff->load( $model['id'] );
        }

        self::apply( $staff, $model );
        $staff = Proxy\Shared::applyStaffModel( $staff, $model );

        $transaction = Lib\Utils\Transaction::start();
        $staff->save();
        if ( isset( $model['services'] ) ) {
            foreach ( (array) $model['services'] as $location => $rows ) {
                self::saveServices( $staff, self::locationId( $location ), (array) $rows );
            }
        }
        if ( isset( $model['schedule'] ) ) {
            foreach ( (array) $model['schedule'] as $location => $days ) {
                self::saveSchedule( $staff, self::locationId( $location ), (array) $days );
            }
        }
        if ( isset( $model['days_off'] ) ) {
            self::saveDaysOff( $staff, (array) $model['days_off'] );
        }
        Proxy\Shared::saveStaffModel( $staff, $model );
        $transaction->commit();
        Proxy\Shared::savedStaffModel( $staff, $model );

        return $staff;
    }

    /**
     * Set core fields of staff member.
     *
     * @param Staff $staff
     * @param array $model
     */
    protected static function apply( Staff $staff, array $model )
    {
        if ( ! isset( $model['details'] ) ) {
            return;
        }
        $details = $model['details'];
        isset( $details['full_name'] ) && $staff->setFullName( trim( (string) $details['full_name'] ) );
        isset( $details['email'] ) && $staff->setEmail( trim( (string) $details['email'] ) );
        isset( $details['phone'] ) && $staff->setPhone( (string) $details['phone'] );
        isset( $details['info'] ) && $staff->setInfo( (string) $details['info'] );
        ! empty( $details['color'] ) && $staff->setColor( (string) $details['color'] );
        isset( $details['visibility'] ) && $staff->setVisibility( $details['visibility'] );
        if ( array_key_exists( 'attachment', $details ) ) {
            $staff->setAttachmentId( empty( $details['attachment']['id'] ) ? null : (int) $details['attachment']['id'] );
        }
        if ( array_key_exists( 'wp_user_id', $details ) ) {
            $staff->setWpUserId( empty( $details['wp_user_id'] ) ? null : (int) $details['wp_user_id'] );
        }
    }

    /**
     * Stored settings of a location in every section per location, as the model has them when
     * the location uses its own settings: section => value of the location key. Nothing is taken
     * from the default settings.
     *
     * @param Staff $staff
     * @param int $location_id
     * @return array
     */
    public static function loadLocation( Staff $staff, $location_id )
    {
        $sections = array(
            'services' => self::loadServices( $staff, $location_id ),
            'schedule' => self::loadSchedule( $staff, $location_id ),
        );

        return Proxy\Shared::prepareStaffModelLocation( $sections, $staff, $location_id );
    }

    /**
     * Services of staff member at a location.
     *
     * @param Staff $staff
     * @param int|null $location_id
     * @return array
     */
    public static function loadServices( Staff $staff, $location_id )
    {
        $rows = array();
        if ( $staff->getId() ) {
            $query = Lib\Entities\StaffService::query( 'ss' )
                ->select( 'ss.service_id, ss.price, ss.deposit, ss.capacity_min, ss.capacity_max, s.type' )
                ->innerJoin( 'Service', 's', 's.id = ss.service_id' )
                ->leftJoin( 'Category', 'c', 'c.id = s.category_id' )
                ->where( 'ss.staff_id', $staff->getId() )
                ->where( 'ss.location_id', $location_id )
                ->sortBy( 'c.position, s.position, ss.id' );
            $seen = array();
            foreach ( $query->fetchArray() as $stored ) {
                // The unique key does not cover rows without a location, so a service may be
                // stored twice; the first row is the one saveServices() updates.
                if ( isset( $seen[ $stored['service_id'] ] ) ) {
                    continue;
                }
                $seen[ $stored['service_id'] ] = true;
                $row = array( 'service_id' => (int) $stored['service_id'], 'price' => (string) $stored['price'] );
                $rows[] = Proxy\Shared::prepareStaffServiceModel( $row, $stored, $staff, $location_id );
            }
        }

        return $rows;
    }

    /**
     * Link services to staff member at a location.
     *
     * @param Staff $staff
     * @param int|null $location_id
     * @param array $rows
     */
    protected static function saveServices( Staff $staff, $location_id, array $rows )
    {
        $rows = self::packageCapacity( $rows );
        $service_ids = array();
        foreach ( $rows as $row ) {
            $service_ids[] = (int) $row['service_id'];
        }
        $delete = Lib\Entities\StaffService::query()
            ->delete()
            ->where( 'staff_id', $staff->getId() )
            ->where( 'location_id', $location_id );
        if ( $service_ids ) {
            $delete->whereNotIn( 'service_id', $service_ids );
        }
        $delete->execute();

        foreach ( $rows as $row ) {
            $service_id = (int) $row['service_id'];
            $staff_service = new Lib\Entities\StaffService();
            if ( ! $staff_service->loadBy( array( 'staff_id' => $staff->getId(), 'service_id' => $service_id, 'location_id' => $location_id ) ) ) {
                $service = Lib\Entities\Service::find( $service_id );
                if ( ! $service ) {
                    continue;
                }
                $staff_service
                    ->setStaffId( $staff->getId() )
                    ->setServiceId( $service_id )
                    ->setLocationId( $location_id )
                    ->setCapacityMin( $service->getCapacityMin() )
                    ->setCapacityMax( $service->getCapacityMax() );
            }
            $staff_service->setPrice( $row['price'] );
            $staff_service = Proxy\Shared::applyStaffServiceModel( $staff_service, $row );
            $staff_service->save();
            // Other rows of the same service at this location are duplicates.
            Lib\Entities\StaffService::query()
                ->delete()
                ->where( 'staff_id', $staff->getId() )
                ->where( 'service_id', $service_id )
                ->where( 'location_id', $location_id )
                ->whereNot( 'id', $staff_service->getId() )
                ->execute();
        }
    }

    /**
     * A package takes the capacity of the service it consists of: of the row of that service
     * among these rows, or of the service itself. What was sent for the package is not used.
     *
     * @param array $rows rows of the services section at one location
     * @return array
     */
    protected static function packageCapacity( array $rows )
    {
        if ( ! Lib\Config::packagesActive() ) {
            return $rows;
        }
        $index = array();
        foreach ( $rows as $i => $row ) {
            $index[ (int) $row['service_id'] ] = $i;
        }
        if ( ! $index ) {
            return $rows;
        }
        $packages = Lib\Entities\SubService::query( 'ss' )
            ->select( 'ss.service_id, ss.sub_service_id' )
            ->innerJoin( 'Service', 's', 's.id = ss.service_id' )
            ->where( 's.type', Lib\Entities\Service::TYPE_PACKAGE )
            ->where( 'ss.type', Lib\Entities\SubService::TYPE_SERVICE )
            ->whereIn( 'ss.service_id', array_keys( $index ) )
            ->fetchArray();
        foreach ( $packages as $package ) {
            $sub_service_id = (int) $package['sub_service_id'];
            if ( isset( $index[ $sub_service_id ] ) && isset( $rows[ $index[ $sub_service_id ] ]['capacity_min'], $rows[ $index[ $sub_service_id ] ]['capacity_max'] ) ) {
                $min = $rows[ $index[ $sub_service_id ] ]['capacity_min'];
                $max = $rows[ $index[ $sub_service_id ] ]['capacity_max'];
            } else {
                $service = Lib\Entities\Service::find( $sub_service_id );
                if ( ! $service ) {
                    continue;
                }
                $min = $service->getCapacityMin();
                $max = $service->getCapacityMax();
            }
            $rows[ $index[ (int) $package['service_id'] ] ]['capacity_min'] = (int) $min;
            $rows[ $index[ (int) $package['service_id'] ] ]['capacity_max'] = (int) $max;
        }

        return $rows;
    }

    /**
     * Week of staff member at a location: 7 days { day_index, start, end, breaks }.
     * A new staff member starts with the business hours of the company.
     *
     * @param Staff $staff
     * @param int|null $location_id
     * @return array
     */
    public static function loadSchedule( Staff $staff, $location_id )
    {
        $days = array();
        if ( ! $staff->getId() ) {
            foreach ( self::$week as $day_index => $day ) {
                $start = get_option( 'bookly_bh_' . $day . '_start' ) ?: null;
                $days[] = array(
                    'day_index' => $day_index,
                    'start' => $start,
                    'end' => $start ? get_option( 'bookly_bh_' . $day . '_end' ) : null,
                    'breaks' => array(),
                );
            }

            return $days;
        }

        $items = Lib\Entities\StaffScheduleItem::query()
            ->where( 'staff_id', $staff->getId() )
            ->where( 'location_id', $location_id )
            ->indexBy( 'day_index' )
            ->find();
        $breaks = array();
        if ( $items ) {
            $ids = array();
            foreach ( $items as $item ) {
                $ids[] = $item->getId();
            }
            foreach ( Lib\Entities\ScheduleItemBreak::query()->whereIn( 'staff_schedule_item_id', $ids )->sortBy( 'start_time' )->fetchArray() as $break ) {
                $breaks[ $break['staff_schedule_item_id'] ][] = array(
                    'start' => $break['start_time'],
                    'end' => $break['end_time'],
                );
            }
        }
        foreach ( self::$week as $day_index => $day ) {
            if ( isset( $items[ $day_index ] ) ) {
                $item = $items[ $day_index ];
                $start = $item->getStartTime();
                $days[] = array(
                    'day_index' => $day_index,
                    'start' => $start ?: null,
                    'end' => $start ? $item->getEndTime() : null,
                    'breaks' => isset( $breaks[ $item->getId() ] ) ? $breaks[ $item->getId() ] : array(),
                );
            } else {
                // Missing rows are not created here: reading does not write.
                $start = get_option( 'bookly_bh_' . $day . '_start' ) ?: null;
                $days[] = array(
                    'day_index' => $day_index,
                    'start' => $start,
                    'end' => $start ? get_option( 'bookly_bh_' . $day . '_end' ) : null,
                    'breaks' => array(),
                );
            }
        }

        return $days;
    }

    /**
     * Save week of staff member at a location, breaks are replaced.
     *
     * @param Staff $staff
     * @param int|null $location_id
     * @param array $days
     */
    protected static function saveSchedule( Staff $staff, $location_id, array $days )
    {
        foreach ( $days as $day ) {
            $day_index = (int) $day['day_index'];
            if ( ! isset( self::$week[ $day_index ] ) ) {
                continue;
            }
            $item = new Lib\Entities\StaffScheduleItem();
            if ( ! $item->loadBy( array( 'staff_id' => $staff->getId(), 'location_id' => $location_id, 'day_index' => $day_index ) ) ) {
                $item
                    ->setStaffId( $staff->getId() )
                    ->setLocationId( $location_id )
                    ->setDayIndex( $day_index );
            }
            $working = ! empty( $day['start'] );
            $item
                ->setStartTime( $working ? $day['start'] : null )
                ->setEndTime( $working ? $day['end'] : null )
                ->save();

            Lib\Entities\ScheduleItemBreak::query()->delete()->where( 'staff_schedule_item_id', $item->getId() )->execute();
            if ( $working && ! empty( $day['breaks'] ) ) {
                foreach ( (array) $day['breaks'] as $break ) {
                    $entity = new Lib\Entities\ScheduleItemBreak();
                    $entity
                        ->setStaffScheduleItemId( $item->getId() )
                        ->setStartTime( $break['start'] )
                        ->setEndTime( $break['end'] )
                        ->save();
                }
            }
        }
    }

    /**
     * Days off of staff member: [ { date, repeat, except: [ dates ], company } ].
     * A yearly day off keeps the date it was set on; its exceptions are the dates
     * of the years the staff member works on that day.
     *
     * @param Staff $staff
     * @return array
     */
    public static function loadDaysOff( Staff $staff )
    {
        // A new staff member gets the days off of the company on save (Staff::save),
        // so the form shows them and saving by difference keeps them.
        return Lib\Utils\Holidays::getList( $staff->getId() ?: null );
    }

    /**
     * Save days off by difference: rows that stay keep their link to the days off of the company.
     *
     * @param Staff $staff
     * @param array $days
     */
    protected static function saveDaysOff( Staff $staff, array $days )
    {
        $wanted = array();
        foreach ( $days as $day ) {
            if ( empty( $day['repeat'] ) ) {
                $wanted[ $day['date'] . '|' . Holiday::TYPE_ONCE ] = array( $day['date'], Holiday::TYPE_ONCE );
            } else {
                $wanted[ $day['date'] . '|' . Holiday::TYPE_YEARLY ] = array( $day['date'], Holiday::TYPE_YEARLY );
                foreach ( isset( $day['except'] ) ? (array) $day['except'] : array() as $date ) {
                    if ( self::isDate( $date ) ) {
                        $wanted[ $date . '|' . Holiday::TYPE_EXCEPTION ] = array( $date, Holiday::TYPE_EXCEPTION );
                    }
                }
            }
        }

        $obsolete = array();
        foreach ( Holiday::query()->select( 'id, date, repeat_event' )->where( 'staff_id', $staff->getId() )->fetchArray() as $row ) {
            $key = $row['date'] . '|' . $row['repeat_event'];
            if ( isset( $wanted[ $key ] ) ) {
                unset( $wanted[ $key ] );
            } else {
                $obsolete[] = $row['id'];
            }
        }
        if ( $obsolete ) {
            Holiday::query()->delete()->whereIn( 'id', $obsolete )->execute();
        }
        foreach ( $wanted as $item ) {
            $holiday = new Holiday();
            $holiday
                ->setStaffId( $staff->getId() )
                ->setDate( $item[0] )
                ->setRepeatEvent( $item[1] )
                ->save();
        }
    }

    /**
     * Visibility values allowed for the model.
     *
     * @param array $model
     * @return string[]
     */
    protected static function visibilities( array $model )
    {
        $values = array( 'public', 'private' );
        if ( ! empty( $model['id'] ) ) {
            // A stored value set by an add-on (archive) stays valid.
            $staff = Staff::find( $model['id'] );
            $staff && $values[] = $staff->getVisibility();
        }

        return Proxy\Shared::prepareStaffVisibilities( $values );
    }

    /**
     * WordPress users that are free to link to staff member.
     *
     * @param int|null $staff_id
     * @return array
     */
    protected static function wpUsers( $staff_id )
    {
        $query = Staff::query()->select( 'wp_user_id' )->whereNot( 'wp_user_id', null );
        if ( $staff_id ) {
            $query->whereNot( 'id', $staff_id );
        }
        $taken = array_map( 'intval', $query->fetchCol( 'wp_user_id' ) );

        $args = array( 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name', 'user_email' ) );
        if ( is_multisite() ) {
            $args['blog_id'] = get_current_blog_id();
        }
        $users = array();
        foreach ( get_users( $args ) as $user ) {
            if ( ! in_array( (int) $user->ID, $taken, true ) ) {
                $users[] = array( 'id' => (int) $user->ID, 'name' => $user->display_name, 'email' => $user->user_email );
            }
        }

        return $users;
    }

    /**
     * @param string $location key of a section per location
     * @return int|null
     */
    protected static function locationId( $location )
    {
        return $location === self::DEFAULT_LOCATION ? null : (int) $location;
    }

    /**
     * @param mixed $date
     * @return bool
     */
    protected static function isDate( $date )
    {
        return is_string( $date ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && strtotime( $date ) !== false;
    }

    /**
     * Empty, one address or several separated by commas (staff notifications go to all of them).
     *
     * @param mixed $value
     * @return bool
     */
    protected static function validEmails( $value )
    {
        $value = trim( (string) $value );
        if ( $value === '' ) {
            return true;
        }
        foreach ( explode( ',', $value ) as $email ) {
            if ( ! is_email( trim( $email ) ) ) {
                return false;
            }
        }

        return true;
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
