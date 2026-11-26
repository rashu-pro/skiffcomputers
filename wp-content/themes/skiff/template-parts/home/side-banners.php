<?php
/**
 * Homepage side banners beside the slider: the first highlighted (red tint), the second subtle.
 * Customizer → Skiff Homepage → Side banners (inc/home.php).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$banners = skiff_home_get_side_banners();
if ( ! $banners ) {
	return;
}
?>
<div class="sk-side-banners">
	<?php foreach ( $banners as $i => $banner ) : ?>
		<a class="sk-side-banner sk-side-banner--<?php echo $i ? 'subtle' : 'accent'; ?>" href="<?php echo esc_url( $banner['url'] ); ?>">
			<span class="sk-side-banner__txt">
				<?php if ( '' !== $banner['kicker'] ) : ?>
					<span class="sk-side-banner__kicker"><?php echo esc_html( $banner['kicker'] ); ?></span>
				<?php endif; ?>
				<span class="sk-side-banner__title"><?php echo esc_html( $banner['title'] ); ?></span>
				<?php if ( '' !== $banner['cta'] ) : ?>
					<span class="sk-side-banner__cta"><?php echo esc_html( $banner['cta'] ); ?> <span aria-hidden="true">→</span></span>
				<?php endif; ?>
			</span>
			<?php echo skiff_icon( $banner['icon'], 'sk-side-banner__ic' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		</a>
	<?php endforeach; ?>
</div>
