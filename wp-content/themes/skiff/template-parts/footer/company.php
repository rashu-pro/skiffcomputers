<?php
/**
 * Footer "Company" column: phone, email, address and social icons.
 * Details come from Customizer → Skiff Contact; socials from Skiff Header & Footer.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items   = skiff_get_footer_contact_items();
$socials = skiff_get_social_links();
if ( ! $items && ! $socials ) {
	return;
}
?>
<div class="sk-footer__col sk-footer__company">
	<span class="sk-footer__head"><?php esc_html_e( 'Contact Us', 'skiff' ); ?></span>
	<?php if ( $items ) : ?>
		<ul class="sk-footer__contact">
			<?php foreach ( $items as $item ) : ?>
				<li class="sk-footer__contact-item">
					<?php echo skiff_icon( $item['icon'], 'sk-footer__contact-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
					<?php if ( '' !== $item['url'] ) : ?>
						<a class="sk-footer__link" href="<?php echo esc_url( $item['url'], array( 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $item['value'] ); ?></a>
					<?php else : ?>
						<span class="sk-footer__link"><?php echo nl2br( esc_html( $item['value'] ) ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( $socials ) : ?>
		<div class="sk-socials">
			<?php foreach ( $socials as $key => $social ) : ?>
				<a class="sk-social" href="<?php echo esc_url( $social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $social['label'] ); ?>">
					<?php echo wp_kses( skiff_get_social_svg( $key ), skiff_svg_kses() ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
