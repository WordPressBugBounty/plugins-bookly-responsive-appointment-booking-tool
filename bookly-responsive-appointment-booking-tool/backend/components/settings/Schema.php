<?php
namespace Bookly\Backend\Components\Settings;

use Bookly\Lib;

/**
 * Declarative description of a settings tab.
 *
 * A tab is a list of items. A field item holds the value of one option: it has a 'key' (the option name,
 * also the id of its control and the anchor of the global search) and a 'type':
 *   select   - one value from 'options'; 'control' => 'combobox' adds search, 'price_format' shows sample prices;
 *              an option may name its 'group' (an optgroup of the classic select);
 *   toggle   - select of two values where '0' means off;
 *   text, secret, number, textarea ('rows');
 *   image    - id of a media library attachment, 'thumb' is the URL of its thumbnail;
 *   list     - rows of named columns (an option holding an array of rows);
 *   multiselect - any number of values from 'options' (an option holding an array of values);
 *   checklist - ordered checkboxes (an option holding array( value => array( 'show' => '0'|'1' ) )); values in
 *              'hidden_values' keep their place and state but are not shown;
 *   template - text with codes, edited in the code editor ('codes', 'groups' as CodesCatalog::forEditor gives);
 *   country  - 'options' or a country of the phone input (two-letter code);
 *   colors   - colors of a set of items ('value' holds them: they are not one option);
 *   week_hours - start and end of every day of the week, two options per day named by 'prefix';
 *   days_off - days off of the company, rows of the holidays table;
 *   gateways - ordered list of payment gateway cards, the value is the comma separated order.
 * Other items: group (titled list of items), pair (two fields in one row under one label and help),
 * note (text block), copy (read-only text with a copy button), gateway (a card in a gateways list),
 * action (a button running a tool of the form on the current values), sheet (a page of a document drawn
 * as it prints: rows of cells, a cell is a template or image field shown with sample values, or a note in
 * place of a part the page fills itself; a click on a cell edits it).
 *
 * Any item may have 'visible_if' => array( key => condition ): the item is shown only while every listed
 * field matches. A condition is a value, a list of values, or array( 'not' => value ). A hidden field
 * keeps its value and is saved, as in the classic form. 'hidden' => true never shows the item: a value
 * the form keeps and saves unchanged, as a hidden input of the classic form did. A field may have 'default':
 * its value while the option does not exist, the same default the code reading the option uses.
 * A text field with 'optional' => array( 'label', 'help' ) is shown under a switch of that label: the switch
 * is on while the text is not empty, turning it off empties the text.
 * A field with 'required' => array( 'message', 'if', 'empty' ) is not saved while its value is one of 'empty'
 * (default array( '' )) and the values match 'if' (conditions as in 'visible_if', none means always).
 *
 * The Svelte settings form renders the description. On save the same description validates the values
 * and turns them into the request parameters of the classic form, so Page::saveTab() and add-ons'
 * Proxy\Shared::saveSettings() save them unchanged.
 */
class Schema
{
    /**
     * Select from a list.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $options array( array( value, label ), ... ) as Selects::renderSingle() takes; empty means Disabled/Enabled
     * @param array $extra
     * @return array
     */
    public static function select( $key, $label = null, $help = null, array $options = array(), array $extra = array() )
    {
        if ( empty( $options ) ) {
            return self::toggle( $key, $label, $help, $extra );
        }

        return array_merge( array(
            'type' => 'select',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( $options ),
        ), $extra );
    }

    /**
     * Disabled/Enabled switch stored as '0' / '1', or '0' / another value when 'on' is given.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra on: array( value, label ) of the "on" state
     * @return array
     */
    public static function toggle( $key, $label = null, $help = null, array $extra = array() )
    {
        $on = isset( $extra['on'] ) ? $extra['on'] : array( '1', __( 'Enabled', 'bookly-responsive-appointment-booking-tool' ) );
        unset( $extra['on'] );

        return array_merge( array(
            'type' => 'toggle',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( array( array( '0', __( 'Disabled', 'bookly-responsive-appointment-booking-tool' ) ), $on ) ),
        ), $extra );
    }

    /**
     * No/Yes switch stored as '0' / '1'.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra
     * @return array
     */
    public static function yesNo( $key, $label = null, $help = null, array $extra = array() )
    {
        $field = self::toggle( $key, $label, $help, $extra );
        $field['options'] = self::options( array( array( '0', __( 'No', 'bookly-responsive-appointment-booking-tool' ) ), array( '1', __( 'Yes', 'bookly-responsive-appointment-booking-tool' ) ) ) );

        return $field;
    }

    /**
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra
     * @return array
     */
    public static function text( $key, $label = null, $help = null, array $extra = array() )
    {
        return array_merge( array( 'type' => 'text', 'key' => $key, 'label' => $label, 'help' => $help ), $extra );
    }

    /**
     * Text hidden until the user asks to see it (API keys, passwords).
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra
     * @return array
     */
    public static function secret( $key, $label = null, $help = null, array $extra = array() )
    {
        return array_merge( array( 'type' => 'secret', 'key' => $key, 'label' => $label, 'help' => $help ), $extra );
    }

