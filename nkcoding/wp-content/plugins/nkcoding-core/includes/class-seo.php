<?php
/**
 * Lightweight on-page SEO for when no SEO plugin is installed:
 * titles, meta descriptions, Open Graph, robots rules and sitemap tidy-up.
 * Everything here steps aside automatically when Rank Math / Yoast / AIOSEO /
 * SEOPress is active, except the sitemap and robots rules that protect
 * crawl budget (thin audience pages, WooCommerce product duplicates).
 */

defined( 'ABSPATH' ) || exit;

class NKC_SEO {

	public static function init() {
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'sitemap_taxonomies' ) );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'sitemap_post_types' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots_seo_plugins' ) );
		add_filter( 'wpseo_robots_array', array( __CLASS__, 'robots_seo_plugins' ) );

		if ( ! nkc_seo_plugin_active() ) {
			add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
			add_action( 'wp_head', array( __CLASS__, 'meta' ), 2 );
		}
	}

	private static function noindex_request() {
		if ( is_tax( 'nk_audience' ) || is_search() ) {
			return true;
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			return true;
		}
		return false;
	}

	public static function robots( $robots ) {
		if ( self::noindex_request() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} else {
			$robots['max-image-preview'] = 'large';
		}
		return $robots;
	}

	public static function robots_seo_plugins( $robots ) {
		if ( self::noindex_request() ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}

	public static function sitemap_taxonomies( $taxes ) {
		unset( $taxes['nk_audience'], $taxes['product_tag'], $taxes['product_cat'], $taxes['product_shipping_class'] );
		return $taxes;
	}

	public static function sitemap_post_types( $types ) {
		// Products that belong to a service page redirect there, so keep them out of the sitemap.
		unset( $types['product'] );
		return $types;
	}

	public static function title( $parts ) {
		$custom = '';
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_nk_seo_title', true );
		} elseif ( is_tax() ) {
			$custom = get_term_meta( get_queried_object_id(), 'nk_seo_title', true );
			if ( ! $custom ) {
				$custom = self::term_title( get_queried_object() );
				unset( $parts['site'] ); // Already carries the brand or location, or is too long for it.
			}
		} elseif ( is_post_type_archive( 'nk_service' ) ) {
			$custom = __( 'Find the Fix: Car Warning Lights, Faults & Coding', 'nkcoding' );
		}
		if ( $custom ) {
			$parts['title'] = $custom;
			unset( $parts['tagline'] );
			// A title that already names the brand or location doesn't need the site name appended.
			// Nor does a long one: Google cuts titles off at around 60 characters.
			if ( false !== strpos( $custom, ' | ' ) || false !== stripos( $custom, 'NKCoding' ) || mb_strlen( $custom ) > 54 ) {
				unset( $parts['site'] );
			}
		}
		return $parts;
	}

	/** "Ford Ranger" rather than "Ranger": a marque platform named with its brand. */
	public static function term_full_name( $term ) {
		if ( 'nk_marque' !== $term->taxonomy || ! $term->parent ) {
			return $term->name;
		}
		$parent = get_term( $term->parent );
		if ( ! $parent || is_wp_error( $parent ) ) {
			return $term->name;
		}
		// Term names are stored HTML-escaped ("BMW &amp; MINI").
		$brands = array_map( 'trim', preg_split( '/&|\bGroup\b/', html_entity_decode( $parent->name, ENT_QUOTES, 'UTF-8' ) ) );
		foreach ( array_merge( array_filter( $brands ), array( 'Range Rover' ) ) as $brand ) {
			if ( false !== stripos( $term->name, $brand ) ) {
				return $term->name;
			}
		}
		return $brands[0] . ' ' . $term->name;
	}

	/** A searchable title for platform, system and symptom pages that have no custom one. */
	public static function term_title( $term ) {
		$name = self::term_full_name( $term );
		switch ( $term->taxonomy ) {
			case 'nk_marque':
			case 'nk_system':
				$options = array( $name . ' Coding & Diagnostics | Kent & London', $name . ' Coding & Diagnostics | NKCoding', $name . ' Coding & Diagnostics' );
				break;
			case 'nk_symptom':
				$options = array( $name . ': Mobile Diagnosis | Kent & London', $name . ': Mobile Diagnosis | NKCoding', $name . ' | NKCoding' );
				break;
			default:
				return '';
		}
		foreach ( $options as $t ) {
			if ( mb_strlen( $t ) <= 62 ) {
				return $t;
			}
		}
		return end( $options );
	}

	/** Business description for schema: the home page meta description, else the tagline. */
	public static function description_for_home() {
		$home = (int) get_option( 'page_on_front' );
		$desc = $home ? get_post_meta( $home, '_nk_meta_desc', true ) : '';
		return $desc ? $desc : get_bloginfo( 'description' );
	}

	public static function description() {
		if ( is_front_page() ) {
			// The home page's own meta description wins over the site tagline.
			$home = (int) get_option( 'page_on_front' );
			$desc = $home ? get_post_meta( $home, '_nk_meta_desc', true ) : '';
			return $desc ? $desc : get_bloginfo( 'description' );
		}
		if ( is_singular() ) {
			$id = get_queried_object_id();
			$d  = get_post_meta( $id, '_nk_meta_desc', true ) ?: get_post_meta( $id, '_nk_summary', true );
			return $d ?: get_the_excerpt( $id );
		}
		if ( is_tax() ) {
			$term = get_queried_object();
			$desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( term_description() ) ) );
			// Short platform / system notes ("2021-on C-Class.") get context so the snippet says who, what and where.
			if ( mb_strlen( $desc ) < 110 ) {
				$name = self::term_full_name( $term );
				$desc   = sprintf(
					/* translators: 1: term name, 2: short description, 3: hourly rate */
					__( '%1$s: %2$s Mobile coding and diagnostics with manufacturer software across North Kent & London. %3$s per hour, no call-out fee.', 'nkcoding' ),
					$name,
					rtrim( $desc, '.' ) . '.',
					nkc_money( nkc_hourly_rate() )
				);
			}
			return $desc;
		}
		if ( is_post_type_archive( 'nk_service' ) ) {
			return __( 'Search every warning light, fault and coding job we handle — AdBlue, DPF, SOS, EPB, CarPlay, service history and more — with honest compatibility notes. £120 per hour, no call-out fee, across North Kent & London.', 'nkcoding' );
		}
		return '';
	}

	public static function meta() {
		$desc  = wp_strip_all_tags( (string) self::description() );
		$desc  = trim( preg_replace( '/\s+/', ' ', $desc ) );
		if ( mb_strlen( $desc ) > 160 ) {
			$desc = rtrim( mb_substr( $desc, 0, 157 ), " ,.;:" ) . '…';
		}
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : ( is_tax() ? get_term_link( get_queried_object() ) : home_url( add_query_arg( array() ) ) );
		if ( is_post_type_archive( 'nk_service' ) ) {
			$url = get_post_type_archive_link( 'nk_service' );
		}
		$img = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : '';
		if ( ! $img && get_theme_mod( 'custom_logo' ) ) {
			$img = wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
		}

		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . "\">\n";
		}
		if ( is_tax() || is_post_type_archive( 'nk_service' ) ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . "\">\n"; // Core only adds canonicals to singular views.
		}
		echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . "\">\n";
		echo '<meta property="og:site_name" content="' . esc_attr( nkc_setting( 'business_name' ) ) . "\">\n";
		echo '<meta property="og:locale" content="en_GB">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . "\">\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . "\">\n";
		}
		if ( ! is_wp_error( $url ) ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . "\">\n";
		}
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . "\">\n";
		}
		echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . "\">\n";
	}
}
