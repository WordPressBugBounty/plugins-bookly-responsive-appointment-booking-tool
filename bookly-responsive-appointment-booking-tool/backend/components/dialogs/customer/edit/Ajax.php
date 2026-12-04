<?php
namespace Bookly\Backend\Components\Dialogs\Customer\Edit;

use Bookly\Lib;

class Ajax extends Lib\Base\Ajax
{
    /**
     * @inheritDoc
     */
    protected static function permissions()
    {
        return array( '_default' => array( 'staff', 'supervisor' ) );
    }

    /**
     * Customer model and reference data for the customer dialog.
     */
    public static function getCustomerModel()
    {
        $customer = Lib\Entities\Customer::find( self::parameter( 'id' ) );
        if ( ! $customer ) {
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'customer' => Model::load( $customer ),
            'meta' => Model::meta( $customer, (bool) self::parameter( 'wp_users', 1 ) ),
        ) );
    }

    /**
     * Model of a new customer with default values.
     */
    public static function getCustomerDraft()
    {
        wp_send_json_success( array(
            'customer' => Model::draft(),
            'meta' => Model::meta( new Lib\Entities\Customer(), (bool) self::parameter( 'wp_users', 1 ) ),
        ) );
    }

    /**
     * Glance at a customer for the preview card.
     */
    public static function getCustomerSummary()
    {
        $customer = Lib\Entities\Customer::find( self::parameter( 'id' ) );
        if ( ! $customer ) {
            wp_send_json_error();
        }

        wp_send_json_success( Summary::get( $customer ) );
    }

    /**
     * Create or update customer from model.
     */
    public static function saveCustomerModel()
    {
        $model = self::parameter( 'customer' );
        if ( ! is_array( $model ) ) {
            wp_send_json_error();
        }
        $errors = Model::validate( $model );
        if ( $errors ) {
            wp_send_json_error( compact( 'errors' ) );
        }

        try {
            $customer = Model::save( $model );
        } catch ( \Exception $e ) {
            Lib\Utils\Log::error( $e->getMessage(), $e->getFile(), $e->getLine() );
            wp_send_json_error();
        }

        wp_send_json_success( array(
            'customer' => Model::load( $customer ),
            'meta' => Model::meta( $customer, (bool) self::parameter( 'wp_users', 1 ) ),
        ) );
    }

    /**
     * Get list of WP users for select2
     */
    public static function getWPUsersList()
    {
        global $wpdb;

        $max_results = (int) self::parameter( 'max_results', 20 );
        $filter = self::parameter( 'filter' );
        $page = (int) self::parameter( 'page' );
        $query = Dialog::getWPUsersQuery();

        if ( $filter != '' ) {
            $search_value = Lib\Query::escape( $filter );
            $query .= is_multisite() ? ' AND' : ' WHERE';
            $query .= ' u.display_name like "%' . $search_value . '%"';
        }
        $query .= ' ORDER BY u.display_name LIMIT ' . $max_results . ' OFFSET ' . ( $page - 1 ) * $max_results;
        $wp_users = $wpdb->get_results( $query, ARRAY_A );

        $more = ( int ) $wpdb->get_var( 'SELECT FOUND_ROWS()' ) > $max_results * $page;

        wp_send_json( array(
            'results' => $wp_users,
            'pagination' => compact( 'more' ),
            'page' => $page,
        ) );
    }

    public static function checkWpUserIsAssigned()
    {
        $query = Lib\Entities\Customer::query()
            ->limit( 1 )
            ->where( 'wp_user_id', self::parameter( 'wp_user_id' ) );
        if ( self::hasParameter( 'customer_id' ) ) {
            $query->whereNot( 'id', self::parameter( 'customer_id' ) );
        }

        $full_name = $query->fetchVar( 'full_name' );
        $notices = array();
        if ( $full_name ) {
            $notices['wp_user_in_use'] = sprintf( __( 'This WP user is already connected to another customer: %s', 'bookly-responsive-appointment-booking-tool' ), $full_name );
        }

        wp_send_json_success( compact( 'notices' ) );
    }
}