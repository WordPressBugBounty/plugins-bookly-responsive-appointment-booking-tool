<?php
namespace Bookly\Lib\Utils;

/**
 * Design of HTML emails: the message of a notification placed inside a simple page
 * with the company logo on top and the company contacts below (Settings > Company).
 */
abstract class EmailLayout
{
    const NONE = 'none';
    const SIMPLE = 'simple';
    const CARD = 'card';

    /** Logo height in the header, px. */
    const LOGO_HEIGHT = 48;

    /**
     * Designs a user can choose from.
     *
     * @return array
     */
    public static function options()
    {
        return array(
            self::NONE => __( 'None', 'bookly-responsive-appointment-booking-tool' ),
            self::SIMPLE => __( 'Simple', 'bookly-responsive-appointment-booking-tool' ),
            self::CARD => __( 'Card', 'bookly-responsive-appointment-booking-tool' ),
        );
    }

    /**
     * Design selected in the settings.
     *
     * @return string
     */
    public static function current()
    {
        $layout = get_option( 'bookly_email_layout', self::NONE );

        return array_key_exists( $layout, self::options() ) ? $layout : self::NONE;
    }

    /**
     * Put the HTML of a message inside the design.
     *
     * @param string $content HTML of the message
     * @param string|null $layout design, the one from the settings by default
     * @return string
     */
    public static function wrap( $content, $layout = null )
    {
        $layout = $layout === null ? self::current() : $layout;
        if ( $layout === self::NONE || ! array_key_exists( $layout, self::options() ) ) {
            return $content;
        }

        $card = $layout === self::CARD;
        $font = 'font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;';
        $page_bg = $card ? '#f4f4f5' : '#ffffff';
        $align = $card ? 'center' : 'left';

        $header = self::header();
        $footer = self::footer( $align );

        $rows = '';
        if ( $header !== '' ) {
            $rows .= $card
                ? '<tr><td align="center" style="padding:0 0 20px 0;' . $font . '">' . $header . '</td></tr>'
                : '<tr><td align="left" style="padding:0 0 20px 0;border-bottom:1px solid #e4e4e7;' . $font . '">' . $header . '</td></tr>';
        }
        $rows .= $card
            ? '<tr><td class="bookly-email-content" style="background:#ffffff;border:1px solid #e4e4e7;border-radius:8px;padding:32px;' . $font . 'font-size:15px;line-height:1.6;color:#18181b;">' . $content . '</td></tr>'
            : '<tr><td class="bookly-email-content" style="padding:24px 0;' . $font . 'font-size:15px;line-height:1.6;color:#18181b;">' . $content . '</td></tr>';
        if ( $footer !== '' ) {
            $rows .= $card
                ? '<tr><td align="center" style="padding:20px 16px 0 16px;' . $font . 'font-size:13px;line-height:1.6;color:#71717a;">' . $footer . '</td></tr>'
                : '<tr><td align="left" style="padding:16px 0 0 0;border-top:1px solid #e4e4e7;' . $font . 'font-size:13px;line-height:1.6;color:#71717a;">' . $footer . '</td></tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>'
            . '.bookly-email-content p{margin:0 0 16px 0}'
            . '.bookly-email-content p:last-child{margin-bottom:0}'
            . '.bookly-email-content a{color:#18181b}'
            . '.bookly-email-content img{max-width:100%;height:auto}'
            . '.bookly-email-content table{border-collapse:collapse;max-width:100%}'
            . '.bookly-email-content td,.bookly-email-content th{border-color:#e4e4e7;padding:6px 10px;text-align:left;vertical-align:top}'
            . '.bookly-email-footer a{color:#71717a}'
            . '</style></head>'
            . '<body style="margin:0;padding:0;background:' . $page_bg . ';">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $page_bg . ';">'
            . '<tr><td align="center" style="padding:32px 16px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">'
            . $rows
            . '</table></td></tr></table></body></html>';
    }

    /**
     * Company logo, or the company name when there is no logo.
     *
     * @return string
     */
    private static function header()
    {
        $name = trim( (string) get_option( 'bookly_co_name' ) );
        $logo_id = get_option( 'bookly_co_logo_attachment_id' );
        $logo = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
        if ( $logo ) {
            list( $url, $width, $height ) = $logo;
            $width = $height ? (int) round( $width * self::LOGO_HEIGHT / $height ) : 0;

            return sprintf(
                '<img src="%s" alt="%s" height="%d"%s style="display:inline-block;height:%dpx;%sborder:0;" />',
                esc_attr( $url ),
                esc_attr( $name ),
                self::LOGO_HEIGHT,
                $width ? sprintf( ' width="%d"', $width ) : '',
                self::LOGO_HEIGHT,
                $width ? sprintf( 'width:%dpx;', $width ) : ''
            );
        }

        return $name === ''
            ? ''
            : '<span style="font-size:18px;font-weight:600;color:#18181b;">' . esc_html( $name ) . '</span>';
    }

    /**
     * Company name, address and contacts; nothing when none is set.
     *
     * @param string $align
     * @return string
     */
    private static function footer( $align )
    {
        $name = trim( (string) get_option( 'bookly_co_name' ) );
        $address = trim( (string) get_option( 'bookly_co_address' ) );
        $contacts = array();
        $phone = trim( (string) get_option( 'bookly_co_phone' ) );
        if ( $phone !== '' ) {
            $contacts[] = esc_html( $phone );
        }
        $email = trim( (string) get_option( 'bookly_co_email' ) );
        if ( $email !== '' ) {
            $contacts[] = sprintf( '<a href="mailto:%s">%s</a>', esc_attr( $email ), esc_html( $email ) );
        }
        $website = trim( (string) get_option( 'bookly_co_website' ) );
        if ( $website !== '' ) {
            $url = preg_match( '#^https?://#i', $website ) ? $website : 'https://' . $website;
            $contacts[] = sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( preg_replace( '#^https?://|/$#i', '', $website ) ) );
        }

        $lines = array();
        if ( $name !== '' ) {
            $lines[] = '<strong style="color:#3f3f46;">' . esc_html( $name ) . '</strong>';
        }
        if ( $address !== '' ) {
            $lines[] = nl2br( esc_html( $address ) );
        }
        if ( $contacts ) {
            $lines[] = implode( ' &middot; ', $contacts );
        }

        return $lines
            ? '<div class="bookly-email-footer" style="text-align:' . $align . ';">' . implode( '<br />', $lines ) . '</div>'
            : '';
    }
}
