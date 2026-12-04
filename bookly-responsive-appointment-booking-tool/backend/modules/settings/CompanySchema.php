<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Backend\Components\Settings\Schema;
use Bookly\Lib\Utils\Common;

/**
 * Description of the Company tab (see Components\Settings\Schema).
 */
class CompanySchema
{
    /**
     * @return array
     */
    public static function items()
    {
        // Not chosen yet: the first option asks to choose, as in the classic form (its value is '0').
        $industries = get_option( 'bookly_co_industry' ) ? array() : array( array( '0', __( 'Select industry', 'bookly-responsive-appointment-booking-tool' ) ) );
        foreach ( Common::getIndustries() as $group => $list ) {
            foreach ( $list as $value => $label ) {
                $industries[] = array( $value, $label, $group );
            }
        }
        $sizes = array(
            array( '1', __( '1 - 9 employees', 'bookly-responsive-appointment-booking-tool' ) ),
            array( '10', __( '10 - 19 employees', 'bookly-responsive-appointment-booking-tool' ) ),
            array( '20', __( '20 - 49 employees', 'bookly-responsive-appointment-booking-tool' ) ),
            array( '50', __( '50 - 249 employees', 'bookly-responsive-appointment-booking-tool' ) ),
            array( '250', __( '250 or more employees', 'bookly-responsive-appointment-booking-tool' ) ),
        );
        if ( ! get_option( 'bookly_co_size' ) ) {
            array_unshift( $sizes, array( '', __( 'Select company size', 'bookly-responsive-appointment-booking-tool' ) ) );
        }

        return array(
            Schema::image( 'bookly_co_logo_attachment_id', __( 'Company logo', 'bookly-responsive-appointment-booking-tool' ) ),
            Schema::text( 'bookly_co_name', __( 'Company name', 'bookly-responsive-appointment-booking-tool' ) ),
            Schema::textarea( 'bookly_co_address', __( 'Address', 'bookly-responsive-appointment-booking-tool' ), null, 5 ),
            Schema::text( 'bookly_co_phone', __( 'Phone', 'bookly-responsive-appointment-booking-tool' ) ),
            Schema::text( 'bookly_co_website', __( 'Website', 'bookly-responsive-appointment-booking-tool' ) ),
            Schema::select( 'bookly_co_industry', __( 'Industry', 'bookly-responsive-appointment-booking-tool' ), null, $industries ),
            Schema::select( 'bookly_co_size', __( 'Company size', 'bookly-responsive-appointment-booking-tool' ), null, $sizes ),
            Schema::text( 'bookly_co_email', __( 'Email', 'bookly-responsive-appointment-booking-tool' ) ),
        );
    }
}
