<?php
/**
 * Site search — services first, as directory cards.
 */

defined( 'ABSPATH' ) || exit;
get_header();
global $wp_query;
$services = array_filter( $wp_query->posts, static fn( $p ) => 'nk_service' === $p->post_type );
$others   = array_filter( $wp_query->posts, static fn( $p ) => 'nk_service' !== $p->post_type );
?>
<main id="main" class="nk-main">
	<header class="nk-page-head">
		<div class="nk-wrap">
			<?php nkt_breadcrumbs(); ?>
			<h1><?php echo esc_html( sprintf( /* translators: %s query */ __( 'Results for “%s”', 'nkcoding' ), get_search_query() ) ); ?></h1>
			<?php get_search_form(); ?>
		</div>
	</header>
	<div class="nk-wrap nk-section nk-section--tight">
		<?php if ( $services && function_exists( 'nkc_directory' ) ) : ?>
			<?php nkc_directory( array( 'posts' => array_values( $services ), 'filters' => '0' ) ); ?>
		<?php endif; ?>
		<?php if ( $others ) : ?>
			<h2><?php esc_html_e( 'Pages & guides', 'nkcoding' ); ?></h2>
			<ul class="nk-plain-list">
				<?php foreach ( $others as $p ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( ! $wp_query->posts ) : ?>
			<p><?php esc_html_e( 'Nothing found. Try a warning light name like "AdBlue" or "DPF", or ask us directly.', 'nkcoding' ); ?></p>
		<?php endif; ?>
	</div>
	<?php get_template_part( 'template-parts/cta-band' ); ?>
</main>
<?php
get_footer();
