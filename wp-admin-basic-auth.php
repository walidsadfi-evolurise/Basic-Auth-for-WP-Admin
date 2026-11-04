<?php
/**
 * Plugin Name:       Basic Auth for WP-Admin
 * Plugin URI:        https://github.com/walidsadfi-evolurise/Basic-Auth-for-WP-Admin
 * Description:       Adds an HTTP Basic Authentication layer in front of wp-login.php and wp-admin for visitors who are not logged in. Front-end AJAX and cron keep working.
 * Version:           1.1.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Walid Sadfi
 * Author URI:        https://github.com/walidsadfi-evolurise
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       basic-auth-for-wp-admin
 *
 * @package BasicAuthForWpAdmin
 */

defined( 'ABSPATH' ) || exit;

define( 'BASIC_AUTH_FOR_WP_ADMIN_VERSION', '1.1.0' );

/**
 * Paths that must stay reachable without Basic Auth even though they live
 * under /wp-admin/: front-end AJAX (WooCommerce, forms), cron, async uploads.
 *
 * @return string[]
 */
function basic_auth_for_wp_admin_bypass_paths() {
	return apply_filters(
		'basic_auth_for_wp_admin_bypass_paths',
		array(
			'/wp-admin/admin-ajax.php',
			'/wp-admin/admin-post.php',
			'/wp-admin/async-upload.php',
			'/wp-cron.php',
		)
	);
}

/**
 * Challenge anonymous requests to wp-login.php and wp-admin.
 */
function basic_auth_for_wp_admin() {
	if ( is_user_logged_in() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}

	$options  = get_option( 'basic_auth_for_wp_admin_options', array() );
	$username = isset( $options['username'] ) ? (string) $options['username'] : '';
	$hash     = isset( $options['password'] ) ? (string) $options['password'] : '';
	if ( '' === $username || '' === $hash ) {
		return; // Not configured yet: never lock the admin out.
	}

	$request_path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	$request_path = is_string( $request_path ) ? $request_path : '';

	foreach ( basic_auth_for_wp_admin_bypass_paths() as $bypass ) {
		if ( substr( $request_path, -strlen( $bypass ) ) === $bypass ) {
			return;
		}
	}

	$protected = false !== strpos( $request_path, '/wp-admin/' ) || substr( $request_path, -13 ) === '/wp-login.php';
	if ( ! $protected ) {
		return;
	}

	$given_user = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) wp_unslash( $_SERVER['PHP_AUTH_USER'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared with hash_equals, never output.
	$given_pass = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) wp_unslash( $_SERVER['PHP_AUTH_PW'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified with password_verify, never output.

	// Some FastCGI setups only pass the raw Authorization header.
	if ( null === $given_user && isset( $_SERVER['HTTP_AUTHORIZATION'] ) && 0 === stripos( (string) $_SERVER['HTTP_AUTHORIZATION'], 'basic ' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded = base64_decode( substr( (string) $_SERVER['HTTP_AUTHORIZATION'], 6 ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( is_string( $decoded ) && false !== strpos( $decoded, ':' ) ) {
			list( $given_user, $given_pass ) = explode( ':', $decoded, 2 );
		}
	}

	$ok = null !== $given_user
		&& null !== $given_pass
		&& hash_equals( $username, $given_user )
		&& password_verify( $given_pass, $hash );

	if ( ! $ok ) {
		nocache_headers();
		header( 'WWW-Authenticate: Basic realm="Restricted area"' );
		status_header( 401 );
		exit( 'Authentication required.' );
	}
}
add_action( 'init', 'basic_auth_for_wp_admin', 1 );

/**
 * Settings API.
 */
function basic_auth_for_wp_admin_options_init() {
	register_setting(
		'basic_auth_for_wp_admin_options',
		'basic_auth_for_wp_admin_options',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'basic_auth_for_wp_admin_options_validate',
		)
	);
	add_settings_section( 'basic_auth_for_wp_admin_section', __( 'Credentials', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_section_callback', 'basic_auth_for_wp_admin' );
	add_settings_field( 'basic_auth_for_wp_admin_username', __( 'Username', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_username_callback', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_section' );
	add_settings_field( 'basic_auth_for_wp_admin_password', __( 'Password', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_password_callback', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_section' );
}
add_action( 'admin_init', 'basic_auth_for_wp_admin_options_init' );

function basic_auth_for_wp_admin_section_callback() {
	echo '<p>' . esc_html__( 'Visitors who are not logged in must enter these credentials before reaching wp-login.php or wp-admin. Front-end AJAX, admin-post and cron are exempt.', 'basic-auth-for-wp-admin' ) . '</p>';
}

function basic_auth_for_wp_admin_username_callback() {
	$options = get_option( 'basic_auth_for_wp_admin_options', array() );
	echo '<input id="basic_auth_for_wp_admin_username" name="basic_auth_for_wp_admin_options[username]" class="regular-text" type="text" autocomplete="off" value="' . esc_attr( isset( $options['username'] ) ? $options['username'] : '' ) . '" />';
}

function basic_auth_for_wp_admin_password_callback() {
	$options = get_option( 'basic_auth_for_wp_admin_options', array() );
	$set     = ! empty( $options['password'] );
	// The hash is never sent back to the browser. Empty field = keep current password.
	echo '<input id="basic_auth_for_wp_admin_password" name="basic_auth_for_wp_admin_options[password]" class="regular-text" type="password" autocomplete="new-password" value="" placeholder="' . esc_attr( $set ? __( 'Leave empty to keep the current password', 'basic-auth-for-wp-admin' ) : '' ) . '" />';
	if ( $set ) {
		echo '<p class="description">' . esc_html__( 'A password is set.', 'basic-auth-for-wp-admin' ) . '</p>';
	}
}

/**
 * @param mixed $input Raw settings.
 * @return array
 */
function basic_auth_for_wp_admin_options_validate( $input ) {
	$input   = is_array( $input ) ? $input : array();
	$current = get_option( 'basic_auth_for_wp_admin_options', array() );
	$out     = array(
		'username' => isset( $input['username'] ) ? sanitize_text_field( $input['username'] ) : '',
		'password' => isset( $current['password'] ) ? (string) $current['password'] : '',
	);
	$new_password = isset( $input['password'] ) ? (string) $input['password'] : '';
	if ( '' !== $new_password ) {
		$out['password'] = password_hash( $new_password, PASSWORD_DEFAULT );
	}
	return $out;
}

function basic_auth_for_wp_admin_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'basic-auth-for-wp-admin' ) );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Basic Auth for WP-Admin', 'basic-auth-for-wp-admin' ); ?></h1>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'basic_auth_for_wp_admin_options' );
			do_settings_sections( 'basic_auth_for_wp_admin' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

function basic_auth_for_wp_admin_menu() {
	add_options_page( __( 'Basic Auth for WP-Admin', 'basic-auth-for-wp-admin' ), __( 'Basic Auth', 'basic-auth-for-wp-admin' ), 'manage_options', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_options_page' );
}
add_action( 'admin_menu', 'basic_auth_for_wp_admin_menu' );

function basic_auth_for_wp_admin_admin_styles( $hook ) {
	if ( 'settings_page_basic_auth_for_wp_admin' === $hook ) {
		wp_enqueue_style( 'basic-auth-for-wp-admin', plugin_dir_url( __FILE__ ) . 'styles_admin.css', array(), BASIC_AUTH_FOR_WP_ADMIN_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'basic_auth_for_wp_admin_admin_styles' );
