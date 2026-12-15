<?php
namespace Bookly\Backend\Components\Dialogs\Staff\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Staff;

/**
 * Glance at a staff member for the preview card: who it is, what and when it works,
 * how it is booked. Cheap on purpose, it does not build the edit model.
 */
class Summary
{
    /**
     * @param Staff $staff
     * @return array
     */
    public static function get( Staff $staff )
    {
        $summary = array(
            'id' => (int) $staff->getId(),
            'name' => $staff->getFullName(),
            'color' => $staff->getColor(),
            'image' => Lib\Utils\Common::getAttachmentUrl( $staff->getAttachmentId(), 'thumbnail' ) ?: null,
            'visibility' => $staff->getVisibility(),
            'email' => (string) $staff->getEmail(),
            'phone' => (string) $staff->getPhone(),
            'info' => (string) $staff->getInfo(),
            // Words next to the name: category from Pro
            'subtitle' => array(),
            'services' => self::services( $staff ),
            'week' => self::week( $staff ),
            // Names of locations, connected calendars: from add-ons
            'locations' => array(),
            'integrations' => array(),
            'stats' => self::stats( $staff ),
        );
        if ( Lib\Utils\Common::isCurrentUserAdmin() && $staff->getWpUserId() ) {
            $user = get_userdata( $staff->getWpUserId() );
            $summary['wp_user'] = $user ? $user->display_name : null;
        }

        return Proxy\Shared::prepareStaffSummary( $summary, $staff );
    }

    /**
     * Services the staff member provides, at no location.
     *
     * @param Staff $staff
     * @return array [ { title, color } ]
     */
    protected static function services( Staff $staff )
    {
        $rows = Lib\Entities\StaffService::query( 'ss' )
            ->select( 'ss.service_id, s.title, s.color' )
            ->innerJoin( 'Service', 's', 's.id = ss.service_id' )
            ->leftJoin( 'Category', 'c', 'c.id = s.category_id' )
            ->where( 'ss.staff_id', $staff->getId() )
            ->where( 'ss.location_id', null )
            ->sortBy( 'c.position, s.position' )
            ->fetchArray();

        // The unique key does not cover rows without a location, so a service may be stored twice.
        $services = array();
        foreach ( $rows as $row ) {
            $services[ $row['service_id'] ] = array( 'title' => $row['title'], 'color' => $row['color'] );
        }

        return array_values( $services );
    }

    /**
     * Working week at no location from the site's first day of the week: days with the
     * same hours in a row are one line, days off are left out.
     *
     * @param Staff $staff
     * @return array [ { days, hours } ]
     */
    protected static function week( Staff $staff )
    {
        /** @var \WP_Locale $wp_locale */
        global $wp_locale;

        $hours = array();
        foreach ( Model::loadSchedule( $staff, null ) as $day ) {
            $hours[ $day['day_index'] ] = $day['start']
                ? Lib\Utils\DateTime::formatInterval( $day['start'], $day['end'] )
                : null;
        }
        $first = (int) get_option( 'start_of_week' );
        $runs = array();
        for ( $i = 0; $i < 7; $i++ ) {
            $day_index = ( $first + $i ) % 7 + 1;
            $value = isset( $hours[ $day_index ] ) ? $hours[ $day_index ] : null;
            $last = count( $runs ) - 1;
            if ( $last >= 0 && $runs[ $last ]['hours'] === $value ) {
                $runs[ $last ]['days'][] = $day_index;
            } else {
                $runs[] = array( 'hours' => $value, 'days' => array( $day_index ) );
            }
        }

        $week = array();
        foreach ( $runs as $run ) {
            if ( $run['hours'] === null ) {
                continue;
            }
            $names = array();
            foreach ( $run['days'] as $day_index ) {
                $names[] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $day_index - 1 ) );
            }
            $week[] = array(
                // Three days and more in a row are a range: Mon–Fri
                'days' => count( $names ) > 2 ? reset( $names ) . '–' . end( $names ) : implode( ', ', $names ),
                'hours' => $run['hours'],
            );
        }

        return $week;
    }

    /**
     * Bookings and new customers of the staff member, the last 30 days and the next 30 days.
     * Cancelled and rejected ones are not counted.
     *
     * @param Staff $staff
     * @return array [ { label, lines: [ { label, value } ] } ]
     */
    protected static function stats( Staff $staff )
    {
        $counts = array();
        $new = Lib\Utils\BookingStats::newCustomers( self::bookings( $staff ) );
        foreach ( Lib\Utils\BookingStats::ranges() as $key => $range ) {
            $counts[ $key ] = array(
                'bookings' => self::bookings( $staff )
                    ->whereGte( 'a.start_date', $range[0] )
                    ->whereLt( 'a.start_date', $range[1] )
                    ->count(),
                'customers' => $new[ $key ],
            );
        }

        return Lib\Utils\BookingStats::tiles( $counts );
    }

    /**
     * Bookings of the staff member that count: not cancelled or rejected.
     *
     * @param Staff $staff
     * @return Lib\Query
     */
    protected static function bookings( Staff $staff )
    {
        return Lib\Entities\CustomerAppointment::query( 'ca' )
            ->innerJoin( 'Appointment', 'a', 'a.id = ca.appointment_id' )
            ->where( 'a.staff_id', $staff->getId() )
            ->whereNotIn( 'ca.status', array( Lib\Entities\CustomerAppointment::STATUS_CANCELLED, Lib\Entities\CustomerAppointment::STATUS_REJECTED ) );
    }
}
