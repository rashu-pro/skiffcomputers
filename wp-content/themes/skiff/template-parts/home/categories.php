<?php
/**
 * Homepage "Featured Categories": the biggest product categories as icon (or thumbnail) tiles.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$circles = skiff_home_get_category_circles();
if ( ! $circles ) {
	return;
}
?>
<section class="sk-wrap sk-sec" aria-labelledby="sk-cats-title">
	<div class="sk-sec-head sk-sec-head--center">
		<h2 id="sk-cats-title"><?php esc_html_e( 'Featured Categories', 'skiff' ); ?></h2>
		<p><?php esc_html_e( 'Get your desired product from featured category', 'skiff' ); ?></p>
	</div>
	<div class="sk-cat-grid">
		<?php foreach ( $circles as $circle ) : ?>
			<a class="sk-cat-tile" href="<?php echo esc_url( $circle['url'] ); ?>">
				<span class="sk-cat-tile__ic">
					<?php
					if ( $circle['thumb'] ) {
						echo wp_get_attachment_image(
							$circle['thumb'],
							'woocommerce_gallery_thumbnail',
							false,
							array(
								'alt'     => '',
								'loading' => 'lazy',
								'sizes'   => '60px',
							)
						);
					} else {
						echo skiff_icon( $circle['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
					}
					?>
				</span>
				<span class="sk-cat-tile__name"><?php echo esc_html( $circle['name'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
