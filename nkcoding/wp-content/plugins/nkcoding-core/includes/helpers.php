<?php
/**
 * Shared helpers used by the plugin and the NK Coding theme.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Business settings (Settings → NK Coding), with safe defaults.
 */
function nkc_setting( $key, $default = '' ) {
	static $opts = null;
	if ( null === $opts ) {
		$opts = wp_parse_args(
			(array) get_option( 'nkc_settings', array() ),
			array(
				// Contact details from the existing nkcoding.co.uk site. Change them in Settings → NK Coding.
				'business_name' => 'NKCoding',
				'legal_name'    => 'NKCoding — North Kent Coding & Diagnostics',
				'phone'         => '07722 115258',
				'whatsapp'      => '+447722115258',
				'email'         => 'shailendavdra@gmail.com',
				'street'        => '',
				'locality'      => '',
				'region'        => 'Kent',
				'postcode'      => '',
				'lat'           => '',
				'lng'           => '',
				'hours'         => '', // Not published on the current site: add yours (e.g. "Mo-Fr 08:00-18:00") in Settings → NK Coding.
				'price_range'   => '£120 per hour',
				'hourly_rate'   => '120', // Flat rate for every job except fixed-fee ones (digital service history).
				'same_as'       => '',
				'hide_address'  => '1',
				'checkout_redirect' => '1',
				'coverage_prefixes' => 'DA, ME, BR, SE, TN, CT, RM, SS, CM, IG, E, EC, N, NW, W, WC, SW, CR, KT, SM, RH, BN',
			)
		);
	}
	return isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : $default;
}

/**
 * Factory software for a marque term (term meta nk_software, "Xentry · DAS · DTS Monaco").
 * Returns a list of names.
 */
function nkc_term_software( $term ) {
	$term = get_term( $term );
	if ( ! $term || is_wp_error( $term ) ) {
		return array();
	}
	$raw = (string) get_term_meta( $term->term_id, 'nk_software', true );
	if ( '' === $raw && $term->parent ) {
		return nkc_term_software( $term->parent );
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/[·,|\n]+/u', $raw ) ) ) );
}

/** Every factory software name across all marques (de-duplicated, in marque order). */
function nkc_all_software() {
	$out   = array();
	$terms = get_terms( array( 'taxonomy' => 'nk_marque', 'hide_empty' => false, 'parent' => 0, 'meta_key' => 'nk_order', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$out = array_merge( $out, nkc_term_software( $t ) );
		}
	}
	return array_values( array_unique( $out ) );
}

/** Phone number in tel: format. */
function nkc_tel( $number = null ) {
	$number = null === $number ? nkc_setting( 'phone' ) : $number;
	$clean  = preg_replace( '/[^0-9+]/', '', (string) $number );
	if ( 0 === strpos( $clean, '0' ) ) {
		$clean = '+44' . substr( $clean, 1 );
	}
	return $clean;
}

/** WhatsApp click-to-chat URL with an optional pre-filled message. */
function nkc_whatsapp_url( $message = '' ) {
	$num = ltrim( nkc_tel( nkc_setting( 'whatsapp', nkc_setting( 'phone' ) ) ), '+' );
	if ( ! $num ) {
		return '';
	}
	$url = 'https://wa.me/' . $num;
	return $message ? $url . '?text=' . rawurlencode( $message ) : $url;
}

/** A list stored as meta (array) — always returns an array of strings. */
function nkc_meta_list( $post_id, $key ) {
	$val = get_post_meta( $post_id, $key, true );
	return is_array( $val ) ? array_values( array_filter( array_map( 'strval', $val ) ) ) : array();
}

/**
 * Everything a template needs about a service, in one array.
 */
function nkc_service( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'nk_service' !== $post->post_type ) {
		return null;
	}
	$id         = $post->ID;
	$product_id = (int) get_post_meta( $id, '_nk_product_id', true );
	$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
	$faqs       = get_post_meta( $id, '_nk_faqs', true );

	return array(
		'id'         => $id,
		'title'      => get_the_title( $id ),
		'headline'   => get_post_meta( $id, '_nk_headline', true ) ?: get_the_title( $id ),
		'summary'    => get_post_meta( $id, '_nk_summary', true ) ?: get_the_excerpt( $id ),
		'triggers'   => nkc_meta_list( $id, '_nk_triggers' ),
		'resolution' => nkc_meta_list( $id, '_nk_resolution' ),
		'caveats'    => nkc_meta_list( $id, '_nk_caveats' ),
		'prep'       => nkc_meta_list( $id, '_nk_prep' ),
		'faqs'       => is_array( $faqs ) ? $faqs : array(),
		'turnaround' => get_post_meta( $id, '_nk_turnaround', true ),
		'price_unit' => get_post_meta( $id, '_nk_price_unit', true ),
		'mode'       => get_post_meta( $id, '_nk_mode', true ),
		'icon'       => get_post_meta( $id, '_nk_icon', true ) ?: 'wrench',
		'booking'    => get_post_meta( $id, '_nk_booking', true ) ?: 'hourly',
		'requires'   => nkc_requires( $id ),
		'product'    => ( $product && 'publish' === $product->get_status() ) ? $product : null,
		'price_from' => nkc_price_from( $product, $id ),
		'url'        => get_permalink( $id ),
	);
}

