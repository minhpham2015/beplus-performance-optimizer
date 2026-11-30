<?php
/**
 * .htaccess browser-cache and compression rules manager.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_Htaccess
 *
 * Safely inserts and removes browser-caching and Gzip/Brotli compression
 * directives from the root .htaccess file using WordPress's built-in
 * insert_with_markers() helper.
 */
class BEPLUSPB_Htaccess {

	/**
	 * Unique marker string used by insert_with_markers() to identify our block.
	 *
	 * @var string
	 */
	const MARKER = 'Beplus Performance Booster';

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Insert browser-caching and compression rules into .htaccess.
	 *
	 * @return bool True on success, false if the file is not writable or missing.
	 */
	public static function add_rules() {
		self::load_wp_admin_helpers();
		$htaccess = self::htaccess_path();

		if ( ! file_exists( $htaccess ) ) {
			return false;
		}

		if ( ! wp_is_writable( $htaccess ) ) {
			return false;
		}

		self::maybe_backup( $htaccess );

		return insert_with_markers( $htaccess, self::MARKER, self::get_rules() );
	}

	/**
	 * Remove the plugin's rules from .htaccess.
	 *
	 * @return bool True on success, false if the file cannot be written.
	 */
	public static function remove_rules() {
		self::load_wp_admin_helpers();
		$htaccess = self::htaccess_path();

		if ( ! file_exists( $htaccess ) || ! wp_is_writable( $htaccess ) ) {
			return false;
		}

		return insert_with_markers( $htaccess, self::MARKER, array() );
	}

