<?php
/**
 * Content model: the `nk_service` post type (one page per problem / service)
 * and the taxonomies the directory filters on.
 *
 * URL map
 *   /fix/                         directory hub (post type archive)
 *   /fix/{service}/               problem / service page (canonical, indexed)
 *   /symptom/{warning-light}/     symptom hub
 *   /services/{category}/         Distress diagnostics, Coding & retrofits, Service history
 *   /marque/{marque}/{chassis}/   marque & chassis pages (hierarchical)
 *   /areas/{area}/                coverage pages (hierarchical: north-kent/gravesend)
 *   /for/{retail|trade}/          audience filter (noindex — thin by nature)
 */

defined( 'ABSPATH' ) || exit;

class NKC_Content {

	const LIST_META = array( '_nk_triggers', '_nk_resolution', '_nk_caveats', '_nk_prep' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'archive_queries' ) );
	}

	public static function register() {
		register_post_type(
			'nk_service',
			array(
				'labels'        => array(
					'name'          => __( 'Fixes & Services', 'nkcoding' ),
					'singular_name' => __( 'Fix / Service', 'nkcoding' ),
					'add_new'       => __( 'Add fix / service', 'nkcoding' ),
					'add_new_item'  => __( 'Add fix / service', 'nkcoding' ),
					'edit_item'     => __( 'Edit fix / service', 'nkcoding' ),
					'menu_name'     => __( 'Fixes & Services', 'nkcoding' ),
					'all_items'     => __( 'All fixes & services', 'nkcoding' ),
				),
				'public'        => true,
				'has_archive'   => 'fix',
				'rewrite'       => array( 'slug' => 'fix', 'with_front' => false ),
				'menu_icon'     => 'dashicons-car',
				'menu_position' => 25,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'show_in_rest'  => true,
			)
		);

		$taxes = array(
			'nk_symptom'  => array( __( 'Symptoms & warning lights', 'nkcoding' ), __( 'Symptom', 'nkcoding' ), 'symptom', false ),
			'nk_category' => array( __( 'Service categories', 'nkcoding' ), __( 'Category', 'nkcoding' ), 'services', false ),
			'nk_marque'   => array( __( 'Marques & chassis', 'nkcoding' ), __( 'Marque / chassis', 'nkcoding' ), 'marque', true ),
			'nk_audience' => array( __( 'Audience', 'nkcoding' ), __( 'Audience', 'nkcoding' ), 'for', false ),
			'nk_area'     => array( __( 'Coverage areas', 'nkcoding' ), __( 'Area', 'nkcoding' ), 'areas', true ),
		);
		foreach ( $taxes as $tax => $l ) {
			register_taxonomy(
				$tax,
				array( 'nk_service' ),
				array(
					'labels'            => array(
						'name'          => $l[0],
						'singular_name' => $l[1],
					),
					'public'            => true,
					'hierarchical'      => true, // checkbox UI for all; URL nesting only where it matters.
					'show_admin_column' => in_array( $tax, array( 'nk_category', 'nk_symptom', 'nk_marque' ), true ),
					'show_in_rest'      => true,
					'rewrite'           => array(
						'slug'         => $l[2],
						'with_front'   => false,
						'hierarchical' => $l[3],
					),
				)
			);
			register_term_meta( $tax, 'nk_icon', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_key' ) );
			register_term_meta( $tax, 'nk_seo_title', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field' ) );
			register_term_meta( $tax, 'nk_intro', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'wp_kses_post' ) );
		}

		$string_meta = array( '_nk_headline', '_nk_short', '_nk_summary', '_nk_turnaround', '_nk_mode', '_nk_icon', '_nk_booking', '_nk_seo_title', '_nk_meta_desc' );
		foreach ( $string_meta as $key ) {
			register_post_meta( 'nk_service', $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'auth_callback' => array( __CLASS__, 'can_edit' ) ) );
		}
		register_post_meta( 'nk_service', '_nk_product_id', array( 'type' => 'integer', 'single' => true, 'auth_callback' => array( __CLASS__, 'can_edit' ) ) );
		register_post_meta( 'nk_service', '_nk_price_from', array( 'type' => 'string', 'single' => true, 'auth_callback' => array( __CLASS__, 'can_edit' ) ) );
	}

	public static function can_edit() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Archive behaviour: the hub and term pages list every matching service
	 * (the directory is filtered client-side, so no pagination needed), ordered
	 * by menu_order then title so the most important fixes lead.
	 */
	public static function archive_queries( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'nk_service' ) || $q->is_tax( array( 'nk_symptom', 'nk_category', 'nk_marque', 'nk_audience', 'nk_area' ) ) ) {
			$q->set( 'posts_per_page', 200 );
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			$q->set( 'no_found_rows', true );
		}
		// Site search: include services and give them priority over blog posts.
		if ( $q->is_search() && ! $q->get( 'post_type' ) ) {
			$q->set( 'post_type', array( 'nk_service', 'page', 'post' ) );
		}
	}

	/**
	 * Services that share a marque / area term.
	 * Area & marque archives fall back to every service when nothing is tagged,
	 * because almost every fix is available across the whole coverage area.
	 */
	public static function services_for_term( $term, $limit = 200 ) {
		$args = array(
			'post_type'      => 'nk_service',
			'posts_per_page' => $limit,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy'         => $term->taxonomy,
					'terms'            => $term->term_id,
					'include_children' => true,
				),
			),
		);
		return get_posts( $args );
	}
}
