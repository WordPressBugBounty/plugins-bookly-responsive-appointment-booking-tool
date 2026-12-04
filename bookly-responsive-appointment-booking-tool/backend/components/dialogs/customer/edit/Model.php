<?php
namespace Bookly\Backend\Components\Dialogs\Customer\Edit;

use Bookly\Lib;
use Bookly\Lib\Entities\Customer;

/**
 * Customer as one document for the customer dialog.
 *
 * Sections are owned by the core or by add-ons: "details" holds the fields of the customer
 * row (add-ons add their keys to it), add-ons add sections of their own. A section missing
 * from the model is left untouched on save, a present one replaces the stored data.
 */
class Model
{
    /**
     * Build model of existing or new (not saved) customer.
     *
     * @param Customer $customer
     * @return array
     */
    public static function load( Customer $customer )
    {
        $model = array(
            'id' => $customer->getId() ? (int) $customer->getId() : null,
            'details' => array(
                'full_name' => (string) $customer->getFullName(),
                'first_name' => (string) $customer->getFirstName(),
                'last_name' => (string) $customer->getLastName(),
                'phone' => (string) $customer->getPhone(),
                'email' => (string) $customer->getEmail(),
                'notes' => (string) $customer->getNotes(),
                'attachment' => self::attachment( $customer->getAttachmentId() ),
                'wp_user_id' => $customer->getWpUserId() ? (int) $customer->getWpUserId() : null,
            ),
        );

        return Proxy\Shared::prepareCustomerModel( $model, $customer );
    }

    /**
     * Build model of a new customer with default values.
     *
     * @return array
     */
    public static function draft()
    {
        return self::load( new Customer() );
    }

    /**
     * Reference data for the dialog.
     *
     * @param Customer $customer
     * @param bool $wp_users whether the dialog shows the WordPress user; without it the users are not listed
     * @return array
     */
    public static function meta( Customer $customer, $wp_users = true )
    {
        $meta = array(
            // One field "full_name" or two fields "first_name" and "last_name".
            'first_last_name' => Lib\Config::showFirstLastName(),
            'phone' => array(
                'enabled' => get_option( 'bookly_cst_phone_default_country' ) !== 'disabled',
                'country' => (string) get_option( 'bookly_cst_phone_default_country' ),
            ),
            'can_upload' => current_user_can( 'upload_files' ),
            'can_create_wp_user' => false,
        );
        if ( ! $wp_users ) {
            $meta['wp_users_remote'] = false;
            $meta['wp_users'] = array();
        } elseif ( self::countWpUsers() >= Customer::REMOTE_LIMIT ) {
            // Too many to list: the dialog searches them (Ajax::getWPUsersList()); the linked one is known.
            $meta['wp_users_remote'] = true;
            $meta['wp_users'] = $customer->getWpUserId() ? self::wpUsers( array( (int) $customer->getWpUserId() ) ) : array();
        } else {
            $meta['wp_users_remote'] = false;
            $meta['wp_users'] = self::wpUsers();
        }

        return Proxy\Shared::prepareCustomerMeta( $meta, $customer );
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
        $stored = null;
        if ( ! empty( $model['id'] ) ) {
            $stored = Customer::find( $model['id'], false );
            if ( ! $stored ) {
                return array( 'id' => __( 'Customer not found', 'bookly-responsive-appointment-booking-tool' ) );
            }
        }

        if ( isset( $model['details'] ) ) {
            $details = (array) $model['details'];
            if ( Lib\Config::showFirstLastName() ) {
                foreach ( array( 'first_name', 'last_name' ) as $field ) {
                    if ( ! isset( $details[ $field ] ) || trim( (string) $details[ $field ] ) === '' ) {
                        $errors[ 'details.' . $field ] = __( 'Required', 'bookly-responsive-appointment-booking-tool' );
                    }
                }
            } elseif ( ! isset( $details['full_name'] ) || trim( (string) $details['full_name'] ) === '' ) {
                $errors['details.full_name'] = __( 'Required', 'bookly-responsive-appointment-booking-tool' );
            }
            // Imported and booked customers may keep an address the dialog would not accept:
            // it is checked only when changed, so they can still be saved.
            if ( isset( $details['email'] ) && trim( $details['email'] ) !== ''
                && ( ! $stored || trim( $details['email'] ) !== $stored->getEmail() )
                && ! is_email( trim( $details['email'] ) )
            ) {
                $errors['details.email'] = __( 'Invalid email', 'bookly-responsive-appointment-booking-tool' );
            }
            if ( isset( $details['wp_user_id'] ) && $details['wp_user_id'] !== null && $details['wp_user_id'] !== 'create' ) {
                $wp_user_id = (int) $details['wp_user_id'];
                if ( ! get_userdata( $wp_user_id ) ) {
                    $errors['details.wp_user_id'] = __( 'User not found', 'bookly-responsive-appointment-booking-tool' );
                } elseif ( $wp_user_id != get_current_user_id()
                    && ! current_user_can( 'edit_users' )
                    // Kept link is not a new one.
                    && ! ( $stored && $wp_user_id == $stored->getWpUserId() )
                ) {
                    $errors['details.wp_user_id'] = __( 'You are not allowed to link this WordPress user', 'bookly-responsive-appointment-booking-tool' );
                }
            }
        }

        return Proxy\Shared::validateCustomerModel( $errors, $model );
    }

