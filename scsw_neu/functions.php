<?php
/** Register the homepage pattern in a theme-named category. */
add_action( 'init', function () {
    $category = 'scsw1965-child';
    register_block_pattern_category( $category, array( 'label' => __( 'SC Schwimm-Club Attendorn 1965 Child', 'scsw1965-child' ) ) );
    $pattern_file = get_theme_file_path( '/patterns/startseite.html' );
    if ( ! is_readable( $pattern_file ) ) {
        return;
    }
    $content = file_get_contents( $pattern_file );
    register_block_pattern( 'scsw1965-child/startseite', array(
        'title'       => __( 'SC Attendorn – Startseite', 'scsw1965-child' ),
        'description' => __( 'Homepage-Inhalte zum Einfügen in eine normale Seite.', 'scsw1965-child' ),
        'categories'  => array( $category ),
        'content'     => $content,
    ) );
} );
/** Load the focus halo and outline-button color exception in the front end and editor. */
add_action( 'after_setup_theme', function () {
    add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'scsw1965-child-style',
        get_stylesheet_uri(),
        array( 'ollie' ),
        wp_get_theme()->get( 'Version' )
    );
} );