    /**
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra min, max, step, suffix ('%' or 'currency')
     * @return array
     */
    public static function number( $key, $label = null, $help = null, array $extra = array() )
    {
        return array_merge( array( 'type' => 'number', 'key' => $key, 'label' => $label, 'help' => $help ), $extra );
    }

    /**
     * Rows of named columns.
     *
     * @param string $key option holding array( array( column => value, ... ), ... )
     * @param array $columns array( column => label ) or array( column => array( label, options, default, hidden, required ) ):
     *                       options - a select of array( array( value, label ), ... ), the first is the default;
     *                       hidden - not shown, kept as it is (an id); required - message for an empty cell
     * @param array $post_as array( column => request parameter ): the classic form posts one array per column
     * @param array $extra label, help, add (button caption), codes (codes tree for the values),
     *                     map: array( key column, value column ) when the option holds array( key => value, ... ),
     *                     value: the rows when they are not an option, sortable: rows are ordered by dragging
     * @return array
     */
    public static function rows( $key, array $columns, array $post_as, array $extra = array() )
    {
        $cols = array();
        foreach ( $columns as $column => $label ) {
            if ( is_array( $label ) ) {
                $col = array_merge( array( 'key' => $column, 'label' => null ), $label );
                if ( isset( $col['options'] ) ) {
                    $col['options'] = self::options( $col['options'] );
                    if ( ! isset( $col['default'] ) ) {
                        $col['default'] = $col['options'][0]['value'];
                    }
                }
                $cols[] = $col;
            } else {
                $cols[] = array( 'key' => $column, 'label' => $label );
            }
        }

        return array_merge( array( 'type' => 'list', 'key' => $key, 'columns' => $cols, 'post_as' => $post_as ), $extra );
    }

    /**
     * A page of a document as it prints, its parts edited by a click.
     *
     * @param array $rows rows of Schema::sheetRow()
     * @param array $extra label, help, images: array( code => image URL ) for codes printed as an image
     * @return array
     */
    public static function sheet( array $rows, array $extra = array() )
    {
        return array_merge( array( 'type' => 'sheet', 'items' => $rows ), $extra );
    }

    /**
     * A row of a sheet: one cell over the whole width or two halves.
     * A field cell may have 'align' => 'left' | 'center' | 'right' and 'emphasis' => 'heading', as the page prints it.
     *
     * @param array $cells template or image fields, or a note
     * @return array
     */
    public static function sheetRow( array $cells )
    {
        return array( 'type' => 'row', 'items' => $cells );
    }

    /**
     * Any number of values from a list, stored as an array of values.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $options array( array( value, label ), ... )
     * @param array $extra placeholder,
     *                     display: 'checkboxes' to show a list of checkboxes instead of a dropdown,
     *                     value: the values to show instead of the option (the field is not an option),
     *                     locked: values shown as they are and not posted (the classic form disabled them),
     *                     post_as: request parameter to post the values as (the key by default)
     * @return array
     */
    public static function multiselect( $key, $label, $help, array $options, array $extra = array() )
    {
        return array_merge( array(
            'type' => 'multiselect',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( $options ),
        ), $extra );
    }

    /**
     * Ordered list of checkboxes, stored as array( value => array( 'show' => '0'|'1' ), ... ) in the order
     * of the list. Values missing in the option go last, unchecked.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $options array( array( value, label ), ... )
     * @param array $extra hidden_values: values not shown, saved as they are
     * @return array
     */
    public static function checklist( $key, $label, $help, array $options, array $extra = array() )
    {
        return array_merge( array(
            'type' => 'checklist',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( $options ),
        ), $extra );
    }

    /**
     * Template text with codes, edited in the code editor.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $codes codes in the format of Codes::getJson()
     * @param array $extra rows
     * @return array
     */
    public static function template( $key, $label, $help, array $codes, array $extra = array() )
    {
        $editor = Lib\Utils\CodesCatalog::forEditor( $codes );

        return array_merge( array(
            'type' => 'template',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'codes' => $editor['codes'],
            'groups' => $editor['groups'],
        ), $extra );
    }

    /**
     * Country of the phone field: the listed options or a country (ISO 3166-1 alpha-2 code).
     * The form lists the countries of the phone input with their dialing codes.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $options options before the countries, array( array( value, label ), ... )
     * @param array $extra dial_code: key of a text field that takes the dialing code of the chosen country
     * @return array
     */
    public static function country( $key, $label, $help, array $options, array $extra = array() )
    {
        return array_merge( array(
            'type' => 'country',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( $options ),
        ), $extra );
    }

    /**
     * Colors of a set of items, e.g. appointment statuses: array( item => color ). The values are not one
     * option, so they are given here; the request parameter is the key, as the classic form posted it.
     *
     * @param string $key request parameter
     * @param string|null $label
     * @param string|null $help
     * @param array $colors array( item => array( label, color ) )
     * @param array $extra
     * @return array
     */
    public static function colors( $key, $label, $help, array $colors, array $extra = array() )
    {
        $options = array();
        $value = array();
        foreach ( $colors as $item => $color ) {
            $options[] = array( $item, $color[0] );
            $value[ (string) $item ] = (string) $color[1];
        }

        return array_merge( array(
            'type' => 'colors',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'options' => self::options( $options ),
            'value' => $value,
        ), $extra );
    }

