<?php
/**
 * Marques hub: each manufacturer, its software and platforms.
 */

defined( 'ABSPATH' ) || exit;
get_header();
$software = array(
	'mercedes-benz'     => 'Xentry · DTS Monaco',
	'vw-group'          => 'ODIS',
	'bmw-mini'          => 'ENET · DoIP',
	'land-rover-jaguar' => 'SDD · Pathfinder',
	'ford'              => __( 'Manufacturer software', 'nkcoding' ),
	'volvo'             => __( 'Manufacturer software', 'nkcoding' ),
);
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="nk-main">
	<header class="nk-page-head nk-page-head--dark">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<p class="nk-label nk-load" style="--d:0"><?php esc_html_e( 'Marques', 'nkcoding' ); ?></p>
			<h1 class="nk-load" style="--d:1"><?php the_title(); ?></h1>
			<div class="nk-page-head__lede"><?php the_content(); ?></div>
		</div>
	</header>
	<div class="nk-wrap nk-section nk-section--tight">
		<ul class="nk-area-cards" role="list" data-reveal>
			<?php foreach ( nkt_terms( 'nk_marque' ) as $m ) : ?>
				<li class="nk-area-card">
					<h2><a href="<?php echo esc_url( get_term_link( $m ) ); ?>"><?php echo esc_html( $m->name ); ?></a></h2>
					<?php if ( isset( $software[ $m->slug ] ) ) : ?>
						<p class="nk-area-card__note"><?php echo esc_html( $software[ $m->slug ] ); ?></p>
					<?php endif; ?>
					<p><?php echo esc_html( wp_strip_all_tags( $m->description ) ); ?></p>
					<?php $kids = nkt_terms( 'nk_marque', array( 'parent' => $m->term_id ) ); ?>
					<?php if ( $kids ) : ?>
						<p class="nk-chiplinks">
							<?php foreach ( $kids as $k ) : ?>
								<a href="<?php echo esc_url( get_term_link( $k ) ); ?>"><?php echo esc_html( $k->name ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php foreach ( nkt_terms( 'nk_system' ) as $i => $group ) : ?>
		<?php $units = nkt_terms( 'nk_system', array( 'parent' => $group->term_id ) ); ?>
		<?php if ( $units ) : ?>
			<section class="nk-section nk-section--rule nk-section--tight" data-reveal>
				<div class="nk-wrap">
					<header class="nk-section__head">
						<p class="nk-label"><?php echo esc_html( 0 === $i ? __( 'Head units', 'nkcoding' ) : __( 'Systems', 'nkcoding' ) ); ?></p>
						<h2><a href="<?php echo esc_url( get_term_link( $group ) ); ?>" style="color:inherit;text-decoration:none"><?php echo esc_html( $group->name ); ?></a></h2>
						<p><?php echo esc_html( wp_strip_all_tags( $group->description ) ); ?></p>
					</header>
					<ol class="nk-index">
						<?php foreach ( $units as $u ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $u ) ); ?>"><span class="nk-index__name"><?php echo esc_html( $u->name ); ?></span><span class="nk-arrow" aria-hidden="true">→</span></a></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</section>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php get_template_part( 'template-parts/cta-band', null, array( 'heading' => __( 'Different make or model?', 'nkcoding' ), 'text' => __( 'Send the registration and we\'ll tell you honestly what we can do for it.', 'nkcoding' ) ) ); ?>
</main>
	<?php
endwhile;
get_footer();
