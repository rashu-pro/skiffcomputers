<?php
/**
 * Email Footer — Skiff: closes the card, then a charcoal band with the dark logo, gold top
 * line and the footer text from WooCommerce › Settings › Emails.
 *
 * Based on woocommerce/templates/emails/email-footer.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 10.4.0
 *
 * @var WC_Email|null $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$email     = $email ?? null;
$sk_tokens = skiff_email_tokens();

$sk_footer_text = get_option( 'woocommerce_email_footer_text' );
/** This filter is documented in templates/emails/email-styles.php (WooCommerce). */
if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
	$sk_transient   = get_transient( 'woocommerce_email_footer_text' );
	$sk_footer_text = false !== $sk_transient ? $sk_transient : $sk_footer_text;
}
/** This filter is documented in templates/emails/email-footer.php (WooCommerce). */
$sk_footer_text = apply_filters( 'woocommerce_email_footer_text', $sk_footer_text, $email );
?>
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td class="sk-e-foot">
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td class="sk-e-foot-cell" bgcolor="<?php echo esc_attr( $sk_tokens['charcoal'] ); ?>">
										<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">
											<img src="<?php echo esc_url( skiff_email_logo_url( 'dark' ) ); ?>" width="150" alt="<?php esc_attr_e( 'Skiff Computers', 'skiff' ); ?>" />
										</a>
										<?php echo wp_kses_post( wpautop( wptexturize( (string) $sk_footer_text ) ) ); ?>
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td class="sk-e-copy">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name', 'display' ) ); ?></td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
