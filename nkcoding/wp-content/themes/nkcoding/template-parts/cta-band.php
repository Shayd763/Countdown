<?php
/**
 * Closing call-to-action band.
 * Args: heading, text (optional).
 */

defined( 'ABSPATH' ) || exit;
$heading = $args['heading'] ?? __( 'Not sure what you need?', 'nkcoding' );
$text    = $args['text'] ?? __( 'Send the registration and a photo of the dash. We\'ll tell you what it is, whether we can fix it and what it costs, before you book.', 'nkcoding' );
?>
<section class="nk-cta-band">
	<div class="nk-wrap nk-cta-band__inner">
		<div>
			<h2><?php echo esc_html( $heading ); ?></h2>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<?php nkt_contact_actions( 'band' ); ?>
	</div>
</section>
