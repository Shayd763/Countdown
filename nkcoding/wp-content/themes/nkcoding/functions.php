<?php
/**
 * NK Coding theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'NKT_VERSION', '1.0.0' );

/* Fallbacks so the theme never fatals if the core plugin is deactivated. */
if ( ! function_exists( 'nkc_icon' ) ) {
	function nkc_icon() {
		return '';
	}
	function nkc_setting( $k, $d = '' ) {
		return 'business_name' === $k ? get_bloginfo( 'name' ) : $d;
	}
	function nkc_tel() {
		return '';
	}
	function nkc_whatsapp_url() {
		return '';
	}
	function nkc_breadcrumbs() {
		return array();
	}
}

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'nkcoding', get_template_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 280, 'flex-height' => true, 'flex-width' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/editor.css' );
		add_theme_support( 'woocommerce', array( 'product_grid' => array( 'default_columns' => 3 ) ) );
		remove_theme_support( 'core-block-patterns' );
		register_nav_menus(
			array(
				'primary' => __( 'Main menu', 'nkcoding' ),
				'footer'  => __( 'Footer menu', 'nkcoding' ),
			)
		);
		add_image_size( 'nk-card', 640, 360, true );
	}
);

/* A UK business: mark pages as British English even on a US-English WordPress install. */
add_filter(
	'language_attributes',
	static function ( $output ) {
		return str_replace( 'lang="en-US"', 'lang="en-GB"', $output );
	}
);

/** True when pages are being rendered for the static HTML site (see nkc_is_static()). */
function nkt_static() {
	return function_exists( 'nkc_is_static' ) && nkc_is_static();
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$css = get_template_directory() . '/assets/css/main.css';
		$js  = get_template_directory() . '/assets/js/site.js';
		wp_enqueue_style( 'nkcoding', get_template_directory_uri() . '/assets/css/main.css', array(), NKT_VERSION . '.' . filemtime( $css ) );
		wp_enqueue_script( 'nkcoding', get_template_directory_uri() . '/assets/js/site.js', array(), NKT_VERSION . '.' . filemtime( $js ), array( 'in_footer' => true, 'strategy' => 'defer' ) );

		// Static site: booking and forms by WhatsApp / email. nk-config.js holds the contact details,
		// an optional form-service endpoint and optional payment links, editable after export.
		if ( nkt_static() ) {
			$sjs = get_template_directory() . '/assets/js/static.js';
			wp_enqueue_script( 'nkcoding-config', home_url( '/nk-config.js' ), array(), null, array( 'in_footer' => true ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			wp_enqueue_script( 'nkcoding-static', get_template_directory_uri() . '/assets/js/static.js', array( 'nkcoding-config' ), NKT_VERSION . '.' . filemtime( $sjs ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}

		// Block library CSS only where block content is shown.
		if ( nkt_static() || ( ! is_singular() && ! is_home() ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'classic-theme-styles' );
		}

		// WooCommerce assets only where a booking form or the shop is on screen.
		if ( class_exists( 'WooCommerce' ) ) {
			$woo_context = ! nkt_static() && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_singular( 'nk_service' ) );
			if ( ! $woo_context ) {
				foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style', 'wc-blocks-vendors-style' ) as $h ) {
					wp_dequeue_style( $h );
				}
				foreach ( array( 'wc-cart-fragments', 'woocommerce', 'wc-add-to-cart', 'sourcebuster-js', 'wc-order-attribution' ) as $h ) {
					wp_dequeue_script( $h );
				}
			}
		}
	},
	100
);

/* Woo's smallscreen sheet is replaced by our own responsive rules. */
add_filter(
	'woocommerce_enqueue_styles',
	static function ( $styles ) {
		unset( $styles['woocommerce-smallscreen'] );
		return $styles;
	}
);

/* Performance clean-up. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
add_filter( 'emoji_svg_url', '__return_false' );

/* Preconnect nothing external: system fonts, no CDNs. Theme colour for mobile browser chrome. */
add_action(
	'wp_head',
	static function () {
		echo '<meta name="theme-color" content="#f4f0e8">' . "\n";
		$base = get_template_directory_uri() . '/assets/fonts/';
		foreach ( array( 'fraunces.woff2', 'inter.woff2' ) as $f ) {
			echo '<link rel="preload" href="' . esc_url( $base . $f ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	},
	1
);

/* Body classes for layout hooks. */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_singular( 'nk_service' ) ) {
			$classes[] = 'nk-has-bookbar';
		}
		return $classes;
	}
);

/* Excerpt tidy. */
add_filter( 'excerpt_length', static fn() => 28 );
add_filter( 'excerpt_more', static fn() => '…' );

/* Woo: wrap in our container, drop the default sidebar & breadcrumbs (we render our own). */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

/* Add the cart count to the header via fragments only on Woo pages (no AJAX elsewhere). */
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		ob_start();
		nkt_cart_link();
		$fragments['a.nk-cart'] = ob_get_clean();
		return $fragments;
	}
);

