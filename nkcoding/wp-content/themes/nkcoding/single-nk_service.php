<?php
/**
 * Problem / service page.
 * Order follows the customer's questions: what is it → why → how you fix it →
 * will it work on my car → what does it cost / book → FAQs → where.
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$s        = nkc_service();
	$cat      = nkc_primary_term( get_the_ID(), 'nk_category' );
	$marques  = get_the_terms( get_the_ID(), 'nk_marque' );
	$symptoms = get_the_terms( get_the_ID(), 'nk_symptom' );
	$areas    = get_terms( array( 'taxonomy' => 'nk_area', 'hide_empty' => false ) );
	$short    = get_post_meta( get_the_ID(), '_nk_short', true ) ?: get_the_title();
	$booking  = array(
		'fixed'   => array( __( 'Fixed price', 'nkcoding' ), __( 'Pay online when you book. Full refund if a compatibility issue we couldn\'t see in advance stops the job.', 'nkcoding' ) ),
		'deposit' => array( __( 'Diagnostic deposit', 'nkcoding' ), __( 'Covers diagnosis and is deducted from your repair. You get a firm price before any parts or extra work.', 'nkcoding' ) ),
		'quote'   => array( __( 'Assessment deposit', 'nkcoding' ), __( 'We confirm what\'s possible for your exact car first. The deposit is deducted from the final price.', 'nkcoding' ) ),
	);
	$b        = $booking[ $s['booking'] ] ?? $booking['fixed'];
	?>
<main id="main" class="nk-main">
	<div class="nk-service-hero">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<div class="nk-service-hero__grid">
				<div>
					<?php if ( $cat ) : ?>
						<a class="nk-eyebrow nk-eyebrow--link" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
					<?php endif; ?>
					<h1 class="nk-service-hero__title"><?php echo esc_html( $s['headline'] ); ?></h1>
					<p class="nk-service-hero__lede"><?php echo esc_html( $s['summary'] ); ?></p>
					<ul class="nk-facts">
						<?php if ( null !== $s['price_from'] ) : ?>
							<li><span><?php echo 'deposit' === $s['booking'] || 'quote' === $s['booking'] ? esc_html__( 'Deposit', 'nkcoding' ) : esc_html__( 'From', 'nkcoding' ); ?></span><strong><?php echo esc_html( nkc_money( $s['price_from'] ) ); ?></strong></li>
						<?php endif; ?>
						<?php if ( $s['turnaround'] ) : ?>
							<li><span><?php esc_html_e( 'Typical time', 'nkcoding' ); ?></span><strong><?php echo esc_html( $s['turnaround'] ); ?></strong></li>
						<?php endif; ?>
						<?php if ( $s['mode'] ) : ?>
							<li><span><?php esc_html_e( 'Where', 'nkcoding' ); ?></span><strong><?php echo esc_html( $s['mode'] ); ?></strong></li>
						<?php endif; ?>
					</ul>
					<div class="nk-service-hero__cta">
						<a class="nk-btn nk-btn--primary nk-btn--lg" href="#book"><?php echo nkc_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Book now', 'nkcoding' ); ?></a>
						<?php if ( nkc_whatsapp_url() ) : ?>
							<a class="nk-btn nk-btn--ghost-light nk-btn--lg" href="<?php echo esc_url( nkc_whatsapp_url( sprintf( /* translators: %s service */ __( 'Hi, I\'d like to check if you can help with: %s. My reg is ', 'nkcoding' ), $short ) ) ); ?>" target="_blank" rel="noopener"><?php echo nkc_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Ask first on WhatsApp', 'nkcoding' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
				<div class="nk-service-hero__art" aria-hidden="true">
					<span><?php echo nkc_icon( $s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</div>
			</div>
		</div>
	</div>

	<div class="nk-wrap nk-service">
		<div class="nk-service__main">

			<?php if ( $s['triggers'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-why">
					<h2 id="nk-why"><?php esc_html_e( 'What causes it', 'nkcoding' ); ?></h2>
					<ul class="nk-ticks nk-ticks--cause">
						<?php foreach ( $s['triggers'] as $t ) : ?>
							<li><?php echo esc_html( $t ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $s['resolution'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-how">
					<h2 id="nk-how"><?php esc_html_e( 'How we fix it', 'nkcoding' ); ?></h2>
					<ol class="nk-process">
						<?php foreach ( $s['resolution'] as $r ) : ?>
							<li><?php echo esc_html( $r ); ?></li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<?php if ( $s['caveats'] || ( $marques && ! is_wp_error( $marques ) ) ) : ?>
				<section class="nk-block nk-caveats" aria-labelledby="nk-compat">
					<h2 id="nk-compat"><?php echo nkc_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Compatibility & honest caveats', 'nkcoding' ); ?></h2>
					<?php if ( $marques && ! is_wp_error( $marques ) ) : ?>
						<?php
						$top = array_filter( $marques, static fn( $m ) => 0 === $m->parent );
						$sub = array_filter( $marques, static fn( $m ) => 0 !== $m->parent );
						$fmt = static function ( $terms ) {
							return implode( ', ', array_map( static fn( $m ) => '<a href="' . esc_url( get_term_link( $m ) ) . '">' . esc_html( $m->name ) . '</a>', $terms ) );
						};
						?>
						<p class="nk-caveats__marques"><strong><?php esc_html_e( 'Marques:', 'nkcoding' ); ?></strong> <?php echo wp_kses_post( $fmt( $top ) ); ?>
						<?php if ( $sub ) : ?>
							<br><strong><?php esc_html_e( 'Common platforms:', 'nkcoding' ); ?></strong> <?php echo wp_kses_post( $fmt( $sub ) ); ?>
						<?php endif; ?>
						</p>
					<?php endif; ?>
					<ul>
						<?php foreach ( $s['caveats'] as $c ) : ?>
							<li><?php echo esc_html( $c ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( trim( get_the_content() ) ) : ?>
				<section class="nk-block nk-prose">
					<?php the_content(); ?>
				</section>
			<?php endif; ?>

			<?php if ( $s['prep'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-prep">
					<h2 id="nk-prep"><?php esc_html_e( 'Have this ready when you book', 'nkcoding' ); ?></h2>
					<ul class="nk-ticks">
						<?php foreach ( $s['prep'] as $p ) : ?>
							<li><?php echo esc_html( $p ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $s['faqs'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-faq">
					<h2 id="nk-faq"><?php esc_html_e( 'Questions people ask', 'nkcoding' ); ?></h2>
					<div class="nk-faq">
						<?php foreach ( $s['faqs'] as $i => $f ) : ?>
							<details<?php echo 0 === $i ? ' open' : ''; ?>><summary><?php echo esc_html( $f['q'] ); ?></summary><div><p><?php echo esc_html( $f['a'] ); ?></p></div></details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( $areas && ! is_wp_error( $areas ) ) : ?>
				<section class="nk-block nk-local" aria-labelledby="nk-local">
					<h2 id="nk-local"><?php echo nkc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( sprintf( /* translators: %s service name */ __( '%s near you', 'nkcoding' ), $short ) ); ?></h2>
					<p><?php esc_html_e( 'Mobile across North Kent (often within a day or two for urgent faults), south-east London and Essex weekly, and Sussex and wider London on planned days.', 'nkcoding' ); ?></p>
					<p class="nk-chiplinks">
						<?php foreach ( $areas as $a ) : ?>
							<a href="<?php echo esc_url( get_term_link( $a ) ); ?>"><?php echo esc_html( $a->name ); ?></a>
						<?php endforeach; ?>
					</p>
				</section>
			<?php endif; ?>
		</div>

		<aside class="nk-service__aside">
			<div class="nk-book" id="book" tabindex="-1">
				<p class="nk-book__type nk-tag nk-tag--<?php echo esc_attr( $s['booking'] ); ?>"><?php echo esc_html( $b[0] ); ?></p>
				<h2 class="nk-book__title"><?php echo esc_html( $short ); ?></h2>
				<?php
				if ( $s['product'] && function_exists( 'woocommerce_template_single_add_to_cart' ) ) :
					$GLOBALS['product'] = $s['product']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					wc_print_notices();
					?>
					<p class="nk-book__price"><?php echo wp_kses_post( $s['product']->get_price_html() ); ?></p>
					<p class="nk-book__note"><?php echo esc_html( $b[1] ); ?></p>
					<div class="nk-book__form">
						<?php woocommerce_template_single_add_to_cart(); ?>
					</div>
				<?php else : ?>
					<?php if ( null !== $s['price_from'] ) : ?>
						<p class="nk-book__price"><?php echo esc_html( sprintf( /* translators: %s price */ __( 'From %s', 'nkcoding' ), nkc_money( $s['price_from'] ) ) ); ?></p>
					<?php endif; ?>
					<p class="nk-book__note"><?php esc_html_e( 'Send us your registration and what\'s happening and we\'ll confirm a price and time.', 'nkcoding' ); ?></p>
					<?php $contact = get_page_by_path( 'contact' ); ?>
					<?php if ( $contact ) : ?>
						<a class="nk-btn nk-btn--primary nk-btn--block" href="<?php echo esc_url( get_permalink( $contact ) ); ?>"><?php esc_html_e( 'Request a booking', 'nkcoding' ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
				<ul class="nk-book__trust">
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Time confirmed by phone or WhatsApp', 'nkcoding' ); ?></li>
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Manufacturer-level software', 'nkcoding' ); ?></li>
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Garages: trade prices on account', 'nkcoding' ); ?></li>
				</ul>
				<?php if ( nkc_tel() ) : ?>
					<p class="nk-book__call"><?php esc_html_e( 'Prefer to talk?', 'nkcoding' ); ?> <a href="tel:<?php echo esc_attr( nkc_tel() ); ?>"><?php echo esc_html( nkc_setting( 'phone' ) ); ?></a></p>
				<?php endif; ?>
			</div>
		</aside>
	</div>

	<?php
	// Related: share a symptom first, then category.
	$related_ids = array();
	if ( $symptoms && ! is_wp_error( $symptoms ) ) {
		$related_ids = get_posts(
			array(
				'post_type'      => 'nk_service',
				'posts_per_page' => 3,
				'post__not_in'   => array( get_the_ID() ),
				'fields'         => 'ids',
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'tax_query'      => array( array( 'taxonomy' => 'nk_symptom', 'terms' => wp_list_pluck( $symptoms, 'term_id' ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}
	if ( count( $related_ids ) < 3 && $cat ) {
		$related_ids = array_merge(
			$related_ids,
			get_posts(
				array(
					'post_type'      => 'nk_service',
					'posts_per_page' => 3 - count( $related_ids ),
					'post__not_in'   => array_merge( array( get_the_ID() ), $related_ids ),
					'fields'         => 'ids',
					'tax_query'      => array( array( 'taxonomy' => 'nk_category', 'terms' => $cat->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			)
		);
	}
	if ( $related_ids && class_exists( 'NKC_Directory' ) ) :
		?>
		<section class="nk-section nk-section--alt">
			<div class="nk-wrap">
				<h2><?php esc_html_e( 'Related fixes', 'nkcoding' ); ?></h2>
				<ul class="nk-cards nk-cards--3" role="list">
					<?php
					foreach ( $related_ids as $rid ) {
						echo NKC_Directory::card( get_post( $rid ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/cta-band', null, array( 'heading' => __( 'Not sure this is your fault?', 'nkcoding' ) ) ); ?>
</main>
	<?php
endwhile;
get_footer();