    /**
     * Hours of the week, one start and end per day: options {prefix}{day}_start and {prefix}{day}_end,
     * an empty start is a day off. The value is a list of days array( day_index, start, end ),
     * day_index 1 is Sunday, start null for a day off.
     *
     * @param string $key id of the field (not an option)
     * @param string $prefix prefix of the options, e.g. 'bookly_bh_'
     * @param string|null $label
     * @param string|null $help
     * @param array $extra
     * @return array
     */
    public static function weekHours( $key, $prefix, $label = null, $help = null, array $extra = array() )
    {
        /** @global \WP_Locale $wp_locale */
        global $wp_locale;

        $days = array();
        foreach ( self::weekDays() as $index => $day ) {
            $days[ $index ] = $wp_locale->get_weekday( $index - 1 );
        }
        $times = array();
        $step = Lib\Config::getTimeSlotLength();
        for ( $time = 0; $time <= 2 * DAY_IN_SECONDS; $time += $step ) {
            $text = Lib\Utils\DateTime::formatTime( $time );
            $times[] = array(
                'value' => Lib\Utils\DateTime::buildTimeString( $time ),
                'label' => $time >= DAY_IN_SECONDS ? $text . ' (' . __( 'next day', 'bookly-responsive-appointment-booking-tool' ) . ')' : $text,
            );
        }

        return array_merge( array(
            'type' => 'week_hours',
            'key' => $key,
            'prefix' => $prefix,
            'label' => $label,
            'help' => $help,
            'times' => $times,
            'days' => $days,
            'start_of_week' => (int) get_option( 'start_of_week' ),
            'l10n' => array(
                'time_format' => Lib\Utils\DateTime::convertFormat( 'time', Lib\Utils\DateTime::FORMAT_MOMENT_JS ),
                'schedule' => array(
                    'off' => __( 'OFF', 'bookly-responsive-appointment-booking-tool' ),
                    'next_day' => __( 'next day', 'bookly-responsive-appointment-booking-tool' ),
                    'to' => __( 'to', 'bookly-responsive-appointment-booking-tool' ),
                    'copy_to_all' => __( 'Copy to all days', 'bookly-responsive-appointment-booking-tool' ),
                ),
            ),
        ), $extra );
    }

    /**
     * Days off of the company (not an option: rows of the holidays table, see Lib\Utils\Holidays).
     * The value is a list of days array( date, repeat, except ), as Holidays::getList() gives it.
     *
     * @param string $key id of the field
     * @param array $texts texts of the list: days_off_help
     * @param array $extra
     * @return array
     */
    public static function daysOff( $key, array $texts, array $extra = array() )
    {
        return array_merge( array(
            'type' => 'days_off',
            'key' => $key,
            'date_picker' => Lib\Utils\DateTime::datePickerOptions(),
            'today' => Lib\Slots\DatePoint::now()->format( 'Y-m-d' ),
            'l10n' => array(
                'availability' => array_merge( array(
                    'calendar_help' => __( 'Click a day or drag across several days to make them days off or working days.', 'bookly-responsive-appointment-booking-tool' ),
                    'no_days_off' => __( 'No days off.', 'bookly-responsive-appointment-booking-tool' ),
                    'every_year' => __( 'Repeat every year', 'bookly-responsive-appointment-booking-tool' ),
                    'yearly' => __( 'Every year', 'bookly-responsive-appointment-booking-tool' ),
                    'n_days' => __( '%d days', 'bookly-responsive-appointment-booking-tool' ),
                    'except_years' => __( 'except %s', 'bookly-responsive-appointment-booking-tool' ),
                    // translators: %d - number of past days folded under this line
                    'past_days' => __( 'Past days (%d)', 'bookly-responsive-appointment-booking-tool' ),
                    'prev_year' => __( 'Previous year', 'bookly-responsive-appointment-booking-tool' ),
                    'next_year' => __( 'Next year', 'bookly-responsive-appointment-booking-tool' ),
                    'day_off' => __( 'Day off', 'bookly-responsive-appointment-booking-tool' ),
                ), $texts ),
                'apply' => __( 'Apply', 'bookly-responsive-appointment-booking-tool' ),
                'cancel' => __( 'Cancel', 'bookly-responsive-appointment-booking-tool' ),
            ),
        ), $extra );
    }

    /**
     * Text of several lines.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param int $rows
     * @param array $extra
     * @return array
     */
    public static function textarea( $key, $label = null, $help = null, $rows = 3, array $extra = array() )
    {
        return array_merge( array( 'type' => 'textarea', 'key' => $key, 'label' => $label, 'help' => $help, 'rows' => (int) $rows ), $extra );
    }

    /**
     * Image from the media library: the option holds the attachment id, empty for none.
     * Without the right to upload files the image is only shown.
     *
     * @param string $key
     * @param string|null $label
     * @param string|null $help
     * @param array $extra
     * @return array
     */
    public static function image( $key, $label = null, $help = null, array $extra = array() )
    {
        return array_merge( array(
            'type' => 'image',
            'key' => $key,
            'label' => $label,
            'help' => $help,
            'thumb' => Lib\Utils\Common::getAttachmentUrl( get_option( $key ), 'thumbnail' ) ?: null,
            'disabled' => ! current_user_can( 'upload_files' ),
        ), $extra );
    }

