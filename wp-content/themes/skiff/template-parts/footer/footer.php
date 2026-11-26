<?php
/**
 * Site footer: brand (logo on a white tile, intro, socials), Popular Categories / Quick Links
 * columns, Contact Us, and the bottom bar (copyright, payment methods, developer credit).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$columns = array(
	'footer_shop' => __( 'Popular Categories', 'skiff' ),
	'footer_help' => __( 'Quick Links', 'skiff' ),
);
$text    = skiff_get_footer_text();
?>
<footer id="site-footer" class="sk-footer" role="contentinfo">
	<div class="sk-wrap sk-footer__grid">
		<div class="sk-footer__brand">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Skiff home', 'skiff' ); ?>">
				<?php echo skiff_get_logo( 'sk-footer__logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
			<?php if ( '' !== $text ) : ?>
				<p><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>

		<?php
		foreach ( $columns as $location => $heading ) {
			get_template_part(
				'template-parts/footer/column',
				null,
				array(
					'heading' => $heading,
					'links'   => skiff_get_footer_links( $location ),
					'id'      => 'sk-' . str_replace( '_', '-', $location ),
				)
			);
		}
		get_template_part( 'template-parts/footer/company' );
		?>
	</div>

	<div class="sk-footer__bar">
		<div class="sk-wrap sk-footer__bar-in">
			<span class="sk-footer__copy">
				<?php
				/* translators: 1: year, 2: site name. */
				echo esc_html( sprintf( __( '© %1$s %2$s. All rights reserved.', 'skiff' ), wp_date( 'Y' ), get_bloginfo( 'name' ) ) );
				?>
			</span>
			<?php $skiff_payments = skiff_get_payment_chips(); ?>
			<?php if ( $skiff_payments ) : ?>
				<ul class="sk-pay-chips" aria-label="<?php esc_attr_e( 'Payment methods', 'skiff' ); ?>">
					<?php foreach ( $skiff_payments as $skiff_payment ) : ?>
						<li class="sk-pay-chip"><?php echo esc_html( $skiff_payment ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<span class="sk-footer__copy sk-footer__credit">
				<?php
				printf(
					/* translators: %s: developer name, linked. */
					esc_html__( 'Developed by %s', 'skiff' ),
					'<a href="' . esc_url( 'https://skifftech.com/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Skiff Technologies', 'skiff' ) . '</a>'
				);
				?>
			</span>
		</div>
	</div>
</footer>
