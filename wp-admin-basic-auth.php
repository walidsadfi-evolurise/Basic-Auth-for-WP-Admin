<?php
/**
 * Plugin Name:       Basic Auth for WP-Admin
 * Plugin URI:        https://wordpress.org/plugins/basic-auth-for-wp-admin/
 * Description:       Add an additional layer of security with this super light plugin that adds HTTP basic authentication to the wp-admin and wp-login pages.
 * Version:           1.1.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            Evolurise
 * Author URI:        https://www.evolurise.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       basic-auth-for-wp-admin
 *
 * @package BasicAuthForWPAdmin
 */

/*
	Copyright 2023 Evolurise (email : hello@evolurise.com)

	This program is free software; you can redistribute it and/or modify
	it under the terms of the GNU General Public License, version 2, as
	published by the Free Software Foundation.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU General Public License for more details.
*/

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'basic_auth_for_wp_admin' );
add_action( 'admin_init', 'basic_auth_for_wp_admin_options_init' );
add_action( 'admin_menu', 'basic_auth_for_wp_admin_menu' );
add_action( 'admin_enqueue_scripts', 'basic_auth_for_wp_admin_styles' );

/**
 * Credentials sent by the browser, including on FastCGI/CGI hosts that only pass the Authorization header.
 *
 * @return array{0:string,1:string}|null
 */
