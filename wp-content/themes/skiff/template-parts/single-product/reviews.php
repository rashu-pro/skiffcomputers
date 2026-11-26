<?php
/**
 * Reviews (native WooCommerce product reviews, approved only): score + 5→1 star bars,
 * review list ("Show more" after 5) and "Write a review", which opens WooCommerce's own
 * review form (same fields and rules as single-product-reviews.php) in a panel.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];
if ( ! skiff_pdp_reviews_enabled( $product ) ) {
	return;
}

$summary   = skiff_pdp_review_summary( $product );
$reviews   = skiff_pdp_reviews( $product );
$has_any   = (bool) $reviews;
$per_page  = (int) apply_filters( 'skiff_pdp_reviews_per_page', 5 );
$can_write = comments_open( $product->get_id() );
$verified  = 'yes' === get_option( 'woocommerce_review_rating_verification_label' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress adds ?unapproved= after posting a held comment.
$awaiting = isset( $_GET['unapproved'] ) && absint( $_GET['unapproved'] );
?>
<section class="sk-wrap sk-sec" id="reviews">
	<div class="sk-sec-head">
		<h2><?php esc_html_e( 'Reviews', 'skiff' ); ?></h2>
		<span class="sk-hair"></span>
		<?php if ( $can_write ) : ?>
			<a class="sk-link-btn" href="#review_form_wrapper" role="button" data-review-toggle aria-controls="review_form_wrapper" aria-expanded="false"><?php esc_html_e( 'Write a review', 'skiff' ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( $awaiting ) : ?>
		<?php wc_print_notice( __( 'Thank you — your review will appear here once it has been approved.', 'skiff' ), 'success' ); ?>
	<?php endif; ?>

	<div class="sk-reviews">
		<?php if ( $has_any && $summary['count'] && $summary['average'] > 0 ) : ?>
			<div class="sk-rv-sum">
				<div class="sk-rv-score">
					<span class="sk-rv-score__big"><?php echo esc_html( number_format_i18n( $summary['average'], 1 ) ); ?></span>
					<span class="sk-muted sk-sm">
						<?php
						/* translators: %s: number of reviews. */
						echo esc_html( sprintf( _n( 'out of 5 · %s review', 'out of 5 · %s reviews', $summary['count'], 'skiff' ), number_format_i18n( $summary['count'] ) ) );
						?>
					</span>
				</div>
				<div id="rv-bars">
					<?php foreach ( $summary['bars'] as $bar ) : ?>
						<?php /* translators: 1: star count, 2: number of reviews. */ ?>
						<div class="sk-bar-row" aria-label="<?php echo esc_attr( sprintf( _n( '%1$s stars: %2$s review', '%1$s stars: %2$s reviews', $bar['count'], 'skiff' ), $bar['stars'], number_format_i18n( $bar['count'] ) ) ); ?>" role="img">
							<span class="sk-bar-row__n"><?php echo esc_html( $bar['stars'] ); ?>★</span>
							<div class="sk-bar"><div style="width:<?php echo esc_attr( $bar['pct'] ); ?>%"></div></div>
							<span class="sk-bar-row__c"><?php echo esc_html( number_format_i18n( $bar['count'] ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="sk-rv-list" id="rv-list" data-per-page="<?php echo esc_attr( $per_page ); ?>">
			<?php if ( ! $has_any ) : ?>
				<p class="sk-rv-empty sk-serif"><?php esc_html_e( 'No reviews yet — be the first to share your find.', 'skiff' ); ?></p>
			<?php endif; ?>

			<?php foreach ( $reviews as $i => $review ) : ?>
				<?php
				$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
				$author = get_comment_author( $review );
				$is_ver = $verified && wc_review_is_from_verified_owner( $review->comment_ID );
				$time   = strtotime( $review->comment_date_gmt . ' UTC' );
				?>
				<article class="sk-review" id="comment-<?php echo esc_attr( $review->comment_ID ); ?>"<?php echo $i >= $per_page ? ' data-more' : ''; ?>>
					<div class="sk-rv-top">
						<span class="sk-avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $author, 0, 1 ) ) ); ?></span>
						<span class="sk-rv-who">
							<b><?php echo esc_html( $author ); ?></b>
							<time class="sk-muted sk-sm" datetime="<?php echo esc_attr( gmdate( 'c', $time ) ); ?>">
								<?php
								/* translators: %s: human time difference, e.g. "2 weeks". */
								echo esc_html( sprintf( __( '%s ago', 'skiff' ), human_time_diff( $time ) ) );
								?>
							</time>
						</span>
						<?php if ( $rating ) : ?>
							<?php echo skiff_stars( $rating, 'sk-stars--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
						<?php endif; ?>
					</div>
					<div class="sk-serif sk-review__text"><?php echo wp_kses_post( wpautop( get_comment_text( $review ) ) ); ?></div>
					<?php if ( $is_ver ) : ?>
						<span class="sk-muted sk-xs sk-verified"><?php echo skiff_icon( 'verified' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?><?php esc_html_e( 'Verified purchase', 'skiff' ); ?></span>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>

			<?php if ( count( $reviews ) > $per_page ) : ?>
				<button class="sk-btn sk-btn--outline sk-rv-more" type="button" data-reviews-more hidden><?php esc_html_e( 'Show more reviews', 'skiff' ); ?></button>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $can_write ) : ?>
		<div class="sk-review-form" id="review_form_wrapper" data-review-panel>
			<?php if ( 'no' === get_option( 'woocommerce_review_rating_verification_required' ) || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) : ?>
				<div id="review_form">
					<?php
					// Same fields and rules as WooCommerce's single-product-reviews.php.
					$commenter    = wp_get_current_commenter();
					$name_req     = (bool) get_option( 'require_name_email', 1 );
					$comment_form = array(
						/* translators: %s: product name. */
						'title_reply'         => $has_any ? esc_html__( 'Add a review', 'skiff' ) : sprintf( esc_html__( 'Be the first to review “%s”', 'skiff' ), esc_html( $product->get_name() ) ),
						/* translators: %s: reviewer name. */
						'title_reply_to'      => esc_html__( 'Leave a reply to %s', 'skiff' ),
						'title_reply_before'  => '<span id="reply-title" class="comment-reply-title sk-review-form__title" role="heading" aria-level="3">',
						'title_reply_after'   => '</span>',
						'comment_notes_after' => '',
						'label_submit'        => esc_html__( 'Submit review', 'skiff' ),
						'class_submit'        => 'submit sk-btn sk-btn--dark',
						'logged_in_as'        => '',
						'comment_field'       => '',
						'fields'              => array(),
					);
					$fields       = array(
						'author' => array( __( 'Name', 'skiff' ), 'text', $commenter['comment_author'], 'name' ),
						'email'  => array( __( 'Email', 'skiff' ), 'email', $commenter['comment_author_email'], 'email' ),
					);
					foreach ( $fields as $key => $f ) {
						$comment_form['fields'][ $key ] = '<p class="comment-form-' . esc_attr( $key ) . '"><label for="' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . ( $name_req ? '&nbsp;<span class="required">*</span>' : '' ) . '</label><input id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" type="' . esc_attr( $f[1] ) . '" autocomplete="' . esc_attr( $f[3] ) . '" value="' . esc_attr( $f[2] ) . '" size="30"' . ( $name_req ? ' required' : '' ) . '></p>';
					}
					$account = function_exists( 'skiff_get_login_url' ) ? skiff_get_login_url( get_permalink() . '#reviews' ) : wc_get_page_permalink( 'myaccount' );
					if ( $account ) {
						/* translators: 1: opening link tag, 2: closing link tag. */
						$comment_form['must_log_in'] = '<p class="must-log-in">' . sprintf( esc_html__( 'You must be %1$slogged in%2$s to post a review.', 'skiff' ), '<a href="' . esc_url( $account ) . '">', '</a>' ) . '</p>';
					}
					if ( wc_review_ratings_enabled() ) {
						$comment_form['comment_field'] = '<div class="comment-form-rating"><label for="rating" id="comment-form-rating-label">' . esc_html__( 'Your rating', 'skiff' ) . ( wc_review_ratings_required() ? '&nbsp;<span class="required">*</span>' : '' ) . '</label><select name="rating" id="rating"' . ( wc_review_ratings_required() ? ' required' : '' ) . '>
							<option value="">' . esc_html__( 'Rate…', 'skiff' ) . '</option>
							<option value="5">' . esc_html__( 'Perfect', 'skiff' ) . '</option>
							<option value="4">' . esc_html__( 'Good', 'skiff' ) . '</option>
							<option value="3">' . esc_html__( 'Average', 'skiff' ) . '</option>
							<option value="2">' . esc_html__( 'Not that bad', 'skiff' ) . '</option>
							<option value="1">' . esc_html__( 'Very poor', 'skiff' ) . '</option>
						</select></div>';
					}
					$comment_form['comment_field'] .= '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Your review', 'skiff' ) . '&nbsp;<span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="6" required></textarea></p>';

					comment_form( apply_filters( 'woocommerce_product_review_comment_form_args', $comment_form ), $product->get_id() );
					?>
				</div>
			<?php else : ?>
				<p class="woocommerce-verification-required sk-serif"><?php esc_html_e( 'Only logged in customers who have purchased this product may leave a review.', 'skiff' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
