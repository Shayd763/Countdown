<?php
/**
 * Front page — editorial layout, problem-first.
 * Hero → 01 Symptoms → 02 Services → 03 Process → 04 Tooling → Trade → 05 Coverage → Questions.
 */

defined( 'ABSPATH' ) || exit;
get_header();

$hub      = get_post_type_archive_link( 'nk_service' );
$contact  = get_page_by_path( 'contact' );
$trade    = get_page_by_path( 'trade' );
$equip    = get_page_by_path( 'equipment' );
$areas_pg = get_page_by_path( 'areas-we-cover' );
?>
<main id="main" class="nk-main nk-home">

	<section class="nk-hero">
		<div class="nk-wrap">
			<p class="nk-label nk-load" style="--d:0"><?php esc_html_e( 'Mobile workshop — Diagnostics · Coding · Retrofits · Service history', 'nkcoding' ); ?></p>
			<h1 class="nk-hero__title">
				<span class="nk-load" style="--d:1"><?php esc_html_e( 'Dealer-grade', 'nkcoding' ); ?></span>
				<span class="nk-load" style="--d:2"><?php esc_html_e( 'diagnostics,', 'nkcoding' ); ?></span>
				<span class="nk-load" style="--d:3"><em><?php esc_html_e( 'at your door.', 'nkcoding' ); ?></em></span>
			</h1>
			<div class="nk-hero__body nk-load" style="--d:4">
				<p class="nk-hero__lede"><?php esc_html_e( 'AdBlue countdowns, DPF lights, SOS faults, module coding and feature activations, worked through with the manufacturers\' own software on your drive or in your workshop. You get the cause first and a clear price before anything is replaced.', 'nkcoding' ); ?></p>

				<form class="nk-hero__search" role="search" method="get" action="<?php echo esc_url( (string) $hub ); ?>">
					<label for="nk-hero-q" class="nk-hero__search-label"><?php esc_html_e( 'What\'s the car doing?', 'nkcoding' ); ?></label>
					<div class="nk-hero__search-row">
						<input id="nk-hero-q" type="search" name="q" placeholder="<?php esc_attr_e( 'AdBlue countdown, DPF light, CarPlay…', 'nkcoding' ); ?>" autocomplete="off">
						<button class="nk-btn nk-btn--primary" type="submit"><?php esc_html_e( 'Find the fix', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></button>
					</div>
					<?php $popular = nkt_popular_searches(); ?>
					<?php if ( $popular ) : ?>
						<p class="nk-hero__popular"><span><?php esc_html_e( 'Common:', 'nkcoding' ); ?></span>
							<?php foreach ( $popular as $p ) : ?>
								<a href="<?php echo esc_url( $p[1] ); ?>"><?php echo esc_html( $p[0] ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</form>
			</div>

			<dl class="nk-ledger nk-load" style="--d:5">
				<div><dt><?php esc_html_e( 'Coverage', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'North Kent, London, Essex & Sussex', 'nkcoding' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Tooling', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Factory OEM software', 'nkcoding' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Pricing', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Fixed, or deposit-led', 'nkcoding' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Findings', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Written up on every diagnostic', 'nkcoding' ); ?></dd></div>
			</dl>
		</div>
	</section>

	<section class="nk-section" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">01 — <?php esc_html_e( 'Symptoms', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'What is the car', 'nkcoding' ); ?> <em><?php esc_html_e( 'telling you?', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'Start with what you can see on the dash. Each page covers the likely causes, how we fix it, what it costs and any compatibility catches.', 'nkcoding' ); ?></p>
			</header>
			<ol class="nk-index">
				<?php foreach ( nkt_terms( 'nk_symptom' ) as $t ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><span class="nk-index__name"><?php echo esc_html( $t->name ); ?></span><span class="nk-arrow" aria-hidden="true">→</span></a></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">02 — <?php esc_html_e( 'Services', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Fix a fault, unlock a feature,', 'nkcoding' ); ?> <em><?php esc_html_e( 'or finish the job.', 'nkcoding' ); ?></em></h2>
			</header>
			<div class="nk-cats">
				<?php foreach ( nkt_terms( 'nk_category' ) as $cat ) : ?>
					<?php $cat_items = get_posts( array( 'post_type' => 'nk_service', 'posts_per_page' => 6, 'orderby' => 'menu_order', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'nk_category', 'terms' => $cat->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery ?>
					<article class="nk-cat">
						<h3 class="nk-cat__title"><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a></h3>
						<p class="nk-cat__desc"><?php echo esc_html( wp_strip_all_tags( $cat->description ) ); ?></p>
						<ul class="nk-cat__list">
							<?php foreach ( $cat_items as $item ) : $s = nkc_service( $item ); ?>
								<li><a href="<?php echo esc_url( $s['url'] ); ?>"><span><?php echo esc_html( get_post_meta( $item->ID, '_nk_short', true ) ?: $s['title'] ); ?></span><?php if ( null !== $s['price_from'] ) : ?><em><?php echo esc_html( nkc_money( $s['price_from'] ) ); ?></em><?php endif; ?></a></li>
							<?php endforeach; ?>
						</ul>
						<a class="nk-more" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php esc_html_e( 'See all', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">03 — <?php esc_html_e( 'Process', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Checked before we travel,', 'nkcoding' ); ?> <em><?php esc_html_e( 'fixed when we arrive.', 'nkcoding' ); ?></em></h2>
			</header>
			<ol class="nk-steps">
				<li><span class="nk-steps__n">i.</span><h3><?php esc_html_e( 'Tell us the symptom', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Book online with the reg, the warning or fault codes and where the car is, or send a photo of the dash on WhatsApp.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">ii.</span><h3><?php esc_html_e( 'We check compatibility', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Hardware, software versions and any online manufacturer steps are checked from the VIN, and the time is confirmed with you.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">iii.</span><h3><?php esc_html_e( 'Diagnosed and put right', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Worked through on site with factory software. You get a clear price before any extra work, and written findings afterwards.', 'nkcoding' ); ?></p></li>
			</ol>
		</div>
	</section>

	<section class="nk-section nk-section--ink" data-reveal>
		<div class="nk-wrap nk-split">
			<div>
				<p class="nk-label">04 — <?php esc_html_e( 'Tooling', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'The software the dealers use.', 'nkcoding' ); ?> <em><?php esc_html_e( 'And its limits.', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'A TabScan T6 Pro Max interface running each manufacturer\'s own diagnostic and engineering software gives the same guided tests, adaptations and coding as a main-dealer workshop.', 'nkcoding' ); ?></p>
				<p><?php esc_html_e( 'Some jobs also need an online session with the manufacturer, or hardware the car doesn\'t have. We check that first, so you\'re never charged for something that can\'t be finished.', 'nkcoding' ); ?></p>
				<?php if ( $equip ) : ?>
					<a class="nk-btn nk-btn--outline-light" href="<?php echo esc_url( get_permalink( $equip ) ); ?>"><?php esc_html_e( 'View capabilities', 'nkcoding' ); ?></a>
				<?php endif; ?>
			</div>
			<ul class="nk-marques">
				<?php
				$software = array(
					'mercedes-benz'     => array( 'Mercedes-Benz', 'Xentry · DTS Monaco' ),
					'vw-group'          => array( 'VW · Audi · SEAT · Škoda', 'ODIS' ),
					'land-rover-jaguar' => array( 'Land Rover · Jaguar', 'SDD · Pathfinder' ),
					'bmw-mini'          => array( 'BMW · MINI', 'ENET · DoIP' ),
					'ford'              => array( 'Ford', __( 'OEM software', 'nkcoding' ) ),
					'volvo'             => array( 'Volvo', __( 'OEM software', 'nkcoding' ) ),
				);
				foreach ( $software as $slug => $m ) :
					$term = get_term_by( 'slug', $slug, 'nk_marque' );
					$url  = $term ? get_term_link( $term ) : '';
					?>
					<li>
						<?php if ( $url && ! is_wp_error( $url ) ) : ?><a href="<?php echo esc_url( $url ); ?>"><?php endif; ?>
						<span class="nk-marques__name"><?php echo esc_html( $m[0] ); ?></span>
						<span class="nk-marques__sw"><?php echo esc_html( $m[1] ); ?></span>
						<?php if ( $url && ! is_wp_error( $url ) ) : ?></a><?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<?php if ( $trade ) : ?>
	<section class="nk-section" data-reveal>
		<div class="nk-wrap">
			<div class="nk-trade-band">
				<div>
					<p class="nk-label"><?php esc_html_e( 'For independent garages', 'nkcoding' ); ?></p>
					<h2><?php esc_html_e( 'Your customer, your bay,', 'nkcoding' ); ?> <em><?php esc_html_e( 'our software.', 'nkcoding' ); ?></em></h2>
					<p><?php esc_html_e( 'Module coding and adaptations, SCR and DPF resets, injector coding and fault support your scan tool can\'t reach. You keep the customer, and trade pricing applies on account.', 'nkcoding' ); ?></p>
				</div>
				<a class="nk-btn nk-btn--outline" href="<?php echo esc_url( get_permalink( $trade ) ); ?>"><?php esc_html_e( 'Trade support', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap nk-split nk-split--top">
			<div>
				<p class="nk-label">05 — <?php esc_html_e( 'Coverage', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Based in North Kent.', 'nkcoding' ); ?> <em><?php esc_html_e( 'Fully mobile.', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'Urgent countdowns close to home are often seen within a day or two. London and south Essex run on regular days, and Sussex is by planned visit.', 'nkcoding' ); ?></p>
				<?php if ( $areas_pg ) : ?>
					<a class="nk-more" href="<?php echo esc_url( get_permalink( $areas_pg ) ); ?>"><?php esc_html_e( 'Coverage & response times', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a>
				<?php endif; ?>
			</div>
			<ul class="nk-areas">
				<?php foreach ( nkt_terms( 'nk_area' ) as $a ) : ?>
					<li>
						<a class="nk-areas__name" href="<?php echo esc_url( get_term_link( $a ) ); ?>"><?php echo esc_html( $a->name ); ?></a>
						<?php $kids = nkt_terms( 'nk_area', array( 'parent' => $a->term_id ) ); ?>
						<?php if ( $kids ) : ?>
							<span class="nk-areas__kids">
								<?php foreach ( $kids as $k ) : ?>
									<a href="<?php echo esc_url( get_term_link( $k ) ); ?>"><?php echo esc_html( $k->name ); ?></a>
								<?php endforeach; ?>
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<?php
	$faqs = array(
		array( __( 'Do you come to me?', 'nkcoding' ), __( 'Yes. We\'re mobile across North Kent, south-east London and nearby Essex, with Sussex and wider London on planned days. We can also work at your garage.', 'nkcoding' ) ),
		array( __( 'What if it can\'t be done?', 'nkcoding' ), __( 'Compatibility and online-access requirements are checked from your VIN before booking. Diagnostic deposits pay for the diagnosis and come off the repair if you go ahead. If a fixed-price job turns out to be impossible for a reason we couldn\'t see in advance, you get a full refund.', 'nkcoding' ) ),
		array( __( 'Do you do AdBlue, DPF or EGR deletes?', 'nkcoding' ), __( 'No. They\'re illegal for road use, fail the MOT and can void your insurance. We repair the systems so they work as designed.', 'nkcoding' ) ),
		array( __( 'Which makes do you cover?', 'nkcoding' ), __( 'Mercedes-Benz, VW Group (VW, Audi, SEAT, Škoda, Cupra), BMW & MINI, Land Rover & Jaguar, Ford and Volvo are our core marques. For anything else, send the reg and we\'ll tell you honestly what we can do.', 'nkcoding' ) ),
	);
	?>
	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap nk-split nk-split--top">
			<div>
				<p class="nk-label">06 — <?php esc_html_e( 'Questions', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Before you', 'nkcoding' ); ?> <em><?php esc_html_e( 'book.', 'nkcoding' ); ?></em></h2>
			</div>
			<div class="nk-faq">
				<?php foreach ( $faqs as $f ) : ?>
					<details><summary><?php echo esc_html( $f[0] ); ?></summary><div><p><?php echo esc_html( $f[1] ); ?></p></div></details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	$home_id      = (int) get_option( 'page_on_front' );
	$home_content = $home_id ? get_post_field( 'post_content', $home_id ) : '';
	if ( trim( wp_strip_all_tags( $home_content ) ) && false === strpos( $home_content, 'front-page layout' ) ) :
		?>
		<section class="nk-section nk-section--rule"><div class="nk-wrap nk-prose nk-narrow"><?php echo apply_filters( 'the_content', $home_content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/cta-band' ); ?>
</main>
<?php
get_footer();
