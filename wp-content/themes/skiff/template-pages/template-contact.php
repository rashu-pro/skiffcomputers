<?php
/**
 * Template Name: Skiff Contact Page
 *
 * Contact page: title + intro + reply note (the page's own content is ignored — on the live
 * site it is old Elementor markup),
 * the Contact Form 7 form, a "Get in touch" card (channels / address / hours / socials from
 * Customizer → Skiff Contact) and quick-help links. Helpers: inc/contact.php.
 * Success state: assets/js/contact.js.
 *
 * Layout: phones = head → get in touch → form → quick answers (DOM order);
 * from 960px the form sits left and the two cards stack on the right.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$skiff_reply    = skiff_get_contact_setting( 'reply' );
	$skiff_channels = skiff_get_contact_channels();
	$skiff_hours    = array_filter( array_map( 'trim', explode( "\n", skiff_get_contact_setting( 'hours' ) ) ) );
	$skiff_address  = skiff_get_contact_setting( 'address' );
	$skiff_map_url  = '' !== $skiff_address ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $skiff_address ) : '';
	$skiff_socials  = skiff_get_social_links();
	$skiff_help     = skiff_get_contact_help_links();
	$skiff_form     = skiff_get_contact_form_html();
	$skiff_has_info = $skiff_channels || $skiff_hours || '' !== $skiff_address || $skiff_socials;
	$skiff_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	?>
<main id="main" class="sk-contact">
	<section class="sk-wrap sk-contact__top">
		<?php get_template_part( 'template-parts/shop/breadcrumb', null, array( 'crumbs' => array( array( 'label' => get_the_title(), 'url' => '' ) ) ) ); ?>
		<header class="sk-contact__head">
			<h1 class="sk-contact__title"><?php the_title(); ?></h1>
			<p class="sk-contact__intro"><?php esc_html_e( 'Questions about a product, an order or a PC build? Call, message or visit us — or send us a note below.', 'skiff' ); ?></p>
			<?php if ( '' !== $skiff_reply ) : ?>
				<p class="sk-contact__reply"><?php echo skiff_icon( 'schedule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?><?php echo esc_html( $skiff_reply ); ?></p>
			<?php endif; ?>
		</header>
	</section>

	<div class="sk-wrap sk-contact__body<?php echo $skiff_has_info ? '' : ' sk-contact__body--no-info'; ?>">
		<?php if ( $skiff_has_info ) : ?>
			<section class="sk-contact__info" aria-labelledby="sk-contact-info-title">
				<h2 class="sk-contact__box-title" id="sk-contact-info-title"><?php esc_html_e( 'Get in touch', 'skiff' ); ?></h2>

				<?php if ( $skiff_channels ) : ?>
					<ul class="sk-contact__channels">
						<?php foreach ( $skiff_channels as $skiff_key => $skiff_ch ) : ?>
							<li>
								<a class="sk-channel sk-channel--<?php echo esc_attr( $skiff_key ); ?>" href="<?php echo esc_url( $skiff_ch['url'], array( 'http', 'https', 'tel', 'mailto' ) ); ?>"<?php echo $skiff_ch['external'] ? ' target="_blank" rel="noopener"' : ''; ?>>
									<span class="sk-channel__ic"><?php echo skiff_icon( $skiff_ch['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
									<span class="sk-channel__text">
										<span class="sk-channel__label"><?php echo esc_html( $skiff_ch['label'] ); ?></span>
										<span class="sk-channel__value"><?php echo esc_html( $skiff_ch['value'] ); ?></span>
										<?php if ( '' !== $skiff_ch['note'] ) : ?>
											<span class="sk-channel__note"><?php echo esc_html( $skiff_ch['note'] ); ?></span>
										<?php endif; ?>
									</span>
									<?php echo skiff_icon( $skiff_ch['external'] ? 'arrow_outward' : 'chevron_right', 'sk-channel__go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( '' !== $skiff_address ) : ?>
					<div class="sk-contact__info-row">
						<?php echo skiff_icon( 'location_on', 'sk-contact__info-ic' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
						<div>
							<h3 class="sk-contact__info-title"><?php esc_html_e( 'Visit our store', 'skiff' ); ?></h3>
							<address class="sk-contact__info-text"><?php echo nl2br( esc_html( $skiff_address ) ); ?></address>
							<a class="sk-contact__map" href="<?php echo esc_url( $skiff_map_url ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'Get directions', 'skiff' ); ?>
								<?php echo skiff_icon( 'arrow_outward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
							</a>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $skiff_hours ) : ?>
					<div class="sk-contact__info-row">
						<?php echo skiff_icon( 'schedule', 'sk-contact__info-ic' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
						<div>
							<h3 class="sk-contact__info-title"><?php esc_html_e( 'Opening hours', 'skiff' ); ?></h3>
							<p class="sk-contact__info-text"><?php echo implode( '<br>', array_map( 'esc_html', $skiff_hours ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each line escaped. ?></p>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $skiff_socials ) : ?>
					<div class="sk-contact__info-row sk-contact__info-row--socials">
						<h3 class="sk-contact__info-title"><?php esc_html_e( 'Follow us', 'skiff' ); ?></h3>
						<ul class="sk-contact__socials">
							<?php foreach ( $skiff_socials as $skiff_key => $skiff_social ) : ?>
								<li>
									<a href="<?php echo esc_url( $skiff_social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $skiff_social['label'] ); ?>">
										<?php echo wp_kses( skiff_get_social_svg( $skiff_key ), skiff_svg_kses() ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<section class="sk-contact__card" aria-labelledby="sk-contact-form-title">
			<div class="sk-contact__form">
				<h2 class="sk-contact__card-title" id="sk-contact-form-title"><?php esc_html_e( 'Send us a message', 'skiff' ); ?></h2>
				<p class="sk-contact__card-sub"><?php esc_html_e( 'Fill in the form and we’ll get back to you by phone or email.', 'skiff' ); ?></p>
				<?php if ( '' !== $skiff_form ) : ?>
					<?php echo $skiff_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contact Form 7 output. ?>
				<?php else : ?>
					<p class="sk-contact__unavailable">
						<?php esc_html_e( 'Our contact form is taking a short break. Please reach us using the details on this page.', 'skiff' ); ?>
					</p>
				<?php endif; ?>
			</div>

			<?php // Shown by assets/js/contact.js after CF7 reports the mail was sent. ?>
			<div class="sk-contact__sent" hidden tabindex="-1">
				<span class="sk-contact__sent-ic"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
				<h2 class="sk-contact__card-title"><?php esc_html_e( 'Message received', 'skiff' ); ?></h2>
				<p class="sk-contact__sent-text"><?php esc_html_e( 'Thanks for writing to us — we’ll be in touch soon.', 'skiff' ); ?></p>
				<div class="sk-contact__sent-actions">
					<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( $skiff_shop_url ); ?>"><?php esc_html_e( 'Continue shopping', 'skiff' ); ?></a>
					<button type="button" class="sk-btn sk-btn--outline sk-contact__again"><?php esc_html_e( 'Send another message', 'skiff' ); ?></button>
				</div>
			</div>
		</section>

		<?php if ( $skiff_help ) : ?>
			<nav class="sk-contact__help" aria-labelledby="sk-contact-help-title">
				<h2 class="sk-contact__box-title" id="sk-contact-help-title"><?php esc_html_e( 'Quick answers', 'skiff' ); ?></h2>
				<ul>
					<?php foreach ( $skiff_help as $skiff_link ) : ?>
						<li>
							<a href="<?php echo esc_url( $skiff_link['url'] ); ?>">
								<?php echo skiff_icon( $skiff_link['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
								<span><?php echo esc_html( $skiff_link['label'] ); ?></span>
								<?php echo skiff_icon( 'chevron_right', 'sk-contact__help-go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>
	<div class="sk-page-end"></div>
</main>
	<?php
endwhile;

get_footer();
