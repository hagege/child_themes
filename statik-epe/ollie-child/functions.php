<?php
/** Child-theme setup: register the EPE pattern category and enqueue only the small animation exception. */
add_action( 'init', function () {
    register_block_pattern_category( 'epe', array( 'label' => __( 'Epe', 'ollie-child' ) ) );
} );
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'ollie-child-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );
