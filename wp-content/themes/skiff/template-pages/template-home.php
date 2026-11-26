<?php
/**
 * Template Name: Skiff Homepage
 *
 * Homepage from the Skiff design (designs/skiff-redesign/index.html): hero slider + side banners,
 * trust strip, Featured Categories, Featured Products with tabs.
 * Each section is a part in template-parts/home/; data comes from inc/home.php.
 * Sections without content render nothing.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

?>
<main id="main" class="sk-home-main">
	<?php // The hero is image-only: the page heading is visually hidden (Customizer → Skiff Homepage → Hero slider). ?>
	<h1 class="screen-reader-text"><?php echo esc_html( skiff_home_h1() ); ?></h1>
	<?php
	get_template_part( 'template-parts/home/hero' );
	get_template_part( 'template-parts/home/trust' );
	get_template_part( 'template-parts/home/categories' );
	get_template_part( 'template-parts/home/featured-tabs' );
	// More sections are ready to drop in: template-parts/home/flash-deals (on-sale products with a
	// countdown) and template-parts/home/product-section (any product row, e.g. New Arrivals).
	?>
	<div class="sk-page-end"></div>
</main>
<?php
get_footer();
