<?php
/**
 * Plugin Name: Form Block Bestätigungs-Mail
 * Description: Sendet nach dem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an die im Formular angegebene E-Mail-Adresse. Die Admin-Mail bleibt unverändert.
 * Version: 1.3.0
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

const FBB_VERSION         = '1.3.0';
const FBB_OPTION          = 'fbb_enabled';
const FBB_LIMIT_RECIPIENT = 3;  // Mails je Empfänger und Stunde.
const FBB_LIMIT_TOTAL     = 50; // Mails insgesamt je Stunde.

/**
 * Registriert die Einstellung und das Feld unter Einstellungen → Allgemein.
 */
function fbb_register_settings() {
    register_setting(
        'general',
        FBB_OPTION,
        array(
            'type'              => 'string',
            'default'           => '1',
            'sanitize_callback' => 'fbb_sanitize_enabled',
        )
    );

    add_settings_field(
        FBB_OPTION,
        esc_html__( 'Bestätigungs-Mail', 'form-block-bestaetigung' ),
        'fbb_render_field',
        'general'
    );
}
add_action( 'admin_init', 'fbb_register_settings' );

/**
 * Bereinigt den Wert des Schalters.
 *
 * @param mixed $value Eingabewert, null bei nicht angehakter Checkbox.
 * @return string '1' oder '0'.
 */
function fbb_sanitize_enabled( $value ) {
    return '1' === $value ? '1' : '0';
}

/**
 * Gibt die Checkbox aus.
 */
function fbb_render_field() {
    ?>
    <label for="<?php echo esc_attr( FBB_OPTION ); ?>">
        <input type="checkbox" id="<?php echo esc_attr( FBB_OPTION ); ?>"
            name="<?php echo esc_attr( FBB_OPTION ); ?>" value="1"
            <?php checked( get_option( FBB_OPTION, '1' ), '1' ); ?> />
        <?php esc_html_e( 'Absendern eine Kopie ihrer Formularangaben per E-Mail senden', 'form-block-bestaetigung' ); ?>
    </label>
    <?php
}

/**
 * Ergänzt in der Plugin-Liste einen Link zur Einstellung.
 *
 * @param array $links Vorhandene Links.
 * @return array
 */
function fbb_action_links( $links ) {
    if ( current_user_can( 'manage_options' ) ) {
        $links[] = sprintf(
            '<a href="%s">%s</a>',
            esc_url( admin_url( 'options-general.php#' . FBB_OPTION ) ),
            esc_html__( 'Einstellungen', 'form-block-bestaetigung' )
        );
    }

    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'fbb_action_links' );

/**
 * Lädt den Schalter je Formular in den Block-Editor.
 */
function fbb_enqueue_editor_assets() {
    wp_enqueue_script(
        'fbb-editor',
        plugins_url( 'editor.js', __FILE__ ),
        array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
        FBB_VERSION,
        true
    );

    wp_add_inline_script(
        'fbb-editor',
        'window.fbbEditor = ' . wp_json_encode( array( 'globalEnabled' => '1' === get_option( FBB_OPTION, '1' ) ) ) . ';',
        'before'
    );
}
add_action( 'enqueue_block_editor_assets', 'fbb_enqueue_editor_assets' );

/**
 * Übernimmt die Block-Einstellung in die von Form Block gespeicherten Formulardaten.
 *
 * @param array $form_data Formulardaten.
 * @param array $block     Geparster Formular-Block.
 * @return array
 */
function fbb_store_form_setting( $form_data, $block ) {
    $value = $block['attrs']['fbbSendConfirmation'] ?? true;

    $form_data['fbb_send_confirmation'] = false !== $value;

    return $form_data;
}
add_filter( 'form_block_data_form', 'fbb_store_form_setting', 10, 2 );

/**
 * Prüft, ob die Bestätigungs-Mail für ein Formular eingeschaltet ist.
 *
 * @param string $form_id ID des Formulars.
 * @return bool
 */
function fbb_is_enabled_for_form( $form_id ) {
    if ( '1' !== get_option( FBB_OPTION, '1' ) ) {
        return false;
    }

    $form_data = get_option( 'form_block_data_' . $form_id, array() );

    // Ohne gespeicherte Einstellung gilt "ein".
    return ! is_array( $form_data ) || false !== ( $form_data['fbb_send_confirmation'] ?? true );
}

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

    $technical = array( 'token', 'honeypot', 'screen', 'form_id', 'post_id' );
    return in_array( $key, $technical, true );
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
 * Sendet die Bestätigungs-Mail an den Absender.
 *
 * @param string $form_id ID des Formulars.
 * @param array  $fields  Geprüfte Formularfelder (Feldname => Wert).
 */
function fbb_send_confirmation( $form_id, $fields ) {
    if ( ! fbb_is_enabled_for_form( $form_id ) ) {
        return;
    }

    if ( ! is_array( $fields ) || empty( $fields['e-mail-adresse'] ) || ! is_string( $fields['e-mail-adresse'] ) ) {
        return;
    }

    $email = sanitize_email( $fields['e-mail-adresse'] );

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

        if ( 'e-mail-adresse' === $key || fbb_is_excluded_field( $key ) ) {
            continue;
        }

        $value    = fbb_clean_value( $value );
        $label    = fbb_clean_value( ucfirst( str_replace( array( '-', '_' ), ' ', $key ) ), 100 );
        $angaben .= $label . ': ' . ( '' !== $value ? $value : '—' ) . "\n";
    }

    if ( '' !== $angaben ) {
        $message .= __( 'Ihre Angaben:', 'form-block-bestaetigung' ) . "\n" . $angaben . "\n";
    }

    $message .= __( 'Viele Grüße', 'form-block-bestaetigung' ) . "\n"
        . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

    wp_mail( $email, __( 'Ihre Anmeldung ist bei uns eingegangen', 'form-block-bestaetigung' ), $message );
}
add_action( 'form_block_validated_data', 'fbb_send_confirmation', 10, 2 );