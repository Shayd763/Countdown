<?php
/**
 * Directory hub: /fix/
 */

defined( 'ABSPATH' ) || exit;
get_header();
global $wp_query;
?>
<main id="main" class="nk-main">
	<header class="nk-page-head nk-page-head--dark">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<p class="nk-label nk-load" style="--d:0"><?php esc_html_e( 'Directory', 'nkcoding' ); ?></p>
			<h1 class="nk-load" style="--d:1"><?php esc_html_e( 'Find the', 'nkcoding' ); ?> <em><?php esc_html_e( 'fix.', 'nkcoding' ); ?></em></h1>
			<p class="nk-page-head__lede"><?php esc_html_e( 'Search by warning light, fault or feature, or filter by your car. Every page explains the causes, how we fix it, what it costs and any compatibility catches.', 'nkcoding' ); ?></p>
		</div>
	</header>
	<div class="nk-wrap nk-section nk-section--tight">
		<?php
		if ( function_exists( 'nkc_directory' ) ) {
			nkc_directory( array( 'posts' => $wp_query->posts ) );
		}
		?>
	</div>
	<?php get_template_part( 'template-parts/cta-band', null, array( 'heading' => __( 'Can\'t see your fault?', 'nkcoding' ) ) ); ?>
</main>
<?php
get_footer();
