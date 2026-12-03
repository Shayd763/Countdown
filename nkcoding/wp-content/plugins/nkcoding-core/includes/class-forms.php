<?php
/**
 * Two small, dependency-free forms:
 *   [nk_enquiry]      "Describe your fault" / compatibility check (Contact page)
 *   [nk_trade_apply]  Trade account application (Trade page)
 *
 * Both email the enquiry address in Settings → NK Coding and are saved under
 * Fixes & Services → Enquiries (so nothing is lost if email fails). Spam protection:
 * nonce, honeypot, minimum fill time and a per-IP rate limit.
 * Swap for Fluent Forms / Gravity Forms later if you want a CRM — the page
 * layout doesn't depend on these shortcodes.
 */

defined( 'ABSPATH' ) || exit;

class NKC_Forms {

	public static function init() {
		add_shortcode( 'nk_enquiry', array( __CLASS__, 'enquiry' ) );
		add_shortcode( 'nk_trade_apply', array( __CLASS__, 'trade' ) );
		add_action( 'admin_post_nopriv_nkc_form', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nkc_form', array( __CLASS__, 'handle' ) );
		add_action( 'init', array( __CLASS__, 'register_inbox' ) );
	}

	/** Every enquiry is also stored privately in wp-admin, so nothing is lost if email fails. */
	public static function register_inbox() {
		register_post_type(
			'nk_enquiry',
			array(
				'labels'          => array(
					'name'          => __( 'Enquiries', 'nkcoding' ),
					'singular_name' => __( 'Enquiry', 'nkcoding' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'edit.php?post_type=nk_service',
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}

	private static function open( $type ) {
		if ( nkc_is_static() ) {
			// Static site: assets/js/static.js sends it by WhatsApp, email or the form service in nk-config.js.
			return '<form class="nk-form" data-nk-static-form="' . esc_attr( $type ) . '">'
				. '<p class="nk-hp" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		}
		$out  = '<form class="nk-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= wp_nonce_field( 'nkc_form_' . $type, '_nkc', true, false );
		$out .= '<input type="hidden" name="action" value="nkc_form"><input type="hidden" name="type" value="' . esc_attr( $type ) . '">';
		$out .= '<input type="hidden" name="ts" value="' . esc_attr( time() ) . '">';
		$out .= '<input type="hidden" name="back" value="' . esc_url( get_permalink() ) . '">';
		$out .= '<p class="nk-hp" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		return $out;
	}

	private static function notice() {
		if ( nkc_is_static() ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$s = isset( $_GET['nk_sent'] ) ? sanitize_key( $_GET['nk_sent'] ) : '';
		if ( 'ok' === $s ) {
			return '<div class="nk-alert nk-alert--ok" role="status">' . nkc_icon( 'check' ) . '<p><strong>' . esc_html__( 'Thanks — got it.', 'nkcoding' ) . '</strong> ' . esc_html__( 'We\'ll reply by phone, WhatsApp or email, usually the same working day.', 'nkcoding' ) . '</p></div>';
		}
		if ( 'err' === $s ) {
			return '<div class="nk-alert nk-alert--err" role="alert">' . nkc_icon( 'alert' ) . '<p>' . esc_html__( 'Sorry, that didn\'t send. Please check the required fields, or call / WhatsApp us instead.', 'nkcoding' ) . '</p></div>';
		}
		return '';
	}

	private static function field( $name, $label, $type = 'text', $required = false, $extra = '' ) {
		$id  = 'nkf-' . $name;
		$req = $required ? ' required' : '';
		$out = '<p class="nk-field' . ( 'textarea' === $type ? ' nk-field--wide' : '' ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $required ? ' <abbr title="required">*</abbr>' : '' ) . '</label>';
		if ( 'textarea' === $type ) {
			$out .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4"' . $req . ' ' . $extra . '></textarea>';
		} else {
			$out .= '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '"' . $req . ' ' . $extra . '>';
		}
		return $out . '</p>';
	}

	public static function enquiry() {
		$out  = self::notice();
		$out .= self::open( 'enquiry' );
		$out .= '<div class="nk-intake__grid">';
		$out .= self::field( 'name', __( 'Your name', 'nkcoding' ), 'text', true, 'autocomplete="name"' );
		$out .= self::field( 'phone', __( 'Mobile', 'nkcoding' ), 'tel', true, 'autocomplete="tel"' );
		$out .= self::field( 'email', __( 'Email', 'nkcoding' ), 'email', false, 'autocomplete="email"' );
		$out .= self::field( 'reg', __( 'Registration', 'nkcoding' ), 'text', true, 'autocapitalize="characters" maxlength="10"' );
		$out .= self::field( 'postcode', __( 'Postcode where the car is', 'nkcoding' ), 'text', true, 'autocomplete="postal-code" autocapitalize="characters" maxlength="9"' );
		$out .= self::field( 'vin', __( 'VIN (optional)', 'nkcoding' ), 'text', false, 'maxlength="17" autocapitalize="characters"' );
		$out .= self::field( 'message', __( 'What\'s happening, or what would you like coded?', 'nkcoding' ), 'textarea', true, 'placeholder="' . esc_attr__( 'Warning messages, fault codes, when it started, anything already replaced…', 'nkcoding' ) . '"' );
		$out .= '</div>';
		$out .= '<p class="nk-form__consent">' . esc_html__( 'We only use these details to reply to you about your vehicle.', 'nkcoding' ) . '</p>';
		$out .= self::submit( __( 'Send — we\'ll check and reply', 'nkcoding' ) ) . '</form>';
		return $out;
	}

	public static function trade() {
		$out  = self::notice();
		$out .= self::open( 'trade' );
		$out .= '<div class="nk-intake__grid">';
		$out .= self::field( 'company', __( 'Garage / business name', 'nkcoding' ), 'text', true, 'autocomplete="organization"' );
		$out .= self::field( 'name', __( 'Contact name', 'nkcoding' ), 'text', true, 'autocomplete="name"' );
		$out .= self::field( 'phone', __( 'Phone', 'nkcoding' ), 'tel', true, 'autocomplete="tel"' );
		$out .= self::field( 'email', nkc_is_static() ? __( 'Email', 'nkcoding' ) : __( 'Email (your trade login)', 'nkcoding' ), 'email', true, 'autocomplete="email"' );
		$out .= self::field( 'postcode', __( 'Workshop postcode', 'nkcoding' ), 'text', true, 'autocomplete="postal-code" autocapitalize="characters"' );
		$out .= self::field( 'message', __( 'Marques you see most & the jobs you\'d send us', 'nkcoding' ), 'textarea', false );
		$out .= '</div>' . self::submit( __( 'Apply for a trade account', 'nkcoding' ) ) . '</form>';
		return $out;
	}

	/** Submit button; on the static site, a WhatsApp / email pair. */
	private static function submit( $label ) {
		if ( ! nkc_is_static() ) {
			return '<button class="nk-btn nk-btn--lg" type="submit">' . esc_html( $label ) . '</button>';
		}
		return '<div class="nk-form__send">'
			. '<button class="nk-btn nk-btn--lg nk-btn--primary" type="submit" value="whatsapp">' . esc_html__( 'Send on WhatsApp', 'nkcoding' ) . '</button>'
			. '<button class="nk-btn nk-btn--lg nk-btn--outline" type="submit" value="email" data-nk-send-email>' . esc_html__( 'Send by email', 'nkcoding' ) . '</button>'
			. '</div><p class="nk-form__status" data-nk-form-status role="status" hidden></p>';
	}

	public static function handle() {
		$type = isset( $_POST['type'] ) && 'trade' === $_POST['type'] ? 'trade' : 'enquiry';
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : home_url( '/' );
		$back = wp_validate_redirect( $back, home_url( '/' ) );
		$fail = static function () use ( $back ) {
			wp_safe_redirect( add_query_arg( 'nk_sent', 'err', $back ) . '#main' );
			exit;
		};

		if ( ! isset( $_POST['_nkc'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_nkc'] ), 'nkc_form_' . $type ) ) {
			$fail();
		}
		// Honeypot or filled in faster than a human could → pretend success.
		$ts = isset( $_POST['ts'] ) ? (int) $_POST['ts'] : 0;
		if ( ! empty( $_POST['website'] ) || ( time() - $ts ) < 3 ) {
			wp_safe_redirect( add_query_arg( 'nk_sent', 'ok', $back ) . '#main' );
			exit;
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'nkc_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			$fail();
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );

		$fields = 'trade' === $type
			? array( 'company' => 'Business', 'name' => 'Contact', 'phone' => 'Phone', 'email' => 'Email', 'postcode' => 'Postcode', 'message' => 'Notes' )
			: array( 'name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'reg' => 'Registration', 'postcode' => 'Postcode', 'vin' => 'VIN', 'message' => 'Message' );
		$required = 'trade' === $type ? array( 'company', 'name', 'phone', 'email', 'postcode' ) : array( 'name', 'phone', 'reg', 'postcode', 'message' );

		$data = array();
		foreach ( $fields as $k => $label ) {
			$raw        = isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$data[ $k ] = 'message' === $k ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
			if ( in_array( $k, $required, true ) && '' === trim( $data[ $k ] ) ) {
				$fail();
			}
		}
		if ( $data['email'] && ! is_email( $data['email'] ) ) {
			$fail();
		}

		$subject = 'trade' === $type
			? sprintf( '[Trade application] %s', $data['company'] )
			: sprintf( '[Enquiry] %s — %s', strtoupper( $data['reg'] ), $data['postcode'] );
		$body    = '';
		foreach ( $fields as $k => $label ) {
			$body .= $label . ': ' . $data[ $k ] . "\n";
		}
		$body   .= "\nSent from: " . $back . "\n";
		if ( 'trade' === $type ) {
			$body .= "\nTo approve: create (or edit) the user for this email in Users and set the role to \"Trade garage\". Trade prices then apply automatically when they log in.\n";
		}
		$headers = array();
		if ( $data['email'] ) {
			$headers[] = 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>';
		}
		$stored = wp_insert_post(
			array(
				'post_type'    => 'nk_enquiry',
				'post_status'  => 'private',
				'post_title'   => $subject,
				'post_content' => $body,
			)
		);
		$sent = wp_mail( nkc_setting( 'email', get_option( 'admin_email' ) ), $subject, $body, $headers );
		if ( $stored && ! is_wp_error( $stored ) ) {
			update_post_meta( $stored, '_nk_emailed', $sent ? 'yes' : 'no' );
		}
		do_action( 'nkc_form_submitted', $type, $data, $sent );

		$ok = $sent || ( $stored && ! is_wp_error( $stored ) );
		wp_safe_redirect( add_query_arg( 'nk_sent', $ok ? 'ok' : 'err', $back ) . '#main' );
		exit;
	}
}
