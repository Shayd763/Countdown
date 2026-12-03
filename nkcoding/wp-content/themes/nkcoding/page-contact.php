<?php
/**
 * Contact: form beside direct contact options.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="nk-main">
	<header class="nk-page-head">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<h1><?php the_title(); ?></h1>
		</div>
	</header>
	<div class="nk-wrap nk-contact nk-section nk-section--tight">
		<div class="nk-prose nk-contact__form"><?php the_content(); ?></div>
		<aside class="nk-contact__aside">
			<div class="nk-card-plain">
				<h2><?php esc_html_e( 'Quicker by phone or WhatsApp', 'nkcoding' ); ?></h2>
				<p><?php esc_html_e( 'A photo of the dashboard warning (and the reg) is often all we need to tell you what\'s going on.', 'nkcoding' ); ?></p>
				<?php nkt_contact_actions( 'stack' ); ?>
				<?php $hours = array_filter( array_map( 'trim', explode( "\n", (string) nkc_setting( 'hours' ) ) ) ); ?>
				<?php if ( $hours ) : ?>
					<h3><?php echo nkc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Hours', 'nkcoding' ); ?></h3>
					<ul class="nk-hours">
						<?php
						$days = array( 'Mo' => 'Mon', 'Tu' => 'Tue', 'We' => 'Wed', 'Th' => 'Thu', 'Fr' => 'Fri', 'Sa' => 'Sat', 'Su' => 'Sun' );
						foreach ( $hours as $h ) {
							echo '<li>' . esc_html( strtr( $h, $days ) ) . '</li>';
						}
						?>
					</ul>
				<?php endif; ?>
				<?php if ( '1' !== nkc_setting( 'hide_address', '1' ) && nkc_setting( 'street' ) ) : ?>
					<h3><?php echo nkc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Address', 'nkcoding' ); ?></h3>
					<p><?php echo esc_html( implode( ', ', array_filter( array( nkc_setting( 'street' ), nkc_setting( 'locality' ), nkc_setting( 'postcode' ) ) ) ) ); ?></p>
				<?php else : ?>
					<h3><?php echo nkc_icon( 'van' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Mobile service', 'nkcoding' ); ?></h3>
					<p><?php esc_html_e( 'We come to you across North Kent, London, Essex and Sussex.', 'nkcoding' ); ?></p>
				<?php endif; ?>
			</div>
		</aside>
	</div>
</main>
	<?php
endwhile;
get_footer();
