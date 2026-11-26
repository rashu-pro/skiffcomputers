<?php
/**
 * Homepage trust badges (filter `skiff_trust_badges`).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$badges = skiff_get_trust_badges();
if ( ! $badges ) {
	return;
}
?>
<section class="sk-wrap sk-sec sk-trust-sec" aria-label="<?php esc_attr_e( 'Why shop with us', 'skiff' ); ?>">
	<div class="sk-trust">
		<?php foreach ( $badges as $badge ) : ?>
			<div class="sk-trust__item">
				<span class="sk-trust__ic"><?php echo skiff_icon( $badge['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
				<span>
					<b><?php echo esc_html( $badge['title'] ); ?></b>
					<span class="sk-trust__s"><?php echo esc_html( $badge['text'] ); ?></span>
				</span>
			</div>
		<?php endforeach; ?>
	</div>
</section>
