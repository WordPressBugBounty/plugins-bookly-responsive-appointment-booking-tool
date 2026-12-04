<?php
namespace Bookly\Backend\Modules\Calendar;

use Bookly\Lib;
use Bookly\Lib\Config;
use Bookly\Lib\Entities\Staff;
use Bookly\Lib\Slots;
use Bookly\Lib\Utils\Common;

class Ajax extends Page
{
    /**
     * @inheritDoc
     */
    protected static function permissions()
    {
        return array( '_default' => array( 'staff', 'supervisor' ) );
    }

    /**
     * Get data for Event Calendar
     */
    public static function getStaffAppointments()
    {
        $result = array();
        $one_day = new \DateInterval( 'P1D' );
        $start_date = new \DateTime( self::parameter( 'start' ) );
        $end_date = new \DateTime( self::parameter( 'end' ) );
        $location_ids = Config::locationsActive() && self::parameter( 'location_ids' ) !== '' ? explode( ',', self::parameter( 'location_ids', '' ) ) : array();

        // Determine display time zone
        $display_tz = Common::getCurrentUserTimeZone();

        // Due to possibly different time zones of staff members expand start and end dates
        // to provide 100% coverage of the requested date range
        $start_date->sub( $one_day );
        $end_date->add( $one_day );

        // Load staff members
        $query = Staff::query()->whereNot( 'visibility', 'archive' );
        if ( Config::proActive() ) {
            if ( Common::isCurrentUserSupervisor() ) {
                $query->whereIn( 'id', explode( ',', self::parameter( 'staff_ids' ) ) );
            } else {
                $query->where( 'wp_user_id', get_current_user_id() );
            }
        } else {
            $query->limit( 1 );
        }
        /** @var Staff[] $staff_members */
        $staff_members = $query->find();

        if ( ! empty ( $staff_members ) ) {
            $query = self::getAppointmentsQueryForCalendar( $staff_members, $start_date, $end_date, $location_ids );
            $appointments = self::buildAppointmentsForCalendar( $query, $display_tz, (bool) self::parameter( 'structured' ) );
            $result = array_merge( $result, $appointments );
            $result = Proxy\Events::buildEventsForCalendar( $result, $staff_members, $start_date, $end_date, $location_ids );
            $schedule = self::buildStaffSchedule( $staff_members, $start_date, $end_date, $location_ids );
            $result = array_merge( $result, $schedule );
        }

        wp_send_json( $result );
    }

    /**
     * Update calendar refresh rate.
     */
    public static function updateCalendarRefreshRate()
    {
        $rate = (int) self::parameter( 'rate', 0 );
        update_user_meta( get_current_user_id(), 'bookly_calendar_refresh_rate', $rate );

        wp_send_json_success();
    }

    /**
     * Get appointments query for Event Calendar
     *
     * @param array $staff_members
     * @param \DateTime $start_date
     * @param \DateTime $end_date
     * @param array|null $location_ids
     * @return Lib\Query
     */
    public static function getAppointmentsQueryForCalendar( $staff_members, \DateTime $start_date, \DateTime $end_date, $location_ids )
    {
        $staff_ids = array_map( function( $staff ) {
            return $staff->getId();
        }, $staff_members );

        // Columns are listed by Page::getAppointmentsForCalendar(); the default a.* would hold every appointment
        // column in memory for each row, which on a busy calendar exhausts the memory limit.
        $query = Lib\Entities\Appointment::query( 'a' )
            ->select( '' )
            ->whereIn( 'st.id', $staff_ids )
            ->whereLt( 'a.start_date', $end_date->format( 'Y-m-d H:i:s' ) )
            ->whereRaw( 'DATE_ADD(a.end_date, INTERVAL a.extras_duration SECOND) >= \'%s\'', array( $start_date->format( 'Y-m-d H:i:s' ) ) );

        $service_ids = array_filter( explode( ',', self::parameter( 'service_ids', '' ) ) );

        if ( ! empty( $service_ids ) && ! in_array( 'all', $service_ids ) ) {
            $raw_where = array();
            if ( in_array( 'custom', $service_ids ) ) {
                $raw_where[] = 'a.service_id IS NULL';
            }

            $service_ids = array_filter( $service_ids, 'is_numeric' );
            if ( ! empty( $service_ids ) ) {
                $raw_where[] = 'a.service_id IN (' . implode( ',', $service_ids ) . ')';
            }

            if ( $raw_where ) {
                $query->whereRaw( implode( ' OR ', $raw_where ), array() );
            }
        }

        Proxy\Shared::prepareAppointmentsQueryForCalendar( $query, $start_date, $end_date, $location_ids );

        return $query;
    }

