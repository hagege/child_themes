<?php
/**
 * Plugin Name: Noptin Newsletter zu Beitrag (schlank)
 * Description: HTML-Code eines Newsletters einfügen und als Beitrags-Entwurf mit echten Blöcken erstellen. Der Titel wird aus der ersten Überschrift übernommen.
 * Version: 3.3.0
 * Author: haurand.com
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HR_Newsletter_HTML_To_Post {
    private $categories = array( 'Allgemein', 'Newsletter', 'Plugins', 'projekt26', 'Theme', 'Tipps', 'WordPress' );

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_post_hr_nhtp_create', array( $this, 'handle_create' ) );
    }

    /* ---------- Admin-Seite ---------- */

    public function menu() {
        add_options_page( 'Newsletter zu Beitrag', 'Newsletter zu Beitrag', 'manage_options', 'hr-nhtp', array( $this, 'page' ) );
    }

    public function page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1>Newsletter zu Beitrag</h1>

            <?php if ( isset( $_GET['hr_done'] ) ) : ?>
                <div class="notice notice-success"><p>Beitrag wurde als Entwurf erstellt.
                    <a href="<?php echo esc_url( get_edit_post_link( absint( $_GET['hr_done'] ) ) ); ?>">Beitrag bearbeiten</a></p></div>
            <?php elseif ( isset( $_GET['hr_error'] ) ) : ?>
                <div class="notice notice-error"><p>Der Beitrag konnte nicht erstellt werden (leerer oder nicht verwertbarer Inhalt).</p></div>
            <?php endif; ?>

            <p>HTML-Code des Newsletters einfügen. Der Titel wird aus der ersten Überschrift übernommen.</p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="hr_nhtp_create">
                <?php wp_nonce_field( 'hr_nhtp_create' ); ?>
                <textarea name="hr_html" rows="20" style="width:100%;max-width:900px;font-family:monospace" placeholder="HTML-Code hier einfügen"></textarea>
                <?php submit_button( 'Beitrag als Entwurf erstellen' ); ?>
            </form>
        </div>
        <?php
    }

    public function handle_create() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Keine Berechtigung.' );
        }
        check_admin_referer( 'hr_nhtp_create' );

        $html    = isset( $_POST['hr_html'] ) ? wp_unslash( $_POST['hr_html'] ) : '';
        $post_id = $this->create_post( $html );
        $args    = $post_id ? array( 'hr_done' => $post_id ) : array( 'hr_error' => 1 );

        wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php?page=hr-nhtp' ) ) );
        exit;
    }

    /* ---------- Erstellung ---------- */

    private function create_post( $html ) {
        if ( '' === trim( $html ) ) {
            return 0;
        }

        $html  = $this->clean_html( $html );
        $title = $this->extract_title( $html );

        $blocks = $this->html_to_blocks( $html );
        if ( '' === trim( $blocks ) ) {
            return 0;
        }

        $blocks = $this->insert_newsletter_intro_before_posts_heading( $blocks );
        $blocks = $this->insert_newsletter_query_loop_after_posts_heading( $blocks );

        $post_id = wp_insert_post( array(
            'post_type'    => 'post',
            'post_status'  => 'draft',
            'post_title'   => $title,
            'post_content' => wp_slash( $blocks ),
            'post_category' => $this->get_category_ids(),
        ), true );

        if ( is_wp_error( $post_id ) || ! $post_id ) {
            return 0;
        }
        return (int) $post_id;
    }

    /**
     * Titel aus der ersten Überschrift (h1-h6). Die Überschrift wird
     * aus dem Inhalt entfernt, damit sie nicht doppelt erscheint.
     */
    private function get_category_ids() {
        $ids = array();
        foreach ( $this->categories as $name ) {
            $term = term_exists( $name, 'category' );
            if ( ! $term ) {
                $term = wp_insert_term( $name, 'category' );
            }
            if ( ! is_wp_error( $term ) ) {
                $term_id = is_array( $term ) ? $term['term_id'] : $term;
                if ( $term_id ) {
                    $ids[] = (int) $term_id;
                }
            }
        }
        return $ids;
    }

    private function extract_title( &$html ) {
        if ( preg_match( '/<h([1-6])[^>]*>(.*?)<\/h\1>/is', $html, $m ) ) {
            $title = trim( wp_strip_all_tags( $m[2] ) );
            if ( '' !== $title ) {
                $html = preg_replace( '/<h([1-6])[^>]*>.*?<\/h\1>/is', '', $html, 1 );
                return $title;
            }
        }
        return 'Newsletter ' . wp_date( 'd.m.Y' );
    }

    /**
     * Intro und Inhaltsverzeichnis vor der Beitrags-Überschrift einfügen.
     * Fehlt diese Überschrift, wird nichts eingefügt (kein Fallback ans Ende),
     * da der Newsletter-Inhalt die Überschrift nicht zwingend enthalten muss.
     */
    private function insert_newsletter_intro_before_posts_heading( $blocks ) {
        $target = 'Aktuelle Beiträge auf haurand.com';
        $intro  = '<!-- wp:paragraph -->' . "\n" .
            '<p>Der <a href="https://haurand.com/haurand-com-newsletter/" data-type="page" data-id="8748">Newsletter von haurand.com</a> als Beitrag. <br>Du willst automatisch diesen Newsletter erhalten? - <a href="https://haurand.com/haurand-com-newsletter/" data-type="page" data-id="8748">Hier geht es zur Anmeldung</a></p>' . "\n" .
            '<!-- /wp:paragraph -->' . "\n\n" .
            '<!-- wp:simpletoc/toc /-->';

        if ( preg_match_all( '/<!--\s*wp:heading\b[^>]*-->(.*?)<!--\s*\/wp:heading\s*-->/is', $blocks, $matches, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches[1] as $index => $match ) {
                $heading_text = html_entity_decode( wp_strip_all_tags( $match[0] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                $heading_text = preg_replace( '/\s+/u', ' ', trim( $heading_text ) );
                if ( $target === $heading_text ) {
                    $offset = $matches[0][ $index ][1];
                    return substr( $blocks, 0, $offset ) . $intro . "\n\n" . substr( $blocks, $offset );
                }
            }
        }

        return $blocks;
    }

    /**
     * Fügt den Inhalt des synchronisierten Patterns direkt hinter der Beitrags-Überschrift ein.
     * Die Query wird auf drei Beiträge begrenzt; fehlt Überschrift oder Pattern, bleibt der Inhalt unverändert.
     */
    private function insert_newsletter_query_loop_after_posts_heading( $blocks ) {
        $target = 'Aktuelle Beiträge auf haurand.com';
        $pattern_content = $this->get_newsletter_query_loop_content();

        if ( '' === trim( $pattern_content ) ) {
            return $blocks;
        }

        if ( preg_match_all( '/<!--\s*wp:heading\b[^>]*-->(.*?)<!--\s*\/wp:heading\s*-->/is', $blocks, $matches, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches[1] as $index => $match ) {
                $heading_text = html_entity_decode( wp_strip_all_tags( $match[0] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                $heading_text = preg_replace( '/\s+/u', ' ', trim( $heading_text ) );
                if ( $target === $heading_text ) {
                    $heading_end = $matches[0][ $index ][1] + strlen( $matches[0][ $index ][0] );
                    return substr( $blocks, 0, $heading_end ) . "\n\n" . trim( $pattern_content ) . "\n\n" . substr( $blocks, $heading_end );
                }
            }
        }

        return $blocks;
    }

    /**
     * Sucht das Pattern zuerst unter den synchronisierten Mustern, danach in der Theme-Registry.
     */
    private function get_newsletter_query_loop_content() {
        $pattern_content = '';
        $patterns = get_posts( array(
            'post_type'      => 'wp_block',
            'post_status'    => 'publish',
            'numberposts'    => 1,
            'title'          => 'Newsletter Abfrage Loop',
            'suppress_filters' => true,
        ) );

        if ( ! empty( $patterns ) && isset( $patterns[0]->post_title ) && 'Newsletter Abfrage Loop' === $patterns[0]->post_title ) {
            $pattern_content = $patterns[0]->post_content;
        }

        if ( '' === trim( $pattern_content ) && class_exists( 'WP_Block_Patterns_Registry' ) ) {
            $registry = WP_Block_Patterns_Registry::get_instance();
            foreach ( $registry->get_all_registered() as $pattern ) {
                if ( isset( $pattern['title'], $pattern['content'] ) && 'Newsletter Abfrage Loop' === $pattern['title'] ) {
                    $pattern_content = $pattern['content'];
                    break;
                }
            }
        }

        if ( '' === trim( $pattern_content ) ) {
            return '';
        }

        $pattern_content = preg_replace_callback( '/<!--\s*wp:(query|latest-posts)\b(.*?)-->/s', function ( $match ) {
            $is_self_closing = (bool) preg_match( '/\/\s*$/', trim( $match[2] ) );
            $json_attributes = preg_replace( '/\s*\/\s*$/', '', trim( $match[2] ) );
            $attributes = '' === $json_attributes ? array() : json_decode( $json_attributes, true );
            if ( ! is_array( $attributes ) ) {
                return $match[0];
            }

            if ( 'query' === $match[1] ) {
                if ( ! isset( $attributes['query'] ) || ! is_array( $attributes['query'] ) ) {
                    $attributes['query'] = array();
                }
                $attributes['query']['perPage'] = 3;
            } else {
                $attributes['postsToShow'] = 3;
            }

            $json = wp_json_encode( $attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            if ( false === $json ) {
                return $match[0];
            }
            return '<!-- wp:' . $match[1] . ' ' . $json . ( $is_self_closing ? ' /' : '' ) . ' -->';
        }, $pattern_content );

        return $pattern_content;
    }

    /* ---------- HTML -> Blöcke ---------- */

    private function clean_html( $html ) {
        // Platzhalter wie [[posts limit=4]] oder [[unsubscribe_url]] entfernen.
        $html = preg_replace( '/\[\[[^\]]*\]\]/u', '', $html );
        // HTML-Kommentare (Header/Footer-Marker, Noptin-Blockkommentare).
        $html = preg_replace( '/<!--.*?-->/s', '', $html );
        // Footer-Div mit Adresse (beginnt mit "©").
        $html = preg_replace( '/<div[^>]*>\s*©.*?<\/div>/su', '', $html );
        // Äußeren Header-Div entfernen (Inhalt behalten).
        $html = preg_replace( '/^\s*<div[^>]*>/i', '', $html );
        $html = preg_replace( '/<\/div>\s*$/i', '', $html );
        // <hr> in Listenpunkten aus dem <li> herausziehen.
        $html = preg_replace_callback( '/<li>(.*?)<\/li>/s', function ( $m ) {
            $inner = preg_replace( '/<hr\s*\/?>/i', '', $m[1] );
            return '<li>' . $inner . '</li>';
        }, $html );
        // Lose Text-Teile nach <hr /> (z. B. "Und sonst?") in Absätze bringen.
        $html = preg_replace( '/<hr\s*\/?>\s*(<strong>.*)$/is', '<hr />' . "\n" . '<p>$1</p>', $html );
        return trim( $html );
    }

    private function html_to_blocks( $html ) {
        $html = trim( $html );
        if ( '' === $html ) {
            return '';
        }

        $allowed = wp_kses_allowed_html( 'post' );
        $html    = wp_kses( $html, $allowed );

        $dom = new DOMDocument();
        libxml_use_internal_errors( true );
        $dom->loadHTML( '<?xml encoding="UTF-8"><div id="hr-root">' . $html . '</div>' );
        libxml_clear_errors();

        $root = $dom->getElementById( 'hr-root' );
        if ( ! $root ) {
            return '';
        }

        $out = array();
        foreach ( $root->childNodes as $node ) {
            $block = $this->node_to_block( $node, $dom );
            if ( '' !== $block ) {
                $out[] = $block;
            }
        }
        return implode( "\n\n", $out );
    }

    private function inner( DOMNode $node, DOMDocument $dom ) {
        $s = '';
        foreach ( $node->childNodes as $c ) {
            $s .= $dom->saveHTML( $c );
        }
        return trim( $s );
    }

    private function node_to_block( DOMNode $node, DOMDocument $dom ) {
        if ( XML_TEXT_NODE === $node->nodeType ) {
            $t = trim( $node->textContent );
            return '' === $t ? '' : "<!-- wp:paragraph -->\n<p>" . esc_html( $t ) . "</p>\n<!-- /wp:paragraph -->";
        }
        if ( XML_ELEMENT_NODE !== $node->nodeType ) {
            return '';
        }

        $tag = strtolower( $node->nodeName );

        if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
            $inner = $this->inner( $node, $dom );
            $level = (int) $m[1];
            $attr  = 2 === $level ? '' : ' {"level":' . $level . '}';
            return "<!-- wp:heading{$attr} -->\n<h{$level} class=\"wp-block-heading\">{$inner}</h{$level}>\n<!-- /wp:heading -->";
        }

        if ( 'p' === $tag ) {
            $inner = $this->inner( $node, $dom );
            if ( '' === trim( wp_strip_all_tags( $inner ) ) ) {
                return '';
            }
            return "<!-- wp:paragraph -->\n<p>{$inner}</p>\n<!-- /wp:paragraph -->";
        }

        if ( 'ul' === $tag || 'ol' === $tag ) {
            $ordered = 'ol' === $tag;
            $items   = '';
            foreach ( $node->childNodes as $li ) {
                if ( XML_ELEMENT_NODE === $li->nodeType && 'li' === strtolower( $li->nodeName ) ) {
                    $items .= "<!-- wp:list-item -->\n<li>" . $this->inner( $li, $dom ) . "</li>\n<!-- /wp:list-item -->\n";
                }
            }
            if ( '' === $items ) {
                return '';
            }
            $attr = $ordered ? ' {"ordered":true}' : '';
            return "<!-- wp:list{$attr} -->\n<{$tag} class=\"wp-block-list\">\n{$items}</{$tag}>\n<!-- /wp:list -->";
        }

        if ( 'hr' === $tag ) {
            return "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->";
        }

        if ( 'br' === $tag ) {
            return '';
        }

        $raw = trim( $dom->saveHTML( $node ) );
        return '' === $raw ? '' : "<!-- wp:html -->\n{$raw}\n<!-- /wp:html -->";
    }
}

new HR_Newsletter_HTML_To_Post();