<?php
/**
 * Guides (blog) index and fallback archive.
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="nk-main">
	<header class="nk-page-head">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<h1>
				<?php
				if ( is_home() && get_option( 'page_for_posts' ) ) {
					echo esc_html( get_the_title( get_option( 'page_for_posts' ) ) );
				} elseif ( is_archive() ) {
					echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
				} else {
					esc_html_e( 'Guides', 'nkcoding' );
				}
				?>
			</h1>
			<?php if ( is_home() ) : ?>
				<p class="nk-page-head__lede"><?php esc_html_e( 'Plain-English explainers on warning lights, faults and coding: what they mean, what causes them and what to do next.', 'nkcoding' ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<div class="nk-wrap nk-section nk-section--tight">
		<?php if ( have_posts() ) : ?>
			<ul class="nk-posts" role="list">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="nk-post">
						<a href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'nk-card', array( 'loading' => 'lazy' ) ); ?>
							<?php endif; ?>
							<span class="nk-post__date"><?php echo esc_html( get_the_date() ); ?></span>
							<h2><?php the_title(); ?></h2>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						</a>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Guides are on the way. Meanwhile, try the fault directory.', 'nkcoding' ); ?> <a href="<?php echo esc_url( (string) get_post_type_archive_link( 'nk_service' ) ); ?>"><?php esc_html_e( 'Find a fix', 'nkcoding' ); ?></a></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
