<?php
/**
 * WooCommerce integration.
 *
 *  - Each service page embeds its linked product's Book / Pay button, so the
 *    service page is the one canonical URL (product singles 301 to it).
 *  - A short pre-booking intake (reg, VIN, symptom / fault codes, postcode,
 *    mobile vs workshop vs trade, preferred date) travels with the cart item
 *    into the order, the admin order screen and the emails.
 *  - Trade pricing: users with the "Trade garage" role pay the product's
 *    trade price (simple and variable products).
 *  - Optional: skip the cart and go straight to checkout.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Woo {

	const FIELDS = array( 'reg', 'vin', 'symptom', 'postcode', 'location', 'date' );

	public static function init() {
		// Product ↔ service linking.
		add_action( 'template_redirect', array( __CLASS__, 'redirect_product' ) );
		add_filter( 'woocommerce_add_to_cart_form_action', array( __CLASS__, 'form_action' ) );
		add_filter( 'woocommerce_cart_item_permalink', array( __CLASS__, 'cart_item_permalink' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'add_to_cart_redirect' ), 10, 2 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( __CLASS__, 'button_text' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'button_text' ), 10, 2 );

		// Intake fields.
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'intake_fields' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( __CLASS__, 'meta_label' ), 10, 2 );

		// Trade pricing.
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'trade_price_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_trade_price' ) );
		add_action( 'woocommerce_variation_options_pricing', array( __CLASS__, 'variation_trade_field' ), 10, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation_trade' ), 10, 2 );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'intake_toggle' ) );
		foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_variation_get_price', 'woocommerce_variation_prices_price' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'trade_price' ), 20, 2 );
		}
		add_filter( 'woocommerce_get_variation_prices_hash', array( __CLASS__, 'variation_hash' ) );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );

		// Simpler checkout for a service business.
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'checkout_fields' ) );
		add_filter( 'woocommerce_cart_needs_shipping', '__return_false' );
	}

	/* ---------- Linking ---------- */

	public static function service_for_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product && $product->get_parent_id() ) {
			$product_id = $product->get_parent_id();
		}
		$q = get_posts(
			array(
				'post_type'      => 'nk_service',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_nk_product_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (int) $product_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $q ? (int) $q[0] : 0;
	}

	public static function redirect_product() {
		if ( is_singular( 'product' ) && ! is_admin() && empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$service = self::service_for_product( get_queried_object_id() );
			if ( $service && 'publish' === get_post_status( $service ) ) {
				wp_safe_redirect( get_permalink( $service ), 301 );
				exit;
			}
		}
	}

	public static function form_action( $url ) {
		global $product;
		if ( $product && is_singular( 'nk_service' ) ) {
			return get_permalink();
		}
		return $url;
	}

	public static function cart_item_permalink( $permalink, $item ) {
		$service = self::service_for_product( $item['product_id'] );
		return $service ? get_permalink( $service ) : $permalink;
	}

	public static function add_to_cart_redirect( $url, $product = null ) {
		if ( '1' === nkc_setting( 'checkout_redirect', '1' ) && ! wp_doing_ajax() ) {
			return wc_get_checkout_url();
		}
		return $url;
	}

	public static function button_text( $text, $product ) {
		$service = self::service_for_product( $product->get_id() );
		if ( ! $service ) {
			return $text;
		}
		switch ( get_post_meta( $service, '_nk_booking', true ) ) {
			case 'deposit':
				return __( 'Book diagnostic & pay deposit', 'nkcoding' );
			case 'quote':
				return __( 'Book compatibility check', 'nkcoding' );
			default:
				return __( 'Book & pay', 'nkcoding' );
		}
	}

	/* ---------- Intake ---------- */

	private static function wants_intake( $product_id ) {
		return 'no' !== get_post_meta( $product_id, '_nk_intake', true );
	}

	public static function intake_toggle() {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_nk_intake',
				'label'       => __( 'Booking intake', 'nkcoding' ),
				'description' => __( 'Ask for registration, VIN, symptom, postcode, location & preferred date when this is booked.', 'nkcoding' ),
				'value'       => self::wants_intake( get_the_ID() ) ? 'yes' : 'no',
			)
		);
	}

	public static function intake_fields() {
		global $product;
		if ( ! $product || ! self::wants_intake( $product->get_id() ) ) {
			return;
		}
		$is_trade = current_user_can( 'nk_trade_pricing' ) || in_array( 'nk_trade', (array) wp_get_current_user()->roles, true );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- repopulating after a failed validation only.
		$val = static function ( $k ) {
			return isset( $_POST[ "nk_$k" ] ) ? sanitize_text_field( wp_unslash( $_POST[ "nk_$k" ] ) ) : '';
		};
		// phpcs:enable
		?>
		<fieldset class="nk-intake">
			<legend><?php esc_html_e( 'About the vehicle', 'nkcoding' ); ?></legend>
			<p class="nk-intake__hint"><?php esc_html_e( 'This lets us check compatibility and bring the right software before we arrive.', 'nkcoding' ); ?></p>
			<div class="nk-intake__grid">
				<p class="nk-field">
					<label for="nk_reg"><?php esc_html_e( 'Registration', 'nkcoding' ); ?> <abbr title="required">*</abbr></label>
					<input type="text" id="nk_reg" name="nk_reg" required maxlength="10" autocomplete="off" autocapitalize="characters" class="nk-reg" value="<?php echo esc_attr( $val( 'reg' ) ); ?>" placeholder="AB12 CDE">
				</p>
				<p class="nk-field">
					<label for="nk_postcode"><?php esc_html_e( 'Postcode where the car is', 'nkcoding' ); ?> <abbr title="required">*</abbr></label>
					<input type="text" id="nk_postcode" name="nk_postcode" required maxlength="9" autocomplete="postal-code" autocapitalize="characters" value="<?php echo esc_attr( $val( 'postcode' ) ); ?>" data-nk-coverage="<?php echo esc_attr( nkc_setting( 'coverage_prefixes' ) ); ?>" aria-describedby="nk_postcode_note">
					<span class="nk-field__note" id="nk_postcode_note" aria-live="polite"></span>
				</p>
				<p class="nk-field nk-field--wide">
					<label for="nk_symptom"><?php esc_html_e( 'What\'s happening? Warning message or fault codes', 'nkcoding' ); ?></label>
					<textarea id="nk_symptom" name="nk_symptom" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'e.g. "AdBlue: no start in 380 miles", P20EE, came on after a long motorway run…', 'nkcoding' ); ?>"><?php echo esc_textarea( $val( 'symptom' ) ); ?></textarea>
				</p>
				<p class="nk-field">
					<label for="nk_location"><?php esc_html_e( 'Where should we do the work?', 'nkcoding' ); ?></label>
					<select id="nk_location" name="nk_location">
						<?php
						$opts = array(
							'mobile'   => __( 'Mobile — at my home or work', 'nkcoding' ),
							'workshop' => __( 'I\'ll bring the car to you', 'nkcoding' ),
							'trade'    => __( 'Trade — at my garage', 'nkcoding' ),
						);
						$cur  = $val( 'location' ) ?: ( $is_trade ? 'trade' : 'mobile' );
						foreach ( $opts as $k => $label ) {
							printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $cur, $k, false ), esc_html( $label ) );
						}
						?>
					</select>
				</p>
				<p class="nk-field">
					<label for="nk_date"><?php esc_html_e( 'Preferred date', 'nkcoding' ); ?></label>
					<input type="date" id="nk_date" name="nk_date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $val( 'date' ) ); ?>">
				</p>
				<p class="nk-field nk-field--wide">
					<label for="nk_vin"><?php esc_html_e( 'VIN (optional — speeds up coding & compatibility checks)', 'nkcoding' ); ?></label>
					<input type="text" id="nk_vin" name="nk_vin" maxlength="17" autocomplete="off" autocapitalize="characters" value="<?php echo esc_attr( $val( 'vin' ) ); ?>">
				</p>
			</div>
			<p class="nk-intake__small"><?php esc_html_e( 'We confirm the appointment time with you by phone or WhatsApp. If we find we can\'t help after checking your details, you get a full refund.', 'nkcoding' ); ?></p>
		</fieldset>
		<?php
	}

	public static function validate( $passed, $product_id ) {
		if ( ! self::wants_intake( $product_id ) || ! isset( $_POST['nk_reg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $passed; // e.g. "order again" or programmatic add.
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$reg = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['nk_reg'] ) ) ) );
		$pc  = strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['nk_postcode'] ?? '' ) ) ) );
		$vin = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['nk_vin'] ?? '' ) ) ) );
		// phpcs:enable
		if ( strlen( $reg ) < 2 || strlen( $reg ) > 8 ) {
			wc_add_notice( __( 'Please enter the vehicle registration.', 'nkcoding' ), 'error' );
			$passed = false;
		}
		if ( ! preg_match( '/^[A-Z]{1,2}[0-9][A-Z0-9]?\s?[0-9][A-Z]{2}$/', $pc ) ) {
			wc_add_notice( __( 'Please enter a full UK postcode for where the vehicle is.', 'nkcoding' ), 'error' );
			$passed = false;
		}
		if ( $vin && ! preg_match( '/^[A-HJ-NPR-Z0-9]{17}$/', $vin ) ) {
			wc_add_notice( __( 'That VIN doesn\'t look right — it should be 17 characters (no I, O or Q). Leave it blank if unsure.', 'nkcoding' ), 'error' );
			$passed = false;
		}
		return $passed;
	}

	public static function cart_item_data( $data, $product_id ) {
		if ( ! isset( $_POST['nk_reg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $data;
		}
		$intake = array();
		foreach ( self::FIELDS as $f ) {
			$raw = isset( $_POST[ "nk_$f" ] ) ? wp_unslash( $_POST[ "nk_$f" ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$val = 'symptom' === $f ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
			if ( in_array( $f, array( 'reg', 'vin', 'postcode' ), true ) ) {
				$val = strtoupper( $val );
			}
			if ( 'location' === $f && ! in_array( $val, array( 'mobile', 'workshop', 'trade' ), true ) ) {
				$val = 'mobile';
			}
			if ( 'date' === $f && $val && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ) {
				$val = '';
			}
			if ( '' !== $val ) {
				$intake[ $f ] = $val;
			}
		}
		if ( $intake ) {
			$data['nk_intake'] = $intake;
			$data['unique_key'] = md5( wp_json_encode( $intake ) . microtime() ); // Two cars = two lines.
		}
		return $data;
	}

	public static function labels() {
		return array(
			'reg'      => __( 'Registration', 'nkcoding' ),
			'vin'      => __( 'VIN', 'nkcoding' ),
			'symptom'  => __( 'Symptom / fault codes', 'nkcoding' ),
			'postcode' => __( 'Vehicle postcode', 'nkcoding' ),
			'location' => __( 'Where', 'nkcoding' ),
			'date'     => __( 'Preferred date', 'nkcoding' ),
		);
	}

	private static function pretty( $k, $v ) {
		if ( 'location' === $k ) {
			$map = array( 'mobile' => __( 'Mobile (customer address)', 'nkcoding' ), 'workshop' => __( 'Customer brings vehicle', 'nkcoding' ), 'trade' => __( 'At trade customer\'s garage', 'nkcoding' ) );
			return $map[ $v ] ?? $v;
		}
		if ( 'date' === $k ) {
			return date_i18n( 'D j M Y', strtotime( $v ) );
		}
		return $v;
	}

	public static function display_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['nk_intake'] ) ) {
			return $item_data;
		}
		$labels = self::labels();
		foreach ( $cart_item['nk_intake'] as $k => $v ) {
			$item_data[] = array( 'key' => $labels[ $k ] ?? $k, 'value' => esc_html( self::pretty( $k, $v ) ) );
		}
		return $item_data;
	}

	public static function order_item_meta( $item, $cart_item_key, $values ) {
		if ( empty( $values['nk_intake'] ) ) {
			return;
		}
		foreach ( $values['nk_intake'] as $k => $v ) {
			$item->add_meta_data( '_nk_' . $k, $v, true );
			$item->add_meta_data( self::labels()[ $k ] ?? $k, self::pretty( $k, $v ), true );
		}
	}

	public static function meta_label( $display_key, $meta ) {
		return $display_key;
	}

	/* ---------- Trade pricing ---------- */

	public static function is_trade_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return in_array( 'nk_trade', (array) wp_get_current_user()->roles, true );
	}

	public static function trade_price_field() {
		woocommerce_wp_text_input(
			array(
				'id'          => '_nk_trade_price',
				'label'       => __( 'Trade price', 'nkcoding' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'Charged to logged-in users with the "Trade garage" role. Leave blank to use the normal price.', 'nkcoding' ),
			)
		);
	}

	public static function save_trade_price( $product ) {
		if ( isset( $_POST['_nk_trade_price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo verifies the product save nonce.
			$product->update_meta_data( '_nk_trade_price', wc_format_decimal( wp_unslash( $_POST['_nk_trade_price'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		if ( isset( $_POST['post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$product->update_meta_data( '_nk_intake', isset( $_POST['_nk_intake'] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}

	public static function variation_trade_field( $loop, $variation_data, $variation ) {
		woocommerce_wp_text_input(
			array(
				'id'            => "_nk_trade_price_{$loop}",
				'name'          => "_nk_trade_price[{$loop}]",
				'value'         => get_post_meta( $variation->ID, '_nk_trade_price', true ),
				'label'         => __( 'Trade price', 'nkcoding' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'data_type'     => 'price',
				'wrapper_class' => 'form-row form-row-full',
			)
		);
	}

	public static function save_variation_trade( $variation, $i ) {
		if ( isset( $_POST['_nk_trade_price'][ $i ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$variation->update_meta_data( '_nk_trade_price', wc_format_decimal( wp_unslash( $_POST['_nk_trade_price'][ $i ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
	}

	public static function trade_price( $price, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $price;
		}
		if ( self::is_trade_user() ) {
			$trade = $product->get_meta( '_nk_trade_price', true );
			if ( '' !== $trade && null !== $trade && (float) $trade > 0 ) {
				return $trade;
			}
		}
		return $price;
	}

	public static function variation_hash( $hash ) {
		$hash[] = self::is_trade_user() ? 'nk_trade' : 'retail';
		return $hash;
	}

	public static function price_html( $html, $product ) {
		if ( self::is_trade_user() && $product->get_meta( '_nk_trade_price', true ) ) {
			$html .= ' <span class="nk-trade-flag">' . esc_html__( 'Trade price', 'nkcoding' ) . '</span>';
		}
		return $html;
	}

	/* ---------- Checkout ---------- */

	public static function checkout_fields( $fields ) {
		// Nothing ships: keep only what we need to contact and invoice the customer.
		unset( $fields['billing']['billing_address_2'], $fields['billing']['billing_state'] );
		if ( isset( $fields['billing']['billing_company'] ) ) {
			$fields['billing']['billing_company']['label'] = __( 'Garage / company name (trade)', 'nkcoding' );
		}
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required'] = true;
			$fields['billing']['billing_phone']['label']    = __( 'Mobile (for appointment confirmation)', 'nkcoding' );
		}
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['placeholder'] = __( 'Access notes, parking, best time to call…', 'nkcoding' );
		}
		return $fields;
	}
}