    /**
     * Read-only value with a copy button. Not saved.
     *
     * @param string $value
     * @param string $label
     * @param string|null $help
     * @return array
     */
    public static function copy( $value, $label, $help = null )
    {
        return array( 'type' => 'copy', 'value' => $value, 'label' => $label, 'help' => $help );
    }

    /**
     * Button that runs a tool of the settings form on the current (not yet saved) values,
     * e.g. 'smtp_test' sends a test email with the SMTP fields of the tab.
     *
     * @param string $action name of the tool in the settings form
     * @param string $label
     * @param array $extra
     * @return array
     */
    public static function action( $action, $label, array $extra = array() )
    {
        return array_merge( array( 'type' => 'action', 'action' => $action, 'label' => $label ), $extra );
    }

    /**
     * Text block: instructions, warnings.
     *
     * @param string $html
     * @param string $tone muted|info|warning
     * @param array $extra
     * @return array
     */
    public static function note( $html, $tone = 'muted', array $extra = array() )
    {
        return array_merge( array( 'type' => 'note', 'html' => $html, 'tone' => $tone ), $extra );
    }

    /**
     * @param string|null $title
     * @param array $items
     * @param array $extra description
     * @return array
     */
    public static function group( $title, array $items, array $extra = array() )
    {
        return array_merge( array( 'type' => 'group', 'title' => $title, 'items' => array_values( array_filter( $items ) ) ), $extra );
    }

    /**
     * Ordered list of payment gateway cards.
     *
     * @param string $key option holding the comma separated order of gateways
     * @param array $gateways gateway items, Schema::gateway()
     * @param array $extra title, description
     * @return array
     */
    public static function gateways( $key, array $gateways, array $extra = array() )
    {
        return array_merge( array( 'type' => 'gateways', 'key' => $key, 'items' => array_values( array_filter( $gateways ) ) ), $extra );
    }

    /**
     * Payment gateway card.
     *
     * @param string $slug gateway type (Payment::TYPE_*), bookly_pmt_order lists these
     * @param string $title
     * @param array $switch the field that turns the gateway on: a toggle, or a select whose '0' means off
     * @param array $items fields shown while the gateway is on
     * @param array $extra logo (URL), anchor (search anchor of the card, bookly_pmt_<slug> by default)
     * @return array
     */
    public static function gateway( $slug, $title, array $switch, array $items = array(), array $extra = array() )
    {
        $on = array( $switch['key'] => self::nonZero() );
        $shown = array();
        foreach ( array_filter( $items ) as $item ) {
            $item['visible_if'] = isset( $item['visible_if'] ) ? array_merge( $on, $item['visible_if'] ) : $on;
            $shown[] = $item;
        }

        return array_merge( array(
            'type' => 'gateway',
            'slug' => $slug,
            'title' => $title,
            'switch' => $switch,
            'items' => $shown,
            'anchor' => 'bookly_pmt_' . $slug,
        ), $extra );
    }

    /**
     * Fields every online gateway has: tax, price correction, payment timeout.
     *
     * @param string $gateway
     * @param array $args tax (bool, default true)
     * @return array
     */
    public static function gatewayCommon( $gateway, array $args = array() )
    {
        $args = array_merge( array( 'tax' => true ), $args );
        $items = array();
        if ( $args['tax'] && Lib\Config::taxesActive() ) {
            $items[] = self::yesNo( 'bookly_' . $gateway . '_send_tax', __( 'Send tax information', 'bookly-responsive-appointment-booking-tool' ) );
        }
        $items[] = self::priceCorrection( $gateway );
        $items[] = self::gatewayTimeout( $gateway );
        if ( ! Lib\Cloud\API::getInstance()->account->productActive( Lib\Cloud\Account::PRODUCT_CRON ) ) {
            $items[] = self::note(
                sprintf( __( 'To ensure stable operation of the "Time interval of payment gateway" feature, please activate %s or follow <a href="%s" target="_blank">the instructions</a> about cron setup.', 'bookly-responsive-appointment-booking-tool' ), '<a href="' . esc_url( admin_url( 'admin.php?page=bookly-cloud-products' ) ) . '">Bookly Cloud Cron</a>', 'https://support.booking-wp-plugin.com/hc/en-us/articles/360015017400-How-can-I-configure-CRON-to-send-the-Bookly-reminders' ),
                'info',
                array( 'visible_if' => array( 'bookly_' . $gateway . '_timeout' => self::nonZero() ) )
            );
        }

        return $items;
    }

