<?php
/**
 * Newsletter strip above the footer (design: red band, heading left, form right).
 * Prints only when a Mailchimp for WP form is chosen in Customizer → Skiff Header & Footer.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form = skiff_get_newsletter_form();
if ( '' === $form ) {
	return;
}
?>
<section class="sk-newsletter" aria-labelledby="sk-newsletter-title">
	<div class="sk-wrap sk-newsletter__in">
		<div class="sk-newsletter__text">
			<h2 class="sk-newsletter__title" id="sk-newsletter-title"><?php esc_html_e( 'Get deals before anyone else', 'skiff' ); ?></h2>
			<p><?php esc_html_e( 'New arrivals and flash sales, straight to your inbox.', 'skiff' ); ?></p>
		</div>
		<div class="sk-newsletter__form">
			<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Mailchimp for WP form markup. ?>
		</div>
	</div>
</section>
