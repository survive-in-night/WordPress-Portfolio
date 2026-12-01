<?php
require_once __DIR__ . '/studies.php';
add_action( 'after_setup_theme', function () {
    add_theme_support( 'editor-styles' );
    add_editor_style( 'style.css' );
    add_editor_style( 'assets/editions.css' );
} );
add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'forma', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
    if ( get_post_meta( get_queried_object_id(), '_forma_variant', true ) ) {
        wp_enqueue_style( 'forma-editions', get_theme_file_uri( 'assets/editions.css' ), array( 'forma' ), '1.0' );
        wp_enqueue_script( 'forma-studies', get_theme_file_uri( 'assets/studies.js' ), array(), '1.0', true );
    }
} );