function nkt_cart_link() {
	if ( nkt_static() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$count = WC()->cart->get_cart_contents_count();
	if ( ! $count && ! nkt_is_checkout_flow() ) {
		echo '<a class="nk-cart" href="' . esc_url( wc_get_cart_url() ) . '" hidden></a>';
		return;
	}
	printf(
		'<a class="nk-cart" href="%1$s" aria-label="%2$s">%3$s <span class="nk-cart__count">%4$d</span></a>',
		esc_url( wc_get_cart_url() ),
		/* translators: %d: items in basket */
		esc_attr( sprintf( _n( 'Basket: %d booking', 'Basket: %d bookings', $count, 'nkcoding' ), $count ) ),
		esc_html__( 'Basket', 'nkcoding' ),
		(int) $count
	);
}

/** Visible breadcrumb (matches BreadcrumbList schema from the plugin). */
function nkt_breadcrumbs() {
	if ( function_exists( 'yoast_breadcrumb' ) && defined( 'WPSEO_VERSION' ) && current_theme_supports( 'yoast-seo-breadcrumbs' ) ) {
		yoast_breadcrumb( '<nav class="nk-crumbs" aria-label="Breadcrumb">', '</nav>' );
		return;
	}
	$crumbs = nkc_breadcrumbs();
	if ( count( $crumbs ) < 2 ) {
		return;
	}
	echo '<nav class="nk-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'nkcoding' ) . '"><ol>';
	$last = count( $crumbs ) - 1;
	foreach ( $crumbs as $i => $c ) {
		if ( $i === $last || ! $c[1] ) {
			echo '<li><span aria-current="page">' . esc_html( $c[0] ) . '</span></li>';
		} else {
			echo '<li><a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/** Primary contact actions (used in the sticky bar, CTA bands and footer). */
function nkt_contact_actions( $context = 'band', $wa_message = '' ) {
	$tel     = nkc_tel();
	$wa      = nkc_whatsapp_url( $wa_message ?: __( 'Hi NKCoding, I have a question about my car: ', 'nkcoding' ) );
	$contact = get_page_by_path( 'contact' );
	echo '<div class="nk-actions nk-actions--' . esc_attr( $context ) . '">';
	if ( $contact && 'bar' !== $context && ! is_page( $contact->ID ) ) {
		echo '<a class="nk-btn nk-btn--primary" href="' . esc_url( get_permalink( $contact ) ) . '">' . esc_html__( 'Request a booking', 'nkcoding' ) . ' <span class="nk-arrow" aria-hidden="true">→</span></a>';
	}
	if ( $tel ) {
		echo '<a class="nk-btn nk-btn--outline nk-btn--call" href="tel:' . esc_attr( $tel ) . '">' . esc_html( 'bar' === $context ? __( 'Call', 'nkcoding' ) : sprintf( /* translators: %s phone */ __( 'Call %s', 'nkcoding' ), nkc_setting( 'phone' ) ) ) . '</a>';
	}
	if ( $wa ) {
		echo '<a class="nk-btn nk-btn--outline nk-btn--wa" href="' . esc_url( $wa ) . '" rel="noopener" target="_blank">WhatsApp</a>';
	}
	echo '</div>';
}

/** Ordered top-level terms (seeded order, then name). */
function nkt_terms( $taxonomy, $args = array() ) {
	$terms = get_terms(
		wp_parse_args(
			$args,
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'parent'     => 0,
				'meta_key'   => 'nk_order', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'    => 'meta_value_num',
				'order'      => 'ASC',
			)
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		// Terms created manually (without nk_order) still show.
		$terms = get_terms( wp_parse_args( $args, array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'parent' => 0 ) ) );
	}
	return is_wp_error( $terms ) ? array() : $terms;
}

/** Popular quick-search chips for the hero. */
function nkt_popular_searches() {
	$items = array(
		array( 'Full-screen CarPlay', 'full-screen-carplay-android-auto' ),
		array( 'CarPlay activation', 'apple-carplay-android-auto-activation' ),
		array( 'AMG menus', 'performance-menus-cluster-coding' ),
		array( 'Service history', 'digital-service-history-update' ),
		array( 'AdBlue countdown', 'adblue-countdown-scr-fault' ),
		array( 'DPF light', 'dpf-warning-light-regeneration' ),
	);
	$out = array();
	foreach ( $items as $i ) {
		$p = get_page_by_path( $i[1], OBJECT, 'nk_service' );
		if ( $p ) {
			$out[] = array( $i[0], get_permalink( $p ) );
		}
	}
	return $out;
}

/* Sticky mobile action bar + book button on service pages. */
add_action(
	'wp_footer',
	static function () {
		if ( nkt_is_checkout_flow() ) {
			return;
		}
		echo '<div class="nk-bar" role="region" aria-label="' . esc_attr__( 'Quick contact', 'nkcoding' ) . '">';
		nkt_contact_actions( 'bar' );
		if ( is_singular( 'nk_service' ) ) {
			echo '<a class="nk-btn nk-btn--primary" href="#book">' . esc_html__( 'Book', 'nkcoding' ) . '</a>';
		}
		echo '</div>';
	},
	5
);

/** Cart or checkout screen (safe without WooCommerce). */
function nkt_is_checkout_flow() {
	return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() );
}
