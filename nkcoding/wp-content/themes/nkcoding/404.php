<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="nk-main">
	<header class="nk-page-head nk-page-head--dark">
		<div class="nk-wrap nk-narrow">
			<h1><?php esc_html_e( 'That page has gone into limp mode', 'nkcoding' ); ?></h1>
			<p class="nk-page-head__lede"><?php esc_html_e( 'It may have moved. Search for your fault below, or head to the directory.', 'nkcoding' ); ?></p>
			<form class="nk-hero__search" role="search" method="get" action="<?php echo esc_url( (string) get_post_type_archive_link( 'nk_service' ) ); ?>">
				<label for="nk-404-q" class="screen-reader-text"><?php esc_html_e( 'Search faults', 'nkcoding' ); ?></label>
				<?php echo nkc_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<input id="nk-404-q" type="search" name="q" placeholder="<?php esc_attr_e( 'AdBlue, DPF, CarPlay…', 'nkcoding' ); ?>">
				<button class="nk-btn nk-btn--primary" type="submit"><?php esc_html_e( 'Find my fix', 'nkcoding' ); ?></button>
			</form>
		</div>
	</header>
</main>
<?php
get_footer();
