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
	$systems  = get_the_terms( get_the_ID(), 'nk_system' );
	$types    = function_exists( 'nkc_requirement_types' ) ? nkc_requirement_types() : array();
	$req      = $s['requires'] ?? array();
	$lead     = array_values( array_diff( $req, array( 'coding' ) ) )[0] ?? ( $req ? 'coding' : '' );
	$areas    = get_terms( array( 'taxonomy' => 'nk_area', 'hide_empty' => false ) );
	$short    = get_post_meta( get_the_ID(), '_nk_short', true ) ?: get_the_title();
	$booking  = array(
		'fixed'   => array( __( 'Fixed price', 'nkcoding' ), __( 'Pay online when you book. Full refund if a compatibility issue we couldn\'t see in advance stops the job.', 'nkcoding' ) ),
		'deposit' => array( __( 'Diagnostic deposit', 'nkcoding' ), __( 'Covers diagnosis and comes off your repair. You get a firm price before any parts or extra work.', 'nkcoding' ) ),
		'quote'   => array( __( 'Assessment deposit', 'nkcoding' ), __( 'We confirm what\'s possible for your exact car first. The deposit comes off the final price.', 'nkcoding' ) ),
	);
	$b   = $booking[ $s['booking'] ] ?? $booking['fixed'];
	$n   = 0;
	$num = static function () use ( &$n ) {
		return str_pad( (string) ++$n, 2, '0', STR_PAD_LEFT );
	};
	?>
