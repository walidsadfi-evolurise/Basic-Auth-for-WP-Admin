=== Basic Auth for WP-Admin ===
Contributors: evolurise
Tags: security, basic auth, wp-admin, wp-login
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an additional layer of security with this super light plugin that adds HTTP basic authentication to the wp-admin and wp-login pages.

== Description ==

This plugin adds an additional layer of security to your WordPress website by adding HTTP basic authentication to the wp-admin and wp-login pages. Before reaching these pages, visitors are asked for a username and password by their browser. This helps to keep bots and brute-force attempts away from your login form.

* Protects `wp-login.php` and `wp-admin/`.
* Logged-in users are not asked again.
* Front-end AJAX (`admin-ajax.php`), `admin-post.php`, the REST API and cron stay reachable, so themes and plugins such as WooCommerce keep working for visitors.
* Nothing is enforced until a username and password are saved, so activating the plugin cannot lock you out.
* The password is stored hashed and never printed back in the settings page.
* Works on hosts running PHP as FastCGI/CGI, where the credentials arrive in the `Authorization` header.

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/` directory, or install it from the Plugins screen.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to Settings → Basic Auth for WP-Admin and set the username and password.
4. Log out and open `/wp-login.php`: your browser asks for these credentials first.

== Frequently Asked Questions ==

= How do I change the username and password for the basic authentication? =

Go to Settings → Basic Auth for WP-Admin. To keep the current password, leave the password field empty when you save.

= I forgot the basic auth password. How do I get back in? =

Rename or delete the `wp-content/plugins/basic-auth-for-wp-admin` folder over FTP or your hosting file manager. The plugin is deactivated and you can log in normally.

= My host asks for the password in a loop =

Some FastCGI setups do not pass the `Authorization` header to PHP at all. Add `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1` to your `.htaccess`, or ask your host to forward the header.

== Screenshots ==

1. Basic Auth for WP-Admin settings page

== Changelog ==

= 1.1.0 =
* Fix: a stylesheet link was printed on every request, including feeds, AJAX and REST responses. The stylesheet is now loaded on the settings page only.
* Fix: activating the plugin before saving credentials no longer blocks the login page.
* Fix: front-end AJAX (`admin-ajax.php`) and `admin-post.php` are no longer blocked for visitors.
* Fix: credentials sent through the `Authorization` header (FastCGI/CGI hosts) are accepted.
* The stored password hash is no longer printed in the settings form; leave the field empty to keep the current password.
* The browser prompt shows the site name.
* Translations: the plugin can now be translated on translate.wordpress.org.
* Tested up to WordPress 7.1.

= 1.0 =
* Initial release

== Upgrade Notice ==

= 1.1.0 =
Stops the plugin from adding a stylesheet tag to every response and from blocking front-end AJAX. Your current username and password are kept.
