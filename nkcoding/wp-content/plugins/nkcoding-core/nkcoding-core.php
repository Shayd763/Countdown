<?php
/**
 * Plugin Name:       NK Coding Core
 * Plugin URI:        https://nkcoding.co.uk
 * Description:       Problem-first diagnostics & coding directory for NK Coding: service pages, symptom / marque / area taxonomies, filterable directory, WooCommerce booking intake, trade pricing and structured data.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            NK Coding
 * Text Domain:       nkcoding
 * License:           GPL-2.0-or-later
 *
 * Keep this plugin active whichever theme is used: it owns the content model,
 * so switching theme never loses service pages, URLs or schema.
 */

defined( 'ABSPATH' ) || exit;

define( 'NKC_VERSION', '1.0.0' );
define( 'NKC_FILE', __FILE__ );
define( 'NKC_DIR', plugin_dir_path( __FILE__ ) );
define( 'NKC_URL', plugin_dir_url( __FILE__ ) );

require_once NKC_DIR . 'includes/helpers.php';
require_once NKC_DIR . 'includes/class-content.php';
require_once NKC_DIR . 'includes/class-admin.php';
require_once NKC_DIR . 'includes/class-directory.php';
require_once NKC_DIR . 'includes/class-schema.php';
require_once NKC_DIR . 'includes/class-seo.php';
require_once NKC_DIR . 'includes/class-forms.php';
require_once NKC_DIR . 'includes/class-seeder.php';

NKC_Content::init();
NKC_Admin::init();
NKC_Directory::init();
NKC_Schema::init();
NKC_SEO::init();
NKC_Forms::init();

add_action(
	'plugins_loaded',
	static function () {
		if ( class_exists( 'WooCommerce' ) ) {
			require_once NKC_DIR . 'includes/class-woo.php';
			NKC_Woo::init();
		}
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'nk seed',
		static function ( $args, $assoc ) {
			$file   = $args[0] ?? NKC_DIR . 'data/seed.json';
			$report = NKC_Seeder::run( $file, ! empty( $assoc['update'] ) );
			foreach ( $report as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'NK Coding seed complete.' );
		},
		array(
			'shortdesc' => 'Import services, taxonomies, WooCommerce products and pages from seed.json.',
			'synopsis'  => array(
				array( 'type' => 'positional', 'name' => 'file', 'optional' => true ),
				array( 'type' => 'flag', 'name' => 'update', 'optional' => true, 'description' => 'Overwrite existing service content with the seed version.' ),
			),
		)
	);
}

register_activation_hook(
	__FILE__,
	static function () {
		NKC_Content::register();
		if ( ! get_role( 'nk_trade' ) ) {
			add_role( 'nk_trade', __( 'Trade garage', 'nkcoding' ), array( 'read' => true ) );
		}
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
