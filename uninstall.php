<?php
/**
 * Fired when the plugin is deleted (not just deactivated).
 *
 * Cleans up ALL data created by Beplus Performance Booster:
 *  - The `bepluspb_settings` and `bepluspb_critical_css` options from the database.
 *  - Browser-caching rules from .htaccess.
 *  - All minified/cached CSS and JS files from the cache directory, and the self-hosted Google Fonts.
 *  - The `_bepluspb_disable_cache` post meta from every post/page.
 *
 * @package Beplus_Performance_Booster
 * @see https://developer.wordpress.org/plugins/plugin-basics/uninstall-methods/
 */

// WordPress sets WP_UNINSTALL_PLUGIN before including this file.
// Bail immediately if accessed directly.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Per-site cleanup: options, transients, cache folder and post meta.
// Runs once on a single site, or once for EVERY site of a network (the data lives per site).
// ---------------------------------------------------------------------------

/**
 * Remove everything Beplus stored for the CURRENT site (the caller switches blogs on multisite).
 */
function bepluspb_uninstall_current_site() {
	// 1. Options and transients.
	delete_option( 'bepluspb_settings' );
	delete_option( 'bepluspb_critical_css' ); // Saved Critical CSS entries (user data, see BEPLUSPB_Critical_CSS).
	delete_option( 'bepluspb_delay_seen' ); // Scripts seen on Delay JS debug visits (BEPLUSPB_Delay_Rules).
	delete_option( 'bepluspb_seen_version' ); // Last version the administrator confirmed (update notice).
	delete_option( 'bepluspb_health' ); // Last check of the Overview (BEPLUSPB_Health).
	delete_option( 'bepluspb_browser_cache' ); // Last check of the browser cache (BEPLUSPB_Health).
	delete_option( 'bepluspb_gf_queue' ); // Self-hosted Google Fonts: stylesheets waiting for download.
	wp_clear_scheduled_hook( 'bepluspb_gf_fetch' );
	delete_transient( 'bepluspb_cache_stats' );
	delete_transient( 'bepluspb_cf_auto_purge' );
	delete_transient( 'bepluspb_cf_auto_purge_lock' );

	// 3. The minification / Remove Unused CSS / self-hosted fonts folder of this site.
	$upload = wp_upload_dir( null, false );
	if ( ! empty( $upload['basedir'] ) ) {
		bepluspb_uninstall_cache_dir( trailingslashit( $upload['basedir'] ) . 'bepluspb-cache/' );
	}

	// 4. _bepluspb_disable_cache post meta (direct query: avoids loading every post into memory).
	global $wpdb;
	$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->postmeta,
		array( 'meta_key' => '_bepluspb_disable_cache' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time uninstall cleanup, no alternative
		array( '%s' )
	);
}

/**
 * Delete the files Beplus created in one cache folder, then the folder when it is empty.
 * Uses scandir() and exact name patterns, never glob(): the path may contain glob metacharacters.
 *
 * @param string $dir Cache folder with trailing slash.
 */
function bepluspb_uninstall_cache_dir( $dir ) {
	if ( ! is_dir( $dir ) || is_link( rtrim( $dir, '/' ) ) ) {
		return;
	}

	// Cached CSS/JS, Remove Unused CSS token files, and dot-prefixed lock/interrupted-write temp files.
	foreach ( (array) scandir( $dir ) as $name ) {
		if ( preg_match( '/\.(?:css|js)$/D', $name ) || preg_match( '/^ucss-tokens-[A-Za-z0-9_-]+\.txt$/D', $name ) || preg_match( '/^\.(?:ucss-|bepluspb-tmp-)/', $name ) ) {
			if ( is_file( $dir . $name ) ) {
				wp_delete_file( $dir . $name );
			}
		}
	}

	// Self-hosted Google Fonts (fonts/ sub-folder: hash-named .css/.woff2 only).
	$fonts_dir = $dir . 'fonts/';
	if ( is_dir( $fonts_dir ) ) {
		foreach ( (array) scandir( $fonts_dir ) as $font_file ) {
			if ( preg_match( '/^[a-f0-9]{16,20}\.(?:css|woff2)$/D', $font_file ) && is_file( $fonts_dir . $font_file ) ) {
				wp_delete_file( $fonts_dir . $font_file );
			}
		}
		@rmdir( $fonts_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- only succeeds when empty.
	}

	// Plugin-created support files.
	foreach ( array( 'index.php', '.htaccess' ) as $support_file ) {
		if ( is_file( $dir . $support_file ) ) {
			wp_delete_file( $dir . $support_file );
		}
	}

	// The folder itself, only if nothing else is left. rmdir() instead of WP_Filesystem(): the latter
	// can be unavailable without FTP credentials, and a fatal here would abort the rest of the uninstall.
	@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- only succeeds when empty.
}

$bepluspb_site_ids = array();
if ( is_multisite() ) {
	$bepluspb_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $bepluspb_site_ids as $bepluspb_site_id ) {
		switch_to_blog( (int) $bepluspb_site_id );
		bepluspb_uninstall_current_site();
		restore_current_blog();
	}
} else {
	bepluspb_uninstall_current_site();
}

