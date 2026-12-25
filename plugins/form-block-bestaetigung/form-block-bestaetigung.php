<?php
/**
 * Plugin Name: Form Block Bestätigungs-Mail
 * Description: Sendet dem Absender eines Form-Block-Formulars auf Wunsch eine Kopie seiner Angaben per E-Mail. Die Admin-Mail bleibt unverändert.
 * Version: 1.5.0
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
const FBB_COPY_FIELD      = 'kopie-anfordern'; // Checkbox mit der Beschriftung "Kopie anfordern".
const FBB_LIMIT_RECIPIENT = 3;  // Mails je Empfänger und Stunde.
const FBB_LIMIT_TOTAL     = 50; // Mails insgesamt je Stunde.

/**
 * Prüft, ob ein Feld nicht in die Bestätigungs-Mail gehört.
 *
 * @param string $key Feldname.
 * @return bool
 */
function fbb_is_excluded_field( $key ) {
    $key = strtolower( $key );

    if ( str_starts_with( $key, '_' ) ) {
        return true;
    }

    if ( str_contains( $key, 'passwor' ) || str_contains( $key, 'kennwort' ) ) {
        return true;
    }

    $excluded = array( FBB_EMAIL_FIELD, FBB_COPY_FIELD, 'token', 'honeypot', 'screen', 'form_id', 'post_id' );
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
    // Eine nicht angehakte Checkbox wird nicht oder leer übermittelt.
    if ( ! is_array( $fields ) || empty( $fields[ FBB_COPY_FIELD ] ) ) {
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
        $message .= __( 'Hier die Kopie Ihrer Angaben:', 'form-block-bestaetigung' ) . "\n" . $angaben . "\n";
    }

    $message .= __( 'Viele Grüße', 'form-block-bestaetigung' ) . "\n"
        . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

    wp_mail( $email, __( 'Ihre Anmeldung ist bei uns eingegangen', 'form-block-bestaetigung' ), $message );
}
add_action( 'form_block_validated_data', 'fbb_send_confirmation', 10, 2 );