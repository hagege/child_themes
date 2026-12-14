<?php
/**
 * Plugin Name: Add footer with infos
 * Description: Adds configurable footer links and photo credits to posts and supported event content.
 * Version: 0.6.2
 * Author: Hans-Gerd Gerhards
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: add-footer-with-infos
 * Domain Path: /languages
 *
 * @package AddFooterWithInfos
 */

/**
 * Add Footer With Infos is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * Add Footer With Infos is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Add Footer With Infos. If not, see
 * <https://www.gnu.org/licenses/old-licenses/gpl-2.0.html>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Plugin version. */
define( 'AFWI_VERSION', '0.6' );

/**
 * Return the event post types supported by this installation.
 *
 * @return string[] Existing and filter-approved post type names.
 */
function afwi_event_post_types() {
	$candidates = array( 'eventward_event', 'eventward', 'event', 'events', 'tribe_events' );
	$available  = array();

	foreach ( $candidates as $post_type ) {
		if ( post_type_exists( $post_type ) ) {
			$available[] = $post_type;
		}
	}

	/**
	 * Filters the event post types used by the plugin.
	 *
	 * @param string[] $available Existing candidate event post types.
	 */
	$filtered = apply_filters( 'afwi_event_post_types', $available );
	if ( ! is_array( $filtered ) ) {
		return array();
	}

	return array_values(
		array_filter(
			array_unique( $filtered ),
			function ( $post_type ) {
				return is_string( $post_type ) && post_type_exists( $post_type );
			}
		)
	);
}

/**
 * Return the Eventward category taxonomy, if registered and available.
 *
 * @return string Registered taxonomy name, or an empty string.
 */
function afwi_event_taxonomy() {
	$taxonomy = 'eventward_category';

	/** Filters the taxonomy used to build event-category links. */
	$taxonomy = apply_filters( 'afwi_event_taxonomy', $taxonomy );

	return is_string( $taxonomy ) && taxonomy_exists( $taxonomy ) ? $taxonomy : '';
}

/**
 * Return an item's string value without assuming stored metadata is a string.
 *
 * @param mixed $value Candidate value.
 * @return string String value, or an empty string.
 */
function afwi_string_value( $value ) {
	return is_string( $value ) || is_numeric( $value ) ? trim( (string) $value ) : '';
}

/**
 * Read current post metadata, falling back to the prior plugin's key.
 *
 * @param int    $post_id   Post ID.
 * @param string $meta_key  Current metadata key.
 * @param string $old_key   Legacy metadata key.
 * @return string Metadata value.
 */
function afwi_get_post_meta_compat( $post_id, $meta_key, $old_key ) {
	$value = get_post_meta( $post_id, $meta_key, true );
	if ( '' === afwi_string_value( $value ) ) {
		$value = get_post_meta( $post_id, $old_key, true );
	}

	return afwi_string_value( $value );
}

/**
 * Get the configured default metabox context.
 *
 * @return string Either `side` or `normal`.
 */
function afwi_default_metabox_context() {
	$context = 'side';
	if ( defined( 'FUSS_METABOX_CONTEXT' ) ) {
		$context = FUSS_METABOX_CONTEXT;
	}

	/** Filters the default placement of the metabox. */
	$context = apply_filters( 'afwi_default_metabox_context', $context );

	return in_array( $context, array( 'side', 'normal' ), true ) ? $context : 'side';
}

/**
 * Return the current user's saved metabox placement, with legacy fallback.
 *
 * @return string Either `side` or `normal`.
 */
function afwi_get_metabox_context() {
	$default = afwi_default_metabox_context();
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return $default;
	}

	$context = get_user_meta( $user_id, 'afwi_metabox_context', true );
	if ( ! in_array( $context, array( 'side', 'normal' ), true ) ) {
		$context = get_user_meta( $user_id, 'fuss_metabox_context', true );
	}

	return in_array( $context, array( 'side', 'normal' ), true ) ? $context : $default;
}