    /**
     * Price correction of a gateway: percent and fixed amount.
     *
     * @param string $gateway
     * @return array
     */
    public static function priceCorrection( $gateway )
    {
        $help = __( 'This setting affects the cost of the booking according to the payment gateway used. Specify a percentage or fixed amount. Use minus ("-") sign for decrease/discount.', 'bookly-responsive-appointment-booking-tool' );
        if ( Lib\Config::taxesActive() && ! in_array( $gateway, array( Lib\Entities\Payment::TYPE_MOLLIE, Lib\Entities\Payment::TYPE_PAYSON, Lib\Entities\Payment::TYPE_STRIPE, Lib\Entities\Payment::TYPE_CLOUD_STRIPE, Lib\Entities\Payment::TYPE_PAYUBIZ ) ) ) {
            ob_start();
            Proxy\Taxes::renderHelpMessage();
            $taxes_help = trim( strip_tags( ob_get_clean() ) );
            if ( $taxes_help !== '' ) {
                $help = $taxes_help;
            }
        }

        return array(
            'type' => 'pair',
            'label' => __( 'Price correction', 'bookly-responsive-appointment-booking-tool' ),
            'help' => $help,
            'items' => array(
                self::number( 'bookly_' . $gateway . '_increase', __( 'Increase/Discount (%)', 'bookly-responsive-appointment-booking-tool' ), null, array( 'min' => -100, 'max' => 100, 'step' => 'any', 'suffix' => '%' ) ),
                self::number( 'bookly_' . $gateway . '_addition', __( 'Addition/Deduction', 'bookly-responsive-appointment-booking-tool' ), null, array( 'step' => 'any', 'suffix' => 'currency' ) ),
            ),
        );
    }

    /**
     * Time after which a gateway payment counts as incomplete.
     *
     * @param string $gateway
     * @return array
     */
    public static function gatewayTimeout( $gateway )
    {
        $values = array( array( '0', __( 'OFF', 'bookly-responsive-appointment-booking-tool' ) ) );
        foreach ( array_merge(
            range( 5 * MINUTE_IN_SECONDS, 55 * MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS ),
            range( HOUR_IN_SECONDS, 23 * HOUR_IN_SECONDS, HOUR_IN_SECONDS ),
            range( 24 * HOUR_IN_SECONDS, 168 * HOUR_IN_SECONDS, 24 * HOUR_IN_SECONDS ),
            array( 336 * HOUR_IN_SECONDS, 504 * HOUR_IN_SECONDS, 672 * HOUR_IN_SECONDS )
        ) as $seconds ) {
            $values[] = array( $seconds, Lib\Utils\DateTime::secondsToInterval( $seconds ) );
        }

        return self::select( 'bookly_' . $gateway . '_timeout', __( 'Time interval of payment gateway', 'bookly-responsive-appointment-booking-tool' ), __( 'This setting determines the time limit after which the payment made via the payment gateway is considered to be incomplete. This functionality requires a scheduled cron job.', 'bookly-responsive-appointment-booking-tool' ), $values );
    }

    /**
     * visible_if condition "anything but 0".
     *
     * @return array
     */
    public static function nonZero()
    {
        return array( 'not' => '0' );
    }

    /**
     * Fields that hold values.
     *
     * @param array $items
     * @return array key => field
     */
    public static function fields( array $items )
    {
        $fields = array();
        foreach ( $items as $item ) {
            if ( isset( $item['switch'] ) ) {
                $fields[ $item['switch']['key'] ] = $item['switch'];
            }
            if ( isset( $item['key'] ) ) {
                $fields[ $item['key'] ] = $item;
            }
            if ( isset( $item['items'] ) ) {
                $fields = array_merge( $fields, self::fields( $item['items'] ) );
            }
        }

        return $fields;
    }

    /**
     * Ids the global search may point to: field keys and item anchors.
     *
     * @param array $items
     * @return string[]
     */
    public static function anchors( array $items )
    {
        $anchors = array();
        foreach ( $items as $item ) {
            if ( isset( $item['anchor'] ) ) {
                $anchors[] = $item['anchor'];
            }
            if ( isset( $item['switch'] ) ) {
                $anchors[] = $item['switch']['key'];
            }
            if ( isset( $item['key'] ) ) {
                $anchors[] = $item['key'];
            }
            if ( isset( $item['items'] ) ) {
                $anchors = array_merge( $anchors, self::anchors( $item['items'] ) );
            }
        }

        return $anchors;
    }