    /**
     * Off hours of staff members as background events.
     *
     * Working hours are read the way the time slot search reads them: the location's own schedule and
     * special days when the staff member has them there (Locations add-on, custom settings for location),
     * days off, breaks, and special days over the weekly schedule. Each schedule in use (a chosen location,
     * or the main one) gives its own layer, the way several staff members do.
     *
     * @param Staff[] $staff_members
     * @param \DateTime $start_date
     * @param \DateTime $end_date
     * @param array $location_ids Location filter: ids, 'no' (without location), 'all'; empty for all
     * @return array
     */
    public static function buildStaffSchedule( $staff_members, $start_date, $end_date, $location_ids )
    {
        $result = array();
        if ( ! $staff_members ) {
            return $result;
        }

        $display_tz = Common::getCurrentUserTimeZone();
        $per_location = Config::locationsActive() && Lib\Proxy\Locations::servicesPerLocationAllowed();
        $staff_ids = array_map( function( $staff ) {
            return (int) $staff->getId();
        }, $staff_members );
        // A night shift of the day before may reach into the shown range.
        $from = clone $start_date;
        $from->sub( new \DateInterval( 'P1D' ) );

        $schedules = self::loadSchedules( $staff_ids, $from, $end_date, false );
        // Without per-location settings every schedule is the main one: the location filter does not change hours.
        $all = ! $per_location || ! $location_ids || in_array( 'all', $location_ids, false );
        $numeric = array_map( 'intval', array_filter( (array) $location_ids, 'is_numeric' ) );
        $main_ids = array();
        $keys = array();
        foreach ( $staff_ids as $staff_id ) {
            $locations = array_diff( $schedules[ $staff_id ]->getScheduleLocations(), array( 0 ) );
            $mine = $all ? $locations : array_intersect( $locations, $numeric );
            // The main schedule: without per-location settings, for a staff member without locations,
            // and for "No location" when none of the chosen locations is the staff member's.
            if ( ! $per_location || ( ! $mine && ( $all ? ! $locations : in_array( 'no', $location_ids, true ) ) ) ) {
                $main_ids[] = $staff_id;
            }
            $keys[ $staff_id ] = $mine;
        }
        // With per-location settings the main schedule and special days are not among the loaded ones.
        $main = $per_location && $main_ids ? self::loadSchedules( $main_ids, $from, $end_date, true ) : $schedules;

        $window_start = Slots\DatePoint::fromStrInTz( $start_date->format( 'Y-m-d H:i:s' ), $display_tz );
        $window_end = Slots\DatePoint::fromStrInTz( $end_date->format( 'Y-m-d H:i:s' ), $display_tz );
        $one_day = new \DateInterval( 'P1D' );

        foreach ( $staff_members as $staff ) {
            $staff_id = (int) $staff->getId();
            $used = array();
            foreach ( $keys[ $staff_id ] as $location_id ) {
                $used[] = $schedules[ $staff_id ]->getSchedule( $location_id );
            }
            if ( in_array( $staff_id, $main_ids, true ) && in_array( 0, $main[ $staff_id ]->getScheduleLocations(), true ) ) {
                $used[] = $main[ $staff_id ]->getSchedule( 0 );
            }

            // None of the chosen locations is the staff member's: off the whole range.
            if ( ! $used ) {
                $used[] = null;
            }
            $staff_tz = $staff->getTimeZone();
            // One layer per schedule: shades stack, so the darkest is where the staff member works in none of them.
            // Locations with the same hours give one layer, so that alike schedules do not darken the hours twice.
            $layers = array();
            foreach ( $used as $schedule ) {
                $layer = array();
                $work = array();
                if ( $schedule ) {
                    $day = clone $from;
                    while ( $day < $end_date ) {
                        $dp = Slots\DatePoint::fromStr( $day->format( 'Y-m-d' ) );
                        if ( ! $schedule->isDayOff( $dp ) ) {
                            foreach ( $schedule->getRanges( $dp, null, $staff_id, null, $staff_tz ) as $range ) {
                                $work[] = $range;
                            }
                        }
                        $day->add( $one_day );
                    }
                    usort( $work, function( $a, $b ) {
                        return $a->start()->value()->getTimestamp() - $b->start()->value()->getTimestamp();
                    } );
                }

                // Gaps between working ranges within the shown range.
                $cursor = $window_start;
                foreach ( $work as $range ) {
                    if ( $range->start()->gt( $cursor ) ) {
                        $layer[] = self::offEvent( $cursor, $range->start()->lt( $window_end ) ? $range->start() : $window_end, $display_tz, $staff_id );
                    }
                    if ( $range->end()->gt( $cursor ) ) {
                        $cursor = $range->end();
                    }
                    if ( $cursor->gte( $window_end ) ) {
                        break;
                    }
                }
                if ( $cursor->lt( $window_end ) ) {
                    $layer[] = self::offEvent( $cursor, $window_end, $display_tz, $staff_id );
                }
                $layers[ md5( json_encode( $layer ) ) ] = $layer;
            }
            foreach ( $layers as $layer ) {
                foreach ( $layer as $event ) {
                    $result[] = $event;
                }
            }
        }

        return $result;
    }

