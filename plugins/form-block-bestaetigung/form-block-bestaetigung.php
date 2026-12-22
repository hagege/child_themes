<?php
/**
 * Plugin Name: Form Block Bestätigungs-Mail
 * Description: Sendet nach dem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an die im Formular angegebene E-Mail-Adresse. Die Admin-Mail bleibt unverändert.
 * Version: 1.1.0
 * Author: @hage
 * Author URI: https://profiles.wordpress.org/hage/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: form-block-bestaetigung
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Tested up to: 6.7
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Prüft, ob ein Feldname ein technisches Feld ist, das nicht in die
 * Bestätigungs-Mail gehört (Honeypot, Token etc.).
 *
 * @param string $key Feldname.
 * @return bool
 */
function fbb_is_technical_field( $key ) {
    if ( str_starts_with( $key, '_' ) ) {
        return true;
    }

    $technical = array( 'token', 'honeypot', 'screen', 'form_id', 'post_id' );
    return in_array( $key, $technical, true );
}

/**
 * Sendet die Bestätigungs-Mail inklusive aller Formularangaben an den Absender.
 *
 * @param string $form_id ID des Formulars.
 * @param array  $fields  Geprüfte Formularfelder (Feldname => Wert).
 */
function fbb_send_confirmation( $form_id, $fields ) {
    // Optional: nur für ein bestimmtes Formular senden.
    // if ( $form_id !== 'IHRE-ID' ) { return; }

    if ( empty( $fields['e-mail-adresse'] ) ) {
        return;
    }

    $email = sanitize_email( (string) $fields['e-mail-adresse'] );

    if ( ! is_email( $email ) ) {
        return;
    }

    $vorname = isset( $fields['vorname'] ) ? sanitize_text_field( $fields['vorname'] ) : '';
    $name    = isset( $fields['name'] ) ? sanitize_text_field( $fields['name'] ) : '';
    $anrede  = trim( $vorname . ' ' . $name );

    $subject = 'Ihre Anmeldung ist bei uns eingegangen';

    $message = ( $anrede ? 'Guten Tag ' . $anrede . ",\n\n" : "Guten Tag,\n\n" )
        . "vielen Dank für Ihre Anmeldung. Wir haben Ihre Angaben erhalten und melden uns bei Ihnen.\n\n";

    // Alle übermittelten Angaben auflisten.
    $angaben = '';
    foreach ( $fields as $key => $value ) {
        if ( fbb_is_technical_field( (string) $key ) ) {
            continue;
        }

        // Das E-Mail-Feld auslassen – es ist Adressat und bereits im Kopfbereich bekannt.
        if ( 'e-mail-adresse' === $key ) {
            continue;
        }

        // Mehrfachwerte (z. B. Checkboxen) zeilenweise ausgeben.
        if ( is_array( $value ) ) {
            $value = implode( ', ', array_map( 'sanitize_text_field', array_map( 'strval', $value ) ) );
        } else {
            $value = sanitize_textarea_field( (string) $value );
        }

        $label = sanitize_text_field( ucfirst( str_replace( array( '-', '_' ), ' ', (string) $key ) ) );
        $angaben .= $label . ': ' . ( '' !== trim( $value ) ? $value : '—' ) . "\n";
    }

    if ( '' !== $angaben ) {
        $message .= "Ihre Angaben:\n" . $angaben . "\n";
    }

    $message .= "Viele Grüße\n" . get_bloginfo( 'name' );

    wp_mail( $email, $subject, $message );
}
add_action( 'form_block_validated_data', 'fbb_send_confirmation', 10, 2 );