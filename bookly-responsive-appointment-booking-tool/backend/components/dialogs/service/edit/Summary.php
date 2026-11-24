<?php
namespace Bookly\Backend\Components\Dialogs\Service\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Service;

/**
 * Glance at a service for the preview card: what it is and how it is booked.
 * Cheap on purpose, it does not build the edit model.
 */
class Summary
{
    /**
     * @param Service $service
     * @return array
     */
    public static function get( Service $service )
    {
        $category = $service->getCategoryId() ? Lib\Entities\Category::find( $service->getCategoryId() ) : null;

        $summary = array(
            'id' => (int) $service->getId(),
            'type' => $service->getType(),
            'title' => $service->getTitle(),
            'color' => $service->getColor(),
            'category' => $category ? $category->getName() : null,
            // 'medium' keeps the proportions, a thumbnail is cropped to a square
            'image' => Lib\Utils\Common::getAttachmentUrl( $service->getAttachmentId(), 'medium' ) ?: null,
            'info' => (string) $service->getInfo(),
            'private' => $service->getVisibility() !== Service::VISIBILITY_PUBLIC,
            'price' => Lib\Utils\Price::format( $service->getPrice() ),
            'duration' => $service->getType() === Service::TYPE_PACKAGE ? null : Lib\Utils\DateTime::secondsToInterval( self::duration( $service ) ),
            // Short facts an add-on puts next to price and duration
            'facts' => array(),
            'staff' => self::staff( $service ),
            'parts' => self::parts( $service ),
            // A package is sold, not booked: its add-on gives the figures
            'stats' => $service->getType() === Service::TYPE_PACKAGE ? array() : self::stats( $service ),
        );

        return Proxy\Shared::prepareServiceSummary( $summary, $service );
    }

    /**
     * Staff members who provide the service. A compound or collaborative service has no staff
     * of its own: it is booked with the staff of its parts.
     *
     * @param Service $service
     * @return array [ { name, image } ]
     */
    protected static function staff( Service $service )
    {
        $service_ids = $service->withSubServices() ? self::partIds( $service ) : array( $service->getId() );
        if ( ! $service_ids ) {
            return array();
        }
        $rows = Lib\Entities\Staff::query( 'st' )
            ->select( 'st.full_name, st.attachment_id' )
            ->innerJoin( 'StaffService', 'ss', 'ss.staff_id = st.id' )
            ->whereIn( 'ss.service_id', $service_ids )
            // One row per staff member: a member is linked once per location and per part
            ->groupBy( 'st.id' )
            ->sortBy( 'st.position' )
            ->fetchArray();

        $staff = array();
        foreach ( $rows as $row ) {
            $staff[] = array(
                'name' => $row['full_name'],
                'image' => Lib\Utils\Common::getAttachmentUrl( $row['attachment_id'], 'thumbnail' ) ?: null,
            );
        }

        return $staff;
    }

    /**
     * Services a compound, collaborative or package service is made of, in order.
     *
     * A part of a compound or collaborative service without staff makes the whole service
     * impossible to book, so such a part is marked.
     *
     * @param Service $service
     * @return array [ { title, color, no_staff } ]
     */
    protected static function parts( Service $service )
    {
        if ( $service->getType() === Service::TYPE_SIMPLE ) {
            return array();
        }

        $rows = Lib\Entities\SubService::query( 'ss' )
            ->select( 's.id, s.title, s.color' )
            ->innerJoin( 'Service', 's', 's.id = ss.sub_service_id' )
            ->where( 'ss.service_id', $service->getId() )
            ->where( 'ss.type', Lib\Entities\SubService::TYPE_SERVICE )
            ->sortBy( 'ss.position' )
            ->fetchArray();

        $staffed = array();
        if ( $rows && $service->withSubServices() ) {
            $staffed = Lib\Entities\StaffService::query()
                ->select( 'service_id' )
                ->whereIn( 'service_id', array_map( function( $row ) { return $row['id']; }, $rows ) )
                ->groupBy( 'service_id' )
                ->fetchCol( 'service_id' );
        }

        $parts = array();
        foreach ( $rows as $row ) {
            $parts[] = array(
                'title' => $row['title'],
                'color' => $row['color'],
                'no_staff' => $service->withSubServices() && ! in_array( $row['id'], $staffed ),
            );
        }

        return $parts;
    }

