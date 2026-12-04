<?php
namespace Bookly\Backend\Components\Dialogs\Customer\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Customer;
use Bookly\Lib\Entities\CustomerAppointment;

/**
 * Glance at a customer for the preview card: who it is, the bookings and the money.
 * Cheap: the dialog model is not built for it.
 */
class Summary
{
    /** Bookings shown in each list of the card */
    const UPCOMING = 3;
    const PAST = 5;

    /**
     * @param Customer $customer
     * @return array
     */
    public static function get( Customer $customer )
    {
        $upcoming = self::bookings( $customer, true, $upcoming_total );
        $past = self::bookings( $customer, false, $past_total );
        $summary = array(
            'id' => (int) $customer->getId(),
            'name' => $customer->getFullName(),
            'image' => Lib\Utils\Common::getAttachmentUrl( $customer->getAttachmentId(), 'thumbnail' ) ?: null,
            'email' => (string) $customer->getEmail(),
            'phone' => (string) $customer->getPhone(),
            'notes' => (string) $customer->getNotes(),
            'since' => $customer->getCreatedAt() ? Lib\Utils\DateTime::formatDate( $customer->getCreatedAt() ) : null,
            // Words next to the name: group from add-ons
            'subtitle' => array(),
            // { tag, color }: from Pro
            'tags' => array(),
            // { label, value } lines under the contacts: birthday, address, information fields
            'fields' => array(),
            'upcoming' => $upcoming,
            'past' => $past,
            // All bookings of each list, the shown ones included
            'totals' => array( 'upcoming' => $upcoming_total, 'past' => $past_total ),
            'stats' => self::stats( $customer ),
        );
        if ( Lib\Utils\Common::isCurrentUserAdmin() && $customer->getWpUserId() ) {
            $user = get_userdata( $customer->getWpUserId() );
            $summary['wp_user'] = $user ? $user->display_name : null;
        }

        return Proxy\Shared::prepareCustomerSummary( $summary, $customer );
    }

    /**
     * Nearest upcoming or latest past bookings of the customer, tasks (no time) left out.
     *
     * @param Customer $customer
     * @param bool $upcoming
     * @param int $total receives the number of all bookings of the list
     * @return array [ { id, appointment_id, date, service, staff, status, status_label } ]
     */
    protected static function bookings( Customer $customer, $upcoming, &$total = null )
    {
        $now = current_time( 'mysql' );
        $query = CustomerAppointment::query( 'ca' )
            ->select( 'ca.id, ca.appointment_id, ca.status, a.start_date, COALESCE(s.title, a.custom_service_name) AS service, st.full_name AS staff' )
            ->innerJoin( 'Appointment', 'a', 'a.id = ca.appointment_id' )
            ->leftJoin( 'Service', 's', 's.id = a.service_id' )
            ->leftJoin( 'Staff', 'st', 'st.id = a.staff_id' )
            ->where( 'ca.customer_id', $customer->getId() )
            ->whereNot( 'a.start_date', null );
        if ( $upcoming ) {
            $query->whereGte( 'a.start_date', $now );
        } else {
            $query->whereLt( 'a.start_date', $now );
        }
        $total = (int) $query->count();
        if ( $upcoming ) {
            $query->sortBy( 'a.start_date' )->order( Lib\Query::ORDER_ASCENDING )->limit( self::UPCOMING );
        } else {
            $query->sortBy( 'a.start_date' )->order( Lib\Query::ORDER_DESCENDING )->limit( self::PAST );
        }

        $bookings = array();
        foreach ( $query->fetchArray() as $row ) {
            $bookings[] = array(
                'id' => (int) $row['id'],
                'appointment_id' => (int) $row['appointment_id'],
                'date' => Lib\Utils\DateTime::formatDateTime( $row['start_date'] ),
                'service' => (string) $row['service'],
                'staff' => (string) $row['staff'],
                'status' => $row['status'],
                'status_label' => CustomerAppointment::statusToString( $row['status'] ),
            );
        }

        return $bookings;
    }

    /**
     * Visits and revenue, overall and the last 30 days.
     * A visit is a past booking not cancelled, rejected or waiting; revenue is what the
     * customer paid, as the Payments column of the customers list counts it.
     *
     * @param Customer $customer
     * @return array [ { label, lines: [ { label, value } ] } ]
     */
    protected static function stats( Customer $customer )
    {
        $now = current_time( 'mysql' );
        $from = date_create( $now )->modify( '-30 days' )->format( 'Y-m-d H:i:s' );

        $visits = CustomerAppointment::query( 'ca' )
            ->innerJoin( 'Appointment', 'a', 'a.id = ca.appointment_id' )
            ->where( 'ca.customer_id', $customer->getId() )
            ->whereNotIn( 'ca.status', array( CustomerAppointment::STATUS_CANCELLED, CustomerAppointment::STATUS_REJECTED, CustomerAppointment::STATUS_WAITLISTED ) )
            ->whereLt( 'a.start_date', $now );
        $visits_all = $visits->count();
        $visits_last = $visits->whereGte( 'a.start_date', $from )->count();

        $paid = Lib\Entities\Payment::query( 'p' )->where( 'p.customer_id', $customer->getId() );
        $paid_all = (float) $paid->fetchVar( 'SUM(p.paid)' );
        $paid_last = (float) $paid->whereGte( 'p.created_at', $from )->fetchVar( 'SUM(p.paid)' );

        $overall = __( 'Overall', 'bookly-responsive-appointment-booking-tool' );
        $last = __( 'Last 30 days', 'bookly-responsive-appointment-booking-tool' );

        return array(
            array(
                'label' => __( 'Visits', 'bookly-responsive-appointment-booking-tool' ),
                'lines' => array(
                    array( 'label' => $overall, 'value' => (int) $visits_all ),
                    array( 'label' => $last, 'value' => (int) $visits_last ),
                ),
            ),
            array(
                'label' => __( 'Revenue', 'bookly-responsive-appointment-booking-tool' ),
                'lines' => array(
                    array( 'label' => $overall, 'value' => Lib\Utils\Price::format( $paid_all ) ),
                    array( 'label' => $last, 'value' => Lib\Utils\Price::format( $paid_last ) ),
                ),
            ),
        );
    }
}