    /**
     * Current values of the fields, as the classic form would post them unchanged:
     * a select whose stored value is not among its options takes the first option.
     *
     * @param array $items
     * @return array key => string, or array of rows for a list
     */
    public static function values( array $items )
    {
        $values = array();
        foreach ( self::fields( $items ) as $key => $field ) {
            if ( $field['type'] === 'colors' ) {
                $values[ $key ] = $field['value'];
                continue;
            }
            if ( $field['type'] === 'week_hours' ) {
                // The end of a day off is kept as stored, an empty end is 18:00, as the classic form posted them.
                $values[ $key ] = array();
                foreach ( self::weekDays() as $index => $day ) {
                    $start = (string) get_option( $field['prefix'] . $day . '_start' );
                    $end = (string) get_option( $field['prefix'] . $day . '_end' );
                    $values[ $key ][] = array(
                        'day_index' => $index,
                        'start' => $start === '' ? null : $start,
                        'end' => $end === '' ? '18:00:00' : $end,
                    );
                }
                continue;
            }
            if ( $field['type'] === 'days_off' ) {
                $values[ $key ] = array();
                foreach ( Lib\Utils\Holidays::getList( null ) as $day ) {
                    unset( $day['company'] );
                    $values[ $key ][] = $day;
                }
                continue;
            }
            if ( ( $field['type'] === 'multiselect' || $field['type'] === 'list' ) && array_key_exists( 'value', $field ) ) {
                $value = $field['value'];
            } else {
                $value = array_key_exists( 'default', $field ) ? get_option( $key, $field['default'] ) : get_option( $key );
            }
            if ( $field['type'] === 'list' ) {
                if ( isset( $field['map'] ) && is_array( $value ) ) {
                    $pairs = array();
                    foreach ( $value as $name => $cell ) {
                        $pairs[] = array( $field['map'][0] => $name, $field['map'][1] => is_scalar( $cell ) ? $cell : '' );
                    }
                    $value = $pairs;
                }
                $rows = array();
                foreach ( is_array( $value ) ? $value : array() as $row ) {
                    $cells = array();
                    foreach ( $field['columns'] as $column ) {
                        $cells[ $column['key'] ] = isset( $row[ $column['key'] ] ) ? (string) $row[ $column['key'] ] : '';
                    }
                    $rows[] = $cells;
                }
                $values[ $key ] = $rows;
            } elseif ( $field['type'] === 'multiselect' ) {
                // The classic form posts the checked options only, in the order of the list.
                $stored = array_map( 'strval', is_array( $value ) ? $value : array() );
                $values[ $key ] = array_values( array_intersect( self::optionValues( $field ), $stored ) );
            } elseif ( $field['type'] === 'checklist' ) {
                $stored = is_array( $value ) ? $value : array();
                $known = self::optionValues( $field );
                $list = array();
                foreach ( $stored as $name => $attributes ) {
                    if ( in_array( (string) $name, $known, true ) ) {
                        $list[] = array( 'value' => (string) $name, 'on' => is_array( $attributes ) && ! empty( $attributes['show'] ) );
                    }
                }
                foreach ( $known as $name ) {
                    if ( ! array_key_exists( $name, $stored ) ) {
                        $list[] = array( 'value' => $name, 'on' => false );
                    }
                }
                $values[ $key ] = $list;
            } elseif ( $field['type'] === 'country' ) {
                $value = is_scalar( $value ) ? (string) $value : '';
                // The classic form selects nothing for an unknown value and posts it empty: no default country.
                if ( ! in_array( $value, self::optionValues( $field ), true ) && ! preg_match( '/^[a-z]{2}$/', $value ) ) {
                    $value = '';
                }
                $values[ $key ] = $value;
            } else {
                $value = is_scalar( $value ) ? (string) $value : '';
                if ( isset( $field['options'] ) && ! in_array( $value, self::optionValues( $field ), true ) ) {
                    $value = $field['options'][0]['value'];
                }
                $values[ $key ] = $value;
            }
        }

        return $values;
    }

