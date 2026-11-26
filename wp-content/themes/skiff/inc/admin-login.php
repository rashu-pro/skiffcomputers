<?php
/**
 * WordPress admin login screen (wp-login.php, or the renamed login URL): the Skiff logo in place
 * of the WordPress one, linking to the shop instead of wordpress.org.
 *
 * Logo: the Customizer site logo when set, otherwise assets/images/logo.png (704 × 200).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logo URL for the login screen.
 *
 * @return string
 */
function skiff_login_logo_url() {
	$custom = (int) get_theme_mod( 'custom_logo' );
	$url    = $custom ? (string) wp_get_attachment_image_url( $custom, 'full' ) : '';
	return '' !== $url ? $url : get_stylesheet_directory_uri() . '/assets/images/logo.png';
}

/**
 * Swap the WordPress logo for ours (sized to the artwork's 704 × 200 ratio).
 */
function skiff_login_logo_css() {
	$css = sprintf(
		'#login h1 a, .login h1 a { background-image: url("%s"); background-size: contain; background-position: center; background-repeat: no-repeat; width: 280px; height: 80px; margin-bottom: 24px; }',
		esc_url( skiff_login_logo_url() )
	);
	wp_add_inline_style( 'login', $css );
}
add_action( 'login_enqueue_scripts', 'skiff_login_logo_css' );

/**
 * Cloudflare Turnstile (Simple Cloudflare Turnstile plugin) cancels the login form silently while
 * "Verify you are human" isn't ticked. Say so, in WordPress's own error box, above the form.
 *
 * Runs on document in the capture phase, i.e. before the plugin's listener on the form, and only
 * shows the message (the plugin still blocks the submit). The message goes away once the box is ticked.
 */
function skiff_login_turnstile_notice() {
	$message = __( 'Please tick “Verify you are human” before logging in.', 'skiff' );
	?>
	<script>
	(function () {
		var form = document.getElementById('loginform');
		if (!form || !form.querySelector('.cf-turnstile')) { return; }
		var box = null, timer = null;
		function token() {
			var input = form.querySelector('input[name="cf-turnstile-response"]');
			return input && input.value.length > 0;
		}
		function hide() {
			if (box) { box.remove(); box = null; }
			if (timer) { clearInterval(timer); timer = null; }
		}
		document.addEventListener('submit', function (e) {
			if (e.target !== form || token()) { return; }
			if (!box) {
				box = document.createElement('div');
				box.id = 'login_error';
				box.className = 'notice notice-error';
				box.setAttribute('role', 'alert');
				var p = document.createElement('p');
				p.textContent = <?php echo wp_json_encode( $message ); ?>;
				box.appendChild(p);
				var old = document.getElementById('login_error');
				if (old) { old.remove(); }
				form.parentNode.insertBefore(box, form);
			}
			if (!timer) { timer = setInterval(function () { if (token()) { hide(); } }, 400); }
		}, true);
	})();
	</script>
	<?php
}
add_action( 'login_footer', 'skiff_login_turnstile_notice' );

/**
 * Logo links to the shop, not wordpress.org.
 *
 * @return string
 */
function skiff_login_logo_link() {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'skiff_login_logo_link' );

/**
 * Logo link text (screen readers; WordPress hides it behind the image).
 *
 * @return string
 */
function skiff_login_logo_text() {
	return __( 'Skiff Computers', 'skiff' );
}
add_filter( 'login_headertext', 'skiff_login_logo_text' );