/**
 * Job types. Every service says honestly what it depends on, so a simple
 * coding job is never confused with one that needs hardware, firmware,
 * manufacturer access or a repair first.
 */
function nkc_requirement_types() {
	return array(
		'coding'    => array(
			'label' => __( 'Straightforward coding', 'nkcoding' ),
			'short' => __( 'Coding only', 'nkcoding' ),
			'desc'  => __( 'A coding, adaptation or reset on hardware the car already has. Normally finished in one visit.', 'nkcoding' ),
		),
		'hardware'  => array(
			'label' => __( 'Depends on fitted hardware', 'nkcoding' ),
			'short' => __( 'Hardware dependent', 'nkcoding' ),
			'desc'  => __( 'Only possible if the right head unit, display, USB / authentication port, module or sensor is already fitted. We check this from your VIN first.', 'nkcoding' ),
		),
		'firmware'  => array(
			'label' => __( 'Depends on firmware / certificates', 'nkcoding' ),
			'short' => __( 'Firmware dependent', 'nkcoding' ),
			'desc'  => __( 'May need a software update, a feature certificate (FEC / FSC / SFD) or a manufacturer release. Newer or locked software builds sometimes can\'t be changed.', 'nkcoding' ),
		),
		'online'    => array(
			'label' => __( 'Manufacturer online access', 'nkcoding' ),
			'short' => __( 'Online access', 'nkcoding' ),
			'desc'  => __( 'Recorded or authorised through the manufacturer\'s own online system. Availability and turnaround vary by brand.', 'nkcoding' ),
		),
		'diagnosis' => array(
			'label' => __( 'Diagnosis first', 'nkcoding' ),
			'short' => __( 'Diagnosis first', 'nkcoding' ),
			'desc'  => __( 'The fault has to be found, and usually repaired, before anything is reset or adapted. Resetting a live fault only brings it back.', 'nkcoding' ),
		),
	);
}

/** The job-type keys stored on a service, in display order. */
function nkc_requires( $service_id ) {
	$raw = get_post_meta( $service_id, '_nk_requires', true );
	$raw = is_array( $raw ) ? $raw : array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) );
	return array_values( array_intersect( array_keys( nkc_requirement_types() ), $raw ) );
}

/** "From £x" figure: live WooCommerce price where linked, otherwise the stored fallback. */
function nkc_price_from( $product, $service_id = 0 ) {
	if ( $product ) {
		$price = $product->is_type( 'variable' ) ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product );
		if ( '' !== $price && null !== $price ) {
			return (float) $price;
		}
	}
	$fallback = get_post_meta( $service_id, '_nk_price_from', true );
	return '' === $fallback ? null : (float) $fallback;
}

/** The flat hourly rate (Settings → NK Coding). */
function nkc_hourly_rate() {
	$r = (float) nkc_setting( 'hourly_rate', '120' );
	return $r > 0 ? $r : 120.0;
}

/**
 * How a service is priced, in one place for cards, pages and booking panels.
 * hourly: "£120 per hour" (or "£120/hr" when $short). fixed: the fixed fee, "From £x" if it varies.
 */
