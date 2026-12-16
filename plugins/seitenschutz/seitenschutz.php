<?php
/**
 * Plugin Name: Seitenschutz mit Abmelden
 * Description: Passwortschutz pro Seite (eigenes Passwort in der Editor-Seitenleiste) und Shortcode [seiten_abmelden].
 * Version:     1.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 * Text Domain: seitenschutz
 */

defined( 'ABSPATH' ) || exit;

const SSZ_META_HASH  = '_ssz_password_hash';
const SSZ_COOKIE     = 'ssz_access_';
const SSZ_MIN_LENGTH = 10;
const SSZ_MAX_FAILS  = 5;
const SSZ_LOCK_SECS  = 600;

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
    $active = ssz_is_protected( $post->ID );
    ?>
    <p><?php echo $active ? esc_html__( 'Status: geschützt', 'seitenschutz' ) : esc_html__( 'Status: nicht geschützt', 'seitenschutz' ); ?></p>
    <p>
        <label for="ssz_password"><?php
            /* translators: %d: minimum length */
            echo esc_html( sprintf( __( 'Neues Passwort setzen (mindestens %d Zeichen)', 'seitenschutz' ), SSZ_MIN_LENGTH ) );
        ?></label>
        <input type="password" id="ssz_password" name="ssz_password" class="widefat" autocomplete="new-password">
    </p>
    <?php if ( $active ) : ?>
        <p><label><input type="checkbox" name="ssz_remove" value="1"> <?php esc_html_e( 'Schutz entfernen', 'seitenschutz' ); ?></label></p>
    <?php endif; ?>
    <p class="description"><?php esc_html_e( 'Leer lassen, um das bestehende Passwort zu behalten.', 'seitenschutz' ); ?></p>
    <?php
    $notice = get_transient( 'ssz_notice_' . $post->ID );
    if ( $notice ) {
        delete_transient( 'ssz_notice_' . $post->ID );
        echo '<p style="color:#b32d2e"><strong>' . esc_html( $notice ) . '</strong></p>';
    }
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
    if ( '' === $pw ) {
        return;
    }
    if ( mb_strlen( $pw ) < SSZ_MIN_LENGTH ) {
        set_transient(
            'ssz_notice_' . $post_id,
            /* translators: %d: minimum length */
            sprintf( __( 'Passwort nicht gespeichert: mindestens %d Zeichen erforderlich.', 'seitenschutz' ), SSZ_MIN_LENGTH ),
            120
        );
        return;
    }
    update_post_meta( $post_id, SSZ_META_HASH, wp_hash_password( $pw ) );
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

/* ---------- Begrenzung der Fehlversuche ---------- */

function ssz_fail_key( $post_id ) {
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    return 'ssz_f_' . md5( $post_id . '|' . $ip );
}

function ssz_is_locked( $post_id ) {
    return (int) get_transient( ssz_fail_key( $post_id ) ) >= SSZ_MAX_FAILS;
}