<main id="main" class="nk-main">
	<header class="nk-service-hero">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<?php if ( $cat ) : ?>
				<a class="nk-label nk-load" style="--d:0" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
			<?php endif; ?>
			<h1 class="nk-service-hero__title nk-load" style="--d:1"><?php echo esc_html( $s['headline'] ); ?></h1>
			<p class="nk-service-hero__lede nk-load" style="--d:2"><?php echo esc_html( $s['summary'] ); ?></p>
			<div class="nk-service-hero__cta nk-load" style="--d:3">
				<a class="nk-btn nk-btn--primary" href="#book"><?php esc_html_e( 'Book this job', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a>
				<?php if ( nkc_whatsapp_url() ) : ?>
					<a class="nk-btn nk-btn--outline" href="<?php echo esc_url( nkc_whatsapp_url( sprintf( /* translators: %s service */ __( 'Hi, I\'d like to check if you can help with: %s. My reg is ', 'nkcoding' ), $short ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask first on WhatsApp', 'nkcoding' ); ?></a>
				<?php endif; ?>
			</div>
			<dl class="nk-ledger nk-load" style="--d:4">
				<?php if ( null !== $s['price_from'] ) : ?>
					<div><dt><?php echo in_array( $s['booking'], array( 'deposit', 'quote' ), true ) ? esc_html__( 'Deposit', 'nkcoding' ) : esc_html__( 'From', 'nkcoding' ); ?></dt><dd><?php echo esc_html( nkc_money( $s['price_from'] ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( $s['turnaround'] ) : ?>
					<div><dt><?php esc_html_e( 'Typical time', 'nkcoding' ); ?></dt><dd><?php echo esc_html( $s['turnaround'] ); ?></dd></div>
				<?php endif; ?>
				<?php if ( $s['mode'] ) : ?>
					<div><dt><?php esc_html_e( 'Where', 'nkcoding' ); ?></dt><dd><?php echo esc_html( $s['mode'] ); ?></dd></div>
				<?php endif; ?>
				<?php if ( $lead ) : ?>
					<div><dt><?php esc_html_e( 'Job type', 'nkcoding' ); ?></dt><dd><a href="#nk-compat"><?php echo esc_html( $types[ $lead ]['label'] ); ?></a></dd></div>
				<?php else : ?>
					<div><dt><?php esc_html_e( 'Booking', 'nkcoding' ); ?></dt><dd><?php echo esc_html( $b[0] ); ?></dd></div>
				<?php endif; ?>
			</dl>
		</div>
	</header>

	<div class="nk-wrap nk-service">
		<div class="nk-service__main">

			<?php if ( $s['triggers'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-why" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Causes', 'nkcoding' ); ?></p>
					<h2 id="nk-why"><?php esc_html_e( 'What usually causes it', 'nkcoding' ); ?></h2>
					<ul class="nk-list">
						<?php foreach ( $s['triggers'] as $t ) : ?>
							<li><?php echo esc_html( $t ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $s['resolution'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-how" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Method', 'nkcoding' ); ?></p>
					<h2 id="nk-how"><?php esc_html_e( 'How we put it right', 'nkcoding' ); ?></h2>
					<ol class="nk-process">
						<?php foreach ( $s['resolution'] as $r ) : ?>
							<li><?php echo esc_html( $r ); ?></li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<?php if ( $s['caveats'] || $req || ( $marques && ! is_wp_error( $marques ) ) ) : ?>
				<section class="nk-block nk-caveats" aria-labelledby="nk-compat" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Compatibility', 'nkcoding' ); ?></p>
					<h2 id="nk-compat"><?php esc_html_e( 'Will it work on your car?', 'nkcoding' ); ?></h2>
					<?php if ( $req ) : ?>
						<div class="nk-jobtype">
							<p class="nk-jobtype__h"><?php esc_html_e( 'What this job depends on', 'nkcoding' ); ?></p>
							<ul class="nk-jobtype__list">
								<?php foreach ( $req as $r ) : ?>
									<li class="nk-jobtype__item nk-jobtype__item--<?php echo esc_attr( $r ); ?>"><strong><?php echo esc_html( $types[ $r ]['label'] ); ?></strong><span><?php echo esc_html( $types[ $r ]['desc'] ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
					<?php
					if ( $marques && ! is_wp_error( $marques ) ) :
						$top = array_filter( $marques, static fn( $m ) => 0 === $m->parent );
						$sub = array_filter( $marques, static fn( $m ) => 0 !== $m->parent );
						$fmt = static function ( $terms ) {
							return implode( ', ', array_map( static fn( $m ) => '<a href="' . esc_url( get_term_link( $m ) ) . '">' . esc_html( $m->name ) . '</a>', $terms ) );
						};
						?>
						<dl class="nk-caveats__marques">
							<div><dt><?php esc_html_e( 'Marques', 'nkcoding' ); ?></dt><dd><?php echo wp_kses_post( $fmt( $top ) ); ?></dd></div>
							<?php if ( $sub ) : ?>
								<div><dt><?php esc_html_e( 'Common platforms', 'nkcoding' ); ?></dt><dd><?php echo wp_kses_post( $fmt( $sub ) ); ?></dd></div>
							<?php endif; ?>
							<?php
							if ( $systems && ! is_wp_error( $systems ) ) :
								$units = array_filter( $systems, static fn( $t ) => 0 !== $t->parent && 'head-units' === get_term( $t->parent )->slug );
								$other = array_filter( $systems, static fn( $t ) => 0 !== $t->parent && 'head-units' !== get_term( $t->parent )->slug );
								?>
								<?php if ( $units ) : ?>
									<div><dt><?php esc_html_e( 'Head units', 'nkcoding' ); ?></dt><dd><?php echo wp_kses_post( $fmt( $units ) ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $other ) : ?>
									<div><dt><?php esc_html_e( 'Systems', 'nkcoding' ); ?></dt><dd><?php echo wp_kses_post( $fmt( $other ) ); ?></dd></div>
								<?php endif; ?>
							<?php endif; ?>
						</dl>
					<?php endif; ?>
					<?php if ( $s['caveats'] ) : ?>
						<h3 class="nk-caveats__h"><?php esc_html_e( 'Worth knowing first', 'nkcoding' ); ?></h3>
						<ul class="nk-list nk-list--note">
							<?php foreach ( $s['caveats'] as $c ) : ?>
								<li><?php echo esc_html( $c ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php if ( trim( get_the_content() ) ) : ?>
				<section class="nk-block nk-prose" data-reveal>
					<?php the_content(); ?>
				</section>
			<?php endif; ?>

			<?php if ( $s['prep'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-prep" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Preparation', 'nkcoding' ); ?></p>
					<h2 id="nk-prep"><?php esc_html_e( 'Have this ready when you book', 'nkcoding' ); ?></h2>
					<ul class="nk-list">
						<?php foreach ( $s['prep'] as $p ) : ?>
							<li><?php echo esc_html( $p ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $s['faqs'] ) : ?>
				<section class="nk-block" aria-labelledby="nk-faq" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Questions', 'nkcoding' ); ?></p>
					<h2 id="nk-faq"><?php esc_html_e( 'What people ask', 'nkcoding' ); ?></h2>
					<div class="nk-faq">
						<?php foreach ( $s['faqs'] as $i => $f ) : ?>
							<details<?php echo 0 === $i ? ' open' : ''; ?>><summary><?php echo esc_html( $f['q'] ); ?></summary><div><p><?php echo esc_html( $f['a'] ); ?></p></div></details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( $areas && ! is_wp_error( $areas ) ) : ?>
				<section class="nk-block" aria-labelledby="nk-local" data-reveal>
					<p class="nk-label"><?php echo esc_html( $num() ); ?> — <?php esc_html_e( 'Coverage', 'nkcoding' ); ?></p>
					<h2 id="nk-local"><?php echo esc_html( sprintf( /* translators: %s service name */ __( '%s near you', 'nkcoding' ), $short ) ); ?></h2>
					<p><?php esc_html_e( 'Mobile across North Kent (urgent faults often within a day or two), south-east London and Essex weekly, and Sussex and wider London on planned days.', 'nkcoding' ); ?></p>
					<p class="nk-inline-links">
						<?php foreach ( $areas as $a ) : ?>
							<a href="<?php echo esc_url( get_term_link( $a ) ); ?>"><?php echo esc_html( $a->name ); ?></a>
						<?php endforeach; ?>
					</p>
				</section>
			<?php endif; ?>
		</div>

		<aside class="nk-service__aside">
			<div class="nk-book" id="book" tabindex="-1">
				<p class="nk-label"><?php echo esc_html( $b[0] ); ?></p>
				<h2 class="nk-book__title"><?php echo esc_html( $short ); ?></h2>
				<?php
				if ( nkt_static() ) :
					// Static site: a booking request sent by WhatsApp or email (assets/js/static.js).
					$opts = array();
					if ( $s['product'] && $s['product']->is_type( 'variable' ) ) {
						foreach ( $s['product']->get_children() as $vid ) {
							$v = wc_get_product( $vid );
							if ( $v && $v->is_purchasable() ) {
								$opts[] = array( implode( ' / ', array_filter( array_values( $v->get_attributes() ) ) ), (float) $v->get_price() );
							}
						}
					}
					$attr  = $s['product'] && $s['product']->is_type( 'variable' ) ? implode( ' / ', array_map( 'wc_attribute_label', array_keys( $s['product']->get_variation_attributes() ) ) ) : '';
					$notes = array(
						'fixed'   => __( 'We confirm compatibility from your reg before the day. Pay on the day, or by secure payment link once the job is confirmed.', 'nkcoding' ),
						'deposit' => $b[1],
						'quote'   => $b[1],
					);
					?>
					<?php if ( null !== $s['price_from'] ) : ?>
						<p class="nk-book__price"><?php echo esc_html( $opts ? sprintf( /* translators: %s price */ __( 'From %s', 'nkcoding' ), nkc_money( $s['price_from'] ) ) : nkc_money( $s['price_from'] ) ); ?></p>
					<?php endif; ?>
					<p class="nk-book__note"><?php echo esc_html( $notes[ $s['booking'] ] ?? $notes['fixed'] ); ?></p>
					<form class="nk-book__form nk-form nk-form--book" data-nk-book data-service="<?php echo esc_attr( $short ); ?>" data-sku="<?php echo esc_attr( $s['product'] ? $s['product']->get_sku() : '' ); ?>">
						<?php if ( $opts ) : ?>
							<p class="nk-field"><label for="nkb-option"><?php echo esc_html( $attr ?: __( 'Option', 'nkcoding' ) ); ?> <abbr title="required">*</abbr></label>
								<select id="nkb-option" name="option" required>
									<option value=""><?php esc_html_e( 'Choose…', 'nkcoding' ); ?></option>
									<?php foreach ( $opts as $o ) : ?>
										<option value="<?php echo esc_attr( $o[0] ); ?>"><?php echo esc_html( $o[0] . ' — ' . nkc_money( $o[1] ) ); ?></option>
									<?php endforeach; ?>
								</select></p>
						<?php endif; ?>
						<p class="nk-field"><label for="nkb-reg"><?php esc_html_e( 'Registration', 'nkcoding' ); ?> <abbr title="required">*</abbr></label><input id="nkb-reg" name="reg" required maxlength="10" autocapitalize="characters"></p>
						<p class="nk-field"><label for="nkb-postcode"><?php esc_html_e( 'Postcode where the car is', 'nkcoding' ); ?> <abbr title="required">*</abbr></label><input id="nkb-postcode" name="postcode" required maxlength="9" autocapitalize="characters" autocomplete="postal-code"></p>
						<p class="nk-field"><label for="nkb-notes"><?php esc_html_e( 'Anything we should know? (optional)', 'nkcoding' ); ?></label><textarea id="nkb-notes" name="notes" rows="2"></textarea></p>
						<button class="nk-btn nk-btn--primary nk-btn--block" type="submit" value="whatsapp"><?php esc_html_e( 'Book on WhatsApp', 'nkcoding' ); ?></button>
						<button class="nk-btn nk-btn--block nk-book__alt" type="submit" value="email" data-nk-send-email><?php esc_html_e( 'Book by email', 'nkcoding' ); ?></button>
						<a class="nk-btn nk-btn--block nk-book__alt" href="#" data-nk-pay hidden><?php echo esc_html( 'fixed' === $s['booking'] ? __( 'Pay online', 'nkcoding' ) : __( 'Pay deposit online', 'nkcoding' ) ); ?></a>
						<p class="nk-form__status" data-nk-form-status role="status" hidden></p>
					</form>
				<?php
				elseif ( $s['product'] && function_exists( 'woocommerce_template_single_add_to_cart' ) ) :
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
					<li><?php esc_html_e( 'Time confirmed by phone or WhatsApp', 'nkcoding' ); ?></li>
					<li><?php esc_html_e( 'Manufacturer-level software', 'nkcoding' ); ?></li>
					<li><?php esc_html_e( 'Written report emailed after every job', 'nkcoding' ); ?></li>
					<li><?php echo esc_html( nkt_static() ? __( 'Garages: ask about trade rates', 'nkcoding' ) : __( 'Garages: trade prices on account', 'nkcoding' ) ); ?></li>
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
		<section class="nk-section nk-section--rule" data-reveal>
			<div class="nk-wrap">
				<p class="nk-label"><?php esc_html_e( 'Related', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Often booked', 'nkcoding' ); ?> <em><?php esc_html_e( 'alongside.', 'nkcoding' ); ?></em></h2>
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
