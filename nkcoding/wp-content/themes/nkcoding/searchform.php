<?php defined( 'ABSPATH' ) || exit; ?>
<form role="search" method="get" class="nk-searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="nk-s"><?php esc_html_e( 'Search', 'nkcoding' ); ?></label>
	<input type="search" id="nk-s" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search faults, features, marques…', 'nkcoding' ); ?>">
	<button class="nk-btn" type="submit"><?php esc_html_e( 'Search', 'nkcoding' ); ?></button>
</form>
