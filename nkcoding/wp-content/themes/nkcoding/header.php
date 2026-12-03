<?php defined( 'ABSPATH' ) || exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="nk-skip" href="#main"><?php esc_html_e( 'Skip to content', 'nkcoding' ); ?></a>

<header class="nk-header" data-nk-header>
	<div class="nk-wrap nk-header__inner">
		<a class="nk-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'nk-brand__logo', 'alt' => esc_attr( nkc_setting( 'business_name' ) ), 'loading' => 'eager', 'fetchpriority' => 'high' ) );
			} else {
				?>
				<span class="nk-brand__mark" aria-hidden="true"><?php echo nkc_icon( 'gauge' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="nk-brand__text"><strong>NK</strong> Coding<small><?php esc_html_e( 'Diagnostics & coding', 'nkcoding' ); ?></small></span>
				<?php
			}
			?>
		</a>

		<button class="nk-menu-toggle" type="button" aria-expanded="false" aria-controls="nk-nav" data-nk-menu-toggle>
			<span class="nk-menu-toggle__open"><?php echo nkc_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="nk-menu-toggle__close"><?php echo nkc_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'nkcoding' ); ?></span>
		</button>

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
			?>
			<div class="nk-nav__cta">
				<?php
				$contact = get_page_by_path( 'contact' );
				if ( $contact ) {
					echo '<a class="nk-btn nk-btn--primary" href="' . esc_url( get_permalink( $contact ) ) . '">' . esc_html__( 'Free compatibility check', 'nkcoding' ) . '</a>';
				}
				?>
			</div>
		</nav>

		<div class="nk-header__actions">
			<?php if ( nkc_tel() ) : ?>
				<a class="nk-header__phone" href="tel:<?php echo esc_attr( nkc_tel() ); ?>">
					<?php echo nkc_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span><?php echo esc_html( nkc_setting( 'phone' ) ); ?></span>
				</a>
			<?php endif; ?>
			<?php nkt_cart_link(); ?>
		</div>
	</div>
</header>
