<?php
namespace Bookly\Backend\Modules\Calendar;

use Bookly\Lib;
use Bookly\Lib\Config;
use Bookly\Lib\Entities\CustomerAppointment;
use Bookly\Lib\Entities\Staff;
use Bookly\Lib\Utils\Common;
use Bookly\Lib\Utils\DateTime;
use Bookly\Lib\Utils\Price;

class Page extends Lib\Base\Ajax
{
    /**
     * Render page.
     */
    public static function render()
    {
        // Opening the calendar marks its appointments as seen.
        $id = Lib\Entities\Appointment::query()->fetchVar( 'MAX(id)' );
        update_option( 'bookly_cal_last_seen_appointment', $id ?: 0 );

        // The page is built for current browsers; Legacy mode keeps the former page on EventCalendar 4.
        if ( get_option( 'bookly_legacy_calendar' ) ) {
            self::renderLegacy();

            return;
        }

        if ( Config::proActive() ) {
            $query = Staff::query()->whereNot( 'visibility', 'archive' )->sortBy( 'position' );
            if ( ! Common::isCurrentUserSupervisor() ) {
                $query->where( 'wp_user_id', get_current_user_id() );
            }
            $staff_members = $query->find();
        } else {
            $staff = Staff::query()->findOne();
            $staff_members = $staff ? array( $staff ) : array();
        }

        $staff = array();
        $members = array();
        foreach ( $staff_members as $member ) {
            $members[ $member->getId() ] = $member;
        }
        // Staff categories: the members follow the order of their categories, as in the filter
        $categories = count( $members ) > 1 ? Lib\Proxy\Pro::getStaffDataForDropDown() : null;
        if ( ! $categories ) {
            $categories = array( array( 'name' => null, 'items' => array_map( function( $member ) {
                return array( 'id' => $member->getId() );
            }, array_values( $members ) ) ) );
        }
        foreach ( $categories as $category ) {
            foreach ( $category['items'] as $item ) {
                if ( isset( $members[ $item['id'] ] ) ) {
                    $member = $members[ $item['id'] ];
                    $staff[] = array(
                        'id' => (int) $member->getId(),
                        'name' => $member->getFullName(),
                        'image' => $member->getImageUrl( 'thumbnail' ) ?: null,
                        'category' => $category['name'],
                    );
                }
            }
        }

        $services = array();
        foreach ( Common::getServiceDataForDropDown( 's.type = "simple"' ) as $category ) {
            foreach ( $category['items'] as $service ) {
                $services[] = array( 'id' => (int) $service['id'], 'title' => $service['title'], 'category' => $category['name'] );
            }
        }

        $locations = array();
        if ( Config::locationsActive() ) {
            foreach ( (array) Lib\Proxy\Locations::getAll() as $location ) {
                $locations[] = array( 'id' => (int) $location['id'], 'name' => $location['name'] );
            }
        }

        // 2-way sync with external calendars runs on demand.
        $sync = array();
        // Without the add-on the proxy returns its first argument, so check the add-on first.
        if ( Config::advancedGoogleCalendarActive() && Proxy\AdvancedGoogleCalendar::canSync( $staff_members ) ) {
            $sync[] = array( 'action' => 'bookly_advanced_google_calendar_sync', 'title' => __( 'Google Calendar', 'bookly-responsive-appointment-booking-tool' ) );
        }
        if ( Config::outlookCalendarActive() && Proxy\OutlookCalendar::canSync( $staff_members ) ) {
            $sync[] = array( 'action' => 'bookly_outlook_calendar_sync', 'title' => __( 'Outlook Calendar', 'bookly-responsive-appointment-booking-tool' ) );
        }
        if ( Config::appleCalendarActive() && Proxy\AppleCalendar::canSync( $staff_members ) ) {
            $sync[] = array( 'action' => 'bookly_apple_calendar_sync', 'title' => __( 'Apple Calendar', 'bookly-responsive-appointment-booking-tool' ) );
        }

        self::enqueueStyles( array( 'alias' => array( 'bookly-backend-globals' ) ) );

        if ( $staff ) {
            // EventCalendar is built into calendar-page.js; the event-calendar files of this module
            // (and the Legacy mode setting) serve the calendars outside wp-admin.
            self::enqueueScripts( array(
                'backend' => array( 'js/booking-wizard.js' => array( 'bookly-backend-globals' ) ),
                'module' => array(
                    'js/calendar-page.js' => array( 'bookly-backend-globals' ),
                    'js/calendar.js' => array( 'bookly-calendar-page.js' ),
                ),
            ) );
            wp_localize_script( 'bookly-booking-wizard.js', 'BooklyL10nBookingWizard', \Bookly\Backend\Components\Dialogs\BookingWizard\Ajax::getL10n() );
            wp_localize_script( 'bookly-calendar.js', 'BooklyL10nCalendar', array(
                'staff' => $staff,
                'services' => $services,
                'customService' => Config::proActive(),
                'locations' => $locations,
                'settings' => Common::getCalendarSettings(),
                'createWithWizard' => get_option( 'bookly_appointments_create_with_wizard', '1' ) === '1',
                'filterResourcesWithEvents' => Config::showOnlyStaffWithAppointmentsInCalendarDayView(),
                'columnMinWidth' => (int) get_option( 'bookly_bc_clmn_min_width', '120' ),
                'scrollable' => get_option( 'bookly_cal_scrollable_calendar', '1' ) !== '0',
                'refreshRate' => (int) get_user_meta( get_current_user_id(), 'bookly_calendar_refresh_rate', true ),
                'recurringActive' => Config::recurringAppointmentsActive(),
                'packagesActive' => Config::packagesActive(),
                'sync' => $sync,
                'l10n' => array(
                    'day' => __( 'Day', 'bookly-responsive-appointment-booking-tool' ),
                    'week' => __( 'Week', 'bookly-responsive-appointment-booking-tool' ),
                    'month' => __( 'Month', 'bookly-responsive-appointment-booking-tool' ),
                    'list' => __( 'List', 'bookly-responsive-appointment-booking-tool' ),
                    'previous' => __( 'Previous', 'bookly-responsive-appointment-booking-tool' ),
                    'next' => __( 'Next', 'bookly-responsive-appointment-booking-tool' ),
                    'grid' => __( 'Grid', 'bookly-responsive-appointment-booking-tool' ),
                    'timeline' => __( 'Timeline', 'bookly-responsive-appointment-booking-tool' ),
                    'allStaff' => __( 'All staff', 'bookly-responsive-appointment-booking-tool' ),
                    'noStaff' => __( 'No staff selected', 'bookly-responsive-appointment-booking-tool' ),
                    'staffSelected' => __( '%s staff members', 'bookly-responsive-appointment-booking-tool' ),
                    'searchStaff' => __( 'Search staff', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'noStaffFound' => __( 'No staff members found.', 'bookly-responsive-appointment-booking-tool' ),
                    'only' => __( 'Only', 'bookly-responsive-appointment-booking-tool' ),
                    'allServices' => __( 'All services', 'bookly-responsive-appointment-booking-tool' ),
                    'noServices' => __( 'No service selected', 'bookly-responsive-appointment-booking-tool' ),
                    'servicesSelected' => __( '%s services', 'bookly-responsive-appointment-booking-tool' ),
                    'customService' => __( 'Custom', 'bookly-responsive-appointment-booking-tool' ),
                    'allLocations' => __( 'All locations', 'bookly-responsive-appointment-booking-tool' ),
                    'noLocations' => __( 'No locations selected', 'bookly-responsive-appointment-booking-tool' ),
                    'locationsSelected' => __( '%s locations', 'bookly-responsive-appointment-booking-tool' ),
                    'noLocation' => __( 'W/o location', 'bookly-responsive-appointment-booking-tool' ),
                    'searchServices' => __( 'Search services', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'noServicesFound' => __( 'No services found.', 'bookly-responsive-appointment-booking-tool' ),
                    'searchLocations' => __( 'Search locations', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'noLocationsFound' => __( 'No locations found.', 'bookly-responsive-appointment-booking-tool' ),
                    'refresh' => __( 'Refresh', 'bookly-responsive-appointment-booking-tool' ),
                    'sync' => __( 'Sync', 'bookly-responsive-appointment-booking-tool' ),
                    /* translators: %s: name of an external calendar, e.g. Google Calendar */
                    'syncWith' => __( 'Synchronize with %s', 'bookly-responsive-appointment-booking-tool' ),
                    'autoRefresh' => __( 'Auto-refresh Calendar', 'bookly-responsive-appointment-booking-tool' ),
                    'every1' => __( 'Every 1 minute', 'bookly-responsive-appointment-booking-tool' ),
                    'every5' => __( 'Every 5 minutes', 'bookly-responsive-appointment-booking-tool' ),
                    'every15' => __( 'Every 15 minutes', 'bookly-responsive-appointment-booking-tool' ),
                    'disable' => __( 'Disable', 'bookly-responsive-appointment-booking-tool' ),
                    'newAppointment' => __( 'New appointment', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'edit' => __( 'Edit', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'reschedule' => __( 'Reschedule', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'series' => __( 'Recurring appointments', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'package' => __( 'Package', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'delete' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    'attendees' => __( 'Attendees', 'bookly-responsive-appointment-booking-tool' ) . '…',
                    /* translators: %d: number of appointments */
                    'appointmentsN' => __( '%d appointments', 'bookly-responsive-appointment-booking-tool' ),
                    /* translators: %d: number of persons booked */
                    'persons' => __( '%d persons', 'bookly-responsive-appointment-booking-tool' ),
                    /* translators: %d: number of participants */
                    'showAllPeople' => __( 'Show all %d…', 'bookly-responsive-appointment-booking-tool' ),
                ),
            ) );
        } else {
            self::enqueueScripts( array( 'alias' => array( 'bookly-backend-globals' ) ) );
        }

        self::renderTemplate( 'index', array( 'has_staff' => (bool) $staff ) );
    }

    /**
     * The former calendar page on EventCalendar 4, for Settings > Calendar > Legacy mode.
     */
    private static function renderLegacy()
    {
        self::enqueueStyles( array(
            'module' => array( 'css/event-calendar-4.min.css' => array( 'bookly-backend-globals' ) ),
        ) );

        if ( Config::proActive() ) {
            if ( Common::isCurrentUserSupervisor() ) {
                $staff_members = Staff::query()
                    ->whereNot( 'visibility', 'archive' )
                    ->sortBy( 'position' )
                    ->find();
                $staff_dropdown_data = Lib\Proxy\Pro::getStaffDataForDropDown();
            } else {
                $staff_members = Staff::query()
                    ->where( 'wp_user_id', get_current_user_id() )
                    ->whereNot( 'visibility', 'archive' )
                    ->find();
                $staff_dropdown_data = array(
                    0 => array(
                        'name' => '',
                        'items' => empty ( $staff_members ) ? array() : array( $staff_members[0]->getFields() ),
                    ),
                );
            }
        } else {
            $staff = Staff::query()->findOne();
            $staff_members = $staff ? array( $staff ) : array();
            $staff_dropdown_data = array(
                0 => array(
                    'name' => '',
                    'items' => empty ( $staff_members ) ? array() : array( $staff_members[0]->getFields() ),
                ),
            );
        }

        self::enqueueScripts(
            $staff_members ?
                array(
                    'module' => array(
                        'js/event-calendar-4.min.js' => array( 'bookly-backend-globals' ),
                        'js/calendar-common.js' => array( 'bookly-event-calendar-4.min.js' ),
                        'js/calendar-legacy.js' => array( 'bookly-calendar-common.js', 'bookly-dropdown.js' ),
                    ),
                    'backend' => array(
                        'js/nav-scrollable.js' => array( 'bookly-backend-globals' ),
                        'js/booking-wizard.js' => array( 'bookly-backend-globals' ),
                    ),
                ) :
                array(
                    'alias' => array( 'bookly-backend-globals', ),
                ) );

        self::enqueueStyles( array(
            'alias' => array( 'bookly-backend-globals', ),
        ) );

        wp_localize_script( 'bookly-calendar-legacy.js', 'BooklyL10n', array_merge(
            Lib\Utils\Common::getCalendarSettings(),
            array(
                'calendar_version' => 'legacy',
                'createWithWizard' => get_option( 'bookly_appointments_create_with_wizard', '1' ) === '1',
                'clmn_min_width' => get_option( 'bookly_bc_clmn_min_width', '120' ),
                'delete' => __( 'Delete', 'bookly-responsive-appointment-booking-tool' ) . '…',
                'reschedule' => __( 'Reschedule', 'bookly-responsive-appointment-booking-tool' ),
                'are_you_sure' => __( 'Are you sure?', 'bookly-responsive-appointment-booking-tool' ),
                'filterResourcesWithEvents' => Config::showOnlyStaffWithAppointmentsInCalendarDayView(),
                'scrollable_calendar' => (int) get_option( 'bookly_cal_scrollable_calendar', '1' ),
                'recurring_appointments' => array(
                    'active' => (int) Config::recurringAppointmentsActive(),
                    'title' => __( 'Recurring appointments', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'waiting_list' => array(
                    'active' => (int) Config::waitingListActive(),
                    'title' => __( 'On waiting list', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'packages' => array(
                    'active' => (int) Config::packagesActive(),
                    'title' => __( 'Package', 'bookly-responsive-appointment-booking-tool' ),
                ),
                'events' => array(
                    'attendees' => __( 'Attendees', 'bookly-responsive-appointment-booking-tool' ),
                )
            ) ) );
        if ( $staff_members ) {
            wp_localize_script( 'bookly-booking-wizard.js', 'BooklyL10nBookingWizard', \Bookly\Backend\Components\Dialogs\BookingWizard\Ajax::getL10n() );
        }

        $refresh_rate = get_user_meta( get_current_user_id(), 'bookly_calendar_refresh_rate', true );
        $services_dropdown_data = Common::getServiceDataForDropDown( 's.type = "simple"' );

        self::renderTemplate( 'legacy', compact( 'staff_members', 'staff_dropdown_data', 'services_dropdown_data', 'refresh_rate' ) );
    }

    /**
     * @param Lib\Query $query
     * @return array
     */
    public static function getAppointmentsForCalendar( Lib\Query $query )
    {
        $busy_statuses = Lib\Proxy\CustomStatuses::prepareBusyStatuses( array(
            Lib\Entities\CustomerAppointment::STATUS_PENDING,
            Lib\Entities\CustomerAppointment::STATUS_APPROVED,
        ) );
        $busy_statuses_list = "'" . implode( "', '", $busy_statuses ) . "'";

        global $wpdb;
        $wpdb->query( 'SET SQL_BIG_SELECTS=1' );

        $query
            ->addSelect(
                'a.id, ca.id as ca_id, ca.series_id, a.staff_any, a.location_id, a.internal_note, a.start_date, DATE_ADD(a.end_date, INTERVAL a.extras_duration SECOND) AS end_date,
                COALESCE(s.title,a.custom_service_name) AS service_name, COALESCE(s.color,"#C0C0C0") AS service_color, s.info AS service_info,
                COALESCE(ss.price,s.price,a.custom_service_price) AS service_price,
                st.id AS staff_id,
                st.full_name AS staff_name, st.email AS staff_email, st.info AS staff_info, st.phone AS staff_phone, st.color AS staff_color,
                (SELECT SUM(ca.number_of_persons) FROM ' . CustomerAppointment::getTableName() . ' ca WHERE ca.appointment_id = a.id) AS total_number_of_persons,
                (SELECT SUM(ca.number_of_persons) FROM ' . CustomerAppointment::getTableName() . ' ca WHERE ca.appointment_id = a.id AND ca.status IN (' . $busy_statuses_list . ')) AS signed_up,
                s.duration,
                s.start_time_info,
                s.end_time_info,
                ca.number_of_persons,
                ca.units,
                ca.custom_fields,
                ca.status AS status,
                ca.extras,
                ca.extras_multiply_nop,
                ca.package_id,
                ca.notes AS appointment_notes,
                ct.name AS category_name,
                c.full_name AS client_name, c.first_name AS client_first_name, c.last_name AS client_last_name, c.phone AS client_phone, c.email AS client_email, c.id AS customer_id, c.birthday AS client_birthday, c.notes AS client_note,
                p.total, p.type AS payment_gateway, p.status AS payment_status, p.paid + p.child_paid AS paid,
                (SELECT SUM(ca.number_of_persons) FROM ' . CustomerAppointment::getTableName() . ' ca WHERE ca.appointment_id = a.id AND ca.status = "waitlisted") AS on_waiting_list'
            )
            ->leftJoin( 'CustomerAppointment', 'ca', 'ca.appointment_id = a.id' )
            ->leftJoin( 'Customer', 'c', 'c.id = ca.customer_id' )
            ->leftJoin( 'Payment', 'p', 'p.id = ca.payment_id' )
            ->leftJoin( 'Service', 's', 's.id = a.service_id' )
            ->leftJoin( 'Category', 'ct', 'ct.id = s.category_id' )
            ->leftJoin( 'Staff', 'st', 'st.id = a.staff_id' )
            ->whereNot( 'a.start_date', null )
            // Custom service without customers have not ca.id
            ->groupBy( 'COALESCE(ca.id,CONCAT(\'appointment-\',a.id))' )
            ->sortBy( 'a.start_date' );

        $query = Proxy\Shared::prepareCalendarQuery( $query );

        if ( Lib\Proxy\Locations::servicesPerLocationAllowed() ) {
            $query = Proxy\Locations::prepareCalendarQuery( $query );
        } else {
            $query->leftJoin( 'StaffService', 'ss', 'ss.staff_id = a.staff_id AND ss.service_id = a.service_id AND ss.location_id IS NULL' );
        }

        if ( Config::groupBookingActive() ) {
            $query->addSelect( 'COALESCE(ss.capacity_max,s.capacity_max,9999) AS service_capacity' );
        } else {
            $query->addSelect( '1 AS service_capacity' );
        }

        if ( ! Config::couponsActive() ) {
            $query->addSelect( '\'\' AS coupon_code' );
        }

        $records = $query->fetchArray();
        // wpdb keeps its own copy of the fetched rows until the next query; on a busy calendar it is tens of megabytes.
        $wpdb->flush();

        return $records;
    }

    /**
     * Build appointments for Event Calendar.
     *
     * @param Lib\Query $query
     * @param string $display_tz
     * @param bool $structured  Instead of the ready popover HTML, give the staff name and the participants as data
     * @return array
     */
    public static function buildAppointmentsForCalendar( Lib\Query $query, $display_tz, $structured = false )
    {
        $one_participant = Lib\Utils\Codes::tokenize( '<div>' . str_replace( "\n", '</div><div>', get_option( 'bookly_cal_one_participant' ) ) . '</div>' );
        $many_participants = Lib\Utils\Codes::tokenize( '<div>' . str_replace( "\n", '</div><div>', get_option( 'bookly_cal_many_participants' ) ) . '</div>' );
        $tooltip = Lib\Utils\Codes::tokenize( '<div class="d-block text-muted mb-2">{description}</div>{#each participants as participant}<div class="d-flex"><div class="text-muted flex-fill" style="overflow-wrap: anywhere;">{participant.client_name}</div><div class="text-nowrap ml-1">{#if participant.nop > 1}<span class="badge badge-info mr-1"><i class="fas fa-fw fa-user"></i>×{participant.nop}</span>{/if}<span class="badge badge-{participant.status_color}">{participant.status}</span></div></div>{/each}' );
        $tooltip_all_day = Lib\Utils\Codes::tokenize( '<div class="d-block text-muted mb-2">{description}</div>{#each participants as participant}<div class="d-flex"><div class="text-muted flex-fill" style="overflow-wrap: anywhere;">{participant.client_name}</div><div class="text-nowrap">{#if participant.nop > 1}<span class="badge badge-info mr-1"><i class="fas fa-fw fa-user"></i>×{participant.nop}</span>{/if}<span class="badge badge-{participant.status_color}">{participant.status}</span></div></div>{/each}' );
        $postfix_any = sprintf( ' (%s)', __( 'Any', 'bookly-responsive-appointment-booking-tool' ) );
        $coloring_mode = get_option( 'bookly_cal_coloring_mode' );
        $default_codes = array(
            'amount_due' => '',
            'amount_paid' => '',
            'appointment_date' => '',
            'appointment_notes' => '',
            'appointment_time' => '',
            'booking_number' => '',
            'category_name' => '',
            'client_address' => '',
            'client_email' => '',
            'client_name' => '',
            'client_first_name' => '',
            'client_last_name' => '',
            'client_phone' => '',
            'client_birthday' => '',
            'client_full_birthday' => '',
            'client_note' => '',
            'company_address' => get_option( 'bookly_co_address' ),
            'company_name' => get_option( 'bookly_co_name' ),
            'company_phone' => get_option( 'bookly_co_phone' ),
            'company_website' => get_option( 'bookly_co_website' ),
            'custom_fields' => '',
            'info_fields' => '',
            'extras' => '',
            'extras_total_price' => 0,
            'internal_note' => '',
            'location_name' => '',
            'location_info' => '',
            'number_of_persons' => '',
            'on_waiting_list' => '',
            'payment_status' => '',
            'payment_type' => '',
            'service_capacity' => '',
            'service_duration' => '',
            'service_info' => '',
            'service_name' => '',
            'service_price' => '',
            'signed_up' => '',
            'staff_email' => '',
            'staff_info' => '',
            'staff_name' => '',
            'staff_phone' => '',
            'status' => '',
            'total_price' => '',
            'coupon' => '',
        );

        $records = self::getAppointmentsForCalendar( $query );
        $appointments = array();
        $wp_tz = Config::getWPTimeZone();
        $convert_tz = $display_tz !== $wp_tz;
        // Each record is released once copied, so the fetched rows and the grouped appointments
        // are not held in memory together.
        foreach ( array_keys( $records ) as $index ) {
            $appointment = $records[ $index ];
            unset( $records[ $index ] );
            if ( ! isset ( $appointments[ $appointment['id'] ] ) ) {
                if ( $convert_tz ) {
                    $appointment['start_date'] = DateTime::convertTimeZone( $appointment['start_date'], $wp_tz, $display_tz );
                    $appointment['end_date'] = DateTime::convertTimeZone( $appointment['end_date'], $wp_tz, $display_tz );
                }
                $appointments[ $appointment['id'] ] = $appointment;
            }
            $appointments[ $appointment['id'] ]['customers'][] = array(
                'appointment_id' => $appointment['id'],
                'appointment_notes' => $appointment['appointment_notes'],
                'booking_number' => Config::groupBookingActive() ? $appointment['id'] . '-' . $appointment['ca_id'] : $appointment['ca_id'],
                'client_birthday' => Common::stripWpKses( $appointment['client_birthday'] ),
                'client_email' => Common::stripWpKses( $appointment['client_email'] ),
                'client_first_name' => Common::stripWpKses( $appointment['client_first_name'] ),
                'client_last_name' => Common::stripWpKses( $appointment['client_last_name'] ),
                'client_name' => Common::stripWpKses( $appointment['client_name'] ),
                'client_note' => $appointment['client_note'],
                'client_phone' =>  Common::stripWpKses( $appointment['client_phone'] ),
                'number_of_persons' => Common::stripWpKses( $appointment['number_of_persons'] ),
                'payment_status' => Lib\Entities\Payment::statusToString( $appointment['payment_status'] ),
                'payment_type' => Lib\Entities\Payment::typeToString( $appointment['payment_gateway'] ),
                'status' => $appointment['status'],
                'coupon' => $appointment['coupon_code'],
                '_info_fields' => isset( $appointment['info_fields'] ) ? json_decode( $appointment['info_fields'], true ) : array(),
                '_custom_fields' => isset( $appointment['custom_fields'] ) ? json_decode( $appointment['custom_fields'], true ) : array(),
            );
        }

        $status_codes = array(
            CustomerAppointment::STATUS_APPROVED => 'success',
            CustomerAppointment::STATUS_CANCELLED => 'danger',
            CustomerAppointment::STATUS_REJECTED => 'danger',
        );
        $cancelled_statuses = array(
            CustomerAppointment::STATUS_CANCELLED,
            CustomerAppointment::STATUS_REJECTED,
        );
        $pending_statuses = array(
            CustomerAppointment::STATUS_CANCELLED,
            CustomerAppointment::STATUS_REJECTED,
            CustomerAppointment::STATUS_PENDING,
        );
        $colors = array();
        if ( $coloring_mode === 'status' ) {
            $colors = Lib\Proxy\Shared::prepareColorsStatuses( array(
                CustomerAppointment::STATUS_PENDING => get_option( 'bookly_appointment_status_pending_color' ),
                CustomerAppointment::STATUS_APPROVED => get_option( 'bookly_appointment_status_approved_color' ),
                CustomerAppointment::STATUS_CANCELLED => get_option( 'bookly_appointment_status_cancelled_color' ),
                CustomerAppointment::STATUS_REJECTED => get_option( 'bookly_appointment_status_rejected_color' ),
            ) );
            $colors['mixed'] = get_option( 'bookly_appointment_status_mixed_color' );
        }
        foreach ( $appointments as $key => $appointment ) {
            $codes = $default_codes;
            $codes['appointment_id'] = $appointment['id'];
            $codes['appointment_date'] = DateTime::formatDate( $appointment['start_date'] );
            $codes['appointment_time'] = $appointment['duration'] >= DAY_IN_SECONDS && $appointment['start_time_info'] ? $appointment['start_time_info'] : Lib\Utils\DateTime::formatTime( $appointment['start_date'] );
            $codes['booking_number'] = Config::groupBookingActive() ? $appointment['id'] . '-' . $appointment['ca_id'] : $appointment['ca_id'];
            $codes['internal_note'] = esc_html( $appointment['internal_note'] );
            $codes['on_waiting_list'] = $appointment['on_waiting_list'];
            $codes['service_name'] = $appointment['service_name'] ? esc_html( $appointment['service_name'] ) : __( 'Untitled', 'bookly-responsive-appointment-booking-tool' );
            $codes['service_price'] = Price::format( $appointment['service_price'] * $appointment['units'] );
            $codes['service_duration'] = DateTime::secondsToInterval( $appointment['duration'] * $appointment['units'] );
            $codes['signed_up'] = (int) $appointment['signed_up'];
            foreach ( array( 'staff_name', 'staff_phone', 'staff_info', 'staff_email', 'service_info', 'service_capacity', 'category_name', 'client_note' ) as $field ) {
                $codes[ $field ] = esc_html( $appointment[ $field ] );
            }
            if ( $appointment['staff_any'] ) {
                $codes['staff_name'] .= $postfix_any;
            }

            // Customers for popover.
            $overall_status = isset( $appointment['customers'][0] ) ? $appointment['customers'][0]['status'] : '';

            $codes['participants'] = array();
            $people = array();
            $event_status = null;
            foreach ( $appointment['customers'] as $customer ) {
                $status_color = 'secondary';
                if ( isset( $status_codes[ $customer['status'] ] ) ) {
                    $status_color = $status_codes[ $customer['status'] ];
                }
                if ( $coloring_mode === 'status' ) {
                    if ( $event_status === null ) {
                        $event_status = $customer['status'];
                    } elseif ( $event_status !== $customer['status'] ) {
                        $event_status = 'mixed';
                    }
                }
                if ( $customer['status'] !== $overall_status && ( ! in_array( $customer['status'], $cancelled_statuses, true ) || ! in_array( $overall_status, $cancelled_statuses, true ) ) ) {
                    if ( in_array( $customer['status'], $pending_statuses, true ) && in_array( $overall_status, $pending_statuses, true ) ) {
                        $overall_status = CustomerAppointment::STATUS_PENDING;
                    } else {
                        $overall_status = '';
                    }
                }
                // An appointment without customers (e.g. one from Google Calendar) still comes
                // with one empty row from the join: it is nobody to list.
                if ( $structured && $customer['status'] !== null ) {
                    $people[] = array(
                        'name' => $customer['client_name'],
                        'status' => $customer['status'],
                        'status_label' => CustomerAppointment::statusToString( $customer['status'] ),
                        'nop' => (int) $customer['number_of_persons'],
                    );
                }
                $customer['status_color'] = $status_color;
                $customer['nop'] = $customer['number_of_persons'] > 1 ? $customer['number_of_persons'] : '';
                $customer['status'] = CustomerAppointment::statusToString( $customer['status'] );
                $codes['participants'][] = $customer;
            }

            // Display customer information only if there is 1 customer. Don't confuse with number_of_persons.
            if ( $appointment['number_of_persons'] === $appointment['total_number_of_persons'] ) {
                $participants = 'one';
                $template = $one_participant;
                foreach ( array( 'client_name', 'client_first_name', 'client_last_name', 'client_phone', 'client_email', 'client_birthday' ) as $data_entry ) {
                    $codes[ $data_entry ] = esc_html( $appointment['customers'][0][ $data_entry ] );
                }
                $codes['number_of_persons'] = $appointment['number_of_persons'];
                $codes['appointment_notes'] = $appointment['appointment_notes'];
                // Payment.
                if ( $appointment['total'] ) {
                    $codes['total_price'] = Price::format( $appointment['total'] );
                    $codes['amount_paid'] = Price::format( $appointment['paid'] );
                    $codes['amount_due'] = Price::format( $appointment['total'] - $appointment['paid'] );
                    $codes['payment_type'] = Lib\Entities\Payment::typeToString( $appointment['payment_gateway'] );
                    $codes['payment_status'] = Lib\Entities\Payment::statusToString( $appointment['payment_status'] );
                }
                // Status.
                $codes['status'] = CustomerAppointment::statusToString( $appointment['status'] );
            } else {
                $participants = 'many';
                $template = $many_participants;
            }
            $codes['appointment_color'] = esc_attr( $appointment['service_color'] );
            $codes['appointment_end_time'] = ( $appointment['duration'] * $appointment['units'] >= DAY_IN_SECONDS && $appointment['start_time_info'] ? $appointment['end_time_info'] : DateTime::formatTime( $appointment['end_date'] ) );

            $codes = Proxy\Shared::prepareAppointmentCodesData( $codes, $appointment, $participants );

            switch ( $coloring_mode ) {
                case 'status':
                    $color = isset( $colors[ $event_status ] ) ? $colors[ $event_status ] : $colors['mixed'];
                    break;
                case 'staff':
                    $color = $appointment['staff_color'];
                    break;
                case 'service':
                default:
                    $color = $appointment['service_color'];
            }
            $codes['description'] = Lib\Utils\Codes::stringify( $template, $codes, false );
            $appointments[ $key ] = array(
                'id' => $appointment['id'],
                'start' => $appointment['start_date'],
                'end' => $appointment['end_date'],
                'title' => ' ',
                'color' => esc_attr( $color ),
                'resourceId' => $appointment['staff_id'],
                'allDay' => $appointment['duration'] >= DAY_IN_SECONDS,
                'extendedProps' => array(
                    'desc' => $codes['description'],
                    'staffId' => $appointment['staff_id'],
                    'series_id' => $participants === 'one' ? (int) $appointment['series_id'] : null,
                    'package_id' => $participants === 'one' ? (int) $appointment['package_id'] : null,
                    'waitlisted' => $participants === 'one' ? (int) $appointment['on_waiting_list'] : null,
                    'staff_any' => (int) $appointment['staff_any'],
                    'overall_status' => $overall_status,
                    'participants' => $participants
                ),
            );
            if ( $structured ) {
                $appointments[ $key ]['extendedProps']['staff_name'] = $codes['staff_name'];
                $appointments[ $key ]['extendedProps']['people'] = $people;
            } else {
                $appointments[ $key ]['extendedProps']['tooltip'] = Lib\Utils\Codes::stringify( $appointment['duration'] >= DAY_IN_SECONDS ? $tooltip_all_day : $tooltip, $codes, false, array(), true );
            }
            if ( $appointment['duration'] * max( 1, $appointment['units'] ) >= DAY_IN_SECONDS && $appointment['start_time_info'] ) {
                $appointments[ $key ]['extendedProps']['header_text'] = sprintf( '%s - %s', $appointment['start_time_info'], $appointment['end_time_info'] );
            }
        }

        return array_values( $appointments );
    }

    /**
     * @return int
     */
    public static function getAppointmentsCount()
    {
        if ( isset ( $_REQUEST['page'] ) && $_REQUEST['page'] === self::pageSlug() ) {
            return 0;
        }

        return Lib\Entities\Appointment::query()
            ->whereGt( 'id', get_option( 'bookly_cal_last_seen_appointment', 0 ) )
            ->count();
    }

    /**
     * Show 'News' submenu with counter inside Bookly main menu
     */
    public static function addBooklyMenuItem( $calendar_badge )
    {
        $calendar = __( 'Calendar', 'bookly-responsive-appointment-booking-tool' );
        if ( $calendar_badge ) {
            add_submenu_page( 'bookly-menu', $calendar, sprintf( '%s <span class="update-plugins count-%d"><span class="update-count">%d</span></span>', $calendar, $calendar_badge, $calendar_badge ), 'read',
                self::pageSlug(), function() { Page::render(); } );
        } else {
            add_submenu_page( 'bookly-menu', $calendar, $calendar, 'read',
                self::pageSlug(), function() { Page::render(); } );
        }
    }
}