    /**
     * Check values against the description.
     *
     * @param array $items
     * @param array $values
     * @return array key => error message
     */
    public static function validate( array $items, array $values )
    {
        $errors = array();
        foreach ( self::fields( $items ) as $key => $field ) {
            if ( ! array_key_exists( $key, $values ) ) {
                $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                continue;
            }
            $value = $values[ $key ];
            if ( $field['type'] === 'list' ) {
                $valid = is_array( $value );
                if ( $valid ) {
                    foreach ( $value as $row ) {
                        if ( ! is_array( $row ) ) {
                            $valid = false;
                            break;
                        }
                        foreach ( $row as $cell ) {
                            if ( ! is_scalar( $cell ) ) {
                                $valid = false;
                                break 2;
                            }
                        }
                    }
                }
                if ( ! $valid ) {
                    $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                    continue;
                }
                foreach ( $field['columns'] as $column ) {
                    foreach ( $value as $row ) {
                        $cell = isset( $row[ $column['key'] ] ) ? trim( (string) $row[ $column['key'] ] ) : '';
                        if ( isset( $column['required'] ) && $cell === '' ) {
                            $errors[ $key ] = $column['required'];
                            break 2;
                        }
                        if ( isset( $column['options'] ) && ! in_array( $cell, self::optionValues( $column ), true ) ) {
                            $errors[ $key ] = __( 'Select a value from the list.', 'bookly-responsive-appointment-booking-tool' );
                            break 2;
                        }
                    }
                }
                continue;
            }
            if ( $field['type'] === 'multiselect' ) {
                $known = self::optionValues( $field );
                $valid = is_array( $value );
                foreach ( $valid ? $value : array() as $v ) {
                    if ( ! is_scalar( $v ) || ! in_array( (string) $v, $known, true ) ) {
                        $valid = false;
                        break;
                    }
                }
                if ( ! $valid ) {
                    $errors[ $key ] = __( 'Select a value from the list.', 'bookly-responsive-appointment-booking-tool' );
                }
                continue;
            }
            if ( $field['type'] === 'colors' ) {
                $valid = is_array( $value );
                foreach ( self::optionValues( $field ) as $item ) {
                    if ( ! $valid || ! isset( $value[ $item ] ) || ! is_scalar( $value[ $item ] ) || ! preg_match( '/^[#a-z0-9(),.%\s]{0,40}$/i', (string) $value[ $item ] ) ) {
                        $valid = false;
                        break;
                    }
                }
                if ( ! $valid ) {
                    $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                }
                continue;
            }
            if ( $field['type'] === 'week_hours' ) {
                $error = self::weekHoursError( $value );
                if ( $error !== null ) {
                    $errors[ $key ] = $error;
                }
                continue;
            }
            if ( $field['type'] === 'days_off' ) {
                if ( ! self::daysOffValid( $value ) ) {
                    $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                }
                continue;
            }
            if ( $field['type'] === 'checklist' ) {
                $known = self::optionValues( $field );
                $valid = is_array( $value );
                $seen = array();
                foreach ( $valid ? $value : array() as $entry ) {
                    if ( ! is_array( $entry ) || ! isset( $entry['value'] ) || ! is_scalar( $entry['value'] )
                        || ! in_array( (string) $entry['value'], $known, true ) || in_array( (string) $entry['value'], $seen, true ) ) {
                        $valid = false;
                        break;
                    }
                    $seen[] = (string) $entry['value'];
                }
                if ( ! $valid ) {
                    $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                }
                continue;
            }
            if ( ! is_scalar( $value ) ) {
                $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                continue;
            }
            $value = (string) $value;
            switch ( $field['type'] ) {
                case 'select':
                case 'toggle':
                    if ( ! in_array( $value, self::optionValues( $field ), true ) ) {
                        $errors[ $key ] = __( 'Select a value from the list.', 'bookly-responsive-appointment-booking-tool' );
                    }
                    break;
                case 'number':
                    if ( $value !== '' && ! is_numeric( $value ) ) {
                        $errors[ $key ] = __( 'Enter a number.', 'bookly-responsive-appointment-booking-tool' );
                    } elseif ( $value !== '' && isset( $field['min'], $field['max'] ) && ( $value < $field['min'] || $value > $field['max'] ) ) {
                        $errors[ $key ] = sprintf( __( 'Enter a number from %s to %s.', 'bookly-responsive-appointment-booking-tool' ), $field['min'], $field['max'] );
                    }
                    break;
                case 'country':
                    if ( $value !== '' && ! in_array( $value, self::optionValues( $field ), true ) && ! preg_match( '/^[a-z]{2}$/', $value ) ) {
                        $errors[ $key ] = __( 'Select a value from the list.', 'bookly-responsive-appointment-booking-tool' );
                    }
                    break;
                case 'image':
                    if ( ! preg_match( '/^\d*$/', $value ) ) {
                        $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                    }
                    break;
                case 'gateways':
                    if ( ! preg_match( '/^[a-z0-9_,-]*$/i', $value ) ) {
                        $errors[ $key ] = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
                    }
                    break;
            }
        }
        // Values required by other values, checked once the values themselves are right.
        foreach ( $errors ? array() : self::fields( $items ) as $key => $field ) {
            if ( isset( $field['required'] ) ) {
                $required = $field['required'];
                $empty = isset( $required['empty'] ) ? $required['empty'] : array( '' );
                if ( ( ! isset( $required['if'] ) || self::matches( $required['if'], $values ) )
                    && in_array( (string) $values[ $key ], array_map( 'strval', $empty ), true ) ) {
                    $errors[ $key ] = $required['message'];
                }
            }
        }

        return $errors;
    }