// The dismissed "MCP (Pro)" tab is remembered per user (users are shared across a network).
delete_metadata( 'user', 0, 'bepluspb_hide_pro_tab', '', true );
delete_metadata( 'user', 0, 'bepluspb_hide_pro_tip', '', true );

// ---------------------------------------------------------------------------
// 2. Remove .htaccess rules
// ---------------------------------------------------------------------------

if ( ! defined( 'BEPLUSPB_PLUGIN_DIR' ) ) {
	define( 'BEPLUSPB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

$bepluspb_htaccess_class = BEPLUSPB_PLUGIN_DIR . 'includes/class-bepluspb-htaccess.php';
if ( file_exists( $bepluspb_htaccess_class ) ) {
	require_once $bepluspb_htaccess_class;
	BEPLUSPB_Htaccess::remove_rules();
}

// ---------------------------------------------------------------------------
// 2b. Remove Object Cache drop-in and config file
// ---------------------------------------------------------------------------

$bepluspb_oc_class = BEPLUSPB_PLUGIN_DIR . 'includes/class-bepluspb-object-cache.php';
if ( file_exists( $bepluspb_oc_class ) ) {
	require_once $bepluspb_oc_class;
	BEPLUSPB_Object_Cache::uninstall_dropin();
	// A Beplus drop-in that could not be removed still needs its config (older builds die without it).
	if ( ! BEPLUSPB_Object_Cache::is_dropin_installed() ) {
		BEPLUSPB_Object_Cache::delete_config();
	}
}

// ---------------------------------------------------------------------------
// 2c. Remove the Page Cache drop-in, config, schedule and stored pages
// ---------------------------------------------------------------------------

$bepluspb_pc_class = BEPLUSPB_PLUGIN_DIR . 'includes/class-bepluspb-page-cache.php';
if ( file_exists( $bepluspb_pc_class ) ) {
	if ( ! defined( 'BEPLUSPB_OPTIONS_KEY' ) ) {
		define( 'BEPLUSPB_OPTIONS_KEY', 'bepluspb_settings' );
	}
	require_once $bepluspb_pc_class;
	if ( file_exists( BEPLUSPB_PLUGIN_DIR . 'includes/class-bepluspb-page-cache-preload.php' ) ) {
		require_once BEPLUSPB_PLUGIN_DIR . 'includes/class-bepluspb-page-cache-preload.php';
	}
	if ( is_multisite() ) {
		foreach ( $bepluspb_site_ids as $bepluspb_site_id ) {
			BEPLUSPB_Page_Cache::forget_site( get_site( (int) $bepluspb_site_id ) );
		}
		// Whatever is left are pointers of addresses no site uses any more.
		$bepluspb_pc_sites = BEPLUSPB_Page_Cache_Engine::sites_dir();
		foreach ( is_dir( $bepluspb_pc_sites ) ? (array) scandir( $bepluspb_pc_sites ) : array() as $bepluspb_pc_name ) {
			if ( '.htaccess' === $bepluspb_pc_name || preg_match( '/^(?:[0-9]+|h-[a-f0-9]{32})\.php$/D', $bepluspb_pc_name ) ) {
				wp_delete_file( $bepluspb_pc_sites . '/' . $bepluspb_pc_name );
			}
		}
		if ( is_dir( $bepluspb_pc_sites ) ) {
			@rmdir( $bepluspb_pc_sites ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- only succeeds when empty.
		}
	} else {
		BEPLUSPB_Page_Cache::shutdown();
	}
	// The cache is empty now; remove the root and its protection files.
	BEPLUSPB_Page_Cache_Engine::remove_root( BEPLUSPB_Page_Cache_Engine::base_root() );
}
