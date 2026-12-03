<?php
/**
 * Admin UI: service details meta box, term fields, Settings → NK Coding,
 * and Tools → NK Coding setup (one-click seed import).
 *
 * Deliberately no ACF / page-builder dependency: plain textareas, one item per line.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Admin {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_nk_service', array( __CLASS__, 'save_service' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_nkc_seed', array( __CLASS__, 'handle_seed' ) );
		foreach ( NKC_Content::TAXONOMIES as $tax ) {
			add_action( "{$tax}_edit_form_fields", array( __CLASS__, 'term_fields' ) );
			add_action( "edited_{$tax}", array( __CLASS__, 'save_term' ) );
		}
		add_filter( 'manage_nk_service_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_nk_service_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/* ---------- Service meta box ---------- */

	public static function meta_boxes() {
		add_meta_box( 'nkc_service', __( 'Problem page content', 'nkcoding' ), array( __CLASS__, 'render_service_box' ), 'nk_service', 'normal', 'high' );
	}

	public static function render_service_box( $post ) {
		wp_nonce_field( 'nkc_service', 'nkc_service_nonce' );
		$s     = nkc_service( $post );
		$faqs  = '';
		foreach ( $s['faqs'] as $f ) {
			$faqs .= 'Q: ' . $f['q'] . "\nA: " . $f['a'] . "\n\n";
		}
		$text = static function ( $name, $label, $value, $help = '' ) {
			printf(
				'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s">%4$s</p>',
				esc_attr( $name ),
				esc_html( $label ),
				esc_attr( $value ),
				$help ? '<span class="description">' . esc_html( $help ) . '</span>' : ''
			);
		};
		$area = static function ( $name, $label, $value, $help, $rows = 5 ) {
			printf(
				'<p><label for="%1$s"><strong>%2$s</strong></label><br><textarea class="widefat" rows="%5$d" id="%1$s" name="%1$s">%3$s</textarea><span class="description">%4$s</span></p>',
				esc_attr( $name ),
				esc_html( $label ),
				esc_textarea( $value ),
				esc_html( $help ),
				(int) $rows
			);
		};
		echo '<p class="description">' . esc_html__( 'The page title should be the problem as a customer would search it. The rest of this box builds the page sections, the FAQ accordion and the structured data.', 'nkcoding' ) . '</p>';
		$text( 'nk_headline', __( 'H1 (symptom-led headline)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_headline', true ), __( 'e.g. "AdBlue countdown on the dash? Find and fix the SCR fault before the engine won\'t restart"', 'nkcoding' ) );
		$text( 'nk_short', __( 'Short name (cards, breadcrumbs, menus)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_short', true ) );
		$area( 'nk_summary', __( 'Summary (shown under the H1 and on directory cards)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_summary', true ), '', 3 );
		$area( 'nk_triggers', __( 'What triggers it', 'nkcoding' ), implode( "\n", $s['triggers'] ), __( 'One cause per line.', 'nkcoding' ) );
		$area( 'nk_resolution', __( 'How we resolve it', 'nkcoding' ), implode( "\n", $s['resolution'] ), __( 'One step per line, in order.', 'nkcoding' ) );
		$area( 'nk_caveats', __( 'Compatibility & caveats', 'nkcoding' ), implode( "\n", $s['caveats'] ), __( 'One per line. Be specific about hardware, firmware and online-access prerequisites.', 'nkcoding' ) );
		$area( 'nk_prep', __( 'What to have ready when booking', 'nkcoding' ), implode( "\n", $s['prep'] ), __( 'One per line.', 'nkcoding' ), 3 );
		$area( 'nk_faqs', __( 'FAQs', 'nkcoding' ), trim( $faqs ), __( 'Blocks of "Q: question" then "A: answer", separated by a blank line.', 'nkcoding' ), 10 );

		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">';
		$text( 'nk_turnaround', __( 'Typical time on site', 'nkcoding' ), $s['turnaround'], __( 'e.g. 45–90 minutes', 'nkcoding' ) );
		$text( 'nk_price_unit', __( 'Fixed fee unit', 'nkcoding' ), $s['price_unit'], __( 'e.g. per entry (fixed-fee services only)', 'nkcoding' ) );
		$text( 'nk_mode', __( 'Where', 'nkcoding' ), $s['mode'], __( 'e.g. Mobile or workshop', 'nkcoding' ) );
		$text( 'nk_icon', __( 'Icon', 'nkcoding' ), get_post_meta( $post->ID, '_nk_icon', true ), 'adblue, dpf, sos, battery, brake, module, carplay, book, gauge, suspension, globe, code, engine, key, light' );
		echo '<p><label for="nk_booking"><strong>' . esc_html__( 'Booking type', 'nkcoding' ) . '</strong></label><br><select id="nk_booking" name="nk_booking" class="widefat">';
		foreach ( array(
			'hourly' => __( 'Hourly rate — estimate before we start', 'nkcoding' ),
			'fixed'  => __( 'Fixed fee (product price)', 'nkcoding' ),
		) as $k => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $s['booking'], $k, false ), esc_html( $label ) );
		}
		echo '</select></p>';
		$text( 'nk_product_id', __( 'Linked WooCommerce product ID', 'nkcoding' ), get_post_meta( $post->ID, '_nk_product_id', true ) );
		echo '</div>';
		echo '<fieldset style="margin:1em 0"><legend><strong>' . esc_html__( 'Job type: what this depends on', 'nkcoding' ) . '</strong></legend><p class="description" style="margin-top:0">' . esc_html__( 'Shown on the page and the directory card so customers know whether it is simple coding or needs hardware, firmware, online access or a repair first.', 'nkcoding' ) . '</p>';
		foreach ( nkc_requirement_types() as $k => $r ) {
			printf( '<label style="display:block;margin:.3em 0"><input type="checkbox" name="nk_requires[]" value="%s"%s> <strong>%s</strong> <span class="description">— %s</span></label>', esc_attr( $k ), checked( in_array( $k, $s['requires'], true ), true, false ), esc_html( $r['label'] ), esc_html( $r['desc'] ) );
		}
		echo '<input type="hidden" name="nk_requires_present" value="1"></fieldset>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">';
		$text( 'nk_price_from', __( 'Fallback "from" price (£, if no product)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_price_from', true ) );
		echo '</div>';

		if ( ! nkc_seo_plugin_active() ) {
			echo '<hr><p><strong>' . esc_html__( 'Search appearance', 'nkcoding' ) . '</strong> <span class="description">' . esc_html__( '(Hidden automatically when Rank Math / Yoast is active — set these there instead.)', 'nkcoding' ) . '</span></p>';
			$text( 'nk_seo_title', __( 'SEO title (≈55 characters)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_seo_title', true ) );
			$area( 'nk_meta_desc', __( 'Meta description (≈150 characters)', 'nkcoding' ), get_post_meta( $post->ID, '_nk_meta_desc', true ), '', 2 );
		}
	}

	public static function save_service( $post_id, $post ) {
		if ( ! isset( $_POST['nkc_service_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nkc_service_nonce'] ), 'nkc_service' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
		foreach ( array( 'headline', 'short', 'turnaround', 'price_unit', 'mode', 'seo_title' ) as $f ) {
			if ( isset( $_POST[ "nk_$f" ] ) ) {
				update_post_meta( $post_id, "_nk_$f", sanitize_text_field( wp_unslash( $_POST[ "nk_$f" ] ) ) );
			}
		}
		foreach ( array( 'summary', 'meta_desc' ) as $f ) {
			if ( isset( $_POST[ "nk_$f" ] ) ) {
				update_post_meta( $post_id, "_nk_$f", sanitize_textarea_field( wp_unslash( $_POST[ "nk_$f" ] ) ) );
			}
		}
		if ( isset( $_POST['nk_icon'] ) ) {
			update_post_meta( $post_id, '_nk_icon', sanitize_key( wp_unslash( $_POST['nk_icon'] ) ) );
		}
		if ( isset( $_POST['nk_booking'] ) ) {
			$b = sanitize_key( wp_unslash( $_POST['nk_booking'] ) );
			update_post_meta( $post_id, '_nk_booking', in_array( $b, array( 'hourly', 'fixed' ), true ) ? $b : 'hourly' );
		}
		if ( isset( $_POST['nk_product_id'] ) ) {
			update_post_meta( $post_id, '_nk_product_id', absint( $_POST['nk_product_id'] ) );
		}
		if ( isset( $_POST['nk_price_from'] ) ) {
			$p = wp_unslash( $_POST['nk_price_from'] );
			update_post_meta( $post_id, '_nk_price_from', '' === trim( $p ) ? '' : (string) (float) $p );
		}
		foreach ( array( 'triggers', 'resolution', 'caveats', 'prep' ) as $f ) {
			if ( isset( $_POST[ "nk_$f" ] ) ) {
				update_post_meta( $post_id, "_nk_$f", self::lines( wp_unslash( $_POST[ "nk_$f" ] ) ) );
			}
		}
		if ( isset( $_POST['nk_faqs'] ) ) {
			update_post_meta( $post_id, '_nk_faqs', self::parse_faqs( wp_unslash( $_POST['nk_faqs'] ) ) );
		}
		if ( isset( $_POST['nk_requires_present'] ) ) {
			$req = array_map( 'sanitize_key', (array) wp_unslash( $_POST['nk_requires'] ?? array() ) );
			update_post_meta( $post_id, '_nk_requires', array_values( array_intersect( array_keys( nkc_requirement_types() ), $req ) ) );
		}
		// phpcs:enable
	}

	public static function lines( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line ) {
				$out[] = ltrim( $line, "-•* \t" );
			}
		}
		return $out;
	}

	public static function parse_faqs( $text ) {
		$faqs  = array();
		$curr  = null;
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '/^Q:\s*(.+)$/i', $line, $m ) ) {
				if ( $curr && $curr['a'] ) {
					$faqs[] = $curr;
				}
				$curr = array( 'q' => sanitize_text_field( $m[1] ), 'a' => '' );
			} elseif ( $curr && preg_match( '/^A:\s*(.+)$/i', $line, $m ) ) {
				$curr['a'] = sanitize_textarea_field( $m[1] );
			} elseif ( $curr && $curr['a'] && '' !== $line ) {
				$curr['a'] .= ' ' . sanitize_textarea_field( $line );
			}
		}
		if ( $curr && $curr['a'] ) {
			$faqs[] = $curr;
		}
		return $faqs;
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['nk_price']   = __( 'From', 'nkcoding' );
				$new['nk_booking'] = __( 'Booking', 'nkcoding' );
			}
		}
		return $new;
	}

	public static function column( $col, $post_id ) {
		if ( 'nk_price' === $col ) {
			$s = nkc_service( $post_id );
			echo esc_html( nkc_money( $s['price_from'] ) ?: '—' );
			if ( ! $s['product'] ) {
				echo '<br><span style="color:#b32d2e">' . esc_html__( 'No product linked', 'nkcoding' ) . '</span>';
			}
		} elseif ( 'nk_booking' === $col ) {
			echo esc_html( ucfirst( get_post_meta( $post_id, '_nk_booking', true ) ?: 'fixed' ) );
		}
	}

	/* ---------- Term fields ---------- */

	public static function term_fields( $term ) {
		wp_nonce_field( 'nkc_term', 'nkc_term_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="nk_icon"><?php esc_html_e( 'Icon', 'nkcoding' ); ?></label></th>
			<td><input name="nk_icon" id="nk_icon" type="text" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'nk_icon', true ) ); ?>">
			<p class="description">adblue, dpf, sos, battery, brake, module, carplay, book, gauge, suspension, globe, code, engine, key, light, pin</p></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="nk_seo_title"><?php esc_html_e( 'Page H1 / SEO title', 'nkcoding' ); ?></label></th>
			<td><input name="nk_seo_title" id="nk_seo_title" type="text" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'nk_seo_title', true ) ); ?>"></td>
		</tr>
		<?php if ( 'nk_marque' === $term->taxonomy ) : ?>
		<tr class="form-field">
			<th scope="row"><label for="nk_software"><?php esc_html_e( 'Factory software', 'nkcoding' ); ?></label></th>
			<td><input name="nk_software" id="nk_software" type="text" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'nk_software', true ) ); ?>">
			<p class="description"><?php esc_html_e( 'Separate with " · ", e.g. "ODIS-S · ODIS-E". Shown on marque pages, the software table, the home page and in structured data, so garages searching for the software find you. Chassis terms inherit their marque\'s list.', 'nkcoding' ); ?></p></td>
		</tr>
		<?php endif; ?>
		<?php if ( 'nk_symptom' === $term->taxonomy ) : ?>
		<tr class="form-field">
			<th scope="row"><label for="nk_kind"><?php esc_html_e( 'Kind', 'nkcoding' ); ?></label></th>
			<td><select name="nk_kind" id="nk_kind">
				<option value="fault" <?php selected( get_term_meta( $term->term_id, 'nk_kind', true ), 'fault' ); ?>><?php esc_html_e( 'Fault / warning (distress)', 'nkcoding' ); ?></option>
				<option value="feature" <?php selected( get_term_meta( $term->term_id, 'nk_kind', true ), 'feature' ); ?>><?php esc_html_e( 'Feature / niche problem (unlock)', 'nkcoding' ); ?></option>
			</select>
			<p class="description"><?php esc_html_e( 'Decides whether it is listed under "Unlocks" or "Something wrong?" on the home page.', 'nkcoding' ); ?></p></td>
		</tr>
		<?php endif; ?>
		<tr class="form-field">
			<th scope="row"><label for="nk_intro"><?php esc_html_e( 'Page body (below the listings)', 'nkcoding' ); ?></label></th>
			<td><?php wp_editor( get_term_meta( $term->term_id, 'nk_intro', true ), 'nk_intro', array( 'textarea_rows' => 8, 'media_buttons' => false ) ); ?>
			<p class="description"><?php esc_html_e( 'Unique local / marque copy. The "Description" field above is the short intro shown under the H1.', 'nkcoding' ); ?></p></td>
		</tr>
		<?php
	}

	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['nkc_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nkc_term_nonce'] ), 'nkc_term' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		update_term_meta( $term_id, 'nk_icon', sanitize_key( wp_unslash( $_POST['nk_icon'] ?? '' ) ) );
		update_term_meta( $term_id, 'nk_seo_title', sanitize_text_field( wp_unslash( $_POST['nk_seo_title'] ?? '' ) ) );
		update_term_meta( $term_id, 'nk_intro', wp_kses_post( wp_unslash( $_POST['nk_intro'] ?? '' ) ) );
		if ( isset( $_POST['nk_software'] ) ) {
			update_term_meta( $term_id, 'nk_software', sanitize_text_field( wp_unslash( $_POST['nk_software'] ) ) );
		}
		if ( isset( $_POST['nk_kind'] ) ) {
			update_term_meta( $term_id, 'nk_kind', 'feature' === $_POST['nk_kind'] ? 'feature' : 'fault' );
		}
	}

	/* ---------- Settings & setup ---------- */

	public static function menus() {
		add_options_page( 'NK Coding', 'NK Coding', 'manage_options', 'nkc-settings', array( __CLASS__, 'render_settings' ) );
		add_management_page( 'NK Coding setup', 'NK Coding setup', 'manage_options', 'nkc-setup', array( __CLASS__, 'render_setup' ) );
	}

	public static function fields() {
		return array(
			'business_name'     => array( __( 'Business name', 'nkcoding' ), 'text' ),
			'legal_name'        => array( __( 'Full trading name (schema alternateName)', 'nkcoding' ), 'text' ),
			'phone'             => array( __( 'Phone (shown in header & call buttons)', 'nkcoding' ), 'text' ),
			'whatsapp'          => array( __( 'WhatsApp number (blank = same as phone)', 'nkcoding' ), 'text' ),
			'email'             => array( __( 'Enquiry email', 'nkcoding' ), 'email' ),
			'street'            => array( __( 'Street address', 'nkcoding' ), 'text' ),
			'locality'          => array( __( 'Town', 'nkcoding' ), 'text' ),
			'region'            => array( __( 'County', 'nkcoding' ), 'text' ),
			'postcode'          => array( __( 'Postcode', 'nkcoding' ), 'text' ),
			'hide_address'      => array( __( 'Mobile-only business: hide street address on the site & schema (service-area business)', 'nkcoding' ), 'checkbox' ),
			'lat'               => array( __( 'Latitude (optional)', 'nkcoding' ), 'text' ),
			'lng'               => array( __( 'Longitude (optional)', 'nkcoding' ), 'text' ),
			'hours'             => array( __( 'Opening hours (one per line, e.g. "Mo-Fr 08:00-18:00")', 'nkcoding' ), 'textarea' ),
			'price_range'       => array( __( 'Price range', 'nkcoding' ), 'text' ),
			'hourly_rate'       => array( __( 'Hourly rate (£, number only)', 'nkcoding' ), 'text' ),
			'same_as'           => array( __( 'Profile URLs — Google Business Profile, Facebook, Instagram (one per line)', 'nkcoding' ), 'textarea' ),
			'coverage_prefixes' => array( __( 'Covered postcode areas (comma separated) — used for the booking form coverage hint', 'nkcoding' ), 'text' ),
			'checkout_redirect' => array( __( 'Send customers straight to checkout after "Book"', 'nkcoding' ), 'checkbox' ),
		);
	}

	public static function register_settings() {
		register_setting(
			'nkc_settings',
			'nkc_settings',
			array(
				'sanitize_callback' => static function ( $in ) {
					$out = array();
					foreach ( NKC_Admin::fields() as $k => $f ) {
						$v = $in[ $k ] ?? '';
						if ( 'checkbox' === $f[1] ) {
							$out[ $k ] = $v ? '1' : '0';
						} elseif ( 'textarea' === $f[1] ) {
							$out[ $k ] = sanitize_textarea_field( $v );
						} elseif ( 'email' === $f[1] ) {
							$out[ $k ] = sanitize_email( $v );
						} else {
							$out[ $k ] = sanitize_text_field( $v );
						}
					}
					return $out;
				},
			)
		);
	}

	public static function render_settings() {
		$opts = (array) get_option( 'nkc_settings', array() );
		echo '<div class="wrap"><h1>NK Coding — business details</h1><p>' . esc_html__( 'Used in the header, call/WhatsApp buttons, footer and LocalBusiness structured data. Keep these identical to your Google Business Profile (name, phone, area).', 'nkcoding' ) . '</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'nkc_settings' );
		echo '<table class="form-table" role="presentation">';
		foreach ( self::fields() as $k => $f ) {
			$v    = $opts[ $k ] ?? nkc_setting( $k );
			$name = 'nkc_settings[' . $k . ']';
			echo '<tr><th scope="row"><label for="nkc_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
			if ( 'textarea' === $f[1] ) {
				echo '<textarea class="large-text" rows="4" id="nkc_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $v ) . '</textarea>';
			} elseif ( 'checkbox' === $f[1] ) {
				echo '<input type="checkbox" id="nkc_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( '1', $v, false ) . '>';
			} else {
				echo '<input class="regular-text" type="' . esc_attr( $f[1] ) . '" id="nkc_' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}

	public static function render_setup() {
		$report = get_transient( 'nkc_seed_report' );
		echo '<div class="wrap"><h1>NK Coding setup</h1>';
		if ( $report ) {
			delete_transient( 'nkc_seed_report' );
			echo '<div class="notice notice-success"><p><strong>' . esc_html__( 'Import finished.', 'nkcoding' ) . '</strong></p><ul style="list-style:disc;margin-left:2em">';
			foreach ( $report as $line ) {
				echo '<li>' . esc_html( $line ) . '</li>';
			}
			echo '</ul></div>';
		}
		echo '<p>' . esc_html__( 'Imports the starter content from the plugin\'s data/seed.json: problems & feature unlocks, categories, marques & chassis, head units & systems, coverage areas, every fix / service page, a linked WooCommerce product for each, the core pages (Trade, Contact, Equipment, Areas, Marques) and the main menu.', 'nkcoding' ) . '</p>';
		echo '<p>' . esc_html__( 'Safe to run more than once: existing items are matched by slug and skipped. Tick "overwrite" to re-apply the seed: service copy and job types are reset to the seed version, WooCommerce products, prices and variations are synced to it, and retired services redirect to their replacements. Your edits to those pages and prices are replaced.', 'nkcoding' ) . '</p>';
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'WooCommerce is not active — pages will be created without bookable products. Activate WooCommerce and run this again to add them.', 'nkcoding' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'nkc_seed' );
		echo '<input type="hidden" name="action" value="nkc_seed">';
		echo '<p><label><input type="checkbox" name="update" value="1"> ' . esc_html__( 'Overwrite: re-apply service copy and sync products & prices from the seed', 'nkcoding' ) . '</label></p>';
		submit_button( __( 'Import starter content', 'nkcoding' ) );
		echo '</form></div>';
	}

	public static function handle_seed() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'nkcoding' ) );
		}
		check_admin_referer( 'nkc_seed' );
		$report = NKC_Seeder::run( NKC_DIR . 'data/seed.json', ! empty( $_POST['update'] ) );
		set_transient( 'nkc_seed_report', $report, 300 );
		wp_safe_redirect( admin_url( 'tools.php?page=nkc-setup' ) );
		exit;
	}
}
