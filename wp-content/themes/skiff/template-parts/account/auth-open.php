<?php
/**
 * Opens the centred logged-out account layout (sign in, create account, lost / reset password): petal, tagline,
 * display heading and intro. Closed by skiff_account_auth_close() (inc/account.php).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$heading = skiff_account_auth_heading();
?>
<div class="sk-account sk-acc-auth">
	<section class="sk-wrap sk-acc-top">
		<div class="sk-acc-auth__body">
			<div class="sk-acc-auth__inner">