/**
 * Remove this plugin's metabox from persisted user layout arrays.
 *
 * @param int $user_id User ID.
 * @return void
 */
function afwi_reset_metabox_layout( $user_id ) {
	$post_types   = afwi_event_post_types();
	$post_types[] = 'post';

	foreach ( array_unique( $post_types ) as $post_type ) {
		$order = get_user_meta( $user_id, 'meta-box-order_' . $post_type, true );
		if ( is_array( $order ) ) {
			foreach ( $order as $context => $ids ) {
				if ( ! is_string( $ids ) || '' === $ids ) {
					continue;
				}
				$ids = array_map( 'trim', explode( ',', $ids ) );
				$ids = array_diff( $ids, array( 'afwi_metabox', 'fuss_metabox' ) );
				$order[ $context ] = implode( ',', $ids );
			}
			update_user_meta( $user_id, 'meta-box-order_' . $post_type, $order );
		}

		foreach ( array( 'closedpostboxes_', 'metaboxhidden_' ) as $prefix ) {
			$key   = $prefix . $post_type;
			$value = get_user_meta( $user_id, $key, true );
			if ( is_array( $value ) ) {
				$value = array_diff( $value, array( 'afwi_metabox', 'fuss_metabox' ) );
				update_user_meta( $user_id, $key, array_values( $value ) );
			}
		}
	}
}

/**
 * Register the legacy shortcode without removing another plugin's registration.
 *
 * @return void
 */
function afwi_register_shortcode() {
	add_shortcode( 'fuss', 'afwi_shortcode_handler' );
}
add_action( 'init', 'afwi_register_shortcode', 99 );

/**
 * Build a safe same-site tag archive URL from a slug or legacy path.
 *
 * @param mixed $raw Supplied internal path or URL.
 * @return string Internal URL, or an empty string for invalid input.
 */
function afwi_build_internal_url( $raw ) {
	$raw = afwi_string_value( $raw );
	if ( '' === $raw ) {
		return '';
	}

	$path = wp_parse_url( $raw, PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		$path = $raw;
	}
	$path = trim( $path, '/' );
	$segments = explode( '/', $path );
	if ( 'tag' !== strtolower( $segments[0] ) ) {
		if ( 1 !== count( $segments ) ) {
			return '';
		}
		array_unshift( $segments, 'tag' );
	}

	$clean_segments = array();
	foreach ( $segments as $segment ) {
		$segment = rawurldecode( $segment );
		if ( '' === $segment || '.' === $segment || '..' === $segment ) {
			return '';
		}
		$clean_segments[] = 'tag' === strtolower( $segment ) ? 'tag' : sanitize_title( $segment );
	}
	if ( count( $clean_segments ) < 2 || in_array( '', $clean_segments, true ) ) {
		return '';
	}

	return home_url( '/' . implode( '/', $clean_segments ) . '/' );
}

/**
 * Return event category display data and an overview URL.
 *
 * @param mixed $value Term slug, name, or category path.
 * @return array{name:string,url:string} Category name and URL, or empty values.
 */
function afwi_get_category_data( $value ) {
	$result   = array( 'name' => '', 'url' => '' );
	$value    = afwi_string_value( $value );
	$taxonomy = afwi_event_taxonomy();
	if ( '' === $value || '' === $taxonomy ) {
		return $result;
	}

	if ( false !== strpos( $value, '/' ) ) {
		$segments = array_values( array_filter( explode( '/', trim( $value, '/' ) ), 'strlen' ) );
		$value    = (string) end( $segments );
	}
	$slug = sanitize_title( $value );
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) {
		$term = get_term_by( 'name', $value, $taxonomy );
	}
	if ( ! $term || is_wp_error( $term ) ) {
		return $result;
	}

	$overview_path = apply_filters( 'afwi_events_overview_path', 'events' );
	// apply_filters_deprecated() continues to invoke the legacy hook on supported WordPress versions.
	$overview_path = apply_filters_deprecated( 'fuss_events_overview_path', array( $overview_path ), '0.6.0', 'afwi_events_overview_path' );
	$overview_path = is_string( $overview_path ) ? trim( $overview_path, '/' ) : 'events';
	$overview_path = implode( '/', array_filter( array_map( 'sanitize_title', explode( '/', $overview_path ) ), 'strlen' ) );
	if ( '' === $overview_path ) {
		$overview_path = 'events';
	}

	$query_args = array(
		'ew_view' => 'photo',
		'ew_cat'  => $term->slug,
	);
	/** Filters the query args appended to an event category link. */
	$query_args = apply_filters( 'afwi_event_query_args', $query_args, $term, $taxonomy );
	if ( ! is_array( $query_args ) ) {
		$query_args = array();
	}

	$result['name'] = $term->name;
	$result['url']  = add_query_arg( $query_args, home_url( '/' . $overview_path . '/' ) );
	return $result;
}