    /**
     * Save valid model: all of it or nothing.
     *
     * @param array $model
     * @return Customer
     * @throws \Exception when a query failed; nothing is saved then
     */
    public static function save( array $model )
    {
        $customer = new Customer();
        if ( ! empty( $model['id'] ) ) {
            $customer->load( $model['id'] );
        }

        self::apply( $customer, $model );
        $customer = Proxy\Shared::applyCustomerModel( $customer, $model );

        $transaction = Lib\Utils\Transaction::start();
        $customer->save();
        Proxy\Shared::saveCustomerModel( $customer, $model );
        $transaction->commit();
        Proxy\Shared::savedCustomerModel( $customer, $model );

        return $customer;
    }

    /**
     * WordPress user linked to another customer.
     *
     * @param int $wp_user_id
     * @param int|null $customer_id customer being edited
     * @return string|null name of that customer
     */
    public static function wpUserTakenBy( $wp_user_id, $customer_id = null )
    {
        $query = Customer::query()->where( 'wp_user_id', (int) $wp_user_id )->limit( 1 );
        if ( $customer_id ) {
            $query->whereNot( 'id', (int) $customer_id );
        }
        $name = $query->fetchVar( 'full_name' );

        return $name === null ? null : (string) $name;
    }

    /**
     * Set core fields of customer.
     *
     * @param Customer $customer
     * @param array $model
     */
    protected static function apply( Customer $customer, array $model )
    {
        if ( ! isset( $model['details'] ) ) {
            return;
        }
        $details = (array) $model['details'];
        // Customer::save() derives the other form of the name from the one the settings show.
        isset( $details['full_name'] ) && $customer->setFullName( trim( (string) $details['full_name'] ) );
        isset( $details['first_name'] ) && $customer->setFirstName( trim( (string) $details['first_name'] ) );
        isset( $details['last_name'] ) && $customer->setLastName( trim( (string) $details['last_name'] ) );
        isset( $details['phone'] ) && $customer->setPhone( (string) $details['phone'] );
        isset( $details['email'] ) && $customer->setEmail( trim( (string) $details['email'] ) );
        isset( $details['notes'] ) && $customer->setNotes( (string) $details['notes'] );
        if ( array_key_exists( 'attachment', $details ) ) {
            $customer->setAttachmentId( empty( $details['attachment']['id'] ) ? null : (int) $details['attachment']['id'] );
        }
        // "create" is resolved by Pro inside the save transaction.
        if ( array_key_exists( 'wp_user_id', $details ) && $details['wp_user_id'] !== 'create' ) {
            $customer->setWpUserId( empty( $details['wp_user_id'] ) ? null : (int) $details['wp_user_id'] );
        }
    }

    /**
     * @return int
     */
    protected static function countWpUsers()
    {
        $args = array( 'fields' => 'ID', 'number' => Customer::REMOTE_LIMIT, 'count_total' => false );
        if ( is_multisite() ) {
            $args['blog_id'] = get_current_blog_id();
        }

        return count( get_users( $args ) );
    }

    /**
     * WordPress users with what the dialog fills in on selecting one: name and email.
     *
     * @param int[]|null $ids all users when null
     * @return array [ { id, name, email } ]
     */
    protected static function wpUsers( $ids = null )
    {
        $args = array( 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name', 'user_email' ) );
        if ( $ids !== null ) {
            $args['include'] = $ids;
        }
        if ( is_multisite() ) {
            $args['blog_id'] = get_current_blog_id();
        }
        $users = array();
        foreach ( get_users( $args ) as $user ) {
            $users[] = array(
                'id' => (int) $user->ID,
                'name' => $user->display_name,
                'email' => $user->user_email,
            );
        }

        return $users;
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
