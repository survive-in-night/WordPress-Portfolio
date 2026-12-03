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
$pages['portfolio'] = 'survive-in-night — сайты, сервисы и устройства';
foreach ( $pages as $slug => $title ) {
    $urls[ '{{' . $slug . '}}' ] = esc_url( home_url( '/' . $slug . '/' ) );
}
foreach ( $pages as $slug => $title ) {
    $page = get_page_by_path( $slug );
    $markup = file_get_contents( __DIR__ . '/layouts/' . $slug . '.html' );
    $version = 'portfolio' === $slug ? 4 : 2;
    if ( $page ) {
        if ( get_post_meta( $page->ID, '_forma_variant', true ) !== $slug ) {
            WP_CLI::error( 'Page slug already in use: ' . $slug );
        }
        if ( 'variants' !== $slug && (int) get_post_meta( $page->ID, '_forma_layout_version', true ) < $version ) {
            if ( 'portfolio' === $slug && (int) get_post_meta( $page->ID, '_forma_layout_version', true ) >= 3 ) {
                // Add only the switch, preserving edits elsewhere on the live page.
                preg_match( '~<!-- wp:buttons -->.*?<!-- /wp:buttons -->~s', $markup, $button );
                $markup = $page->post_content;
                if ( ! str_contains( $markup, 'pf-motion-control' ) ) {
                    $markup = preg_replace_callback(
                        '~(<!-- wp:group [^>]*"pf-nav"[^>]*-->.*?)(</div>\s*<!-- /wp:group -->)~s',
                        static fn( $match ) => $match[1] . $button[0] . $match[2],
                        $markup, 1, $count
                    );
                    if ( ! $count ) { WP_CLI::error( 'Portfolio navigation group missing.' ); }
                }
            }
            wp_save_post_revision( $page->ID );
            $updated = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => strtr( $markup, $urls ) ) ), true );
            if ( is_wp_error( $updated ) ) { WP_CLI::error( $updated->get_error_message() ); }
            update_post_meta( $page->ID, '_forma_layout_version', $version );
        }
        continue;
    }
    $result = wp_insert_post( wp_slash( array(
        'post_title' => $title, 'post_name' => $slug, 'post_type' => 'page',
        'post_status' => 'publish', 'post_content' => strtr( $markup, $urls ),
        'meta_input' => array( '_forma_variant' => $slug, '_forma_layout_version' => $version ),
    ) ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
}
if ( ! get_option( 'forma_portfolio_installed' ) ) {
    $portfolio = get_page_by_path( 'portfolio' );
    update_option( 'page_on_front', $portfolio->ID );
    update_option( 'show_on_front', 'page' );
    update_option( 'forma_portfolio_installed', 1 );
}
if ( ! get_option( 'permalink_structure' ) ) {
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure( '/%postname%/' );
    flush_rewrite_rules();
}


if ( ! get_option( 'site_icon' ) ) {
    $icon_id = WP_CLI::runcommand(
        'media import ' . escapeshellarg( __DIR__ . '/assets/site-icon.png' ) . ' --title=Forma --porcelain',
        array( 'return' => true, 'launch' => false )
    );
    if ( ! wp_attachment_is_image( (int) $icon_id ) ) {
        WP_CLI::error( 'Failed to import the portfolio site icon.' );
    }
    update_option( 'site_icon', (int) $icon_id );
}