    /**
     * How long a booking of the service lasts. The own duration of a compound or collaborative
     * service is not used for booking: a compound service lasts its stages one after another
     * with the spare time between them, a collaborative one lasts as long as its longest part.
     *
     * @param Service $service
     * @return int seconds
     */
    protected static function duration( Service $service )
    {
        $compound = $service->getType() === Service::TYPE_COMPOUND;
        if ( ! $compound && $service->getType() !== Service::TYPE_COLLABORATIVE ) {
            return (int) $service->getDuration();
        }

        $rows = Lib\Entities\SubService::query( 'ss' )
            ->select( 'ss.type, ss.duration AS spare_time, s.duration' )
            ->leftJoin( 'Service', 's', 's.id = ss.sub_service_id' )
            ->where( 'ss.service_id', $service->getId() )
            ->fetchArray();

        $durations = array();
        foreach ( $rows as $row ) {
            if ( $row['type'] === Lib\Entities\SubService::TYPE_SPARE_TIME ) {
                // Spare time stands between the stages of a compound service only
                if ( $compound ) {
                    $durations[] = (int) $row['spare_time'];
                }
            } elseif ( $row['duration'] !== null ) {
                $durations[] = (int) $row['duration'];
            }
        }
        if ( ! $durations ) {
            return 0;
        }

        return $compound ? array_sum( $durations ) : max( $durations );
    }

    /**
     * Ids of the services a compound or collaborative service is made of.
     *
     * @param Service $service
     * @return int[]
     */
    protected static function partIds( Service $service )
    {
        return Lib\Entities\SubService::query()
            ->select( 'sub_service_id' )
            ->where( 'service_id', $service->getId() )
            ->where( 'type', Lib\Entities\SubService::TYPE_SERVICE )
            ->fetchCol( 'sub_service_id' );
    }

    /**
     * Bookings and new customers of the service, the last 30 days and the next 30 days.
     * Cancelled and rejected bookings are not counted.
     * A simple service counts the bookings made of it alone, not as part of another service.
     *
     * @param Service $service
     * @return array [ { label, lines: [ { label, value } ] } ]
     */
    protected static function stats( Service $service )
    {

        switch ( $service->getType() ) {
            case Service::TYPE_COMPOUND:
                $booking = 'DISTINCT ca.compound_token';
                break;
            case Service::TYPE_COLLABORATIVE:
                $booking = 'DISTINCT ca.collaborative_token';
                break;
            default:
                $booking = 'ca.id';
        }

        $counts = array();
        $new = Lib\Utils\BookingStats::newCustomers( self::bookings( $service ) );
        foreach ( Lib\Utils\BookingStats::ranges() as $key => $range ) {
            $counts[ $key ] = array(
                'bookings' => self::bookings( $service )
                    ->whereGte( 'a.start_date', $range[0] )
                    ->whereLt( 'a.start_date', $range[1] )
                    ->fetchVar( 'COUNT(' . $booking . ')' ),
                'customers' => $new[ $key ],
            );
        }

        return Lib\Utils\BookingStats::tiles( $counts );
    }

    /**
     * @param Service $service
     * @return Lib\Query
     */
    protected static function bookings( Service $service )
    {
        $query = Lib\Entities\CustomerAppointment::query( 'ca' )
            ->innerJoin( 'Appointment', 'a', 'a.id = ca.appointment_id' )
            ->whereNotIn( 'ca.status', array( Lib\Entities\CustomerAppointment::STATUS_CANCELLED, Lib\Entities\CustomerAppointment::STATUS_REJECTED ) );

        switch ( $service->getType() ) {
            case Service::TYPE_COMPOUND:
                return $query->where( 'ca.compound_service_id', $service->getId() );
            case Service::TYPE_COLLABORATIVE:
                return $query->where( 'ca.collaborative_service_id', $service->getId() );
            default:
                return $query
                    ->where( 'a.service_id', $service->getId() )
                    ->where( 'ca.compound_service_id', null )
                    ->where( 'ca.collaborative_service_id', null );
        }
    }
}
