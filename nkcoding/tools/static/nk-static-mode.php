<?php
/**
 * Plugin Name: NK Coding static export mode
 * Description: Renders pages for the plain HTML site when a request carries the
 *              X-NK-Static header (sent by tools/export-static.mjs). Normal visitors
 *              are unaffected. Install as a must-use plugin on the WordPress copy you export from.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $_SERVER['HTTP_X_NK_STATIC'] ) ) {
	return;
}

define( 'NKC_STATIC', true );

// The export is the live site: never let "Discourage search engines" leak a noindex into it.
add_filter( 'pre_option_blog_public', static function () { return '1'; } );
add_filter( 'show_admin_bar', '__return_false' );

// Head links that only make sense on WordPress.
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
add_filter( 'wp_speculation_rules_configuration', '__return_null' );

add_action(
	'wp_enqueue_scripts',
	static function () {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style', 'brands-styles' ) as $h ) {
			wp_dequeue_style( $h );
		}
		foreach ( array( 'wc-cart-fragments', 'woocommerce', 'wc-add-to-cart', 'wc-add-to-cart-variation', 'sourcebuster-js', 'wc-order-attribution', 'jquery' ) as $h ) {
			wp_dequeue_script( $h );
		}
	},
	200
);
// WooCommerce prints inline styles and a body class script outside the enqueue system.
add_action( 'wp_head', static function () { remove_action( 'wp_head', 'wc_gallery_noscript' ); }, 0 );
remove_action( 'wp_footer', 'wc_no_js' );
add_filter( 'woocommerce_demo_store', '__return_empty_string' );

// No guides published yet: leave the empty Guides page out of the menus (and so out of the export).
add_filter(
	'wp_nav_menu_objects',
	static function ( $items ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( ! $blog || wp_count_posts()->publish > 0 ) {
			return $items;
		}
		return array_filter( $items, static function ( $i ) use ( $blog ) { return (int) $i->object_id !== $blog; } );
	}
);
