<?php
/**
 * Plugin Name:       Todo Checklist
 * Description:       Display-only checklist blocks for the WordPress editor.
 * Version:           0.4.6
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Hans-Gerd Gerhards
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       todo-checklist
 * Domain Path:       /languages
 * @author        Hans-Gerd Gerhards
 */
defined( 'ABSPATH' ) || exit;

/** Only accept explicit hex colors; empty values inherit the surrounding text color. */
function todo_checklist_safe_color( $value ) {
	return is_string( $value ) ? sanitize_hex_color( $value ) : '';
}

function todo_checklist_render_checklist( $attributes, $content, $block ) {
	$styles = array();
	$open = todo_checklist_safe_color( $attributes['openColor'] ?? '' );
	$done = todo_checklist_safe_color( $attributes['doneColor'] ?? '' );
	if ( $open ) { $styles[] = '--todo-open-color:' . $open; }
	if ( $done ) { $styles[] = '--todo-done-color:' . $done; }
	$extra = $styles ? array( 'style' => implode( ';', $styles ) . ';' ) : array();
	$wrapper = get_block_wrapper_attributes( $extra );
	return '<ul ' . $wrapper . '>' . $content . '</ul>';
}

/** Dynamic list items print saved RichText from the comment attribute and retain nested list HTML. */
function todo_checklist_render_item( $attributes, $content, $block ) {
	$checked = ! empty( $attributes['checked'] );
	$status  = $checked ? __( 'Done:', 'todo-checklist' ) : __( 'Open:', 'todo-checklist' );
	$class   = $checked ? 'is-checked' : 'is-open';
	$wrapper = get_block_wrapper_attributes( array( 'class' => $class ) );
	$text    = isset( $attributes['content'] ) ? wp_kses_post( $attributes['content'] ) : '';
	$children = $content;
	// Some saved block trees place child items directly under an item. Restore list semantics.
	if ( preg_match( '/^\s*<li\b[^>]*wp-block-todo-checklist-item/i', $children ) && ! preg_match( '/<ul\b[^>]*wp-block-todo-checklist-checklist/i', $children ) ) {
		$children = '<ul class="wp-block-todo-checklist-checklist">' . $children . '</ul>';
	}
	return '<li ' . $wrapper . '><span class="todo-checklist__visually-hidden">' . esc_html( $status ) . '</span><span class="todo-checklist__marker" aria-hidden="true"></span><span class="todo-checklist__text">' . $text . '</span>' . $children . '</li>';
}

function todo_checklist_register_blocks() {
	register_block_type( __DIR__ . '/blocks/checklist', array( 'render_callback' => 'todo_checklist_render_checklist' ) );
	register_block_type( __DIR__ . '/blocks/item', array( 'render_callback' => 'todo_checklist_render_item' ) );
	wp_set_script_translations( 'todo-checklist-checklist-editor-script', 'todo-checklist', __DIR__ . '/languages' );
	wp_set_script_translations( 'todo-checklist-item-editor-script', 'todo-checklist', __DIR__ . '/languages' );
}
add_action( 'init', 'todo_checklist_register_blocks' );
