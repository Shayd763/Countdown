<?php
/**
 * WooCommerce wrapper (cart, checkout, account, shop).
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="nk-main nk-woo">
	<div class="nk-wrap nk-section nk-section--tight">
		<?php nkt_breadcrumbs(); ?>
		<?php woocommerce_content(); ?>
	</div>
</main>
<?php
get_footer();
