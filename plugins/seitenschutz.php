<?php
/**
 * Plugin Name: Seitenschutz mit Abmelden
 * Description: Passwortschutz pro Seite (eigenes Passwort in der Editor-Seitenleiste) und Shortcode [seiten_abmelden].
 * Version:     1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 * Text Domain: seitenschutz
 */

defined( 'ABSPATH' ) || exit;

const SSZ_META_HASH = '_ssz_password_hash';
const SSZ_COOKIE    = 'ssz_access_';

/* ---------- Meta-Feld (Editor-Seitenleiste) ---------- */

function ssz_register_meta() {
    register_post_meta( 'page', SSZ_META_HASH, array(
        'type'          => 'string',
        'single'        => true,
        'show_in_rest'  => false,
        'auth_callback' => static function () {
            return current_user_can( 'edit_pages' );
        },
    ) );
}
add_action( 'init', 'ssz_register_meta' );

function ssz_add_metabox() {
    add_meta_box( 'ssz_box', __( 'Seitenschutz', 'seitenschutz' ), 'ssz_render_metabox', 'page', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'ssz_add_metabox' );

function ssz_render_metabox( $post ) {
    wp_nonce_field( 'ssz_save_' . $post->ID, 'ssz_box_nonce' );
    $active = '' !== (string) get_post_meta( $post->ID, SSZ_META_HASH, true );
    ?>
    <p><?php echo $active ? esc_html__( 'Status: geschützt', 'seitenschutz' ) : esc_html__( 'Status: nicht geschützt', 'seitenschutz' ); ?></p>
    <p>
        <label for="ssz_password"><?php esc_html_e( 'Neues Passwort setzen', 'seitenschutz' ); ?></label>
        <input type="password" id="ssz_password" name="ssz_password" class="widefat" autocomplete="new-password">
    </p>
    <?php if ( $active ) : ?>
        <p><label><input type="checkbox" name="ssz_remove" value="1"> <?php esc_html_e( 'Schutz entfernen', 'seitenschutz' ); ?></label></p>
    <?php endif; ?>
    <p class="description"><?php esc_html_e( 'Leer lassen, um das bestehende Passwort zu behalten.', 'seitenschutz' ); ?></p>
    <?php
}

function ssz_save_metabox( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if (
        ! isset( $_POST['ssz_box_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ssz_box_nonce'] ) ), 'ssz_save_' . $post_id )
        || ! current_user_can( 'edit_page', $post_id )
    ) {
        return;
    }
    if ( ! empty( $_POST['ssz_remove'] ) ) {
        delete_post_meta( $post_id, SSZ_META_HASH );
        return;
    }
    $pw = isset( $_POST['ssz_password'] ) ? wp_unslash( $_POST['ssz_password'] ) : '';
    if ( '' !== $pw ) {
        update_post_meta( $post_id, SSZ_META_HASH, wp_hash_password( $pw ) );
    }
}
add_action( 'save_post_page', 'ssz_save_metabox' );

/* ---------- Zugriffslogik ---------- */

function ssz_is_protected( $post_id ) {
    return '' !== (string) get_post_meta( $post_id, SSZ_META_HASH, true );
}

function ssz_token( $post_id ) {
    // Token hängt am Passwort-Hash: Passwortänderung macht alte Cookies ungültig.
    $hash = (string) get_post_meta( $post_id, SSZ_META_HASH, true );
    return hash_hmac( 'sha256', $post_id . '|' . $hash, wp_salt( 'auth' ) );
}

function ssz_has_access( $post_id ) {
    if ( ! ssz_is_protected( $post_id ) ) {
        return true;
    }
    if ( current_user_can( 'edit_page', $post_id ) ) {
        return true; // Redakteure sehen den Inhalt beim Bearbeiten.
    }
    $name = SSZ_COOKIE . $post_id;
    return isset( $_COOKIE[ $name ] )
        && hash_equals( ssz_token( $post_id ), sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) );
}

function ssz_set_cookie( $post_id, $value, $expires ) {
    setcookie( SSZ_COOKIE . $post_id, $value, array(
        'expires'  => $expires,
        'path'     => COOKIEPATH,
        'domain'   => COOKIE_DOMAIN,
        'secure'   => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ) );
}

/* ---------- Anmelden / Abmelden (POST) ---------- */

