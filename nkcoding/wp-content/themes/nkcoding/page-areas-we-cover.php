<?php
/**
 * Areas hub: every coverage area with its towns and a response note.
 */

defined( 'ABSPATH' ) || exit;
get_header();
$notes = array(
	'north-kent' => __( 'Home patch — urgent faults often within 1–2 days', 'nkcoding' ),
	'london'     => __( 'South-east London weekly · wider London on set days', 'nkcoding' ),
	'essex'      => __( 'Thurrock & south Essex weekly · rest by appointment', 'nkcoding' ),
	'sussex'     => __( 'Planned visits — best for coding & bookable work', 'nkcoding' ),
);
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="nk-main">
	<header class="nk-page-head nk-page-head--dark">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<h1><?php the_title(); ?></h1>
			<div class="nk-page-head__lede"><?php the_content(); ?></div>
		</div>
	</header>
	<div class="nk-wrap nk-section nk-section--tight">
		<ul class="nk-area-cards" role="list">
			<?php foreach ( nkt_terms( 'nk_area' ) as $a ) : ?>
				<li class="nk-area-card">
					<h2><a href="<?php echo esc_url( get_term_link( $a ) ); ?>"><?php echo nkc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $a->name ); ?></a></h2>
					<?php if ( isset( $notes[ $a->slug ] ) ) : ?>
						<p class="nk-area-card__note"><?php echo nkc_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $notes[ $a->slug ] ); ?></p>
					<?php endif; ?>
					<p><?php echo esc_html( wp_strip_all_tags( $a->description ) ); ?></p>
					<?php $kids = nkt_terms( 'nk_area', array( 'parent' => $a->term_id ) ); ?>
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
	<?php get_template_part( 'template-parts/cta-band', null, array( 'heading' => __( 'Not sure if you\'re in range?', 'nkcoding' ), 'text' => __( 'Send your postcode and what\'s wrong, and we\'ll tell you the earliest we can get to you.', 'nkcoding' ) ) ); ?>
</main>
	<?php
endwhile;
get_footer();
