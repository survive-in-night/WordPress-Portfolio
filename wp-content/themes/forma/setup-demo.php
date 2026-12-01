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
update_option( 'page_on_front', $id );
update_option( 'show_on_front', 'page' );
WP_CLI::success( 'Demo page ' . $id );