function ssz_register_fail( $post_id ) {
    $key = ssz_fail_key( $post_id );
    set_transient( $key, (int) get_transient( $key ) + 1, SSZ_LOCK_SECS );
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
        if ( ssz_is_locked( $post_id ) ) {
            $GLOBALS['ssz_state'] = 'locked';
            return;
        }
        $pw   = isset( $_POST['ssz_pw'] ) ? wp_unslash( $_POST['ssz_pw'] ) : '';
        $hash = (string) get_post_meta( $post_id, SSZ_META_HASH, true );
        if ( wp_check_password( $pw, $hash ) ) {
            delete_transient( ssz_fail_key( $post_id ) );
            ssz_set_cookie( $post_id, ssz_token( $post_id ), 0 ); // Session-Cookie
            nocache_headers();
            wp_safe_redirect( get_permalink( $post_id ) );
            exit;
        }
        ssz_register_fail( $post_id );
        $GLOBALS['ssz_state'] = ssz_is_locked( $post_id ) ? 'locked' : 'wrong';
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

/* ---------- Anmeldeblock (fester Block anstelle des Inhalts) ---------- */

function ssz_login_form_html( $post_id ) {
    $state = $GLOBALS['ssz_state'] ?? '';
    $id    = 'ssz_pw_' . (int) $post_id;
    ob_start();
    ?>
    <style>
        .ssz-login-wrap{background:#FDEAEA;border-radius:48px;padding:28px 20px;max-width:760px;margin:2rem auto;color:#A62E30}
        .ssz-login-wrap h2{color:#A62E30;margin:0 0 .6rem;font-size:1.5rem}
        .ssz-login-wrap p{margin:0 0 .8rem}
        .ssz-login-wrap input[type=password],.ssz-login-wrap input[type=text]{width:100%;box-sizing:border-box;padding:.7rem .8rem;border:1px solid #c9c9c9;border-radius:6px;font-size:1rem;background:#fff;color:#222}
        .ssz-login-wrap input:focus-visible,.ssz-login-wrap button:focus-visible{outline:3px solid #A62E30;outline-offset:2px}
        .ssz-login-wrap .ssz-show{display:flex;align-items:center;gap:.5rem;margin:.8rem 0;font-size:1.1rem}
        .ssz-login-wrap .ssz-btn{width:100%;padding:.8rem 1rem;border:0;border-radius:999px;background:#A62E30;color:#fff;font-size:.95rem;cursor:pointer}
        .ssz-login-wrap .ssz-btn:hover{background:#862526}
        .ssz-login-wrap .ssz-error{font-weight:600}
        .ssz-login-wrap .ssz-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
        .ssz-login-wrap a{color:#A62E30}
    </style>
    <div class="ssz-login-wrap">
        <form class="ssz-login" method="post" action="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
            <h2><?php esc_html_e( 'Login Bereich', 'seitenschutz' ); ?></h2>
            <p><?php esc_html_e( 'Dieser Inhalt ist passwortgeschützt. Bitte gib dein Passwort ein, um den Inhalt freizuschalten.', 'seitenschutz' ); ?></p>
            <?php if ( 'wrong' === $state ) : ?>
                <p class="ssz-error" role="alert"><?php esc_html_e( 'Das Passwort war leider fehlerhaft', 'seitenschutz' ); ?></p>
            <?php elseif ( 'locked' === $state || ssz_is_locked( $post_id ) ) : ?>
                <p class="ssz-error" role="alert"><?php esc_html_e( 'Zu viele Fehlversuche. Bitte in einigen Minuten erneut versuchen.', 'seitenschutz' ); ?></p>
            <?php endif; ?>
            <label class="ssz-sr" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Passwort', 'seitenschutz' ); ?></label>
            <input type="password" id="<?php echo esc_attr( $id ); ?>" name="ssz_pw" required autocomplete="current-password" placeholder="<?php esc_attr_e( 'Gib hier dein Passwort ein..', 'seitenschutz' ); ?>">
            <label class="ssz-show">
                <input type="checkbox" onclick="document.getElementById('<?php echo esc_js( $id ); ?>').type=this.checked?'text':'password'">
                <?php esc_html_e( 'Passwort anzeigen', 'seitenschutz' ); ?>
            </label>
            <input type="hidden" name="ssz_login_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ssz_login_' . $post_id ) ); ?>">
            <button type="submit" class="ssz-btn"><?php esc_html_e( 'Jetzt einloggen', 'seitenschutz' ); ?></button>
        </form>
        <p style="margin-top:1rem"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Zur Startseite', 'seitenschutz' ); ?></a></p>
    </div>
    <?php
    return ob_get_clean();
}
/* Klassischer Weg: the_content */
function ssz_filter_content( $content ) {
    if ( ! is_page() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }
    $post_id = get_the_ID();
    return ssz_has_access( $post_id ) ? $content : ssz_login_form_html( $post_id );
}
add_filter( 'the_content', 'ssz_filter_content', 1 );

/* Block-Theme-Weg: Ausgabe des Blocks core/post-content ersetzen */
function ssz_filter_post_content_block( $block_content, $block ) {
    if ( empty( $block['blockName'] ) || 'core/post-content' !== $block['blockName'] ) {
        return $block_content;
    }
    $post_id = get_the_ID();
    if ( ! $post_id || 'page' !== get_post_type( $post_id ) || ssz_has_access( $post_id ) ) {
        return $block_content;
    }
    return ssz_login_form_html( $post_id );
}
add_filter( 'render_block', 'ssz_filter_post_content_block', 10, 2 );

/* Auszüge nicht preisgeben */
function ssz_filter_excerpt( $excerpt, $post = null ) {
    $post = get_post( $post );
    return ( $post && 'page' === $post->post_type && ! ssz_has_access( $post->ID ) ) ? '' : $excerpt;
}
add_filter( 'get_the_excerpt', 'ssz_filter_excerpt', 10, 2 );

/* REST-API: Inhalt nicht ausliefern */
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