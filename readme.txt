=== Basic Auth for WP-Admin ===
Contributors: walidsadfi
Tags: security, login, basic auth, brute force
Requires at least: 5.9
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

HTTP Basic Authentication in front of wp-login.php and wp-admin for anonymous visitors. Front-end AJAX and cron keep working.

== Description ==

Adds a second authentication layer before WordPress itself. Bots hammering wp-login.php get a 401 and never reach your login form. Logged-in users are not challenged. admin-ajax.php, admin-post.php, async-upload.php and wp-cron.php are exempt so front-end features keep working.

== Installation ==

1. Upload the plugin and activate it.
2. Settings → Basic Auth: set a username and a password.

== Changelog ==

= 1.1.0 =
* Fix stylesheet printed on every page; fix password hash leak in settings; exempt admin-ajax/admin-post/async-upload/cron; constant-time comparison; Authorization header fallback.

= 1.0 =
* Initial release.
