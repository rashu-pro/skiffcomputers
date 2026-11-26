<?php
/**
 * Homepage hero: slider (about 3/4 width) + two side banners (template-parts/home/side-banners).
 * Slides and banners come from the Customizer (inc/home.php); slider behaviour in home.js.
 * Arrows and dots are only printed when there is more than one slide.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slides = skiff_home_get_hero_slides();
if ( ! $slides ) {
	return;
}
$multi = count( $slides ) > 1;
?>
<section class="sk-wrap sk-hero-sec" aria-label="<?php esc_attr_e( 'Featured offers', 'skiff' ); ?>">
	<div class="sk-hero-main">
	<div class="sk-hero" id="hero" data-sk-hero>
		<div class="sk-hero__track" id="hero-track">
			<?php foreach ( $slides as $i => $slide ) : ?>
				<?php
				// First slide is the LCP image (also preloaded in inc/home.php); the rest lazy-load.
				$attrs   = array(
					'alt'           => $slide['alt'],
					'loading'       => $i ? 'lazy' : 'eager',
					'fetchpriority' => $i ? 'auto' : 'high',
					'decoding'      => 'async',
					'sizes'         => skiff_home_hero_sizes(),
				);
				$is_link = '' !== $slide['link'];
				?>
				<?php if ( $is_link ) : ?>
					<a class="sk-hero__slide" href="<?php echo esc_url( $slide['link'] ); ?>"<?php echo $i ? ' tabindex="-1"' : ''; ?>>
				<?php else : ?>
					<div class="sk-hero__slide">
				<?php endif; ?>

				<?php if ( $slide['image'] ) : ?>
					<picture>
						<?php if ( $slide['image_mobile'] ) : ?>
							<source media="(max-width: 819.98px)" srcset="<?php echo esc_url( (string) wp_get_attachment_image_url( $slide['image_mobile'], 'full' ) ); ?>">
						<?php endif; ?>
						<?php echo wp_get_attachment_image( $slide['image'], 'full', false, $attrs ); ?>
					</picture>
				<?php elseif ( ! empty( $slide['webp_srcset'] ) ) : ?>
					<picture>
						<source type="image/webp" srcset="<?php echo esc_attr( $slide['webp_srcset'] ); ?>" sizes="<?php echo esc_attr( skiff_home_hero_sizes() ); ?>">
						<img src="<?php echo esc_url( $slide['src'] ); ?>" width="<?php echo esc_attr( isset( $slide['width'] ) ? $slide['width'] : 1600 ); ?>" height="<?php echo esc_attr( isset( $slide['height'] ) ? $slide['height'] : 582 ); ?>" alt="<?php echo esc_attr( $slide['alt'] ); ?>" loading="<?php echo esc_attr( $attrs['loading'] ); ?>" fetchpriority="<?php echo esc_attr( $attrs['fetchpriority'] ); ?>" decoding="async">
					</picture>
				<?php else : ?>
					<img src="<?php echo esc_url( $slide['src'] ); ?>" width="<?php echo esc_attr( isset( $slide['width'] ) ? $slide['width'] : 1600 ); ?>" height="<?php echo esc_attr( isset( $slide['height'] ) ? $slide['height'] : 582 ); ?>" alt="<?php echo esc_attr( $slide['alt'] ); ?>" loading="<?php echo esc_attr( $attrs['loading'] ); ?>" fetchpriority="<?php echo esc_attr( $attrs['fetchpriority'] ); ?>" decoding="async">
				<?php endif; ?>

				<?php echo $is_link ? '</a>' : '</div>'; ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $multi ) : ?>
			<button class="sk-hero__arrow sk-hero__arrow--prev sk-only-d" type="button" data-hero="-1" aria-label="<?php esc_attr_e( 'Previous slide', 'skiff' ); ?>">
				<?php echo skiff_icon( 'chevron_left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</button>
			<button class="sk-hero__arrow sk-hero__arrow--next sk-only-d" type="button" data-hero="1" aria-label="<?php esc_attr_e( 'Next slide', 'skiff' ); ?>">
				<?php echo skiff_icon( 'chevron_right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</button>
		<?php endif; ?>
		<?php if ( $multi ) : ?>
			<div class="sk-dots sk-dots--over" id="hero-dots">
				<?php foreach ( $slides as $i => $slide ) : ?>
					<?php /* translators: %d: slide number. */ ?>
					<button class="sk-dot<?php echo $i ? '' : ' is-on'; ?>" type="button" data-slide="<?php echo esc_attr( $i ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'skiff' ), $i + 1 ) ); ?>"></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	</div>
	<?php get_template_part( 'template-parts/home/side-banners' ); ?>
</section>
