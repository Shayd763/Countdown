<?php defined( 'ABSPATH' ) || exit; ?>

<footer class="nk-footer">
	<div class="nk-wrap nk-footer__grid">
		<section class="nk-footer__about">
			<p class="nk-footer__brand"><span class="nk-brand__nk">NK</span><span class="nk-brand__coding">Coding</span></p>
			<p><?php esc_html_e( 'Mobile dealer-level diagnostics and coding for car owners and independent garages. Honest about what\'s possible before you book.', 'nkcoding' ); ?></p>
			<?php nkt_contact_actions( 'footer' ); ?>
			<?php if ( nkc_setting( 'email' ) ) : ?>
				<p class="nk-footer__email"><a href="mailto:<?php echo esc_attr( antispambot( nkc_setting( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( nkc_setting( 'email' ) ) ); ?></a></p>
			<?php endif; ?>
		</section>

		<section>
			<h2 class="nk-footer__h"><?php esc_html_e( 'Common fixes', 'nkcoding' ); ?></h2>
			<ul class="nk-footer__list">
				<?php
				$services = get_posts( array( 'post_type' => 'nk_service', 'posts_per_page' => 8, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
				foreach ( $services as $s ) {
					echo '<li><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( get_post_meta( $s->ID, '_nk_short', true ) ?: get_the_title( $s ) ) . '</a></li>';
				}
				?>
			</ul>
		</section>

		<section>
			<h2 class="nk-footer__h"><?php esc_html_e( 'Areas', 'nkcoding' ); ?></h2>
			<ul class="nk-footer__list">
				<?php
				foreach ( nkt_terms( 'nk_area' ) as $t ) {
					echo '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
					foreach ( nkt_terms( 'nk_area', array( 'parent' => $t->term_id ) ) as $c ) {
						echo '<li class="nk-footer__sub"><a href="' . esc_url( get_term_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
					}
				}
				?>
			</ul>
		</section>

		<section>
			<h2 class="nk-footer__h"><?php esc_html_e( 'Marques', 'nkcoding' ); ?></h2>
			<ul class="nk-footer__list">
				<?php
				foreach ( nkt_terms( 'nk_marque' ) as $t ) {
					echo '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
				}
				?>
			</ul>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => 'nav',
					'container_class' => 'nk-footer__menu',
					'container_aria_label' => __( 'Footer', 'nkcoding' ),
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</section>
	</div>
	<div class="nk-wrap nk-footer__legal">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . nkc_setting( 'business_name' ) ); ?>. <?php esc_html_e( 'We never remove emissions equipment, alter mileage or disable safety systems.', 'nkcoding' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
