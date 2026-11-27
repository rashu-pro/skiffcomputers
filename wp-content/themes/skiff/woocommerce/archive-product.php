<?php
/**
 * The Template for displaying product archives, including the main shop page which is a post type archive
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/archive-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: rebuilt to the design's listing layout (designs/category.html). Used for the shop,
 * product categories/tags and product search. Parts live in template-parts/shop/; data and
 * the unhooking of Storefront/WooCommerce's default archive output in inc/shop-archive.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/**
 * Hook: woocommerce_before_main_content.
 *
 * @hooked WC_Structured_Data::generate_website_data() - 30
 */
do_action( 'woocommerce_before_main_content' );

$skiff_mode   = skiff_shop_get_mode();
$skiff_empty  = skiff_shop_empty_state();
$skiff_paging = skiff_shop_paging();
?>
<main id="main" class="sk-shop-page__main">

	<section class="sk-wrap sk-shop-top">
		<?php
		get_template_part( 'template-parts/shop/breadcrumb', null, array( 'crumbs' => $skiff_mode['crumbs'] ) );
		get_template_part(
			'template-parts/shop/title',
			null,
			array(
				'title'   => $skiff_mode['title'],
				'intro'   => 'none' === $skiff_empty ? '' : $skiff_mode['intro'],
				'subcats' => skiff_shop_subcategories(),
			)
		);
		?>
	</section>

	<?php
	/**
	 * Hook: woocommerce_shop_loop_header (default archive header is unhooked).
	 *
	 * @since 8.6.0
	 */
	do_action( 'woocommerce_shop_loop_header' );
	?>

	<?php if ( 'none' === $skiff_empty ) : ?>

		<?php
		do_action( 'woocommerce_no_products_found' );
		get_template_part( 'template-parts/shop/no-results', null, array( 'title' => $skiff_mode['title'] ) );
		?>

	<?php else : ?>

		<?php get_template_part( 'template-parts/shop/toolbar-mobile' ); ?>

		<section class="sk-wrap sk-shop" id="shop">
			<?php get_template_part( 'template-parts/shop/filters', null, array( 'paging' => $skiff_paging ) ); ?>

			<div class="sk-shop__main">
				<?php
				/**
				 * Hook: woocommerce_before_shop_loop.
				 *
				 * @hooked woocommerce_output_all_notices - 10
				 */
				do_action( 'woocommerce_before_shop_loop' );

				get_template_part( 'template-parts/shop/shop-bar', null, array( 'paging' => $skiff_paging ) );
				get_template_part( 'template-parts/shop/sort', null, array( 'variant' => 'mobile' ) );
				?>

				<?php if ( 'filtered' === $skiff_empty ) : ?>
					<?php
					do_action( 'woocommerce_no_products_found' );
					get_template_part( 'template-parts/shop/empty' );
					?>
				<?php else : ?>
					<div class="sk-grid-4" id="shop-grid">
						<?php
						// Run WooCommerce's loop setup, but print the design's grid instead of <ul class="products">.
						woocommerce_product_loop_start( false );
						wc_set_loop_prop( 'skiff_grid', true );

						while ( have_posts() ) {
							the_post();

							/**
							 * Hook: woocommerce_shop_loop.
							 */
							do_action( 'woocommerce_shop_loop' );

							wc_get_template_part( 'content', 'product' );
						}

						woocommerce_product_loop_end( false );
						?>
					</div>
					<?php
					/**
					 * Hook: woocommerce_after_shop_loop (default pagination/sorting are unhooked).
					 */
					do_action( 'woocommerce_after_shop_loop' );

					get_template_part( 'template-parts/shop/load-more', null, array( 'paging' => $skiff_paging ) );
					?>
				<?php endif; ?>
			</div>
		</section>

	<?php endif; ?>

	<div class="sk-page-end"></div>
</main>
<?php
/**
 * Hook: woocommerce_after_main_content.
 */
do_action( 'woocommerce_after_main_content' );

/**
 * Hook: woocommerce_sidebar (no sidebar in this layout; filters are part of the page).
 */
do_action( 'woocommerce_sidebar' );

get_footer( 'shop' );
