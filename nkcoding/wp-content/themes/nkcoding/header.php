<?php defined( 'ABSPATH' ) || exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.className=document.documentElement.className.replace('no-js','js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="nk-skip" href="#main"><?php esc_html_e( 'Skip to content', 'nkcoding' ); ?></a>
<div class="nk-progress" aria-hidden="true"><span data-nk-progress></span></div>

<div class="nk-strip">
	<div class="nk-wrap nk-strip__inner">
		<p><?php esc_html_e( 'North Kent & London', 'nkcoding' ); ?> <span aria-hidden="true">·</span> <?php esc_html_e( 'Essex & Sussex by appointment', 'nkcoding' ); ?> <span aria-hidden="true">·</span> <?php esc_html_e( 'Fully mobile', 'nkcoding' ); ?></p>
		<?php if ( nkc_tel() ) : ?>
			<a href="tel:<?php echo esc_attr( nkc_tel() ); ?>"><?php echo esc_html( nkc_setting( 'phone' ) ); ?></a>
		<?php endif; ?>
	</div>
</div>

<header class="nk-header" data-nk-header>
	<div class="nk-wrap nk-header__inner">
		<a class="nk-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'nk-brand__logo', 'alt' => esc_attr( nkc_setting( 'business_name' ) ), 'loading' => 'eager', 'fetchpriority' => 'high' ) );
			} else {
				echo '<span class="nk-brand__nk">NK</span><span class="nk-brand__coding">Coding</span>';
			}
			?>
		</a>

		<nav class="nk-nav" id="nk-nav" aria-label="<?php esc_attr_e( 'Main', 'nkcoding' ); ?>" data-nk-nav>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'nk-nav__list',
					'depth'          => 2,
					'fallback_cb'    => static function () {
						echo '<ul class="nk-nav__list"><li><a href="' . esc_url( (string) get_post_type_archive_link( 'nk_service' ) ) . '">' . esc_html__( 'Find a fix', 'nkcoding' ) . '</a></li></ul>';
					},
				)
			);
			$contact = get_page_by_path( 'contact' );
			if ( $contact ) {
				echo '<a class="nk-btn nk-btn--primary nk-nav__cta" href="' . esc_url( get_permalink( $contact ) ) . '">' . esc_html__( 'Request a booking', 'nkcoding' ) . ' <span class="nk-arrow" aria-hidden="true">→</span></a>';
			}
			?>
		</nav>

		<div class="nk-header__actions">
			<?php nkt_cart_link(); ?>
			<button class="nk-menu-toggle" type="button" aria-expanded="false" aria-controls="nk-nav" data-nk-menu-toggle>
				<span class="nk-menu-toggle__bars" aria-hidden="true"><span></span><span></span><span></span></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'nkcoding' ); ?></span>
			</button>
		</div>
	</div>
</header>