	/**
	 * Check whether the root .htaccess file is writable.
	 *
	 * @return bool
	 */
	public static function is_writable() {
		$htaccess = self::htaccess_path();
		return file_exists( $htaccess ) && wp_is_writable( $htaccess );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Create a one-time backup of the .htaccess file before this plugin's
	 * first modification, so the original can be restored if a later write
	 * corrupts the file.
	 *
	 * Only backs up once per site (guarded by the .bak file's existence) to
	 * avoid overwriting the pristine original with an already-modified copy
	 * on subsequent saves. The backup lives next to .htaccess as
	 * `.htaccess.bepluspb-bak`. Best-effort: a failed copy must never block
	 * the actual rule write, so the return value is intentionally ignored by
	 * the caller.
	 *
	 * @param  string $htaccess Absolute path to the .htaccess file.
	 * @return bool True if a backup exists (already or newly created), false on copy failure.
	 */
	private static function maybe_backup( $htaccess ) {
		$backup = $htaccess . '.bepluspb-bak';

		if ( file_exists( $backup ) ) {
			return true;
		}

		if ( ! is_readable( $htaccess ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		return @copy( $htaccess, $backup );
	}

	/**
	 * Return the absolute path to the root .htaccess file.
	 *
	 * @return string Absolute filesystem path.
	 */
	private static function htaccess_path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		return get_home_path() . '.htaccess';
	}

	/**
	 * Ensure the WordPress functions needed to manipulate .htaccess are loaded.
	 */
	private static function load_wp_admin_helpers() {
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
	}

	/**
	 * Build and return the array of .htaccess directive lines to insert.
	 *
	 * @return string[] Lines of .htaccess directives.
	 */
	private static function get_rules() {
		return array(
			'# ---------------------------------------------------------',
			'# Gzip Compression',
			'# ---------------------------------------------------------',
			'<IfModule mod_deflate.c>',
			'  AddOutputFilterByType DEFLATE text/html text/plain text/xml',
			'  AddOutputFilterByType DEFLATE text/css',
			'  AddOutputFilterByType DEFLATE text/javascript application/javascript application/x-javascript',
			'  AddOutputFilterByType DEFLATE application/json application/xml application/xhtml+xml',
			'  AddOutputFilterByType DEFLATE image/svg+xml',
			'  AddOutputFilterByType DEFLATE font/ttf font/otf font/woff font/woff2',
			'  AddOutputFilterByType DEFLATE application/font-woff application/font-woff2',
			'</IfModule>',
			'',
			'# ---------------------------------------------------------',
			'# Brotli Compression (Apache 2.4.26+ with mod_brotli)',
			'# ---------------------------------------------------------',
			'<IfModule mod_brotli.c>',
			'  AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/xml',
			'  AddOutputFilterByType BROTLI_COMPRESS text/css',
			'  AddOutputFilterByType BROTLI_COMPRESS text/javascript application/javascript application/x-javascript',
			'  AddOutputFilterByType BROTLI_COMPRESS application/json image/svg+xml',
			'</IfModule>',
			'',
			'# ---------------------------------------------------------',
			'# Browser Cache — Expires Headers',
			'# ---------------------------------------------------------',
			'<IfModule mod_expires.c>',
			'  ExpiresActive On',
			'  ExpiresDefault                          "access plus 1 month"',
			'',
			'  # HTML / dynamic responses — never cache',
			'  ExpiresByType text/html                 "access plus 0 seconds"',
			'  ExpiresByType text/xml                  "access plus 0 seconds"',
			'  ExpiresByType application/json          "access plus 0 seconds"',
			'  ExpiresByType application/xml           "access plus 0 seconds"',
			'  # Feeds and PHP-served text (robots.txt) must not inherit ExpiresDefault',
			'  ExpiresByType application/rss+xml       "access plus 0 seconds"',
			'  ExpiresByType application/atom+xml      "access plus 0 seconds"',
			'  ExpiresByType application/rdf+xml       "access plus 0 seconds"',
			'  ExpiresByType text/plain                "access plus 0 seconds"',
			'',
			'  # Stylesheets and scripts — 1 month; versioned URLs get 1 year below',
			'  ExpiresByType text/css                  "access plus 1 month"',
			'  ExpiresByType application/javascript    "access plus 1 month"',
			'  ExpiresByType text/javascript           "access plus 1 month"',
			'',
			'  # Images',
			'  ExpiresByType image/jpeg                "access plus 1 year"',
			'  ExpiresByType image/gif                 "access plus 1 year"',
			'  ExpiresByType image/png                 "access plus 1 year"',
			'  ExpiresByType image/webp                "access plus 1 year"',
			'  ExpiresByType image/avif                "access plus 1 year"',
			'  ExpiresByType image/svg+xml             "access plus 1 year"',
			'  ExpiresByType image/x-icon              "access plus 1 year"',
			'',
			'  # Fonts',
			'  ExpiresByType font/ttf                  "access plus 1 year"',
			'  ExpiresByType font/otf                  "access plus 1 year"',
			'  ExpiresByType font/woff                 "access plus 1 year"',
			'  ExpiresByType font/woff2                "access plus 1 year"',
			'  ExpiresByType application/font-woff     "access plus 1 year"',
			'  ExpiresByType application/font-woff2    "access plus 1 year"',
			'</IfModule>',
			'',
			'# ---------------------------------------------------------',
			'# Browser Cache — Cache-Control Headers',
			'# ---------------------------------------------------------',
			'# Flag static files requested with a cache-busting version (?ver=, ?v=, ?version=)',
			'<IfModule mod_rewrite.c>',
			'  RewriteEngine On',
			'  RewriteCond %{QUERY_STRING} (^|&)(ver|v|version)=[^&]',
			'  RewriteRule \.(css|js)$ - [E=BEPLUSPB_VERSIONED:1]',
			'  # A RewriteCond only applies to the ONE RewriteRule right after it, so it is repeated.',
			'  RewriteCond %{QUERY_STRING} (^|&)(ver|v|version)=[^&]',
			'  RewriteRule \.(ico|jpg|jpeg|png|gif|webp|avif|svg|woff|woff2|ttf|otf|eot)$ - [E=BEPLUSPB_VERSIONED:1]',
			'</IfModule>',
			'',
			'<IfModule mod_headers.c>',
			'  # Images and fonts: 1 year, but "immutable" (no revalidation even on reload) only when the URL',
			'  # carries a version query string. A file replaced in place under the same name must still',
			'  # be re-checked by the browser on reload.',
			'  <FilesMatch "\.(ico|jpg|jpeg|png|gif|webp|avif|svg|woff|woff2|ttf|otf|eot)$">',
			'    Header set Cache-Control "max-age=31536000, public" env=!BEPLUSPB_VERSIONED',
			'    Header set Cache-Control "max-age=31536000, public, immutable" env=BEPLUSPB_VERSIONED',
			'  </FilesMatch>',
			'',
			'  # CSS and JS: 1-year immutable only when the URL carries a version query',
			'  # string; unversioned files get 30 days so updates still reach visitors.',
			'  <FilesMatch "\.(css|js)$">',
			'    Header set Cache-Control "max-age=2592000, public" env=!BEPLUSPB_VERSIONED',
			'    Header set Cache-Control "max-age=31536000, public, immutable" env=BEPLUSPB_VERSIONED',
			'  </FilesMatch>',
			'',
			'</IfModule>',
			'',
			'# HTML and PHP: revalidate by default, but never replace a Cache-Control header the application',
			'# already set (e.g. no-store / private). "Header setIfEmpty" exists only from Apache 2.4.7; an',
			'# older Apache would reject the whole file with a 500, so it is version-guarded.',
			'<IfModule mod_headers.c>',
			'  <IfModule mod_version.c>',
			'    <IfVersion >= 2.4.7>',
			'      <FilesMatch "\.(html|htm|php)$">',
			'        Header setIfEmpty Cache-Control "no-cache, must-revalidate"',
			'      </FilesMatch>',
			'    </IfVersion>',
			'  </IfModule>',
			'</IfModule>',
		);
	}
}
