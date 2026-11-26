<?php
/**
 * Email Header — Skiff: cream page, logo, white card. Emails listed in
 * skiff_email_hero_ids() draw their own hero, so the plain heading is skipped for them.
 *
 * Based on woocommerce/templates/emails/email-header.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 10.7.0
 *
 * @var string        $email_heading
 * @var WC_Email|null $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$email     = $email ?? null;
$sk_store  = get_bloginfo( 'name', 'display' );
$sk_tokens = skiff_email_tokens();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="color-scheme" content="light only" />
	<title><?php echo esc_html( $sk_store ); ?></title>
	<?php // Brand fonts where the mail app supports web fonts (Apple Mail, iOS); others use the fallbacks. ?>
	<link href="https://cdn.jsdelivr.net/npm/@fontsource/dejavu-sans@5.3.0/400.css" rel="stylesheet" />
	<link href="https://cdn.jsdelivr.net/npm/@fontsource/dejavu-sans@5.3.0/700.css" rel="stylesheet" />
</head>
<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0" class="sk-e-body">
	<table class="sk-e-outer" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="<?php echo esc_attr( $sk_tokens['cream'] ); ?>">
		<tr>
			<td align="center" valign="top" style="padding:28px 12px 32px;">
				<table class="sk-e-container" role="presentation" width="600" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td class="sk-e-brand">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">
								<img src="<?php echo esc_url( skiff_email_logo_url( 'light' ) ); ?>" width="180" alt="<?php esc_attr_e( 'Skiff Computers', 'skiff' ); ?>" />
							</a>
						</td>
					</tr>
					<tr>
						<td class="sk-e-card" bgcolor="<?php echo esc_attr( $sk_tokens['white'] ); ?>">
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
								<tr>
									<td class="sk-e-content" valign="top">
										<?php if ( ! skiff_email_has_hero( $email ) && ! empty( $email_heading ) ) : ?>
											<h1 class="sk-e-heading"><?php echo esc_html( $email_heading ); ?></h1>
										<?php endif; ?>
