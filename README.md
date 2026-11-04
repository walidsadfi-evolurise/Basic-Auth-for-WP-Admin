# Basic Auth for WP-Admin

[![CI](https://github.com/walidsadfi-evolurise/Basic-Auth-for-WP-Admin/actions/workflows/ci.yml/badge.svg)](https://github.com/walidsadfi-evolurise/Basic-Auth-for-WP-Admin/actions/workflows/ci.yml)

A second lock on the door: HTTP Basic Authentication in front of `wp-login.php` and `/wp-admin/` for visitors who are not logged in. Stops credential-stuffing bots before they reach WordPress, with no server configuration.

## What stays open

Front-end features that call into `/wp-admin/` keep working: `admin-ajax.php` (WooCommerce, forms), `admin-post.php`, `async-upload.php` and `wp-cron.php` are exempt. WP-CLI and cron runs are never challenged. Filter `basic_auth_for_wp_admin_bypass_paths` to add your own.

## Install

Upload the folder to `wp-content/plugins/`, activate, then set a username and password under *Settings → Basic Auth*. Until both are set the plugin does nothing, so you cannot lock yourself out by activating it.

## Changelog

### 1.1.0
- Fixed: a stylesheet tag was printed on every page, including the front end, before headers were sent.
- Fixed: the password hash was echoed back into the settings form.
- Fixed: `admin-ajax.php` and `admin-post.php` were challenged, breaking anonymous AJAX (WooCommerce cart, forms).
- Security: constant-time username comparison, `password_verify`, raw `Authorization` header support for FastCGI setups, `REQUEST_URI` parsed instead of `PHP_SELF`.
- Added: bypass filter, `nocache_headers()` on the 401 response, enqueued admin stylesheet.

### 1.0
- Initial release.

## License

GPL-2.0-or-later © Walid Sadfi
