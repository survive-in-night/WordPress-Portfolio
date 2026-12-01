<?php
// Run with wp eval-file after activating the theme.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
$existing = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_forma_demo', 'meta_value' => '1', 'numberposts' => 1 ) );
if ( $existing ) {
    $id = $existing[0]->ID;
} else {
    $theme = get_stylesheet_directory_uri();
    $source = getenv( 'FORMA_SOURCE_URL' ) ?: $theme . '/assets/forma-source.zip';
    $content = str_replace( array( '{{theme}}', '{{source}}' ), array( esc_url( $theme ), esc_url( $source ) ), file_get_contents( __DIR__ . '/content.html' ) );
    $id = wp_insert_post( wp_slash( array( 'post_title' => 'Разработка лендингов на WordPress', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => $content, 'meta_input' => array( '_forma_demo' => '1' ) ) ), true );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
}
if ( ! get_option( 'page_on_front' ) ) {
    update_option( 'page_on_front', $id );
    update_option( 'show_on_front', 'page' );
}
WP_CLI::success( 'Demo page ' . $id );

$theme = get_stylesheet_directory_uri();
$urls = array(
    '{{theme}}' => esc_url( $theme ),
    '{{source}}' => esc_url( getenv( 'FORMA_SOURCE_URL' ) ?: $theme . '/assets/forma-source.zip' ),
);
$pages = array( 'variants' => 'Три версии', 'afisha' => 'Афиша', 'lab' => 'Лаборатория', 'journal' => 'Журнал' );
foreach ( $pages as $slug => $title ) {
    $urls[ '{{' . $slug . '}}' ] = esc_url( home_url( '/' . $slug . '/' ) );
}
foreach ( $pages as $slug => $title ) {
    $page = get_page_by_path( $slug );
    if ( $page ) {
        if ( get_post_meta( $page->ID, '_forma_variant', true ) !== $slug ) {
            WP_CLI::error( 'Page slug already in use: ' . $slug );
        }
        continue;
    }
    $markup = file_get_contents( __DIR__ . '/layouts/' . $slug . '.html' );
    $result = wp_insert_post( wp_slash( array(
        'post_title' => $title, 'post_name' => $slug, 'post_type' => 'page',
        'post_status' => 'publish', 'post_content' => strtr( $markup, $urls ),
        'meta_input' => array( '_forma_variant' => $slug ),
    ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
if ( ! get_option( 'permalink_structure' ) ) {
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure( '/%postname%/' );
    flush_rewrite_rules();
}

