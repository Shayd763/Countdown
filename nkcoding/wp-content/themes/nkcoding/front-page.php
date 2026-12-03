<?php
/**
 * Front page — editorial layout, problem-first.
 * Hero → 01 Unlocks (niche coding first) → 02 Faults → 03 Services → 04 Process → 05 Tooling → Trade → 06 Coverage → 07 Questions.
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
			<p class="nk-label nk-load" style="--d:0"><?php esc_html_e( 'Mobile workshop — Coding unlocks · Retrofits · Diagnostics · Service history', 'nkcoding' ); ?></p>
			<h1 class="nk-hero__title">
				<span class="nk-load" style="--d:1"><?php esc_html_e( 'Unlock what', 'nkcoding' ); ?></span>
				<span class="nk-load" style="--d:2"><?php esc_html_e( 'your car', 'nkcoding' ); ?></span>
				<span class="nk-load" style="--d:3"><em><?php esc_html_e( 'already has.', 'nkcoding' ); ?></em></span>
			</h1>
			<div class="nk-hero__body nk-load" style="--d:4">
				<p class="nk-hero__lede"><?php esc_html_e( 'Full-screen CarPlay, factory smartphone activation, performance menus, digital service history and import conversions, coded with the manufacturers\' own software at your door. Plus dealer-level fault finding when the dash lights up. Compatibility is checked from your VIN before you pay.', 'nkcoding' ); ?></p>

				<form class="nk-hero__search" role="search" method="get" action="<?php echo esc_url( (string) $hub ); ?>">
					<label for="nk-hero-q" class="nk-hero__search-label"><?php esc_html_e( 'What do you want to fix or unlock?', 'nkcoding' ); ?></label>
					<div class="nk-hero__search-row">
						<input id="nk-hero-q" type="search" name="q" placeholder="<?php esc_attr_e( 'Full-screen CarPlay, AMG menu, AdBlue…', 'nkcoding' ); ?>" autocomplete="off">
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
				<div><dt><?php esc_html_e( 'Tooling', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Multi-brand OEM software', 'nkcoding' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Pricing', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Fixed, or deposit-led', 'nkcoding' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Compatibility', 'nkcoding' ); ?></dt><dd><?php esc_html_e( 'Checked from your VIN first', 'nkcoding' ); ?></dd></div>
			</dl>
		</div>
	</section>

	<?php
	$unlock_cat = get_term_by( 'slug', 'coding-retrofits', 'nk_category' );
	$unlocks    = $unlock_cat ? get_posts( array( 'post_type' => 'nk_service', 'posts_per_page' => 9, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'tax_query' => array( array( 'taxonomy' => 'nk_category', 'terms' => $unlock_cat->term_id ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	$types      = function_exists( 'nkc_requirement_types' ) ? nkc_requirement_types() : array();
	?>
	<?php if ( $unlocks ) : ?>
	<section class="nk-section" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">01 — <?php esc_html_e( 'Coding unlocks', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Factory features,', 'nkcoding' ); ?> <em><?php esc_html_e( 'switched on properly.', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'Each page says plainly what the job depends on: straightforward coding, the hardware fitted, or the software and certificates on your car. If it can\'t be done, you find out before you pay.', 'nkcoding' ); ?></p>
			</header>
			<ol class="nk-unlocks">
				<?php
				foreach ( $unlocks as $item ) :
					$us   = nkc_service( $item );
					$req  = $us['requires'] ?? array();
					$lead = array_values( array_diff( $req, array( 'coding' ) ) )[0] ?? ( $req ? 'coding' : '' );
					?>
					<li>
						<a href="<?php echo esc_url( $us['url'] ); ?>">
							<span class="nk-unlocks__name"><?php echo esc_html( get_post_meta( $item->ID, '_nk_short', true ) ?: $us['title'] ); ?></span>
							<span class="nk-unlocks__meta">
								<?php if ( $lead && isset( $types[ $lead ] ) ) : ?><span class="nk-tag nk-tag--req nk-tag--<?php echo esc_attr( $lead ); ?>"><?php echo esc_html( $types[ $lead ]['short'] ); ?></span><?php endif; ?>
								<?php if ( null !== $us['price_from'] ) : ?><em><?php echo esc_html( sprintf( /* translators: %s price */ __( 'from %s', 'nkcoding' ), nkc_money( $us['price_from'] ) ) ); ?></em><?php endif; ?>
							</span>
							<span class="nk-arrow" aria-hidden="true">→</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="nk-section__more"><a class="nk-more" href="<?php echo esc_url( get_term_link( $unlock_cat ) ); ?>"><?php esc_html_e( 'All coding unlocks & retrofits', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a></p>
		</div>
	</section>
	<?php endif; ?>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">02 — <?php esc_html_e( 'Something wrong?', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'What is the car', 'nkcoding' ); ?> <em><?php esc_html_e( 'telling you?', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'Start with what you can see on the dash. Each page covers the likely causes, how we fix it, what it costs and any compatibility catches.', 'nkcoding' ); ?></p>
			</header>
			<ol class="nk-index">
				<?php foreach ( array_filter( nkt_terms( 'nk_symptom' ), static fn( $t ) => 'feature' !== get_term_meta( $t->term_id, 'nk_kind', true ) ) as $t ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><span class="nk-index__name"><?php echo esc_html( $t->name ); ?></span><span class="nk-arrow" aria-hidden="true">→</span></a></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap">
			<header class="nk-section__head">
				<p class="nk-label">03 — <?php esc_html_e( 'Services', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Unlock a feature, fix a fault,', 'nkcoding' ); ?> <em><?php esc_html_e( 'or finish the job.', 'nkcoding' ); ?></em></h2>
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
				<p class="nk-label">04 — <?php esc_html_e( 'Process', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'Checked before we travel,', 'nkcoding' ); ?> <em><?php esc_html_e( 'fixed when we arrive.', 'nkcoding' ); ?></em></h2>
			</header>
			<ol class="nk-steps">
				<li><span class="nk-steps__n">i.</span><h3><?php esc_html_e( 'Tell us the car and the goal', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Book online with the reg or VIN, the feature you want or the fault you have, and where the car is. Or send a photo of the dash on WhatsApp.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">ii.</span><h3><?php esc_html_e( 'We check compatibility', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Hardware, software versions and any online manufacturer steps are checked from the VIN, and the time is confirmed with you.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">iii.</span><h3><?php esc_html_e( 'Coded, or diagnosed and put right', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Worked through on site with factory software. You get a clear price before any extra work, and written findings afterwards.', 'nkcoding' ); ?></p></li>
			</ol>
		</div>
	</section>

	<section class="nk-section nk-section--ink" data-reveal>
		<div class="nk-wrap nk-split">
			<div>
				<p class="nk-label">05 — <?php esc_html_e( 'Tooling', 'nkcoding' ); ?></p>
				<h2><?php esc_html_e( 'The software the dealers use.', 'nkcoding' ); ?> <em><?php esc_html_e( 'And its limits.', 'nkcoding' ); ?></em></h2>
				<p><?php esc_html_e( 'A TabScan T6 Pro Max interface over CAN, DoIP and ENET, running each manufacturer\'s own diagnostic and engineering software, gives the same coding, adaptations and guided tests as a main-dealer workshop. A stabilised power supply backs every software load and bench job.', 'nkcoding' ); ?></p>
				<p><?php esc_html_e( 'Coding can\'t add hardware, and some jobs need firmware, a feature certificate or an online session with the manufacturer. We check that first, so you\'re never charged for something that can\'t be finished.', 'nkcoding' ); ?></p>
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
					<p><?php esc_html_e( 'Module coding and adaptations, SCR and DPF resets, injector coding, coding unlocks for your customers and fault support your scan tool can\'t reach. You keep the customer, and trade pricing applies on account.', 'nkcoding' ); ?></p>
				</div>
				<a class="nk-btn nk-btn--outline" href="<?php echo esc_url( get_permalink( $trade ) ); ?>"><?php esc_html_e( 'Trade support', 'nkcoding' ); ?> <span class="nk-arrow" aria-hidden="true">→</span></a>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap nk-split nk-split--top">
			<div>
				<p class="nk-label">06 — <?php esc_html_e( 'Coverage', 'nkcoding' ); ?></p>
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
		array( __( 'Can any feature be unlocked by coding?', 'nkcoding' ), __( 'No, and anyone who says otherwise is guessing. Coding switches on what the car\'s hardware and software already support. Full-screen CarPlay, CarPlay activation and performance menus depend on the exact head unit, screen, USB port and software build, and sometimes a manufacturer certificate. We check your VIN first and tell you straight.', 'nkcoding' ) ),
		array( __( 'What if it can\'t be done?', 'nkcoding' ), __( 'Compatibility and online-access requirements are checked from your VIN before booking. Diagnostic deposits pay for the diagnosis and come off the repair if you go ahead. If a fixed-price job turns out to be impossible for a reason we couldn\'t see in advance, you get a full refund.', 'nkcoding' ) ),
		array( __( 'Do you do AdBlue, DPF or EGR deletes?', 'nkcoding' ), __( 'No. They\'re illegal for road use, fail the MOT and can void your insurance. We repair the systems so they work as designed.', 'nkcoding' ) ),
		array( __( 'Which makes do you cover?', 'nkcoding' ), __( 'Mercedes-Benz, VW Group (VW, Audi, SEAT, Škoda, Cupra), BMW & MINI, Land Rover & Jaguar, Ford and Volvo are our core marques. For anything else, send the reg and we\'ll tell you honestly what we can do.', 'nkcoding' ) ),
	);
	?>
	<section class="nk-section nk-section--rule" data-reveal>
		<div class="nk-wrap nk-split nk-split--top">
			<div>
				<p class="nk-label">07 — <?php esc_html_e( 'Questions', 'nkcoding' ); ?></p>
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