/**
 * Resolve a post ID safely for shortcode use both inside and outside a loop.
 *
 * @return int Post ID, or zero when no post can be resolved.
 */
function afwi_shortcode_post_id() {
	global $post;
	if ( $post instanceof WP_Post ) {
		return absint( $post->ID );
	}
	$post_id = get_the_ID();
	if ( $post_id ) {
		return absint( $post_id );
	}
	return absint( get_queried_object_id() );
}

/**
 * Render the backward-compatible [fuss] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string Safe footer markup.
 */
function afwi_shortcode_handler( $atts ) {
	$atts = shortcode_atts(
		array(
			'link' => '',
			'il'   => '',
			'vl'   => '',
		),
		is_array( $atts ) ? $atts : array(),
		'fuss'
	);
	$post_id = afwi_shortcode_post_id();

	$link = $post_id ? afwi_get_post_meta_compat( $post_id, '_afwi_link', '_fuss_link' ) : '';
	$il   = $post_id ? afwi_get_post_meta_compat( $post_id, '_afwi_il', '_fuss_il' ) : '';
	$vl   = $post_id ? afwi_get_post_meta_compat( $post_id, '_afwi_vl', '_fuss_vl' ) : '';
	$link = '' !== $link ? $link : afwi_string_value( $atts['link'] );
	$il   = '' !== $il ? $il : afwi_string_value( $atts['il'] );
	$vl   = '' !== $vl ? $vl : afwi_string_value( $atts['vl'] );

	$output = '';
	$thumbnail_id = $post_id ? get_post_thumbnail_id( $post_id ) : 0;
	$alt_text     = $thumbnail_id ? afwi_string_value( get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ) : '';
	$post_type    = $post_id ? get_post_type( $post_id ) : '';
	$event_types  = afwi_event_post_types();
	$show_default_credit = $post_id && in_array( $post_type, $event_types, true );
	/** Allows default photo credit on plain posts without a featured image. */
	$show_default_credit = (bool) apply_filters( 'afwi_default_photo_credit', $show_default_credit, $post_id, $post_type );

	if ( $thumbnail_id || $show_default_credit ) {
		if ( '' === $alt_text ) {
			$alt_text = __( 'Photo: event organizer', 'add-footer-with-infos' );
		} elseif ( ! preg_match( '/(photo|foto|grafik|graphics|copyright|©|image|bild|credit)\s*:/iu', $alt_text ) ) {
			$alt_text .= ' | ' . __( 'Photo: event organizer', 'add-footer-with-infos' );
		}
		$output .= '<p class="afwi-photo-info"><span class="afwi-notice">' . esc_html__( 'More information about the photo:', 'add-footer-with-infos' ) . '</span><br>' . esc_html( $alt_text ) . '</p>';
	}

	$external_url = esc_url( $link, array( 'http', 'https' ) );
	if ( '' !== $external_url ) {
		$output .= '<p class="afwi-link"><a href="' . $external_url . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'More information on the following website', 'add-footer-with-infos' ) . '</a></p>';
	}

	$internal_url = afwi_build_internal_url( $il );
	if ( '' !== $internal_url ) {
		$output .= '<p class="afwi-internal-link"><a href="' . esc_url( $internal_url ) . '">' . esc_html__( 'More posts about this topic', 'add-footer-with-infos' ) . '</a></p>';
	}

	if ( '' !== $vl ) {
		$category = afwi_get_category_data( $vl );
		if ( '' !== $category['url'] ) {
			/* translators: %s: event category name. */
			$category_template = __( 'More events: %s', 'add-footer-with-infos' );
			$category_label    = sprintf( $category_template, $category['name'] );
			$output .= '<p class="afwi-event-link"><a href="' . esc_url( $category['url'] ) . '">' . esc_html( $category_label ) . '</a></p>';
		}
	}

	if ( '' === $output ) {
		return '';
	}

	$marker = $post_id ? '<!-- afwi-footer-' . absint( $post_id ) . ' -->' : '<!-- afwi-footer -->';
	return $marker . '<div class="afwi-footer fuss-bereich">' . $output . '</div>';
}

