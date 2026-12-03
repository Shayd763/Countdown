<?php
/**
 * Imports data/seed.json: taxonomies → WooCommerce products → service pages →
 * core pages → menus → sensible WordPress / WooCommerce defaults.
 * Idempotent: everything is matched by slug / SKU and skipped if it exists.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Seeder {

	private static $report = array();

	/** seed.json key → taxonomy. */
	const TAX_MAP = array( 'categories' => 'nk_category', 'symptoms' => 'nk_symptom', 'marques' => 'nk_marque', 'systems' => 'nk_system', 'audiences' => 'nk_audience', 'areas' => 'nk_area' );

	public static function run( $file, $update = false ) {
		self::$report = array();
		if ( ! file_exists( $file ) ) {
			return array( 'Seed file not found: ' . $file );
		}
		$seed = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $seed ) ) {
			return array( 'Seed file is not valid JSON.' );
		}
		wp_suspend_cache_invalidation( false );
		NKC_Content::register();

		self::defaults();
		self::business( $seed['business'] ?? array(), $update );
		$map = self::TAX_MAP;
		foreach ( $map as $key => $tax ) {
			foreach ( $seed[ $key ] ?? array() as $i => $t ) {
				self::term( $tax, $t, 0, $i, $update );
			}
		}
		foreach ( $seed['services'] ?? array() as $i => $s ) {
			self::service( $s, $i, $update );
		}
		self::retire( $seed['retired'] ?? array() );
		foreach ( $seed['pages'] ?? array() as $p ) {
			self::page( $p, $update );
		}
		self::menus( $seed['menus'] ?? array() );
		flush_rewrite_rules();
		self::$report[] = 'Permalinks flushed.';
		return self::$report;
	}

	/** Business contact details: fills empty settings (all of them with --update). */
	private static function business( $b, $update ) {
		if ( ! $b ) {
			return;
		}
		$opts = (array) get_option( 'nkc_settings', array() );
		foreach ( $b as $k => $v ) {
			if ( $update || ! isset( $opts[ $k ] ) || '' === $opts[ $k ] ) {
				$opts[ $k ] = is_array( $v ) ? implode( "\n", $v ) : (string) $v;
			}
		}
		update_option( 'nkc_settings', $opts );
		if ( ! empty( $b['business_name'] ) && ( $update || 'WordPress' === get_option( 'blogname' ) || '' === get_option( 'blogname' ) ) ) {
			update_option( 'blogname', $b['business_name'] );
		}
		if ( ! empty( $b['tagline'] ) && ( $update || in_array( get_option( 'blogdescription' ), array( '', 'Just another WordPress site' ), true ) ) ) {
			update_option( 'blogdescription', $b['tagline'] );
		}
		self::log( 'Business details applied from seed.json.' );
	}

	private static function log( $msg ) {
		self::$report[] = $msg;
	}

	private static function defaults() {
		if ( ! get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
			self::log( 'Permalinks set to /%postname%/.' );
		}
		update_option( 'timezone_string', get_option( 'timezone_string' ) ?: 'Europe/London' );
		if ( ! get_role( 'nk_trade' ) ) {
			add_role( 'nk_trade', __( 'Trade garage', 'nkcoding' ), array( 'read' => true ) );
		}
		if ( class_exists( 'WooCommerce' ) ) {
			update_option( 'woocommerce_currency', 'GBP' );
			if ( 0 !== strpos( (string) get_option( 'woocommerce_default_country' ), 'GB' ) ) {
				update_option( 'woocommerce_default_country', 'GB:Kent' );
			}
			update_option( 'woocommerce_specific_allowed_countries', array( 'GB' ) );
			update_option( 'woocommerce_allowed_countries', 'specific' );
			update_option( 'woocommerce_ship_to_countries', 'disabled' );
			update_option( 'woocommerce_enable_guest_checkout', 'yes' );
			update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
			update_option( 'woocommerce_cart_redirect_after_add', 'no' );
			update_option( 'woocommerce_enable_ajax_add_to_cart', 'no' );
			self::log( 'WooCommerce set to GBP, UK-only, no shipping, guest checkout.' );
		}
	}

	private static function term( $tax, $t, $parent = 0, $order = 0, $update = false ) {
		$existing = get_term_by( 'slug', $t['slug'], $tax );
		if ( $existing ) {
			$id = $existing->term_id;
			if ( $update ) {
				wp_update_term( $id, $tax, array( 'name' => $t['name'], 'description' => $t['description'] ?? '' ) );
			}
		} else {
			$res = wp_insert_term( $t['name'], $tax, array( 'slug' => $t['slug'], 'parent' => $parent, 'description' => $t['description'] ?? '' ) );
			if ( is_wp_error( $res ) ) {
				self::log( "Term {$t['slug']}: " . $res->get_error_message() );
				return;
			}
			$id = $res['term_id'];
		}
		// Term meta is always refreshed so re-importing picks up new order / kind / copy.
		foreach ( array( 'icon' => 'nk_icon', 'seo_title' => 'nk_seo_title', 'intro' => 'nk_intro', 'kind' => 'nk_kind', 'software' => 'nk_software' ) as $k => $meta ) {
			if ( ! empty( $t[ $k ] ) && ( ! $existing || $update || '' === (string) get_term_meta( $id, $meta, true ) || 'kind' === $k ) ) {
				update_term_meta( $id, $meta, $t[ $k ] );
			}
		}
		update_term_meta( $id, 'nk_order', $order );
		foreach ( $t['children'] ?? array() as $i => $child ) {
			self::term( $tax, $child, $id, $i, $update );
		}
	}

	/**
	 * Retired services: unpublished, and their old URL 301s to the replacement
	 * (see NKC_Content::redirect_retired). seed.json: "retired": { "old-slug": "new-slug" }.
	 */
	private static function retire( $retired ) {
		$map = (array) get_option( 'nkc_redirects', array() );
		foreach ( $retired as $old => $new ) {
			$map[ sanitize_title( $old ) ] = sanitize_title( $new );
			$post = get_page_by_path( $old, OBJECT, 'nk_service' );
			if ( $post && 'publish' === $post->post_status ) {
				wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
				delete_post_meta( $post->ID, '_nk_product_id' );
				self::log( "Service retired: {$old} → {$new} (301)" );
			}
		}
		update_option( 'nkc_redirects', $map, false );
	}

	/**
	 * Re-import: bring an existing product in line with seed.json (name, prices,
	 * trade prices, variations). A simple ↔ variable change archives the old
	 * product (SKU suffixed, set to draft) so a fresh one can be created.
	 * Returns the product ID to keep, or 0 if a new one should be created.
	 */
	private static function sync_product( $pid, $s ) {
		$p       = $s['product'];
		$product = wc_get_product( $pid );
		$is_var  = ! empty( $p['variations'] );
		if ( ! $product ) {
			return 0;
		}
		if ( $product->is_type( 'variable' ) !== $is_var ) {
			$product->set_sku( $p['sku'] . '-old-' . $pid );
			$product->set_status( 'draft' );
			$product->save();
			self::log( "Product {$p['sku']} archived (type changed); creating a new one." );
			return 0;
		}
		$product->set_name( $p['name'] ?? $s['short'] );
		$product->set_short_description( $s['summary'] );
		if ( ! $is_var ) {
			$product->set_regular_price( (string) $p['price'] );
			$product->update_meta_data( '_nk_trade_price', isset( $p['trade_price'] ) ? (string) $p['trade_price'] : '' );
			$product->save();
			self::log( "Product synced: {$p['sku']}" );
			return $pid;
		}
		$key  = sanitize_title( $p['attribute'] );
		$attr = new WC_Product_Attribute();
		$attr->set_name( $p['attribute'] );
		$attr->set_options( wp_list_pluck( $p['variations'], 'option' ) );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$product->set_attributes( array( $attr ) );
		$product->save();
		$have = array();
		foreach ( $product->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( $v ) {
				$have[ (string) $v->get_attribute( $key ) ] = $v;
			}
		}
		$wanted = array();
		foreach ( $p['variations'] as $row ) {
			$wanted[] = $row['option'];
			$var      = $have[ $row['option'] ] ?? new WC_Product_Variation();
			if ( ! $var->get_id() ) {
				$var->set_parent_id( $pid );
				$var->set_virtual( true );
			}
			$var->set_attributes( array( $key => $row['option'] ) );
			$var->set_regular_price( (string) $row['price'] );
			$var->set_status( 'publish' );
			$var->update_meta_data( '_nk_trade_price', isset( $row['trade_price'] ) ? (string) $row['trade_price'] : '' );
			$var->save();
		}
		foreach ( $have as $option => $var ) {
			if ( ! in_array( $option, $wanted, true ) ) {
				$var->set_status( 'private' ); // Disabled, kept for order history.
				$var->save();
			}
		}
		WC_Product_Variable::sync( $pid );
		self::log( "Product synced: {$p['sku']}" );
		return $pid;
	}

	private static function product( $s, $update = false ) {
		if ( ! class_exists( 'WooCommerce' ) || empty( $s['product'] ) ) {
			return 0;
		}
		$p   = $s['product'];
		$pid = wc_get_product_id_by_sku( $p['sku'] );
		if ( $pid && $update ) {
			$pid = self::sync_product( $pid, $s );
		}
		if ( $pid ) {
			return $pid;
		}
		$is_var  = ! empty( $p['variations'] );
		$product = $is_var ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_name( $p['name'] ?? $s['short'] );
		$product->set_slug( $s['slug'] );
		$product->set_sku( $p['sku'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' ); // Reached via the service page, not the shop grid.
		$product->set_virtual( true );
		$product->set_sold_individually( false );
		$product->set_short_description( $s['summary'] );
		$product->update_meta_data( '_nk_intake', 'yes' );
		if ( ! $is_var ) {
			$product->set_regular_price( (string) $p['price'] );
			if ( isset( $p['trade_price'] ) ) {
				$product->update_meta_data( '_nk_trade_price', (string) $p['trade_price'] );
			}
		} else {
			$attr = new WC_Product_Attribute();
			$attr->set_name( $p['attribute'] );
			$attr->set_options( wp_list_pluck( $p['variations'], 'option' ) );
			$attr->set_visible( true );
			$attr->set_variation( true );
			$product->set_attributes( array( $attr ) );
		}
		$pid = $product->save();

		if ( $is_var ) {
			$key = sanitize_title( $p['attribute'] );
			foreach ( $p['variations'] as $v ) {
				$var = new WC_Product_Variation();
				$var->set_parent_id( $pid );
				$var->set_attributes( array( $key => $v['option'] ) );
				$var->set_regular_price( (string) $v['price'] );
				$var->set_virtual( true );
				$var->set_status( 'publish' );
				if ( isset( $v['trade_price'] ) ) {
					$var->update_meta_data( '_nk_trade_price', (string) $v['trade_price'] );
				}
				$var->save();
			}
			WC_Product_Variable::sync( $pid );
		}
		self::log( "Product created: {$p['sku']}" );
		return $pid;
	}

	private static function service( $s, $order, $update ) {
		$existing = get_page_by_path( $s['slug'], OBJECT, 'nk_service' );
		if ( $existing && ! $update ) {
			// Still link a product if WooCommerce was activated after the first import.
			if ( ! get_post_meta( $existing->ID, '_nk_product_id', true ) ) {
				$pid = self::product( $s );
				if ( $pid ) {
					update_post_meta( $existing->ID, '_nk_product_id', $pid );
				}
			}
			return;
		}
		$postarr = array(
			'post_type'    => 'nk_service',
			'post_status'  => 'publish',
			'post_title'   => $s['title'],
			'post_name'    => $s['slug'],
			'post_excerpt' => $s['summary'],
			'post_content' => self::blocks( $s['body'] ?? array() ),
			'menu_order'   => $order,
		);
		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
		}
		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) {
			self::log( "Service {$s['slug']}: " . $id->get_error_message() );
			return;
		}
		$meta = array(
			'_nk_headline'   => $s['headline'] ?? $s['title'],
			'_nk_short'      => $s['short'] ?? '',
			'_nk_summary'    => $s['summary'],
			'_nk_triggers'   => $s['triggers'] ?? array(),
			'_nk_resolution' => $s['resolution'] ?? array(),
			'_nk_caveats'    => $s['caveats'] ?? array(),
			'_nk_prep'       => $s['prep'] ?? array(),
			'_nk_faqs'       => $s['faqs'] ?? array(),
			'_nk_turnaround' => $s['turnaround'] ?? '',
			'_nk_price_unit' => $s['price_unit'] ?? '',
			'_nk_mode'       => $s['mode'] ?? '',
			'_nk_icon'       => $s['icon'] ?? 'wrench',
			'_nk_booking'    => $s['booking'] ?? 'fixed',
			'_nk_requires'   => array_values( array_intersect( (array) ( $s['requires'] ?? array() ), array_keys( nkc_requirement_types() ) ) ),
			'_nk_seo_title'  => $s['seo_title'] ?? '',
			'_nk_meta_desc'  => $s['meta_description'] ?? '',
			'_nk_price_from' => isset( $s['product']['price'] ) ? (string) $s['product']['price'] : ( isset( $s['product']['variations'][0]['price'] ) ? (string) min( wp_list_pluck( $s['product']['variations'], 'price' ) ) : '' ),
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		$tax = self::TAX_MAP;
		foreach ( $tax as $key => $taxonomy ) {
			$slugs = $s[ $key ] ?? array();
			if ( 'areas' === $key && ! $slugs ) {
				$slugs = get_terms( array( 'taxonomy' => 'nk_area', 'hide_empty' => false, 'fields' => 'slugs' ) );
			}
			$ids = array();
			foreach ( (array) $slugs as $slug ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$ids[] = (int) $term->term_id;
				} else {
					self::log( "Unknown {$taxonomy} '{$slug}' on {$s['slug']}" );
				}
			}
			wp_set_object_terms( $id, $ids, $taxonomy );
		}
		if ( $update || ! get_post_meta( $id, '_nk_product_id', true ) ) {
			$pid = self::product( $s, $update );
			if ( $pid ) {
				update_post_meta( $id, '_nk_product_id', $pid );
			}
		}
		self::log( ( $existing ? 'Service updated: ' : 'Service created: ' ) . $s['slug'] );
	}

	/** Seed body: array of ["h2", "text"] / ["p", "text"] / ["ul", [items]] → block markup. */
	public static function blocks( $body ) {
		if ( is_string( $body ) ) {
			return $body;
		}
		$out = '';
		foreach ( $body as $b ) {
			list( $type, $val ) = $b;
			switch ( $type ) {
				case 'h2':
				case 'h3':
					$lvl  = (int) substr( $type, 1 );
					$attr = 2 === $lvl ? '' : ' {"level":' . $lvl . '}';
					$out .= "<!-- wp:heading{$attr} -->\n<{$type} class=\"wp-block-heading\">" . esc_html( $val ) . "</{$type}>\n<!-- /wp:heading -->\n\n";
					break;
				case 'ul':
					$items = '';
					foreach ( $val as $li ) {
						$items .= "<!-- wp:list-item -->\n<li>" . wp_kses_post( $li ) . "</li>\n<!-- /wp:list-item -->\n";
					}
					$out .= "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$items}</ul>\n<!-- /wp:list -->\n\n";
					break;
				case 'shortcode':
					$out .= "<!-- wp:shortcode -->\n" . $val . "\n<!-- /wp:shortcode -->\n\n";
					break;
				case 'html':
					$out .= "<!-- wp:html -->\n" . $val . "\n<!-- /wp:html -->\n\n";
					break;
				default:
					$out .= "<!-- wp:paragraph -->\n<p>" . wp_kses_post( $val ) . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
		}
		return $out;
	}

	private static function page( $p, $update ) {
		$existing = get_page_by_path( $p['slug'], OBJECT, 'page' );
		if ( $existing && ! $update ) {
			return;
		}
		$arr = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $p['slug'],
			'post_content' => self::blocks( $p['body'] ?? array() ),
			'post_excerpt' => $p['excerpt'] ?? '',
		);
		if ( $existing ) {
			$arr['ID'] = $existing->ID;
		}
		$id = wp_insert_post( wp_slash( $arr ), true );
		if ( is_wp_error( $id ) ) {
			return;
		}
		foreach ( array( 'seo_title' => '_nk_seo_title', 'meta_description' => '_nk_meta_desc', 'faqs' => '_nk_faqs' ) as $k => $meta ) {
			if ( isset( $p[ $k ] ) ) {
				update_post_meta( $id, $meta, $p[ $k ] );
			}
		}
		if ( ! empty( $p['front_page'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
		if ( ! empty( $p['posts_page'] ) ) {
			update_option( 'page_for_posts', $id );
		}
		if ( ! empty( $p['privacy'] ) ) {
			update_option( 'wp_page_for_privacy_policy', $id );
		}
		if ( ! empty( $p['terms'] ) && class_exists( 'WooCommerce' ) ) {
			update_option( 'woocommerce_terms_page_id', $id );
		}
		self::log( ( $existing ? 'Page updated: ' : 'Page created: ' ) . $p['slug'] );
	}

	private static function menus( $menus ) {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $menus as $location => $menu ) {
			$obj = wp_get_nav_menu_object( $menu['name'] );
			if ( $obj ) {
				$locations[ $location ] = $obj->term_id;
				continue;
			}
			$menu_id = wp_create_nav_menu( $menu['name'] );
			if ( is_wp_error( $menu_id ) ) {
				continue;
			}
			foreach ( $menu['items'] as $item ) {
				$args = array( 'menu-item-title' => $item['label'], 'menu-item-status' => 'publish' );
				if ( isset( $item['page'] ) ) {
					$page = get_page_by_path( $item['page'] );
					if ( ! $page ) {
						continue;
					}
					$args += array( 'menu-item-object' => 'page', 'menu-item-object-id' => $page->ID, 'menu-item-type' => 'post_type' );
				} elseif ( isset( $item['term'] ) ) {
					list( $tax, $slug ) = explode( ':', $item['term'] );
					$term = get_term_by( 'slug', $slug, $tax );
					if ( ! $term ) {
						continue;
					}
					$args += array( 'menu-item-object' => $tax, 'menu-item-object-id' => $term->term_id, 'menu-item-type' => 'taxonomy' );
				} elseif ( isset( $item['archive'] ) ) {
					$args += array( 'menu-item-object' => $item['archive'], 'menu-item-type' => 'post_type_archive' );
				} else {
					$args += array( 'menu-item-url' => home_url( $item['url'] ), 'menu-item-type' => 'custom' );
				}
				wp_update_nav_menu_item( $menu_id, 0, $args );
			}
			$locations[ $location ] = $menu_id;
			self::log( "Menu created: {$menu['name']}" );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}
