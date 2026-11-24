<?php
namespace Bookly\Backend\Components\Dialogs\Staff\Edit;

use Bookly\Backend\Components\Schedule\BreakItem;
use Bookly\Backend\Components\Schedule\Component as ScheduleComponent;
use Bookly\Lib;

class Ajax extends Lib\Base\Ajax
{
    /** @var Lib\Entities\Staff */
    protected static $staff;

    /**
     * @inheritDoc
     */
    protected static function permissions()
    {
        $permissions = get_option( 'bookly_gen_allow_staff_edit_profile' )
            ? array( '_default' => 'staff' )
            : array();
        if ( Lib\Config::staffCabinetActive() ) {
            $permissions = array( '_default' => 'staff' );
        }

        return $permissions;
    }

    /**
     * Staff model and reference data for the staff dialog.
     */
    public static function getStaff()
    {
        if ( ! self::$staff || ! self::$staff->isLoaded() ) {
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'staff' => Model::load( self::$staff ),
            'meta' => Model::meta( self::$staff ),
        ) );
    }

    /**
     * Glance at a staff member for the preview card.
     */
    public static function getStaffSummary()
    {
        if ( ! self::$staff || ! self::$staff->isLoaded() ) {
            wp_send_json_error();
        }

        wp_send_json_success( Summary::get( self::$staff ) );
    }

    /**
     * Model of a new staff member with default values.
     */
    public static function getStaffDraft()
    {
        wp_send_json_success( array(
            'staff' => Model::draft(),
            'meta' => Model::meta( new Lib\Entities\Staff() ),
            'free_limit_reached' => Model::freeLimitReached(),
        ) );
    }

    /**
     * Remember whether the current user edits a staff member on one page or in all tabs.
     */
    public static function saveStaffFullForm()
    {
        update_user_meta( get_current_user_id(), 'bookly_staff_full_form', self::parameter( 'full' ) ? 1 : 0 );

        wp_send_json_success();
    }

    /**
     * Create or update staff member from model.
     */
    public static function saveStaff()
    {
        $model = self::parameter( 'staff' );
        if ( ! is_array( $model ) ) {
            wp_send_json_error();
        }
        $model = Model::restrict( $model, Lib\Utils\Common::isCurrentUserAdmin() ? null : self::$staff );
        $errors = Model::validate( $model );
        if ( $errors ) {
            wp_send_json_error( compact( 'errors' ) );
        }

        try {
            $staff = Model::save( $model );
        } catch ( \Exception $e ) {
            Lib\Utils\Log::error( $e->getMessage(), $e->getFile(), $e->getLine() );
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'staff' => Model::load( $staff ),
            'meta' => Model::meta( $staff ),
        ) );
    }

    /**
     * Immediate action of an integration: connecting and disconnecting a calendar or
     * an account do not wait for Save.
     */
    public static function staffIntegration()
    {
        $data = self::parameter( 'data', array() );
        $result = self::$staff && self::$staff->isLoaded()
            ? Proxy\Shared::staffIntegrationAction( null, self::$staff, (string) self::parameter( 'integration' ), (string) self::parameter( 'do' ), is_array( $data ) ? $data : array() )
            : null;
        if ( $result === null ) {
            wp_send_json_error();
        }
        if ( ! empty( $result['error'] ) ) {
            wp_send_json_error( $result );
        }

        wp_send_json_success( $result );
    }

    /**
     * Update staff from POST request.
     */
    public static function updateStaff()
    {
        if ( ! Lib\Utils\Common::isCurrentUserAdmin() ) {
            // Check permissions to prevent one staff member from updating profile of another staff member.
            do {
                if ( self::parameter( 'staff_cabinet' ) && Lib\Config::staffCabinetActive() ) {
                    $allow = true;
                } else {
                    $allow = get_option( 'bookly_gen_allow_staff_edit_profile' );
                }
                if ( $allow ) {
                    break;
                }
                do_action( 'admin_page_access_denied' );
                wp_die( 'Bookly: ' . __( 'You do not have sufficient permissions to access this page.', 'bookly-responsive-appointment-booking-tool' ) );
            } while ( 0 );
        } elseif ( self::parameter( 'id' ) == 0
            && ! Lib\Config::proActive()
            && Lib\Entities\Staff::query()->count() > 0
        ) {
            do_action( 'admin_page_access_denied' );
            wp_die( 'Bookly: ' . __( 'You do not have sufficient permissions to access this page.', 'bookly-responsive-appointment-booking-tool' ) );
        }

        $parameters = self::parameters();
        if ( ! Lib\Utils\Common::isCurrentUserAdmin() ) {
            // Staff member may edit only own profile: pin id to own record and
            // forbid wp_user_id regardless of request source ($_POST/$_GET/JSON).
            $parameters['id'] = self::$staff->getId();
            unset( $parameters['wp_user_id'] );
        }
        if ( ! isset( $parameters['category_id'] ) || ! $parameters['category_id'] ) {
            $parameters['category_id'] = null;
        }
        // The form sends "default"/"custom" and a list, not the stored JSON: preUpdateStaffDetails() handles them.
        $fields = $parameters;
        unset( $fields['gateways'], $fields['gateways_list'] );
        self::$staff->setFields( $fields );
        $data = array( 'alerts' => array( 'error' => array() ) );
        $data = Proxy\Shared::preUpdateStaffDetails( $data, self::$staff, $parameters );
        if ( empty( $data['alerts']['error'] ) ) {
            self::$staff->save();

            Proxy\Shared::updateStaffDetails( self::$staff, $parameters );
            $staff = self::$staff->getFields();
            $staff['full_name'] = esc_html( $staff['full_name'] );
            wp_send_json_success( array( 'staff' => $staff ) );
        } else {
            wp_send_json_error( $data['alerts'] );
        }
    }

    /**
     * Get staff services
     */
    public static function getStaffServices()
    {
        $form = new Forms\StaffServices();
        $staff_id = self::parameter( 'staff_id' );
        $location_id = self::parameter( 'location_id' );

        $form->load( $staff_id, $location_id );

        $html = self::_getStaffServices( $staff_id, $location_id );
        wp_send_json_success( compact( 'html' ) );
    }

    /**
     * Update staff services.
     */
    public static function updateStaffServices()
    {
        $form = new Forms\StaffServices();
        $form->bind( self::parameters() );
        $form->save();

        Proxy\Shared::updateStaffServices( self::parameters() );

        wp_send_json_success();
    }

    /**
     * Get staff schedule.
     */
    public static function getStaffSchedule()
    {
        $staff_id = self::parameter( 'staff_id' );
        $location_id = self::parameter( 'location_id' );
        $html = self::_getStaffSchedule( $staff_id, $location_id );
        wp_send_json_success( compact( 'html' ) );
    }

    /**
     * Update staff schedule.
     */
    public static function updateStaffSchedule()
    {
        $form = new Forms\StaffSchedule();
        $form->bind( self::parameters() );
        $form->save();

        Proxy\Shared::updateStaffSchedule( self::parameters() );

        wp_send_json_success();
    }

    /**
     * Update staff holidays.
     */
    public static function updateStaffHolidays()
    {
        $interval = self::parameter( 'range', array() );
        $range = new Lib\Slots\Range( Lib\Slots\DatePoint::fromStr( $interval[0] ), Lib\Slots\DatePoint::fromStr( $interval[1] )->modify( 1 ) );
        if ( self::$staff ) {
            $days = array();
            foreach ( $range->split( DAY_IN_SECONDS ) as $r ) {
                $days[] = $r->start()->value()->format( 'Y-m-d' );
            }

            $repeat = self::parameter( 'repeat' ) == 'true';
            if ( self::parameter( 'holiday' ) == 'true' ) {
                Lib\Utils\Holidays::setDaysOff( $days, self::$staff->getId(), $repeat );
            } else {
                Lib\Utils\Holidays::setWorkingDays( $days, self::$staff->getId(), $repeat );
            }
            // And return refreshed events.
            wp_send_json_success( self::$staff->getHolidays() );
        }
        wp_send_json_error();
    }

    /**
     * Handle staff schedule break.
     */
    public static function staffScheduleHandleBreak()
    {
        $start_time = self::parameter( 'start_time' );
        $end_time = self::parameter( 'end_time' );
        $working_start = self::parameter( 'working_start' );
        $working_end = self::parameter( 'working_end' );
        $break_id = self::parameter( 'id', 0 );

        if ( Lib\Utils\DateTime::timeToSeconds( $start_time ) >= Lib\Utils\DateTime::timeToSeconds( $end_time ) ) {
            wp_send_json_error( array( 'message' => __( 'The start time must be less than the end one', 'bookly-responsive-appointment-booking-tool' ), ) );
        }

        $schedule_item = new Lib\Entities\StaffScheduleItem();
        $schedule_item->load( self::parameter( 'ss_id' ) );

        $in_working_time = $working_start <= $start_time && $start_time <= $working_end
            && $working_start <= $end_time && $end_time <= $working_end;
        if ( ! $in_working_time || ! $schedule_item->isBreakIntervalAvailable( $start_time, $end_time, $break_id ) ) {
            wp_send_json_error( array( 'message' => __( 'The requested interval is not available', 'bookly-responsive-appointment-booking-tool' ), ) );
        }

        $schedule_item_break = new Lib\Entities\ScheduleItemBreak();
        if ( $break_id ) {
            // A break is changed only within the day it belongs to.
            if ( ! $schedule_item_break->load( $break_id ) || $schedule_item_break->getStaffScheduleItemId() != $schedule_item->getId() ) {
                wp_send_json_error( array( 'message' => __( 'The requested interval is not available', 'bookly-responsive-appointment-booking-tool' ), ) );
            }
        } else {
            $schedule_item_break->setStaffScheduleItemId( $schedule_item->getId() );
        }
        $schedule_item_break
            ->setStartTime( $start_time )
            ->setEndTime( $end_time );
        if ( $schedule_item_break->save() !== false ) {
            $break = new BreakItem( $schedule_item_break->getId(), $schedule_item_break->getStartTime(), $schedule_item_break->getEndTime() );
            wp_send_json_success( array(
                'html' => $break->render( false ),
                'interval' => $break->getFormattedInterval(),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Error adding the break interval', 'bookly-responsive-appointment-booking-tool' ), ) );
        }
    }

    /**
     * Delete staff schedule break.
     */
    public static function deleteStaffScheduleBreak()
    {
        $break = new Lib\Entities\ScheduleItemBreak();
        $break->setId( self::parameter( 'id', 0 ) );
        $break->delete();

        wp_send_json_success();
    }

    /**
     * @param int $staff_id
     * @param int|null $location_id
     * @return string
     */
    private static function _getStaffServices( $staff_id, $location_id )
    {
        $form = new Forms\StaffServices();
        $form->load( $staff_id, $location_id );
        $services_data = $form->getServicesData();

        return self::renderTemplate( 'services', compact( 'form', 'services_data', 'staff_id', 'location_id' ), false );
    }

    /**
     * Get staff schedule.
     *
     * @param int $staff_id
     * @param int|null $location_id
     * @return string
     */
    private static function _getStaffSchedule( $staff_id, $location_id )
    {
        $staff = new Lib\Entities\Staff();
        $staff->load( $staff_id );

        $schedule = new ScheduleComponent( 'start_time[{index}]', 'end_time[{index}]', true, true );

        $ss_ids = array();
        foreach ( $staff->getScheduleItems( $location_id ) as $item ) {
            $id = $item->getId();
            $schedule->addHours( $id, $item->getDayIndex(), $item->getStartTime(), $item->getEndTime() );
            $ss_ids[ $id ] = $item->getDayIndex();
        }

        foreach (
            Lib\Entities\ScheduleItemBreak::query()
                ->whereIn( 'staff_schedule_item_id', array_keys( $ss_ids ) )
                ->sortBy( 'start_time, end_time' )
                ->fetchArray() as $break
        ) {
            $schedule->addBreak( $break['staff_schedule_item_id'], $break['id'], $break['start_time'], $break['end_time'] );
        }

        return self::renderTemplate( 'schedule', compact( 'schedule', 'staff_id', 'location_id', 'ss_ids' ), false );
    }

    /**
     * Extend parent method to control access on staff member level.
     *
     * @param string $action
     * @return bool
     */
    protected static function hasAccess( $action )
    {
        if ( parent::hasAccess( $action ) ) {
            if ( ! Lib\Utils\Common::isCurrentUserAdmin() ) {
                self::$staff = Lib\Entities\Staff::query()->where( 'wp_user_id', get_current_user_id() )->findOne();
                if ( ! self::$staff ) {
                    return false;
                } else switch ( $action ) {
                    case 'getStaff':
                    case 'saveStaff':
                        // Own profile only: the model is pinned to it.
                        return ! self::hasParameter( 'id' ) || self::$staff->getId() == self::parameter( 'id' );
                    case 'staffIntegration':
                    case 'getStaffSummary':
                        return self::$staff->getId() == self::parameter( 'id' );
                    case 'updateStaff':
                        return true;
                    case 'getStaffSchedule':
                    case 'getStaffServices':
                    case 'updateStaffHolidays':
                    case 'updateStaffServices':
                        return self::$staff->getId() == self::parameter( 'staff_id' );
                    case 'staffScheduleHandleBreak':
                        $res_schedule = new Lib\Entities\StaffScheduleItem();
                        $res_schedule->load( self::parameter( 'ss_id' ) );

                        return self::$staff->getId() == $res_schedule->getStaffId();
                    case 'deleteStaffScheduleBreak':
                        $break = new Lib\Entities\ScheduleItemBreak();
                        $break->load( self::parameter( 'id' ) );
                        $res_schedule = new Lib\Entities\StaffScheduleItem();
                        $res_schedule->load( $break->getStaffScheduleItemId() );

                        return self::$staff->getId() == $res_schedule->getStaffId();
                    case 'updateStaffSchedule':
                        // Staff Cabinet sends an empty staff_id: only the rows checked below are saved then.
                        if ( self::parameter( 'staff_id' ) && self::$staff->getId() != self::parameter( 'staff_id' ) ) {
                            return false;
                        }
                        if ( self::hasParameter( 'ssi' ) ) {
                            foreach ( self::parameter( 'ssi' ) as $id => $day_index ) {
                                $res_schedule = new Lib\Entities\StaffScheduleItem();
                                $res_schedule->load( $id );
                                $staff = new Lib\Entities\Staff();
                                $staff->load( $res_schedule->getStaffId() );
                                if ( $staff->getWpUserId() != get_current_user_id() ) {
                                    return false;
                                }
                            }
                        }

                        return true;
                    default:
                        return false;
                }
            } elseif ( in_array( $action, array( 'getStaff', 'getStaffSummary', 'staffIntegration' ), true ) ) {
                self::$staff = Lib\Entities\Staff::find( self::parameter( 'id' ) );
            } elseif ( $action === 'updateStaff' ) {
                self::$staff = new Lib\Entities\Staff();
                self::$staff->load( self::parameter( 'id' ) );
            } elseif ( $action === 'updateStaffHolidays' ) {
                self::$staff = new Lib\Entities\Staff();
                self::$staff->load( self::parameter( 'staff_id' ) );
            }

            return true;
        }

        return false;
    }
}