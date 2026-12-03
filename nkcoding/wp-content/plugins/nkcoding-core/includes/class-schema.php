<?php
/**
 * JSON-LD structured data, as one @graph per page:
 *   - AutoRepair (LocalBusiness) on every page, referenced by @id
 *   - Service + Offer + FAQPage on problem pages
 *   - ItemList on directory / term pages
 *   - BreadcrumbList everywhere (matches the visible breadcrumb exactly)
 *
 * Plays nicely with Rank Math / Yoast: they keep WebSite / WebPage / Organization;
 * we skip BreadcrumbList when they output their own (filter `nkc_schema_breadcrumbs`).
 *
 * Note on FAQ rich results: since 2023 Google only shows FAQ rich results for a
 * small set of authoritative sites. The FAQPage markup is still valid, cheap and
 * used by other engines / AI answers, so it stays, but don't expect FAQ snippets.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Schema {

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
	}

	public static function business_id() {
		return home_url( '/#business' );
	}

	/** Services, marques and every factory software platform: what B2B and AI search match on. */
	public static function knows_about() {
		$list = array( 'Vehicle diagnostics', 'ECU and module coding', 'Module programming', 'Full-screen Apple CarPlay coding', 'Apple CarPlay and Android Auto activation', 'Digital service history updates', 'AdBlue / SCR fault repair', 'DPF regeneration', 'Air suspension calibration', 'Pre-purchase diagnostic scans' );
		$terms = get_terms( array( 'taxonomy' => 'nk_marque', 'hide_empty' => false, 'parent' => 0 ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$list[] = $t->name . ' diagnostics and coding';
			}
		}
		foreach ( nkc_all_software() as $sw ) {
			$list[] = $sw;
		}
		return array_values( array_unique( $list ) );
	}

	public static function business() {
		$areas = array();
		$terms = get_terms( array( 'taxonomy' => 'nk_area', 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$areas[] = array( '@type' => 'Place', 'name' => $t->name, 'url' => get_term_link( $t ) );
			}
		}
		$b = array(
			'@type'       => 'AutoRepair',
			'@id'         => self::business_id(),
			'name'        => nkc_setting( 'business_name' ),
			'alternateName' => nkc_setting( 'legal_name' ),
			'url'         => home_url( '/' ),
			'description' => NKC_SEO::description_for_home(),
			'priceRange'  => nkc_setting( 'price_range' ),
			'areaServed'  => $areas,
			'knowsAbout'  => self::knows_about(),
		);
		$b = array_filter( $b );
		if ( nkc_setting( 'phone' ) ) {
			$b['telephone'] = nkc_tel();
		}
		if ( nkc_setting( 'email' ) ) {
			$b['email'] = nkc_setting( 'email' );
		}
		$logo = get_theme_mod( 'custom_logo' );
		if ( $logo ) {
			$b['logo'] = wp_get_attachment_image_url( $logo, 'full' );
			$b['image'] = $b['logo'];
		}
		$addr = array(
			'@type'           => 'PostalAddress',
			'addressLocality' => nkc_setting( 'locality' ),
			'addressRegion'   => nkc_setting( 'region' ),
			'addressCountry'  => 'GB',
		);
		if ( '1' !== nkc_setting( 'hide_address', '1' ) ) {
			$addr['streetAddress'] = nkc_setting( 'street' );
			$addr['postalCode']    = nkc_setting( 'postcode' );
		}
		$b['address'] = array_filter( $addr );
		if ( nkc_setting( 'lat' ) && nkc_setting( 'lng' ) && '1' !== nkc_setting( 'hide_address', '1' ) ) {
			$b['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) nkc_setting( 'lat' ), 'longitude' => (float) nkc_setting( 'lng' ) );
		}
		$hours = array_filter( array_map( 'trim', explode( "\n", nkc_setting( 'hours' ) ) ) );
		if ( $hours ) {
			$b['openingHours'] = array_values( $hours );
		}
		$same = array_filter( array_map( 'trim', explode( "\n", nkc_setting( 'same_as' ) ) ), 'wp_http_validate_url' );
		if ( $same ) {
			$b['sameAs'] = array_values( $same );
		}
		return apply_filters( 'nkc_schema_business', array_filter( $b ) );
	}

	public static function service( $post ) {
		$s     = nkc_service( $post );
		$cat   = nkc_primary_term( $post->ID, 'nk_category' );
		$areas = get_the_terms( $post, 'nk_area' );
		$node  = array(
			'@type'       => 'Service',
			'@id'         => $s['url'] . '#service',
			'name'        => get_post_meta( $post->ID, '_nk_short', true ) ?: $s['title'],
			'description' => wp_strip_all_tags( $s['summary'] ),
			'url'         => $s['url'],
			'serviceType' => $cat ? $cat->name : 'Vehicle diagnostics',
			'provider'    => array( '@id' => self::business_id() ),
			'areaServed'  => ( $areas && ! is_wp_error( $areas ) ) ? array_map( static fn( $t ) => array( '@type' => 'Place', 'name' => $t->name ), array_values( $areas ) ) : array( '@type' => 'Place', 'name' => 'North Kent and London' ),
		);
		$marques = get_the_terms( $post, 'nk_marque' );
		if ( $marques && ! is_wp_error( $marques ) ) {
			$node['audience'] = array( '@type' => 'Audience', 'audienceType' => 'Owners of ' . implode( ', ', wp_list_pluck( array_filter( $marques, static fn( $m ) => 0 === $m->parent ), 'name' ) ) . ' vehicles' );
		}
		if ( has_post_thumbnail( $post ) ) {
			$node['image'] = get_the_post_thumbnail_url( $post, 'large' );
		}
		$offer = array(
			'@type'         => 'Offer',
			'priceCurrency' => 'GBP',
			'url'           => $s['url'],
			'availability'  => 'https://schema.org/InStock',
			'seller'        => array( '@id' => self::business_id() ),
		);
		if ( 'fixed' !== $s['booking'] ) {
			// Charged by the hour: a unit price, not a fixed job price.
			$offer['priceSpecification'] = array(
				'@type'         => 'UnitPriceSpecification',
				'price'         => (string) nkc_hourly_rate(),
				'priceCurrency' => 'GBP',
				'unitCode'      => 'HUR',
				'unitText'      => 'hour',
			);
			$node['offers'] = $offer;
		} elseif ( null !== $s['price_from'] ) {
			if ( $s['product'] && $s['product']->is_type( 'variable' ) && (float) $s['product']->get_variation_price( 'max', true ) !== (float) $s['price_from'] ) {
				$offer['@type']     = 'AggregateOffer';
				$offer['lowPrice']  = (string) $s['product']->get_variation_price( 'min', true );
				$offer['highPrice'] = (string) $s['product']->get_variation_price( 'max', true );
			} else {
				$offer['price'] = (string) $s['price_from'];
			}
			$node['offers'] = $offer;
		}
		return $node;
	}

	public static function faq( $faqs, $url ) {
		if ( ! $faqs ) {
			return null;
		}
		return array(
			'@type'      => 'FAQPage',
			'@id'        => $url . '#faq',
			'mainEntity' => array_map(
				static fn( $f ) => array(
					'@type'          => 'Question',
					'name'           => $f['q'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ),
				),
				$faqs
			),
		);
	}

	public static function breadcrumbs() {
		$items = array();
		foreach ( nkc_breadcrumbs() as $i => $c ) {
			$item = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $c[0] ) );
			if ( $c[1] ) {
				$item['item'] = $c[1];
			}
			$items[] = $item;
		}
		return count( $items ) > 1 ? array( '@type' => 'BreadcrumbList', 'itemListElement' => $items ) : null;
	}

	public static function output() {
		if ( is_admin() || is_feed() || is_404() ) {
			return;
		}
		$graph = array( self::business() );

		if ( is_singular( 'nk_service' ) ) {
			$post    = get_queried_object();
			$graph[] = self::service( $post );
			$graph[] = self::faq( nkc_service( $post )['faqs'], get_permalink( $post ) );
		} elseif ( is_post_type_archive( 'nk_service' ) || is_tax( NKC_Content::TAXONOMIES ) ) {
			global $wp_query;
			$list = array();
			foreach ( (array) $wp_query->posts as $i => $p ) {
				$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p ), 'name' => get_post_meta( $p->ID, '_nk_short', true ) ?: get_the_title( $p ) );
			}
			if ( $list ) {
				$graph[] = array( '@type' => 'ItemList', 'itemListElement' => $list );
			}
		} elseif ( is_page() ) {
			$faqs = get_post_meta( get_the_ID(), '_nk_faqs', true );
			if ( is_array( $faqs ) ) {
				$graph[] = self::faq( $faqs, get_permalink() );
			}
		}

		$seo_crumbs = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
		if ( apply_filters( 'nkc_schema_breadcrumbs', ! $seo_crumbs ) ) {
			$graph[] = self::breadcrumbs();
		}

		$graph = array_values( array_filter( apply_filters( 'nkc_schema_graph', $graph ) ) );
		echo "\n<script type=\"application/ld+json\">" . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
}
