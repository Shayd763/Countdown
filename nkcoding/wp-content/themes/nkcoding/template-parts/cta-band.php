<?php
/**
 * Closing call-to-action band.
 * Args: heading, emphasis, text (optional).
 */

defined( 'ABSPATH' ) || exit;
$heading  = $args['heading'] ?? __( 'Not sure what you need?', 'nkcoding' );
$emphasis = $args['emphasis'] ?? __( 'Ask first.', 'nkcoding' );
$text     = $args['text'] ?? __( 'Send the registration and a photo of the dash. We\'ll tell you what it is, whether we can fix it and what it costs, before you book.', 'nkcoding' );
?>
<section class="nk-cta-band" data-reveal>
	<div class="nk-wrap nk-cta-band__inner">
		<div>
			<p class="nk-label"><?php esc_html_e( 'Free compatibility check', 'nkcoding' ); ?></p>
			<h2><?php echo esc_html( $heading ); ?> <em><?php echo esc_html( $emphasis ); ?></em></h2>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<?php nkt_contact_actions( 'band' ); ?>
	</div>
</section>