function basic_auth_for_wp_admin_request_credentials() {
	if ( isset( $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'] ) ) {
		return array( (string) wp_unslash( $_SERVER['PHP_AUTH_USER'] ), (string) wp_unslash( $_SERVER['PHP_AUTH_PW'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared, never stored or printed.
	}
	foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' ) as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) && 0 === stripos( (string) $_SERVER[ $key ], 'basic ' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$decoded = base64_decode( substr( (string) $_SERVER[ $key ], 6 ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- HTTP Basic credentials are base64 by definition.
			if ( false !== $decoded && false !== strpos( $decoded, ':' ) ) {
				return explode( ':', $decoded, 2 );
			}
		}
	}
	return null;
}

/**
 * Whether the current request targets a protected page.
 *
 * Front-end AJAX (admin-ajax.php) and form handlers (admin-post.php) stay open:
 * themes and plugins such as WooCommerce call them for logged-out visitors.
 *
 * @return bool
 */
function basic_auth_for_wp_admin_is_protected_request() {
	if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() ) {
		return false;
	}
	$script = isset( $_SERVER['PHP_SELF'] ) ? (string) wp_unslash( $_SERVER['PHP_SELF'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only matched against fixed strings.
	if ( false !== strpos( $script, '/wp-admin/admin-post.php' ) ) {
		return false;
	}
	return false !== strpos( $script, '/wp-admin/' ) || false !== strpos( $script, '/wp-login.php' );
}

/**
 * Ask for the basic auth credentials on wp-admin and wp-login.
 */
function basic_auth_for_wp_admin() {
	if ( is_user_logged_in() || ! basic_auth_for_wp_admin_is_protected_request() ) {
		return;
	}
	$options = get_option( 'basic_auth_for_wp_admin_options' );
	$user    = isset( $options['username'] ) ? (string) $options['username'] : '';
	$hash    = isset( $options['password'] ) ? (string) $options['password'] : '';

	// Nothing configured yet: never lock the site owner out.
	if ( '' === $user || '' === $hash ) {
		return;
	}

	$credentials = basic_auth_for_wp_admin_request_credentials();
	if ( null !== $credentials && hash_equals( $user, $credentials[0] ) && wp_check_password( $credentials[1], $hash ) ) {
		return;
	}

	nocache_headers();
	header( 'WWW-Authenticate: Basic realm="' . esc_attr( get_bloginfo( 'name' ) ) . '"' );
	status_header( 401 );
	die( esc_html__( 'Access denied', 'basic-auth-for-wp-admin' ) );
}

/**
 * Settings.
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
	add_settings_section( 'basic_auth_for_wp_admin_section', esc_html__( 'Basic Auth for WP-Admin Settings', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_section_callback', 'basic_auth_for_wp_admin' );
	add_settings_field( 'basic_auth_for_wp_admin_username', esc_html__( 'Username', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_username_callback', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_section' );
	add_settings_field( 'basic_auth_for_wp_admin_password', esc_html__( 'Password', 'basic-auth-for-wp-admin' ), 'basic_auth_for_wp_admin_password_callback', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_section' );
}

/**
 * Section intro.
 */
function basic_auth_for_wp_admin_section_callback() {
	echo '<p>' . esc_html__( 'Enter a username and password to use for basic authentication on the wp-admin and wp-login pages.', 'basic-auth-for-wp-admin' ) . '</p>';
}

/**
 * Username field.
 */
function basic_auth_for_wp_admin_username_callback() {
	$options = get_option( 'basic_auth_for_wp_admin_options' );
	$value   = isset( $options['username'] ) ? $options['username'] : '';
	echo '<input id="basic_auth_for_wp_admin_username" name="basic_auth_for_wp_admin_options[username]" size="40" type="text" autocomplete="off" value="' . esc_attr( $value ) . '" />';
}

/**
 * Password field. The stored hash is never printed; leave the field empty to keep the current password.
 */
function basic_auth_for_wp_admin_password_callback() {
	$options = get_option( 'basic_auth_for_wp_admin_options' );
	$is_set  = ! empty( $options['password'] );
	echo '<input id="basic_auth_for_wp_admin_password" name="basic_auth_for_wp_admin_options[password]" size="40" type="password" autocomplete="new-password" value="" />';
	if ( $is_set ) {
		echo '<p class="description">' . esc_html__( 'A password is set. Leave this field empty to keep it.', 'basic-auth-for-wp-admin' ) . '</p>';
	}
}

/**
 * Sanitize and hash.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function basic_auth_for_wp_admin_options_validate( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$current  = get_option( 'basic_auth_for_wp_admin_options' );
	$current  = is_array( $current ) ? $current : array();
	$password = isset( $input['password'] ) ? (string) $input['password'] : '';
	return array(
		'username' => isset( $input['username'] ) ? sanitize_text_field( $input['username'] ) : '',
		'password' => '' === $password ? ( isset( $current['password'] ) ? $current['password'] : '' ) : wp_hash_password( $password ),
	);
}

/**
 * Admin stylesheet, only on the settings page.
 *
 * @param string $hook Current admin page hook.
 */
function basic_auth_for_wp_admin_styles( $hook ) {
	if ( 'settings_page_basic_auth_for_wp_admin' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'basic-auth-for-wp-admin', plugin_dir_url( __FILE__ ) . 'styles_admin.css', array(), '1.1.0' );
}

/**
 * Settings page.
 */
function basic_auth_for_wp_admin_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'basic-auth-for-wp-admin' ) );
	}
	?>
	<div class="wrap wrap_basic_auth">
		<img width="20%" src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'img/evolurise_logo.png' ); ?>" alt="<?php esc_attr_e( 'Evolurise logo', 'basic-auth-for-wp-admin' ); ?>">
		<h1><?php echo esc_html__( 'Welcome to the Basic Auth for WP-Admin settings page', 'basic-auth-for-wp-admin' ); ?></h1>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'basic_auth_for_wp_admin_options' );
			do_settings_sections( 'basic_auth_for_wp_admin' );
			submit_button();
			?>
		</form>
		<p>
			<?php esc_html_e( 'Thank you for using our plugin, please rate it and visit our website', 'basic-auth-for-wp-admin' ); ?>
			<a href="https://www.evolurise.com">evolurise.com</a>
		</p>
	</div>
	<?php
}

/**
 * Menu entry.
 */
function basic_auth_for_wp_admin_menu() {
	add_options_page( esc_html__( 'Basic Auth for WP-Admin', 'basic-auth-for-wp-admin' ), esc_html__( 'Basic Auth for WP-Admin', 'basic-auth-for-wp-admin' ), 'manage_options', 'basic_auth_for_wp_admin', 'basic_auth_for_wp_admin_options_page' );
}