function ssz_handle_post() {
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_page() ) {
        return;
    }
    $post_id = get_queried_object_id();
    if ( ! $post_id || ! ssz_is_protected( $post_id ) ) {
        return;
    }

    // Anmelden
    if ( isset( $_POST['ssz_login_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ssz_login_nonce'] ) ), 'ssz_login_' . $post_id ) ) {
        $pw   = isset( $_POST['ssz_pw'] ) ? wp_unslash( $_POST['ssz_pw'] ) : '';
        $hash = (string) get_post_meta( $post_id, SSZ_META_HASH, true );
        if ( wp_check_password( $pw, $hash ) ) {
            ssz_set_cookie( $post_id, ssz_token( $post_id ), 0 ); // Session-Cookie
            nocache_headers();
            wp_safe_redirect( get_permalink( $post_id ) );
            exit;
        }
        $GLOBALS['ssz_error'] = true;
        return;
    }

    // Abmelden
    if ( isset( $_POST['ssz_logout_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ssz_logout_nonce'] ) ), 'ssz_logout_' . $post_id ) ) {
        ssz_set_cookie( $post_id, '', time() - YEAR_IN_SECONDS );
        unset( $_COOKIE[ SSZ_COOKIE . $post_id ] );
        nocache_headers();
        wp_safe_redirect( get_permalink( $post_id ) );
        exit;
    }
}
add_action( 'template_redirect', 'ssz_handle_post' );

function ssz_nocache() {
    if ( is_page() && ssz_is_protected( get_queried_object_id() ) ) {
        nocache_headers();
    }
}
add_action( 'template_redirect', 'ssz_nocache', 1 );

/* ---------- Inhalt ersetzen ---------- */

function ssz_filter_content( $content ) {
    if ( ! is_page() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }
    $post_id = get_the_ID();
    if ( ssz_has_access( $post_id ) ) {
        return $content;
    }
    ob_start();
    ?>
    <form class="ssz-login" method="post" action="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
        <p><?php esc_html_e( 'Diese Seite ist passwortgeschützt. Bitte Passwort eingeben.', 'seitenschutz' ); ?></p>
        <?php if ( ! empty( $GLOBALS['ssz_error'] ) ) : ?>
            <p role="alert"><strong><?php esc_html_e( 'Das Passwort ist nicht korrekt.', 'seitenschutz' ); ?></strong></p>
        <?php endif; ?>
        <p>
            <label for="ssz_pw_<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'Passwort', 'seitenschutz' ); ?></label><br>
            <input type="password" id="ssz_pw_<?php echo esc_attr( $post_id ); ?>" name="ssz_pw" required autocomplete="current-password">
        </p>
        <input type="hidden" name="ssz_login_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ssz_login_' . $post_id ) ); ?>">
        <button type="submit" class="wp-element-button"><?php esc_html_e( 'Anmelden', 'seitenschutz' ); ?></button>
    </form>
    <?php
    return ob_get_clean();
}
add_filter( 'the_content', 'ssz_filter_content', 1 );

/* Auszüge, Suche, Feeds, REST: Inhalt nicht preisgeben */
function ssz_filter_excerpt( $excerpt, $post = null ) {
    $post = get_post( $post );
    return ( $post && 'page' === $post->post_type && ! ssz_has_access( $post->ID ) ) ? '' : $excerpt;
}
add_filter( 'get_the_excerpt', 'ssz_filter_excerpt', 10, 2 );

function ssz_filter_rest( $response, $post ) {
    if ( 'page' === $post->post_type && ssz_is_protected( $post->ID ) && ! current_user_can( 'edit_page', $post->ID ) ) {
        $data = $response->get_data();
        $data['content']['rendered']  = '';
        $data['content']['protected'] = true;
        $data['excerpt']['rendered']  = '';
        $response->set_data( $data );
    }
    return $response;
}
add_filter( 'rest_prepare_page', 'ssz_filter_rest', 10, 2 );

/* ---------- Shortcode [seiten_abmelden] ---------- */

function ssz_logout_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'text' => __( 'Abmelden', 'seitenschutz' ) ), $atts, 'seiten_abmelden' );
    $post = get_post();
    if ( ! $post || ! ssz_is_protected( $post->ID ) || ! ssz_has_access( $post->ID ) ) {
        return '';
    }
    ob_start();
    ?>
    <form class="ssz-logout" method="post" action="<?php echo esc_url( get_permalink( $post ) ); ?>">
        <input type="hidden" name="ssz_logout_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ssz_logout_' . $post->ID ) ); ?>">
        <button type="submit" class="wp-element-button"><?php echo esc_html( $atts['text'] ); ?></button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode( 'seiten_abmelden', 'ssz_logout_shortcode' );