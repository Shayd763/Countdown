<?php
/**
 * Default page.
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$wide = nkt_is_checkout_flow() || ( function_exists( 'is_account_page' ) && is_account_page() );
	$cls  = $wide ? '' : ' nk-narrow';
	?>
<main id="main" class="nk-main">
	<header class="nk-page-head">
		<div class="nk-wrap<?php echo esc_attr( $cls ); ?>">
			<?php nkt_breadcrumbs(); ?>
			<h1 class="nk-load" style="--d:1"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="nk-page-head__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<article class="nk-wrap<?php echo esc_attr( $cls ); ?> nk-prose nk-section nk-section--tight">
		<?php the_content(); ?>
		<?php
		$faqs = get_post_meta( get_the_ID(), '_nk_faqs', true );
		if ( is_array( $faqs ) && $faqs ) :
			?>
			<h2><?php esc_html_e( 'Questions', 'nkcoding' ); ?></h2>
			<div class="nk-faq">
				<?php foreach ( $faqs as $f ) : ?>
					<details><summary><?php echo esc_html( $f['q'] ); ?></summary><div><p><?php echo esc_html( $f['a'] ); ?></p></div></details>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</article>
	<?php
	if ( ! $wide ) {
		get_template_part( 'template-parts/cta-band' );
	}
	?>
</main>
	<?php
endwhile;
get_footer();
