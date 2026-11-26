<?php
/**
 * Homepage "About Skiff" text: the Home page's own content from the block editor (H2 headings +
 * paragraphs), shown at the bottom of the homepage. Renders nothing when the editor is empty.
 * It's the page's main crawlable copy, so Rank Math's content checks read the same text.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$content = trim( (string) apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ) );
if ( '' === $content ) {
	return;
}
?>
<section class="sk-wrap sk-sec sk-home-about" aria-label="<?php esc_attr_e( 'About Skiff', 'skiff' ); ?>">
	<div class="sk-home-about__inner">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output. ?>
	</div>
</section>
