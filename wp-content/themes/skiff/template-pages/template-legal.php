<?php
/**
 * Template Name: Skiff Legal Page
 *
 * Long-form policy pages (Privacy Policy, Terms & Conditions, Returns & Refunds).
 * The text comes from the block editor: use H2 for numbered sections (they become the
 * "On this page" list) and H3 for sub-headings. Helpers: inc/legal.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$skiff_legal = skiff_legal_prepare_content( apply_filters( 'the_content', get_the_content() ) );
	$skiff_toc   = $skiff_legal['toc'];
	?>
<main id="main" class="sk-legal">
	<section class="sk-wrap sk-legal__top">
		<?php get_template_part( 'template-parts/shop/breadcrumb', null, array( 'crumbs' => array( array( 'label' => get_the_title(), 'url' => '' ) ) ) ); ?>
		<header class="sk-legal__head">
			<h1 class="sk-legal__title"><?php the_title(); ?></h1>
			<p class="sk-legal__updated">
				<?php
				/* translators: %s: date the page was last modified. */
				printf( esc_html__( 'Last updated %s', 'skiff' ), '<time datetime="' . esc_attr( get_the_modified_date( 'Y-m-d' ) ) . '">' . esc_html( get_the_modified_date( 'j F Y' ) ) . '</time>' );
				?>
			</p>
		</header>
	</section>

	<div class="sk-wrap sk-legal__body<?php echo $skiff_toc ? '' : ' sk-legal__body--solo'; ?>">
		<?php if ( $skiff_toc ) : ?>
			<?php
			ob_start();
			?>
			<ol class="sk-legal__toc-list">
				<?php foreach ( $skiff_toc as $skiff_item ) : ?>
					<li><a href="#<?php echo esc_attr( $skiff_item['id'] ); ?>"><?php echo esc_html( $skiff_item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
			<?php
			$skiff_toc_list = ob_get_clean();
			?>
			<aside class="sk-legal__aside">
				<?php // Mobile: sticky collapsible card (closed on link tap by assets/js/legal.js). ?>
				<details class="sk-legal__toc sk-only-m">
					<summary class="sk-legal__toc-summary">
						<?php esc_html_e( 'On this page', 'skiff' ); ?>
						<span class="sk-ms" aria-hidden="true">expand_more</span>
					</summary>
					<nav aria-label="<?php esc_attr_e( 'On this page', 'skiff' ); ?>">
						<?php echo $skiff_toc_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
					</nav>
				</details>
				<?php // Desktop: sticky list. ?>
				<nav class="sk-legal__toc sk-legal__toc--side sk-only-d" aria-label="<?php esc_attr_e( 'On this page', 'skiff' ); ?>">
					<p class="sk-legal__toc-title"><?php esc_html_e( 'On this page', 'skiff' ); ?></p>
					<?php echo $skiff_toc_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
				</nav>
			</aside>
		<?php endif; ?>

		<article id="post-<?php the_ID(); ?>" class="sk-legal__article">
			<div class="sk-legal__content">
				<?php echo $skiff_legal['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output, ids added with esc_attr(). ?>
			</div>
		</article>
	</div>
	<div class="sk-page-end"></div>
</main>
	<?php
endwhile;

get_footer();
