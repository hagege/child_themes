<?php
/**
 * Plugin Name: Form Block Bestätigungs-Mail
 * Description: Ergänzt Form-Block-Formulare um die Option „Kopie anfordern“ und sendet dem Absender auf Wunsch seine Angaben per E-Mail.
 * Version: 1.6.1
 * Author: @hage
 * Author URI: https://profiles.wordpress.org/hage/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: form-block-bestaetigung
 * Requires at least: 6.7
 * Requires PHP: 8.0
 * Requires Plugins: form-block
 * Tested up to: 7.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const FBB_EMAIL_FIELD     = 'e-mail-adresse';
const FBB_COPY_FIELD      = 'fbb_kopie';
const FBB_LIMIT_RECIPIENT = 3;  // Mails je Empfänger und Stunde.
const FBB_LIMIT_TOTAL     = 50; // Mails insgesamt je Stunde.

/**
 * Fügt die Checkbox am Ende des Formulars ein.
 *
 * @param string $content HTML des Formular-Blocks.
 * @return string
 */
function fbb_add_checkbox( $content ) {
    $position = strripos( $content, '</form>' );

    // Nur bei Formularen mit dem passenden E-Mail-Feld.
    if ( false === $position || ! str_contains( $content, 'name="' . FBB_EMAIL_FIELD . '"' ) ) {
        return $content;
    }

    // Styles nur laden, wenn die Checkbox auch ausgegeben wird.
    if ( ! wp_style_is( 'fbb-copy', 'enqueued' ) ) {
        wp_register_style( 'fbb-copy', false, array(), '1.6.1' );
        wp_enqueue_style( 'fbb-copy' );
        wp_add_inline_style(
            'fbb-copy',
            'form p.fbb-copy{display:flex;align-items:flex-start;gap:.5em;line-height:1.6;}'
            . 'form p.fbb-copy input[type="checkbox"]{flex:0 0 24px;box-sizing:border-box;min-width:24px;min-height:24px;font-size:inherit;margin:calc((1.6em - 24px) / 2) 0 0;padding:0;}'
            . 'form p.fbb-copy label{flex:1;margin:0!important;padding:0;line-height:inherit;}'
        );
    }

    $id       = wp_unique_id( 'fbb-kopie-' );
    $checkbox = sprintf(
        '<p class="fbb-copy"><input type="checkbox" id="%1$s" name="%2$s" value="1"><label for="%1$s">%3$s</label></p>',
        esc_attr( $id ),
        esc_attr( FBB_COPY_FIELD ),
        esc_html__( 'Kopie anfordern (die Kopie mit Ihren Angaben wird in dem Fall automatisch an Ihre Absenderadresse gesendet).', 'form-block-bestaetigung' )
    );

    // Letzten Absende-Button suchen, einschließlich direkt umschließender div-/p-Elemente.
    if ( preg_match_all(
        '~(?:<(?:div|p)\b[^>]*>\s*)*<(?:input|button)\b[^>]*\stype=(["\'])submit\1~i',
        $content,
        $matches,
        PREG_OFFSET_CAPTURE
    ) ) {
        $last     = end( $matches[0] );
        $position = $last[1];
    }

    return substr_replace( $content, $checkbox, $position, 0 );
}

add_filter( 'render_block_form-block/form', 'fbb_add_checkbox' ); // Diese Zeile fehlt.

/**
 * Merkt sich, ob eine Kopie angefordert wurde.
 *
 * @param bool|null $set Neuer Wert oder null zum Auslesen.
 * @return bool
 */
function fbb_copy_requested( $set = null ) {
    static $requested = false;

    if ( null !== $set ) {
        $requested = (bool) $set;
    }

    return $requested;
}

/**
 * Liest die Checkbox aus und entfernt sie aus der Anfrage,
 * damit Form Block kein unbekanntes Feld erhält.
 */
function fbb_capture_checkbox() {
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nur ein Ja/Nein-Wert; die Anfrage selbst verarbeitet Form Block.
    if ( ! isset( $_POST[ FBB_COPY_FIELD ] ) ) {
        return;
    }

    fbb_copy_requested( '1' === $_POST[ FBB_COPY_FIELD ] );
    unset( $_POST[ FBB_COPY_FIELD ], $_REQUEST[ FBB_COPY_FIELD ] );
    // phpcs:enable
}
add_action( 'init', 'fbb_capture_checkbox', 0 );

/**
 * Prüft, ob ein Feld nicht in die Bestätigungs-Mail gehört.
 *
 * @param string $key Feldname.
 * @return bool
 */
