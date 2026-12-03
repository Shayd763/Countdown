<?php
/**
 * Symptom, category, marque / chassis, area and audience pages.
 */

defined( 'ABSPATH' ) || exit;
get_header();

global $wp_query;
$term  = get_queried_object();
$tax   = $term->taxonomy;
$h1    = get_term_meta( $term->term_id, 'nk_seo_title', true );
$intro = get_term_meta( $term->term_id, 'nk_intro', true );
$kids  = get_terms( array( 'taxonomy' => $tax, 'parent' => $term->term_id, 'hide_empty' => false ) );
$is_nk = 0 === strpos( $tax, 'nk_' );

// The SEO title may carry a " | location" suffix for the <title>; the H1 drops it.
$h1 = $h1 ? trim( explode( ' | ', $h1 )[0] ) : $term->name;
if ( 'nk_symptom' === $tax && ! get_term_meta( $term->term_id, 'nk_seo_title', true ) ) {
	/* translators: %s: symptom name */
	$h1 = 'feature' === get_term_meta( $term->term_id, 'nk_kind', true ) ? $term->name : sprintf( __( '%s: causes & fixes', 'nkcoding' ), $term->name );
}
$list_heading = array(
	'nk_area'     => sprintf( /* translators: %s area */ __( 'What we fix in %s', 'nkcoding' ), $term->name ),
	'nk_marque'   => sprintf( /* translators: %s marque */ __( '%s fixes & coding', 'nkcoding' ), $term->name ),
	'nk_system'   => sprintf( /* translators: %s system */ __( '%s: coding & fixes', 'nkcoding' ), $term->name ),
	'nk_symptom'  => 'feature' === get_term_meta( $term->term_id, 'nk_kind', true ) ? __( 'How we can unlock it', 'nkcoding' ) : __( 'Likely fixes', 'nkcoding' ),
	'nk_category' => '',
	'nk_audience' => '',
);
?>
<main id="main" class="nk-main">
	<header class="nk-page-head nk-page-head--dark">
		<div class="nk-wrap nk-page-head__grid">
			<div>
				<?php nkt_breadcrumbs(); ?>
				<?php
				$labels = array(
					'nk_symptom'  => 'feature' === get_term_meta( $term->term_id, 'nk_kind', true ) ? __( 'Feature unlock', 'nkcoding' ) : __( 'Symptom', 'nkcoding' ),
					'nk_category' => __( 'Service category', 'nkcoding' ),
					'nk_marque'   => $term->parent ? __( 'Platform', 'nkcoding' ) : __( 'Marque', 'nkcoding' ),
					'nk_system'   => $term->parent ? __( 'Head unit / system', 'nkcoding' ) : __( 'Systems', 'nkcoding' ),
					'nk_area'     => __( 'Coverage area', 'nkcoding' ),
					'nk_audience' => __( 'Audience', 'nkcoding' ),
				);
				if ( isset( $labels[ $tax ] ) ) {
					echo '<p class="nk-label nk-load" style="--d:0">' . esc_html( $labels[ $tax ] ) . '</p>';
				}
				?>
				<h1 class="nk-load" style="--d:1"><?php echo esc_html( $h1 ); ?></h1>
				<?php if ( $term->description ) : ?>
					<div class="nk-page-head__lede"><?php echo wp_kses_post( wpautop( $term->description ) ); ?></div>
				<?php endif; ?>
				<?php $nk_sw = ( 'nk_marque' === $tax && function_exists( 'nkc_term_software' ) ) ? nkc_term_software( $term ) : array(); ?>
				<?php if ( $nk_sw ) : ?>
					<p class="nk-page-head__software"><span><?php esc_html_e( 'Factory software', 'nkcoding' ); ?></span> <?php echo esc_html( implode( ' · ', $nk_sw ) ); ?></p>
				<?php endif; ?>
				<?php if ( 'nk_area' === $tax ) : ?>
					<?php nkt_contact_actions( 'head' ); ?>
				<?php endif; ?>
			</div>
		</div>
	</header>

	<?php if ( $kids && ! is_wp_error( $kids ) ) : ?>
		<nav class="nk-wrap nk-subnav" aria-label="<?php echo esc_attr( 'nk_area' === $tax ? __( 'Towns', 'nkcoding' ) : __( 'Platforms', 'nkcoding' ) ); ?>">
			<span><?php echo esc_html( 'nk_area' === $tax ? __( 'Towns:', 'nkcoding' ) : ( 'nk_system' === $tax ? __( 'Choose yours:', 'nkcoding' ) : __( 'Choose your platform:', 'nkcoding' ) ) ); ?></span>
			<?php foreach ( $kids as $k ) : ?>
				<a href="<?php echo esc_url( get_term_link( $k ) ); ?>"><?php echo esc_html( $k->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="nk-wrap nk-section nk-section--tight">
		<?php
		if ( $wp_query->posts && function_exists( 'nkc_directory' ) ) {
			nkc_directory(
				array(
					'posts'   => $wp_query->posts,
					'heading' => $list_heading[ $tax ] ?? '',
				)
			);
		} else {
			echo '<p class="nk-empty-note">' . esc_html__( 'We\'re adding pages here. In the meantime, describe your fault and we\'ll tell you if we can help.', 'nkcoding' ) . '</p>';
		}
		?>
	</div>

	<?php if ( $intro ) : ?>
		<section class="nk-section nk-section--alt">
			<div class="nk-wrap nk-prose nk-narrow"><?php echo wp_kses_post( wpautop( $intro ) ); ?></div>
		</section>
	<?php endif; ?>

	<?php
	if ( 'nk_area' === $tax ) {
		$siblings = get_terms( array( 'taxonomy' => 'nk_area', 'hide_empty' => false, 'exclude' => array( $term->term_id ) ) );
		if ( $siblings && ! is_wp_error( $siblings ) ) {
			echo '<nav class="nk-wrap nk-section nk-section--tight nk-chiplinks" aria-label="' . esc_attr__( 'Other areas', 'nkcoding' ) . '"><strong>' . esc_html__( 'Other areas we cover:', 'nkcoding' ) . '</strong> ';
			foreach ( $siblings as $sib ) {
				echo '<a href="' . esc_url( get_term_link( $sib ) ) . '">' . esc_html( $sib->name ) . '</a>';
			}
			echo '</nav>';
		}
	}
	get_template_part( 'template-parts/cta-band' );
	?>
</main>
<?php
get_footer();