function nkc_price_label( $s, $short = false ) {
	if ( 'fixed' !== ( $s['booking'] ?? 'hourly' ) ) {
		return sprintf( $short ? '%s/hr' : '%s per hour', nkc_money( nkc_hourly_rate() ) );
	}
	if ( null === $s['price_from'] ) {
		return '';
	}
	$p = $s['product'] ?? null;
	if ( $p && $p->is_type( 'variable' ) && (float) $p->get_variation_price( 'max', true ) !== (float) $s['price_from'] ) {
		return sprintf( /* translators: %s price */ __( 'From %s', 'nkcoding' ), nkc_money( $s['price_from'] ) );
	}
	return trim( nkc_money( $s['price_from'] ) . ' ' . ( $s['price_unit'] ?? '' ) );
}

function nkc_money( $amount ) {
	if ( null === $amount ) {
		return '';
	}
	$decimals = ( floor( $amount ) == $amount ) ? 0 : 2; // phpcs:ignore Universal.Operators.StrictComparisons
	return '£' . number_format_i18n( $amount, $decimals );
}

/** Primary term of a taxonomy for a post. */
function nkc_primary_term( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/** Icon for a term (term meta `nk_icon`), falling back to a sensible default. */
function nkc_term_icon( $term, $default = 'wrench' ) {
	$icon = $term ? get_term_meta( $term->term_id, 'nk_icon', true ) : '';
	return $icon ?: $default;
}

/**
 * Inline SVG icon set (stroke icons, 24×24, currentColor). Decorative by default.
 */
function nkc_icon( $name, $class = '' ) {
	$paths = array(
		'engine'     => '<path d="M4 10h2l1-2h6l1 2h3l2 2v4l-2 2h-3l-1 1H8l-1-1H5l-1-1v-6Z"/><path d="M2 12v3M9 8V6h4"/>',
		'adblue'     => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/>',
		'dpf'        => '<rect x="3" y="8" width="18" height="9" rx="2"/><path d="M7 8v9M11 8v9M15 8v9M19 12h0M6 5c1-1 2 1 3 0s2 1 3 0 2 1 3 0"/>',
		'sos'        => '<rect x="3" y="6" width="18" height="12" rx="3"/><path d="M8.5 10.2a1.5 1.5 0 0 0-2.5.8c0 1.6 2.6 1 2.6 2.6a1.5 1.5 0 0 1-2.6.6M12 10a1.6 1.6 0 0 1 1.6 1.6v.8a1.6 1.6 0 0 1-3.2 0v-.8A1.6 1.6 0 0 1 12 10ZM18 10.2a1.5 1.5 0 0 0-2.5.8c0 1.6 2.6 1 2.6 2.6a1.5 1.5 0 0 1-2.6.6"/>',
		'battery'    => '<rect x="3" y="7" width="18" height="12" rx="2"/><path d="M7 7V5M17 7V5M7 13h4M15 11v4M13 13h4"/>',
		'brake'      => '<circle cx="12" cy="12" r="6"/><path d="M4 7a10 10 0 0 0 0 10M20 7a10 10 0 0 1 0 10M10.5 15V9h2a1.75 1.75 0 0 1 0 3.5h-2"/>',
		'module'     => '<rect x="6" y="6" width="12" height="12" rx="1.5"/><path d="M9 3v3M12 3v3M15 3v3M9 18v3M12 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3"/>',
		'carplay'    => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4M10 9.5l4 1.5-4 1.5v-3Z"/>',
		'book'       => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4Z"/><path d="M5 17a3 3 0 0 1 3-3h11M9 8h6"/>',
		'gauge'      => '<path d="M4 17a8 8 0 1 1 16 0"/><path d="M12 17l4-5M8 17h0M16 17h0"/>',
		'suspension' => '<path d="M12 3v3M12 18v3M8 6h8M8 18h8M9 8l6 2-6 2 6 2-6 2"/>',
		'globe'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		'code'       => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
		'wrench'     => '<path d="M14.7 6.3a4 4 0 0 0 5 5L21 13a6 6 0 0 1-7.7 1.3L6 21.6 2.4 18 9.7 10.7A6 6 0 0 1 11 3l1.7 1.3a4 4 0 0 0 2 2Z"/>',
		'search'     => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'phone'      => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		'chat'       => '<path d="M4 20l1.5-4A8 8 0 1 1 9 19.5L4 20Z"/>',
		'calendar'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'check'      => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'alert'      => '<path d="M12 3l9.5 17h-19L12 3Z"/><path d="M12 10v4M12 17h0"/>',
		'pin'        => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
		'garage'     => '<path d="M3 21V9l9-5 9 5v12"/><path d="M7 21v-8h10v8M7 16h10"/>',
		'van'        => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'cart'       => '<path d="M3 4h2l2.4 11h10.2L20 8H6.2"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
		'menu'       => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'      => '<path d="M6 6l12 12M18 6L6 18"/>',
		'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'shield'     => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3Z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'key'        => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
		'light'      => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
	);
	$d = $paths[ $name ] ?? $paths['wrench'];
	return '<svg class="nk-icon ' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/**
 * Breadcrumb trail as [ [label, url], ... ] for the current request.
 * Used by both the visible breadcrumb and BreadcrumbList schema so they always match.
 */
function nkc_breadcrumbs() {
	$crumbs = array( array( __( 'Home', 'nkcoding' ), home_url( '/' ) ) );
	$hub    = get_post_type_archive_link( 'nk_service' );

	if ( is_singular( 'nk_service' ) ) {
		$crumbs[] = array( __( 'Find a fix', 'nkcoding' ), $hub );
		$cat      = nkc_primary_term( get_the_ID(), 'nk_category' );
		if ( $cat ) {
			$crumbs[] = array( $cat->name, get_term_link( $cat ) );
		}
		$crumbs[] = array( get_post_meta( get_the_ID(), '_nk_short', true ) ?: get_the_title(), get_permalink() );
	} elseif ( is_post_type_archive( 'nk_service' ) ) {
		$crumbs[] = array( __( 'Find a fix', 'nkcoding' ), $hub );
	} elseif ( is_tax() ) {
		$term = get_queried_object();
		$tax  = get_taxonomy( $term->taxonomy );
		$hubs = array(
			'nk_marque' => get_page_by_path( 'marques' ),
			'nk_system' => get_page_by_path( 'marques' ),
			'nk_area'   => get_page_by_path( 'areas-we-cover' ),
		);
		if ( ! empty( $hubs[ $term->taxonomy ] ) ) {
			$crumbs[] = array( get_the_title( $hubs[ $term->taxonomy ] ), get_permalink( $hubs[ $term->taxonomy ] ) );
		} elseif ( $tax && in_array( 'nk_service', (array) $tax->object_type, true ) ) {
			$crumbs[] = array( __( 'Find a fix', 'nkcoding' ), $hub );
		}
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $anc_id ) {
			$anc      = get_term( $anc_id, $term->taxonomy );
			$crumbs[] = array( $anc->name, get_term_link( $anc ) );
		}
		$crumbs[] = array( $term->name, get_term_link( $term ) );
	} elseif ( is_page() && ! is_front_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $anc ) {
			$crumbs[] = array( get_the_title( $anc ), get_permalink( $anc ) );
		}
		$crumbs[] = array( get_the_title(), get_permalink() );
	} elseif ( is_search() ) {
		$crumbs[] = array( sprintf( /* translators: %s search */ __( 'Search: %s', 'nkcoding' ), get_search_query() ), '' );
	} elseif ( is_singular() ) {
		$crumbs[] = array( get_the_title(), get_permalink() );
	}
	return apply_filters( 'nkc_breadcrumbs', $crumbs );
}

/** True when a dedicated SEO plugin is active (we then leave titles/meta/OG to it). */
function nkc_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Static-export mode: pages are rendered for a plain HTML site (tools/export-static.mjs),
 * so booking and forms go by WhatsApp / email / form service instead of WooCommerce
 * and admin-post. Enabled by defining NKC_STATIC (see tools/static/nk-static-mode.php).
 */
function nkc_is_static() {
	return (bool) apply_filters( 'nkc_static', defined( 'NKC_STATIC' ) && NKC_STATIC );
}