/**
 * Append configured footer output to eligible singular content.
 *
 * @param string $content Post content.
 * @return string Updated content.
 */
function afwi_auto_append( $content ) {
	if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return $content;
	}
	$post_types   = afwi_event_post_types();
	$post_types[] = 'post';
	if ( ! in_array( get_post_type( $post_id ), $post_types, true ) ) {
		return $content;
	}
	if ( has_shortcode( $content, 'fuss' ) || false !== strpos( $content, '<!-- afwi-footer' ) ) {
		return $content;
	}

	$has_meta = afwi_get_post_meta_compat( $post_id, '_afwi_link', '_fuss_link' )
		|| afwi_get_post_meta_compat( $post_id, '_afwi_il', '_fuss_il' )
		|| afwi_get_post_meta_compat( $post_id, '_afwi_vl', '_fuss_vl' );
	if ( ! $has_meta ) {
		return $content;
	}

	return $content . afwi_shortcode_handler( array() );
}
add_filter( 'the_content', 'afwi_auto_append', 99 );

/**
 * Register the plugin's post meta with WordPress.
 *
 * @return void
 */
function afwi_register_post_meta() {
	$post_types   = afwi_event_post_types();
	$post_types[] = 'post';
	$definitions  = array(
		'_afwi_link' => 'afwi_sanitize_external_url',
		'_afwi_il'   => 'afwi_sanitize_internal_path',
		'_afwi_vl'   => 'sanitize_title',
	);
	foreach ( array_unique( $post_types ) as $post_type ) {
		foreach ( $definitions as $meta_key => $sanitize_callback ) {
			register_post_meta(
				$post_type,
				$meta_key,
				array(
					'type'              => 'string',
					'single'            => true,
					'sanitize_callback' => $sanitize_callback,
					'auth_callback'     => 'afwi_meta_auth_callback',
					'show_in_rest'      => false,
				)
			);
		}
	}
}
add_action( 'init', 'afwi_register_post_meta', 20 );

/**
 * Sanitize an external URL, permitting only HTTP and HTTPS.
 *
 * @param mixed $value Candidate URL.
 * @return string Sanitized URL, or an empty string.
 */
function afwi_sanitize_external_url( $value ) {
	$value = afwi_string_value( $value );
	$url   = esc_url_raw( $value, array( 'http', 'https' ) );
	$parts = wp_parse_url( $url );
	return is_array( $parts ) && isset( $parts['scheme'] ) && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ? $url : '';
}

/**
 * Sanitize a stored tag path.
 *
 * @param mixed $value Candidate path.
 * @return string Sanitized path.
 */
function afwi_sanitize_internal_path( $value ) {
	$url = afwi_build_internal_url( $value );
	if ( '' === $url ) {
		return '';
	}
	$path = wp_parse_url( $url, PHP_URL_PATH );
	return is_string( $path ) ? trim( $path, '/' ) . '/' : '';
}

