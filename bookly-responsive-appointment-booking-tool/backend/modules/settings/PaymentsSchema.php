<?php
namespace Bookly\Backend\Modules\Settings;

use Bookly\Lib;
use Bookly\Lib\Entities\Payment;
use Bookly\Backend\Components\Settings\Schema;
use Bookly\Backend\Modules\Appearance\Codes;

/**
 * Description of the Payments tab (see Components\Settings\Schema).
 */
class PaymentsSchema
{
    /**
     * @return array
     */
    public static function items()
    {
        $currencies = array();
        $symbols = array();
        foreach ( Lib\Utils\Price::getCurrencies() as $code => $currency ) {
            $currencies[] = array( $code, $code . ' (' . $currency['symbol'] . ')' );
            $symbols[ $code ] = $currency['symbol'];
        }
        $formats = array();
        foreach ( Lib\Utils\Price::getFormats() as $format ) {
            $formats[] = array( $format, $format );
        }

        $general = array(
            Schema::select( 'bookly_pmt_currency', __( 'Currency', 'bookly-responsive-appointment-booking-tool' ), null, $currencies, array( 'control' => 'combobox' ) ),
            Schema::select( 'bookly_pmt_price_format', __( 'Price format', 'bookly-responsive-appointment-booking-tool' ), null, $formats, array(
                'control' => 'price_format',
                'currency' => 'bookly_pmt_currency',
                'symbols' => $symbols,
                'sample' => number_format_i18n( 10, 3 ),
            ) ),
        );
        $general = Proxy\DepositPayments::preparePaymentsFields( $general );
        $general = Proxy\Taxes::preparePaymentsFields( $general );

        return array(
            Schema::group( null, $general, array( 'columns' => 2 ) ),
            Schema::gateways( 'bookly_pmt_order', self::gateways(), array(
                'title' => __( 'Payment methods', 'bookly-responsive-appointment-booking-tool' ),
            ) ),
        );
    }

    /**
     * Gateway cards in the saved order, cards missing from the order at the end.
     *
     * @return array
     */
    protected static function gateways()
    {
        $local = Payment::TYPE_LOCAL;
        $gateways = array(
            $local => Schema::gateway(
                $local,
                __( 'Service paid locally', 'bookly-responsive-appointment-booking-tool' ),
                Schema::toggle( 'bookly_pmt_local' ),
                array(),
                array( 'anchor' => 'bookly_pmt_locally', 'icon' => 'local' )
            ),
        );
        if ( Lib\Cloud\API::getInstance()->account->productActive( Lib\Cloud\Account::PRODUCT_STRIPE ) ) {
            $gateways[ Payment::TYPE_CLOUD_STRIPE ] = self::cloudStripe();
        }

        $gateways = Proxy\Shared::preparePaymentGateways( $gateways );

        $result = array();
        foreach ( Lib\Config::getGatewaysPreference() as $slug ) {
            if ( isset( $gateways[ $slug ] ) ) {
                $result[] = $gateways[ $slug ];
                unset( $gateways[ $slug ] );
            }
        }

        return array_merge( $result, array_values( $gateways ) );
    }

    /**
     * @return array
     */
    protected static function cloudStripe()
    {
        $type = Payment::TYPE_CLOUD_STRIPE;
        $codes = array();
        foreach ( json_decode( Codes::getJson( '7', false ), true ) as $code => $data ) {
            if ( ! isset( $data['loop'] ) ) {
                $codes[] = array( 'code' => '{' . $code . '}', 'description' => is_array( $data['description'] ) ? $data['description'][0] : $data['description'] );
            }
        }

        return Schema::gateway(
            $type,
            'Stripe Cloud',
            Schema::toggle( 'bookly_cloud_stripe_enabled' ),
            array_merge(
                Schema::gatewayCommon( $type, array( 'tax' => false ) ),
                array(
                    Schema::toggle( 'bookly_cloud_stripe_custom_metadata', __( 'Add custom metadata to payment', 'bookly-responsive-appointment-booking-tool' ), __( 'You can specify up to 50 keys, with key names up to 40 characters long and values up to 500 characters long. Key names can contain only letters, digits and spaces.', 'bookly-responsive-appointment-booking-tool' ) ),
                    Schema::rows(
                        'bookly_cloud_stripe_metadata',
                        array( 'name' => __( 'Name', 'bookly-responsive-appointment-booking-tool' ), 'value' => __( 'Value', 'bookly-responsive-appointment-booking-tool' ) ),
                        array( 'name' => 'bookly_cloud_stripe_meta_name', 'value' => 'bookly_cloud_stripe_meta_value' ),
                        array(
                            'add' => __( 'Add metadata', 'bookly-responsive-appointment-booking-tool' ),
                            'codes' => $codes,
                            'max' => 50,
                            'visible_if' => array( 'bookly_cloud_stripe_custom_metadata' => '1' ),
                        )
                    ),
                )
            ),
            array( 'logo' => plugins_url( 'backend/modules/settings/resources/images/stripe.svg', Lib\Plugin::getMainFile() ) )
        );
    }
}
