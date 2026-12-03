<?php
/**
 * Guide (blog post). Ends with links into the directory so guides feed bookings.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="nk-main">
	<article>
		<header class="nk-page-head">
			<div class="nk-wrap nk-narrow">
				<?php nkt_breadcrumbs(); ?>
				<h1><?php the_title(); ?></h1>
				<p class="nk-post__date"><?php echo esc_html( sprintf( /* translators: %s date */ __( 'Updated %s', 'nkcoding' ), get_the_modified_date() ) ); ?></p>
			</div>
		</header>
		<div class="nk-wrap nk-narrow nk-prose nk-section nk-section--tight">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?>
			<?php endif; ?>
			<?php the_content(); ?>
		</div>
	</article>
	<?php get_template_part( 'template-parts/cta-band', null, array( 'heading' => __( 'Got this fault right now?', 'nkcoding' ) ) ); ?>
</main>
	<?php
endwhile;
get_footer();
