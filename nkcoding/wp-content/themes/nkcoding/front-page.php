<?php
/**
 * Front page: problem-first. Search → symptoms → categories → how it works →
 * equipment & honesty → trade → coverage → FAQ.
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
		<div class="nk-wrap nk-hero__inner">
			<div class="nk-hero__copy">
				<p class="nk-eyebrow"><?php esc_html_e( 'Mobile diagnostics & coding · North Kent, London, Essex & Sussex', 'nkcoding' ); ?></p>
				<h1 class="nk-hero__title"><?php esc_html_e( 'Warning light or countdown on the dash?', 'nkcoding' ); ?> <span><?php esc_html_e( 'Find the fix.', 'nkcoding' ); ?></span></h1>
				<p class="nk-hero__lede"><?php esc_html_e( 'Dealer-level software at your door. We find the real fault before anything gets replaced, give you a clear price and tell you straight if it can\'t be done.', 'nkcoding' ); ?></p>

				<form class="nk-hero__search" role="search" method="get" action="<?php echo esc_url( (string) $hub ); ?>">
					<label for="nk-hero-q" class="screen-reader-text"><?php esc_html_e( 'Describe your warning light, fault or the feature you want', 'nkcoding' ); ?></label>
					<?php echo nkc_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<input id="nk-hero-q" type="search" name="q" placeholder="<?php esc_attr_e( 'e.g. AdBlue countdown, DPF light, CarPlay…', 'nkcoding' ); ?>" autocomplete="off">
					<button class="nk-btn nk-btn--primary" type="submit"><?php esc_html_e( 'Find my fix', 'nkcoding' ); ?></button>
				</form>

				<?php $popular = nkt_popular_searches(); ?>
				<?php if ( $popular ) : ?>
					<ul class="nk-hero__popular" aria-label="<?php esc_attr_e( 'Popular', 'nkcoding' ); ?>">
						<?php foreach ( $popular as $p ) : ?>
							<li><a href="<?php echo esc_url( $p[1] ); ?>"><?php echo esc_html( $p[0] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<ul class="nk-trust">
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Compatibility checked from your VIN', 'nkcoding' ); ?></li>
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Fixed prices or a deducted diagnostic deposit', 'nkcoding' ); ?></li>
					<li><?php echo nkc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'No deletes, no mileage changes, no shortcuts', 'nkcoding' ); ?></li>
				</ul>
			</div>

			<div class="nk-hero__dash" aria-hidden="true">
				<div class="nk-dash">
					<div class="nk-dash__gauge"><span class="nk-dash__needle"></span><span class="nk-dash__hub"></span></div>
					<div class="nk-dash__msg">
						<span class="nk-dash__icon"><?php echo nkc_icon( 'adblue' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span><strong><?php esc_html_e( 'AdBlue', 'nkcoding' ); ?></strong><br><?php esc_html_e( 'No engine start in', 'nkcoding' ); ?> <b data-nk-countdown>500</b> <?php esc_html_e( 'miles', 'nkcoding' ); ?></span>
					</div>
					<ul class="nk-dash__lights">
						<li class="is-amber"><?php echo nkc_icon( 'engine' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
						<li class="is-amber"><?php echo nkc_icon( 'dpf' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
						<li class="is-red"><?php echo nkc_icon( 'brake' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
						<li class="is-amber"><?php echo nkc_icon( 'sos' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
						<li class="is-red"><?php echo nkc_icon( 'battery' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
					</ul>
				</div>
			</div>
		</div>
	</section>

	<section class="nk-section">
		<div class="nk-wrap">
			<header class="nk-section__head">
				<h2><?php esc_html_e( 'What\'s your car telling you?', 'nkcoding' ); ?></h2>
				<p><?php esc_html_e( 'Start with the symptom. Each one shows the likely causes, how we fix it and what it costs.', 'nkcoding' ); ?></p>
			</header>
			<ul class="nk-symptoms" role="list">
				<?php foreach ( nkt_terms( 'nk_symptom' ) as $t ) : ?>
					<li>
						<a class="nk-symptom" href="<?php echo esc_url( get_term_link( $t ) ); ?>">
							<span class="nk-symptom__icon"><?php echo nkc_icon( nkc_term_icon( $t ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="nk-symptom__name"><?php echo esc_html( $t->name ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="nk-section nk-section--alt">
		<div class="nk-wrap">
			<header class="nk-section__head">
				<h2><?php esc_html_e( 'Fix a fault, unlock a feature, or finish the job', 'nkcoding' ); ?></h2>
			</header>
			<div class="nk-cats">
				<?php foreach ( nkt_terms( 'nk_category' ) as $cat ) : ?>
					<?php $cat_items = get_posts( array( 'post_type' => 'nk_service', 'posts_per_page' => 5, 'orderby' => 'menu_order', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'nk_category', 'terms' => $cat->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery ?>
					<article class="nk-cat">
						<h3 class="nk-cat__title"><span class="nk-cat__icon"><?php echo nkc_icon( nkc_term_icon( $cat ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a></h3>
						<p><?php echo esc_html( wp_strip_all_tags( $cat->description ) ); ?></p>
						<ul class="nk-cat__list">
							<?php foreach ( $cat_items as $item ) : $s = nkc_service( $item ); ?>
								<li><a href="<?php echo esc_url( $s['url'] ); ?>"><span><?php echo esc_html( get_post_meta( $item->ID, '_nk_short', true ) ?: $s['title'] ); ?></span><?php if ( null !== $s['price_from'] ) : ?><em><?php echo esc_html( sprintf( /* translators: %s price */ __( 'from %s', 'nkcoding' ), nkc_money( $s['price_from'] ) ) ); ?></em><?php endif; ?></a></li>
							<?php endforeach; ?>
						</ul>
						<a class="nk-link-arrow" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s category */ __( 'All %s', 'nkcoding' ), strtolower( $cat->name ) ) ); ?> <?php echo nkc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="nk-section">
		<div class="nk-wrap">
			<header class="nk-section__head">
				<h2><?php esc_html_e( 'How it works', 'nkcoding' ); ?></h2>
			</header>
			<ol class="nk-steps">
				<li><span class="nk-steps__n">1</span><h3><?php esc_html_e( 'Tell us the symptom', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Book online with your reg, the warning or fault codes and where the car is. Or WhatsApp a photo of the dash.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">2</span><h3><?php esc_html_e( 'We check before we travel', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'We check compatibility and software requirements from your VIN, and confirm the time by phone or WhatsApp.', 'nkcoding' ); ?></p></li>
				<li><span class="nk-steps__n">3</span><h3><?php esc_html_e( 'Fixed at your door', 'nkcoding' ); ?></h3><p><?php esc_html_e( 'Diagnosed with manufacturer software on your drive, at work or in your garage. Clear price before any extra work.', 'nkcoding' ); ?></p></li>
			</ol>
		</div>
	</section>

	<section class="nk-section nk-section--dark">
		<div class="nk-wrap nk-split">
			<div>
				<h2><?php esc_html_e( 'Dealer-level software. Honest limits.', 'nkcoding' ); ?></h2>
				<p><?php esc_html_e( 'A TabScan T6 Pro Max interface running the manufacturers\' own diagnostic and engineering software means the same guided tests, adaptations and coding a main dealer uses, without the main-dealer wait.', 'nkcoding' ); ?></p>
				<p><?php esc_html_e( 'Some jobs also need an online session with the manufacturer, or hardware your car doesn\'t have. We check that first, so you\'re never charged for something that can\'t be finished.', 'nkcoding' ); ?></p>
				<?php if ( $equip ) : ?>
					<a class="nk-btn nk-btn--ghost-light" href="<?php echo esc_url( get_permalink( $equip ) ); ?>"><?php esc_html_e( 'Equipment & what we can\'t do', 'nkcoding' ); ?></a>
				<?php endif; ?>
			</div>
			<ul class="nk-oem">
				<li><strong>Mercedes-Benz</strong><span>Xentry · DTS Monaco</span></li>
				<li><strong>VW · Audi · SEAT · Skoda</strong><span>ODIS</span></li>
				<li><strong>Land Rover · Jaguar</strong><span>SDD · Pathfinder</span></li>
				<li><strong>BMW · MINI</strong><span>ENET · DoIP</span></li>
				<li><strong>Ford</strong><span><?php esc_html_e( 'Manufacturer software', 'nkcoding' ); ?></span></li>
				<li><strong>Volvo</strong><span><?php esc_html_e( 'Manufacturer software', 'nkcoding' ); ?></span></li>
			</ul>
		</div>
	</section>

	<?php if ( $trade ) : ?>
	<section class="nk-section">
		<div class="nk-wrap">
			<div class="nk-trade-band">
				<span class="nk-trade-band__icon"><?php echo nkc_icon( 'garage' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<div>
					<h2><?php esc_html_e( 'Independent garage? We\'ll come to your bay.', 'nkcoding' ); ?></h2>
					<p><?php esc_html_e( 'Module coding and adaptations, SCR and DPF resets, injector coding and fault support your scan tool can\'t reach. You keep the customer. Trade pricing on account.', 'nkcoding' ); ?></p>
				</div>
				<a class="nk-btn nk-btn--primary" href="<?php echo esc_url( get_permalink( $trade ) ); ?>"><?php esc_html_e( 'Trade support', 'nkcoding' ); ?></a>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="nk-section nk-section--alt">
		<div class="nk-wrap nk-split">
			<div>
				<h2><?php esc_html_e( 'Where we work', 'nkcoding' ); ?></h2>
				<p><?php esc_html_e( 'Based in North Kent and mobile across the region. Urgent countdowns near home are often seen within a day or two, and further afield is grouped onto set days.', 'nkcoding' ); ?></p>
				<?php if ( $areas_pg ) : ?>
					<a class="nk-link-arrow" href="<?php echo esc_url( get_permalink( $areas_pg ) ); ?>"><?php esc_html_e( 'Coverage & response times', 'nkcoding' ); ?> <?php echo nkc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
			<ul class="nk-areas">
				<?php foreach ( nkt_terms( 'nk_area' ) as $a ) : ?>
					<li>
						<a href="<?php echo esc_url( get_term_link( $a ) ); ?>"><?php echo nkc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $a->name ); ?></a>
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
		array( __( 'What if you can\'t fix it?', 'nkcoding' ), __( 'We check compatibility and online-access requirements from your VIN before booking. Diagnostic deposits pay for the diagnosis and are deducted from the repair if you go ahead. If a fixed-price job turns out to be impossible for a reason we couldn\'t see in advance, you get a full refund.', 'nkcoding' ) ),
		array( __( 'Do you do AdBlue, DPF or EGR deletes?', 'nkcoding' ), __( 'No. They\'re illegal for road use, fail the MOT and can void your insurance. We repair the systems so they work as designed.', 'nkcoding' ) ),
		array( __( 'Can you work on my car?', 'nkcoding' ), __( 'We specialise in Mercedes-Benz, VW Group (VW, Audi, SEAT, Skoda, Cupra), BMW & MINI, Land Rover & Jaguar, Ford and Volvo. For anything else, ask and we\'ll tell you honestly.', 'nkcoding' ) ),
	);
	?>
	<section class="nk-section">
		<div class="nk-wrap nk-narrow">
			<h2><?php esc_html_e( 'Quick answers', 'nkcoding' ); ?></h2>
			<div class="nk-faq">
				<?php foreach ( $faqs as $f ) : ?>
					<details><summary><?php echo esc_html( $f[0] ); ?></summary><div><p><?php echo esc_html( $f[1] ); ?></p></div></details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	// Optional extra copy from the page set as "Homepage" (Settings → Reading).
	$home_id      = (int) get_option( 'page_on_front' );
	$home_content = $home_id ? get_post_field( 'post_content', $home_id ) : '';
	if ( trim( wp_strip_all_tags( $home_content ) ) && false === strpos( $home_content, 'front-page layout' ) ) :
		?>
		<section class="nk-section"><div class="nk-wrap nk-prose"><?php echo apply_filters( 'the_content', $home_content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/cta-band' ); ?>
</main>
<?php
get_footer();