    /**
     * Whether the values match the conditions, as 'visible_if' does.
     *
     * @param array $conditions key => condition
     * @param array $values
     * @return bool
     */
    protected static function matches( array $conditions, array $values )
    {
        foreach ( $conditions as $key => $condition ) {
            $value = isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ? (string) $values[ $key ] : null;
            if ( is_array( $condition ) && array_key_exists( 'not', $condition ) ) {
                if ( $value === (string) $condition['not'] ) {
                    return false;
                }
            } elseif ( ! in_array( $value, array_map( 'strval', (array) $condition ), true ) ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Turn values into the request parameters of the classic form.
     *
     * @param array $items
     * @param array $values validated values
     * @return array
     */
    public static function toParams( array $items, array $values )
    {
        $params = array();
        foreach ( self::fields( $items ) as $key => $field ) {
            $value = $values[ $key ];
            if ( $field['type'] === 'list' ) {
                foreach ( $field['post_as'] as $column => $param ) {
                    $params[ $param ] = array();
                    foreach ( $value as $row ) {
                        $params[ $param ][] = isset( $row[ $column ] ) ? (string) $row[ $column ] : '';
                    }
                }
            } elseif ( $field['type'] === 'multiselect' ) {
                $locked = isset( $field['locked'] ) ? array_map( 'strval', $field['locked'] ) : array();
                $params[ isset( $field['post_as'] ) ? $field['post_as'] : $key ] = array_values( array_diff( array_map( 'strval', array_values( $value ) ), $locked ) );
            } elseif ( $field['type'] === 'colors' ) {
                $params[ $key ] = array();
                foreach ( self::optionValues( $field ) as $item ) {
                    $params[ $key ][ $item ] = (string) $value[ $item ];
                }
            } elseif ( $field['type'] === 'week_hours' ) {
                $days = self::weekDays();
                foreach ( $value as $day ) {
                    $name = $field['prefix'] . $days[ (int) $day['day_index'] ];
                    $params[ $name . '_start' ] = $day['start'] === null ? '' : (string) $day['start'];
                    $params[ $name . '_end' ] = $day['end'] === null ? '' : (string) $day['end'];
                }
            } elseif ( $field['type'] === 'days_off' ) {
                $params[ $key ] = array();
                foreach ( $value as $day ) {
                    $item = array( 'date' => (string) $day['date'], 'repeat' => ! empty( $day['repeat'] ) );
                    if ( $item['repeat'] ) {
                        $item['except'] = isset( $day['except'] ) ? array_map( 'strval', array_values( $day['except'] ) ) : array();
                    }
                    $params[ $key ][] = $item;
                }
            } elseif ( $field['type'] === 'checklist' ) {
                // As the classic form posts it: a hidden '0' and the checkbox '1' for every row.
                $params[ $key ] = array();
                foreach ( $value as $entry ) {
                    $params[ $key ][ (string) $entry['value'] ] = array( 'show' => empty( $entry['on'] ) ? '0' : '1' );
                }
            } else {
                $params[ $key ] = (string) $value;
            }
        }

        return $params;
    }

    /**
     * Days of the week as the options name them, by day index (1 is Sunday).
     *
     * @return string[]
     */
    protected static function weekDays()
    {
        return array( 1 => 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday' );
    }

    /**
     * Check the hours of a week: every day once, a time or null for the start, the end after the start
     * and within 24 hours of it.
     *
     * @param mixed $week
     * @return string|null error message
     */
    protected static function weekHoursError( $week )
    {
        $missing = __( 'Missing value.', 'bookly-responsive-appointment-booking-tool' );
        if ( ! is_array( $week ) || count( $week ) !== 7 ) {
            return $missing;
        }
        $seen = array();
        foreach ( $week as $day ) {
            if ( ! is_array( $day ) || ! isset( $day['day_index'] ) || ! array_key_exists( (int) $day['day_index'], self::weekDays() )
                || in_array( (int) $day['day_index'], $seen, true ) || ! array_key_exists( 'start', $day ) || ! array_key_exists( 'end', $day ) ) {
                return $missing;
            }
            $seen[] = (int) $day['day_index'];
            if ( $day['start'] === null ) {
                // The end of a day off is not used; it is saved as it comes, like the classic form did.
                if ( $day['end'] !== null && ! is_scalar( $day['end'] ) ) {
                    return $missing;
                }
                continue;
            }
            $start = self::timeSeconds( $day['start'] );
            $end = self::timeSeconds( $day['end'] );
            if ( $start === null || $end === null || $start >= DAY_IN_SECONDS ) {
                return $missing;
            }
            if ( $end <= $start || $end > $start + DAY_IN_SECONDS ) {
                return __( 'The end of the working day must be after its start and within 24 hours of it.', 'bookly-responsive-appointment-booking-tool' );
            }
        }

        return null;
    }

    /**
     * Check a list of days off: real dates, the exceptions of a yearly day fall on its month and day.
     *
     * @param mixed $days
     * @return bool
     */
    protected static function daysOffValid( $days )
    {
        if ( ! is_array( $days ) ) {
            return false;
        }
        foreach ( $days as $day ) {
            if ( ! is_array( $day ) || ! isset( $day['date'] ) || ! self::isDate( $day['date'] ) ) {
                return false;
            }
            if ( ! empty( $day['repeat'] ) && isset( $day['except'] ) ) {
                if ( ! is_array( $day['except'] ) ) {
                    return false;
                }
                foreach ( $day['except'] as $date ) {
                    if ( ! self::isDate( $date ) || substr( $date, 5 ) !== substr( $day['date'], 5 ) ) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * @param mixed $date Y-m-d
     * @return bool
     */
    protected static function isDate( $date )
    {
        return is_string( $date ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $match ) && checkdate( $match[2], $match[3], $match[1] );
    }

    /**
     * @param mixed $time H:i[:s], hours may exceed 24
     * @return int|null
     */
    protected static function timeSeconds( $time )
    {
        if ( ! is_string( $time ) || ! preg_match( '/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $time, $match ) ) {
            return null;
        }

        return $match[1] * HOUR_IN_SECONDS + $match[2] * MINUTE_IN_SECONDS + ( isset( $match[3] ) ? (int) $match[3] : 0 );
    }

    /**
     * @param array $options array( array( value, label[, group] ), ... )
     * @return array array( array( 'value' => string, 'label' => string[, 'group' => string] ), ... )
     */
    protected static function options( array $options )
    {
        $result = array();
        foreach ( $options as $option ) {
            $item = array( 'value' => (string) $option[0], 'label' => (string) $option[1] );
            if ( isset( $option[2] ) ) {
                $item['group'] = (string) $option[2];
            }
            $result[] = $item;
        }

        return $result;
    }

    /**
     * @param array $field
     * @return string[]
     */
    protected static function optionValues( array $field )
    {
        $values = array();
        foreach ( $field['options'] as $option ) {
            $values[] = (string) $option['value'];
        }

        return $values;
    }
}