function fbb_is_excluded_field( $key ) {
    $key = strtolower( $key );

    if ( str_starts_with( $key, '_' ) || str_contains( $key, 'passwor' ) || str_contains( $key, 'kennwort' ) ) {
        return true;
    }

    $excluded = array( FBB_EMAIL_FIELD, 'token', 'honeypot', 'screen', 'form_id', 'post_id' );
    return in_array( $key, $excluded, true );
}

/**
 * Bereinigt einen Feldwert, kürzt ihn und entfernt Links.
 *
 * @param mixed $value      Feldwert.
 * @param int   $max_length Maximale Länge.
 * @return string
 */
function fbb_clean_value( $value, $max_length = 1000 ) {
    if ( is_array( $value ) ) {
        $value = implode( ', ', array_filter( $value, 'is_scalar' ) );
    }

    if ( ! is_scalar( $value ) ) {
        return '';
    }

    $value = sanitize_textarea_field( (string) $value );
    $value = (string) preg_replace(
        '~(?:https?://|ftp://|www\.)\S+~iu',
        __( '[Link entfernt]', 'form-block-bestaetigung' ),
        $value
    );

    return trim( mb_substr( $value, 0, $max_length ) );
}

/**
 * Zählt Versandversuche je Stunde und prüft die Limits.
 *
 * @param string $email Empfängeradresse.
 * @return bool True, wenn nicht mehr gesendet werden darf.
 */
function fbb_is_rate_limited( $email ) {
    $window = (int) floor( time() / HOUR_IN_SECONDS );
    $limits = array(
        'fbb_rl_' . md5( wp_hash( strtolower( $email ) ) . $window ) => FBB_LIMIT_RECIPIENT,
        'fbb_rl_total_' . $window                                    => FBB_LIMIT_TOTAL,
    );

    foreach ( $limits as $key => $limit ) {
        $count = (int) get_transient( $key );

        if ( $count >= $limit ) {
            return true;
        }

        set_transient( $key, $count + 1, HOUR_IN_SECONDS );
    }

    return false;
}

/**
 * Sendet die Bestätigungs-Mail, wenn der Absender eine Kopie angefordert hat.
 *
 * @param string $form_id ID des Formulars.
 * @param array  $fields  Geprüfte Formularfelder (Feldname => Wert).
 */
function fbb_send_confirmation( $form_id, $fields ) {
    if ( ! fbb_copy_requested() || ! is_array( $fields ) ) {
        return;
    }

    if ( empty( $fields[ FBB_EMAIL_FIELD ] ) || ! is_string( $fields[ FBB_EMAIL_FIELD ] ) ) {
        return;
    }

    $email = sanitize_email( $fields[ FBB_EMAIL_FIELD ] );

    if ( ! is_email( $email ) || fbb_is_rate_limited( $email ) ) {
        return;
    }

    $anrede = trim(
        fbb_clean_value( $fields['vorname'] ?? '', 100 ) . ' ' . fbb_clean_value( $fields['name'] ?? '', 100 )
    );
    $anrede = (string) preg_replace( '/\s+/u', ' ', $anrede );

    if ( '' !== $anrede ) {
        /* translators: %s: Name des Absenders. */
        $message = sprintf( __( 'Guten Tag %s,', 'form-block-bestaetigung' ), $anrede );
    } else {
        $message = __( 'Guten Tag,', 'form-block-bestaetigung' );
    }

    $message .= "\n\n" . __( 'vielen Dank für Ihre Anmeldung. Wir haben Ihre Angaben erhalten und melden uns bei Ihnen.', 'form-block-bestaetigung' ) . "\n\n";

    $angaben = '';
    foreach ( $fields as $key => $value ) {
        $key = (string) $key;

        if ( fbb_is_excluded_field( $key ) ) {
            continue;
        }

        $value    = fbb_clean_value( $value );
        $label    = fbb_clean_value( ucfirst( str_replace( array( '-', '_' ), ' ', $key ) ), 100 );
        $angaben .= $label . ': ' . ( '' !== $value ? $value : '—' ) . "\n";
    }

    if ( '' !== $angaben ) {
        $message .= __( 'Hier Ihre Angaben:', 'form-block-bestaetigung' ) . "\n" . $angaben . "\n";
    }

    $message .= __( 'Viele Grüße', 'form-block-bestaetigung' ) . "\n"
        . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

    wp_mail( $email, __( 'Ihre Anmeldung ist bei uns eingegangen', 'form-block-bestaetigung' ), $message );
}
add_action( 'form_block_validated_data', 'fbb_send_confirmation', 10, 2 );