<?php
/**
 * WP-CLI commands: `wp bepluspb status|purge|preload`.
 *
 * Loaded only when WP-CLI runs (see the main plugin file). It adds no front-end hook and takes no free-form
 * input: every command calls an existing class method. Running WP-CLI already means shell access to the
 * site, so no capability check applies (same trust as the WP_CLI branches in the Page Cache and Cloudflare classes).
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache maintenance from the command line.
 */
class BEPLUSPB_CLI {

	/**
	 * Show the Page Cache state (drop-in, mode, pages stored, preload progress).
	 *
	 * ## EXAMPLES
	 *
	 *     wp bepluspb status
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Associative arguments (unused).
	 */
	public function status( $args = array(), $assoc_args = array() ) {
		unset( $args, $assoc_args );
		$s = BEPLUSPB_Page_Cache::get_status( true );
		WP_CLI::log( 'Page Cache:      ' . ( $s['enabled'] ? 'on' : 'off' ) . ' (mode: ' . $s['mode'] . ')' );
		WP_CLI::log( 'advanced-cache:  ' . $s['dropin'] );
		WP_CLI::log( 'Config readable: ' . ( $s['config_ok'] ? 'yes' : 'no' ) );
		WP_CLI::log( 'Host list:       ' . ( $s['hosts_ok'] ? 'in sync' : 'OUT OF SYNC (cache is not serving)' ) );
		WP_CLI::log( 'Stored pages:    ' . (int) $s['stats']['files'] . ' files, ' . size_format( (int) $s['stats']['bytes'] ) . ( ! empty( $s['stats']['truncated'] ) ? ' (count truncated)' : '' ) );
		if ( is_array( $s['preload'] ) ) {
			WP_CLI::log( 'Preload:         ' . $s['preload']['state'] . ' (' . (int) $s['preload']['done'] . ' of ' . (int) $s['preload']['total'] . ', ' . (int) $s['preload']['failed'] . ' failed)' );
		}
	}

	/**
	 * Purge the optimised-asset cache and the page cache (same as the "Purge ALL" button).
	 * The Object Cache is never touched.
	 *
	 * ## OPTIONS
	 *
	 * [--cloudflare]
	 * : Also purge the whole Cloudflare zone (needs Cloudflare enabled and a zone saved).
	 *
	 * ## EXAMPLES
	 *
	 *     wp bepluspb purge
	 *     wp bepluspb purge --cloudflare
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Associative arguments.
	 */
	public function purge( $args = array(), $assoc_args = array() ) {
		unset( $args );
		$page = BEPLUSPB_Page_Cache::purge_all(); // First: clearing the assets purges the pages too, and then none is left to count.
		$disk = BEPLUSPB_Minify::clear_cache();
		WP_CLI::log( 'Assets:     ' . $disk['status'] . ' (' . (int) $disk['deleted'] . ' deleted, ' . (int) $disk['failed'] . ' failed)' );
		WP_CLI::log( 'Page cache: ' . $page['status'] . ' (' . (int) $page['deleted'] . ' deleted, ' . (int) $page['failed'] . ' failed)' );
		$failed = ( 'failed' === $disk['status'] || 'failed' === $page['status'] );

		if ( ! empty( $assoc_args['cloudflare'] ) ) {
			if ( empty( bepluspb_get_options()['cloudflare_enabled'] ) ) {
				WP_CLI::warning( 'Cloudflare is not enabled in the plugin settings; skipped.' );
			} else {
				$raw = BEPLUSPB_Cloudflare::purge_all();
				if ( ! empty( $raw['success'] ) ) {
					WP_CLI::log( 'Cloudflare: purged' );
				} else {
					WP_CLI::warning( 'Cloudflare purge failed; check the Cloudflare tab.' );
					$failed = true;
				}
			}
		}

		if ( $failed ) {
			WP_CLI::error( 'Some cache files could not be removed (permissions?).' );
		}
		WP_CLI::success( 'Cache purged.' );
	}

	/**
	 * Start the Page Cache warm-up now (it still runs through WP-Cron, same limits as the settings page).
	 *
	 * ## EXAMPLES
	 *
	 *     wp bepluspb preload
	 *
	 * @param array $args       Positional arguments (unused).
	 * @param array $assoc_args Associative arguments (unused).
	 */
	public function preload( $args = array(), $assoc_args = array() ) {
		unset( $args, $assoc_args );
		if ( ! BEPLUSPB_Page_Cache_Preload::is_enabled() ) {
			WP_CLI::error( 'Preload is off. Turn on Page Cache and "Preload" in the plugin settings first.' );
		}
		BEPLUSPB_Page_Cache_Preload::start();
		$st = BEPLUSPB_Page_Cache_Preload::get_status();
		if ( $st && 'running' !== $st['state'] ) {
			WP_CLI::success( 'The last run is recent (' . $st['state'] . ', ' . (int) $st['total'] . ' URLs). At most one run per 10 minutes: the next one is scheduled.' );
			return;
		}
		WP_CLI::success( $st ? 'Preload running: ' . (int) $st['total'] . ' URLs queued (the rest runs through WP-Cron; at most one run per 10 minutes).' : 'Preload requested.' );
	}
}