/**
 * Authorize access to this plugin's registered post metadata.
 *
 * @param bool   $allowed Existing capability result.
 * @param string $meta_key Metadata key.
 * @param int    $post_id  Post ID.
 * @return bool Capability result.
 */
function afwi_meta_auth_callback( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Register the footer metabox for posts and supported event types.
 *
 * @return void
 */
function afwi_add_metabox() {
	$post_types   = afwi_event_post_types();
	$post_types[] = 'post';
	foreach ( array_unique( $post_types ) as $post_type ) {
		add_meta_box( 'afwi_metabox', esc_html__( 'Footer links', 'add-footer-with-infos' ), 'afwi_render_metabox', $post_type, afwi_get_metabox_context(), 'default' );
	}
}
add_action( 'add_meta_boxes', 'afwi_add_metabox' );

/**
 * Render the footer settings metabox.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function afwi_render_metabox( $post ) {
	wp_nonce_field( 'afwi_save_metabox', 'afwi_metabox_nonce' );
	$link = afwi_get_post_meta_compat( $post->ID, '_afwi_link', '_fuss_link' );
	$il   = afwi_get_post_meta_compat( $post->ID, '_afwi_il', '_fuss_il' );
	$vl   = afwi_get_post_meta_compat( $post->ID, '_afwi_vl', '_fuss_vl' );
	$taxonomy = afwi_event_taxonomy();
	$terms    = $taxonomy ? get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) : array();
	$tags     = get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );

	$il_slug = '';
	$il_path = wp_parse_url( $il, PHP_URL_PATH );
	if ( ! is_string( $il_path ) || '' === $il_path ) {
		$il_path = $il;
	}
	$il_path = trim( $il_path, '/' );
	if ( preg_match( '#^tag/([^/]+)$#i', $il_path, $matches ) ) {
		$il_slug = sanitize_title( $matches[1] );
	} elseif ( '' !== $il_path && false === strpos( $il_path, '/' ) ) {
		$il_slug = sanitize_title( $il_path );
	}

	$current_context = afwi_get_metabox_context();
	$target_context  = 'side' === $current_context ? 'normal' : 'side';
	$switch_url      = wp_nonce_url(
		add_query_arg(
			array(
				'afwi_set_context' => $target_context,
				'post'             => $post->ID,
				'action'           => 'edit',
			),
			admin_url( 'post.php' )
		),
		'afwi_set_context_' . $post->ID
	);
	$switch_label = 'normal' === $target_context ? __( 'Move box below the editor', 'add-footer-with-infos' ) : __( 'Move box to the sidebar', 'add-footer-with-infos' );
	?>
	<p class="afwi-switch"><a href="<?php echo esc_url( $switch_url ); ?>" class="button button-small"><?php echo esc_html( $switch_label ); ?></a></p>
	<p class="description afwi-reload-note"><?php echo esc_html__( 'Changing the position reloads the editor. Save your work first; unsaved Gutenberg changes may be lost.', 'add-footer-with-infos' ); ?></p>
	<p>
		<label for="afwi_link"><strong><?php echo esc_html__( 'External link', 'add-footer-with-infos' ); ?></strong></label><br>
		<input type="url" id="afwi_link" name="afwi_link" value="<?php echo esc_attr( $link ); ?>" class="widefat" placeholder="<?php echo esc_attr__( 'https://www.example.com', 'add-footer-with-infos' ); ?>">
		<span class="description afwi-field-description"><?php echo esc_html__( 'Displayed as “More information on the following website”.', 'add-footer-with-infos' ); ?></span>
	</p>
	<p>
		<label for="afwi_il"><strong><?php echo esc_html__( 'Tag - internal link (il)', 'add-footer-with-infos' ); ?></strong></label><br>
		<select id="afwi_il" name="afwi_il" class="widefat">
			<option value=""><?php echo esc_html__( '— none —', 'add-footer-with-infos' ); ?></option>
			<?php if ( ! is_wp_error( $tags ) ) : ?>
				<?php foreach ( $tags as $tag ) : ?>
					<option value="<?php echo esc_attr( $tag->slug ); ?>" <?php selected( $il_slug, $tag->slug ); ?>><?php echo esc_html( $tag->name ); ?></option>
				<?php endforeach; ?>
			<?php endif; ?>
		</select>
		<span class="description afwi-field-description"><?php echo esc_html__( 'Links to the tag page, e.g. tag/exhibition/. The domain is adjusted automatically.', 'add-footer-with-infos' ); ?></span>
	</p>
	<p>
		<label for="afwi_vl"><strong><?php echo esc_html__( 'Event category (vl)', 'add-footer-with-infos' ); ?></strong></label><br>
		<?php if ( $taxonomy ) : ?>
			<select id="afwi_vl" name="afwi_vl" class="widefat">
				<option value=""><?php echo esc_html__( '— none —', 'add-footer-with-infos' ); ?></option>
				<?php if ( ! is_wp_error( $terms ) ) : ?>
					<?php foreach ( $terms as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $vl, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				<?php endif; ?>
			</select>
			<span class="description afwi-field-description"><?php echo esc_html__( 'Taxonomy:', 'add-footer-with-infos' ); ?> <code><?php echo esc_html( $taxonomy ); ?></code></span>
		<?php else : ?>
			<p class="description afwi-taxonomy-warning"><?php echo esc_html__( 'The configured event taxonomy is not registered. Event-category links are unavailable.', 'add-footer-with-infos' ); ?></p>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * Save metabox data after validating request, post type, and values.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function afwi_save_metabox( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, array_merge( array( 'post' ), afwi_event_post_types() ), true ) ) {
		return;
	}
	if ( ! isset( $_POST['afwi_metabox_nonce'] ) || ! is_string( $_POST['afwi_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['afwi_metabox_nonce'] ) ), 'afwi_save_metabox' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$fields = array(
		'_afwi_link' => isset( $_POST['afwi_link'] ) && is_string( $_POST['afwi_link'] ) ? afwi_sanitize_external_url( esc_url_raw( wp_unslash( $_POST['afwi_link'] ), array( 'http', 'https' ) ) ) : '',
	);
	foreach ( $fields as $meta_key => $value ) {
		if ( '' !== $value ) {
			update_post_meta( $post_id, $meta_key, $value );
		} else {
			delete_post_meta( $post_id, $meta_key );
			if ( '_afwi_link' === $meta_key ) {
				delete_post_meta( $post_id, '_fuss_link' );
			}
		}
	}

	$il_slug = isset( $_POST['afwi_il'] ) && is_string( $_POST['afwi_il'] ) ? sanitize_title( wp_unslash( $_POST['afwi_il'] ) ) : '';
	if ( '' !== $il_slug && term_exists( $il_slug, 'post_tag' ) ) {
		update_post_meta( $post_id, '_afwi_il', 'tag/' . $il_slug . '/' );
	} else {
		delete_post_meta( $post_id, '_afwi_il' );
		delete_post_meta( $post_id, '_fuss_il' );
	}

	$taxonomy = afwi_event_taxonomy();
	if ( isset( $_POST['afwi_vl'] ) && is_string( $_POST['afwi_vl'] ) ) {
		$vl_slug = sanitize_title( wp_unslash( $_POST['afwi_vl'] ) );
		if ( $taxonomy && '' !== $vl_slug && term_exists( $vl_slug, $taxonomy ) ) {
			update_post_meta( $post_id, '_afwi_vl', $vl_slug );
		} else {
			delete_post_meta( $post_id, '_afwi_vl' );
			delete_post_meta( $post_id, '_fuss_vl' );
		}
	}
}
add_action( 'save_post', 'afwi_save_metabox' );

/**
 * Handle the nonce-protected metabox-position switch on post.php only.
 *
 * @return void
 */
function afwi_handle_context_switch() {
	global $pagenow;
	if ( 'post.php' !== $pagenow || ! isset( $_GET['afwi_set_context'], $_GET['post'] ) ) {
		return;
	}
	$post_id = absint( $_GET['post'] );
	if ( ! $post_id ) {
		wp_die( esc_html__( 'Invalid post.', 'add-footer-with-infos' ) );
	}
	check_admin_referer( 'afwi_set_context_' . $post_id );

	$context = is_string( $_GET['afwi_set_context'] ) ? sanitize_text_field( wp_unslash( $_GET['afwi_set_context'] ) ) : '';
	$post    = get_post( $post_id );
	$allowed_types = array_merge( array( 'post' ), afwi_event_post_types() );
	if ( ! in_array( $context, array( 'side', 'normal' ), true ) || ! $post || ! in_array( $post->post_type, $allowed_types, true ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You are not allowed to change this metabox setting.', 'add-footer-with-infos' ) );
	}

	$user_id = get_current_user_id();
	update_user_meta( $user_id, 'afwi_metabox_context', $context );
	afwi_reset_metabox_layout( $user_id );
	$edit_link = get_edit_post_link( $post_id, 'raw' );
	if ( ! $edit_link ) {
		$edit_link = add_query_arg( array( 'post' => $post_id, 'action' => 'edit' ), admin_url( 'post.php' ) );
	}
	wp_safe_redirect( $edit_link );
	exit;
}
add_action( 'admin_init', 'afwi_handle_context_switch' );

/**
 * Render the user profile preference for metabox placement.
 *
 * @param WP_User $user User being edited.
 * @return void
 */
function afwi_profile_field( $user ) {
	$context = get_user_meta( $user->ID, 'afwi_metabox_context', true );
	if ( ! in_array( $context, array( 'side', 'normal' ), true ) ) {
		$context = get_user_meta( $user->ID, 'fuss_metabox_context', true );
	}
	if ( ! in_array( $context, array( 'side', 'normal' ), true ) ) {
		$context = afwi_default_metabox_context();
	}
	?>
	<h2><?php echo esc_html__( 'Footer plugin', 'add-footer-with-infos' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="afwi_metabox_context"><?php echo esc_html__( 'Footer metabox position', 'add-footer-with-infos' ); ?></label></th>
			<td>
				<select name="afwi_metabox_context" id="afwi_metabox_context">
					<option value="side" <?php selected( $context, 'side' ); ?>><?php echo esc_html__( 'Right in the sidebar', 'add-footer-with-infos' ); ?></option>
					<option value="normal" <?php selected( $context, 'normal' ); ?>><?php echo esc_html__( 'Below the editor', 'add-footer-with-infos' ); ?></option>
				</select>
				<p class="description"><?php echo esc_html__( 'Applies to supported events and posts.', 'add-footer-with-infos' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'afwi_profile_field' );
add_action( 'edit_user_profile', 'afwi_profile_field' );

/**
 * Save the user profile metabox placement preference.
 *
 * @param int $user_id User ID.
 * @return void
 */
function afwi_profile_field_save( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-user_' . $user_id ) ) {
		return;
	}
	if ( isset( $_POST['afwi_metabox_context'] ) && is_string( $_POST['afwi_metabox_context'] ) ) {
		$context = sanitize_text_field( wp_unslash( $_POST['afwi_metabox_context'] ) );
		if ( in_array( $context, array( 'side', 'normal' ), true ) ) {
			update_user_meta( $user_id, 'afwi_metabox_context', $context );
			afwi_reset_metabox_layout( $user_id );
		}
	}
}
add_action( 'personal_options_update', 'afwi_profile_field_save' );
add_action( 'edit_user_profile_update', 'afwi_profile_field_save' );

/**
 * Enqueue metabox styles only on supported post-edit screens.
 *
 * @param string $hook_suffix Current admin screen hook.
 * @return void
 */
function afwi_enqueue_admin_styles( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, array_merge( array( 'post' ), afwi_event_post_types() ), true ) ) {
		return;
	}
	wp_enqueue_style( 'afwi-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), AFWI_VERSION );
}
add_action( 'admin_enqueue_scripts', 'afwi_enqueue_admin_styles' );