    /**
     * @param Slots\DatePoint $start
     * @param Slots\DatePoint $end
     * @param string $display_tz
     * @param int $staff_id
     * @return array
     */
    private static function offEvent( Slots\DatePoint $start, Slots\DatePoint $end, $display_tz, $staff_id )
    {
        return array(
            'start' => $start->toTz( $display_tz )->format( 'Y-m-d H:i:s' ),
            'end' => $end->toTz( $display_tz )->format( 'Y-m-d H:i:s' ),
            'display' => 'background',
            'resourceId' => $staff_id,
        );
    }

    /**
     * Weekly schedules, days off and special days of staff members, loaded the way Slots\Finder loads them:
     * one schedule per location (Locations add-on with custom settings for location), 0 for the main one.
     *
     * @param int[] $staff_ids
     * @param \DateTime $from
     * @param \DateTime $to
     * @param bool $main_only Only the main schedule and special days without location, under 0
     * @return Slots\Staff[] indexed by staff id
     */
    private static function loadSchedules( array $staff_ids, \DateTime $from, \DateTime $to, $main_only )
    {
        $staff = array();
        foreach ( $staff_ids as $staff_id ) {
            $staff[ $staff_id ] = new Slots\Staff();
        }

        // Working schedule.
        $working_schedule = Lib\Entities\StaffScheduleItem::query( 'ssi' )
            ->select( 'ssi.*, break.start_time AS break_start, break.end_time AS break_end' )
            ->leftJoin( 'ScheduleItemBreak', 'break', 'break.staff_schedule_item_id = ssi.id' )
            ->whereIn( 'ssi.staff_id', $staff_ids )
            ->where( 'ssi.location_id', null )
            ->whereNot( 'ssi.start_time', null );
        if ( ! $main_only ) {
            $working_schedule = Lib\Proxy\Locations::prepareWorkingSchedule( $working_schedule, $staff_ids );
        }
        foreach ( $working_schedule->fetchArray() as $item ) {
            $location_id = $main_only ? 0 : (int) $item['location_id'];
            $member = $staff[ $item['staff_id'] ];
            if ( ! in_array( $location_id, $member->getScheduleLocations(), true ) ) {
                $member->setSchedule( new Slots\Schedule(), $location_id );
            }
            $weekday = $item['day_index'] - 1;
            $schedule = $member->getSchedule( $location_id );
            if ( ! $schedule->hasDay( $weekday ) ) {
                $schedule->addDay( $weekday, $item['start_time'], $item['end_time'] );
            }
            if ( $item['break_start'] ) {
                $schedule->addBreak( $weekday, $item['break_start'], $item['break_end'] );
            }
        }

        // Days off.
        $holidays = Lib\Entities\Holiday::query( 'h' )
            ->select( 'IF(h.repeat_event = ' . Lib\Entities\Holiday::TYPE_YEARLY . ', DATE_FORMAT(h.date, \'%%m-%%d\'), h.date) as date, h.repeat_event, h.staff_id' )
            ->whereIn( 'h.staff_id', $staff_ids )
            ->whereRaw( 'h.repeat_event = %d OR h.date BETWEEN %s AND %s', array( Lib\Entities\Holiday::TYPE_YEARLY, $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) ) )
            ->fetchArray();
        foreach ( $holidays as $holiday ) {
            if ( $holiday['repeat_event'] == Lib\Entities\Holiday::TYPE_EXCEPTION ) {
                $staff[ $holiday['staff_id'] ]->addHolidayException( $holiday['date'] );
            } else {
                $staff[ $holiday['staff_id'] ]->addHoliday( $holiday['date'] );
            }
        }

        // Special days; with per-location settings the search reads only the locations' ones,
        // so the main schedule asks for the days without location.
        foreach ( Lib\Proxy\SpecialDays::getSchedule( $staff_ids, $from, $to, $main_only ) ?: array() as $day ) {
            $staff[ $day['staff_id'] ]->addSpecialDay( $day );
        }

        return $staff;
    }
}
