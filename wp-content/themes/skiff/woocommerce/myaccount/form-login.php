<?php
/**
 * Login Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-login.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: signed-out visitors are sent to the Login page (inc/auth.php), so this only shows if
 * WooCommerce renders it directly. It prints the same centred sign-in screen as the Login page:
 * template-parts/account/login-form.php (WooCommerce's fields, names, nonce and hooks). Creating an
 * account lives on the Register page.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

get_template_part( 'template-parts/account/auth-open' );
get_template_part( 'template-parts/account/login-form' );
skiff_account_auth_close();
