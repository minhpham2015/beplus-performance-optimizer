<?php
/**
 * WP-CLI commands: status / purge / preload.
 * Run: php -n tests/test-cli.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['log'] = array(); $GLOBALS['cf_calls'] = 0; $GLOBALS['preload_started'] = 0;
$GLOBALS['opts'] = array(); $GLOBALS['disk'] = 'success'; $GLOBALS['page'] = 'success'; $GLOBALS['cf_ok'] = true; $GLOBALS['preload_on'] = true;
class WP_CLI_Exit extends Exception {}
class WP_CLI {
	public static function log( $m ) { $GLOBALS['log'][] = 'log:' . $m; }
	public static function warning( $m ) { $GLOBALS['log'][] = 'warn:' . $m; }
	public static function success( $m ) { $GLOBALS['log'][] = 'ok:' . $m; }
	public static function error( $m ) { $GLOBALS['log'][] = 'err:' . $m; throw new WP_CLI_Exit( $m ); }
}
function size_format( $b ) { return $b . 'B'; }
function bepluspb_get_options() { return $GLOBALS['opts']; }
class BEPLUSPB_Minify { public static function clear_cache() { return array( 'status' => $GLOBALS['disk'], 'matched' => 2, 'deleted' => 2, 'failed' => 0 ); } }
class BEPLUSPB_Page_Cache {
	public static function purge_all() { return array( 'status' => $GLOBALS['page'], 'matched' => 3, 'deleted' => 3, 'failed' => 0 ); }
	public static function get_status( $w = true ) { return array( 'enabled' => true, 'mode' => 'dropin', 'dropin' => 'ours', 'config_ok' => true, 'hosts_ok' => false, 'stats' => array( 'files' => 7, 'bytes' => 1024, 'truncated' => false ), 'preload' => array( 'state' => 'running', 'done' => 2, 'total' => 9, 'failed' => 1 ) ); }
}
class BEPLUSPB_Cloudflare { public static function purge_all() { ++$GLOBALS['cf_calls']; return array( 'success' => $GLOBALS['cf_ok'] ); } }
class BEPLUSPB_Page_Cache_Preload {
	public static function is_enabled() { return $GLOBALS['preload_on']; }
	public static function start() { ++$GLOBALS['preload_started']; }
	public static function get_status() { return array( 'state' => $GLOBALS['preload_state'] ?? 'running', 'total' => 5, 'done' => 0, 'failed' => 0 ); }
}
require dirname( __DIR__ ) . '/includes/class-bepluspb-cli.php';

$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
function has( $needle ) { foreach ( $GLOBALS['log'] as $l ) { if ( false !== strpos( $l, $needle ) ) { return true; } } return false; }
function reset_log() { $GLOBALS['log'] = array(); $GLOBALS['cf_calls'] = 0; $GLOBALS['preload_started'] = 0; }
function try_run( $fn ) { try { $fn(); return true; } catch ( WP_CLI_Exit $e ) { return false; } }

$cli = new BEPLUSPB_CLI();

// status.
$cli->status();
t_ok( has( 'Stored pages:    7 files' ), 'status prints the file count' );
t_ok( has( 'OUT OF SYNC' ), 'status flags an out-of-sync host list' );
t_ok( has( 'Preload:         running (2 of 9, 1 failed)' ), 'status prints preload progress' );

// purge: assets + pages, Cloudflare only on request.
reset_log();
$cli->purge();
t_ok( has( 'ok:Cache purged.' ) && has( 'Assets:     success' ) && has( 'Page cache: success' ), 'purge reports both layers' );
t_ok( strpos( file_get_contents( dirname( __DIR__ ) . '/includes/class-bepluspb-cli.php' ), 'BEPLUSPB_Page_Cache::purge_all()' ) < strpos( file_get_contents( dirname( __DIR__ ) . '/includes/class-bepluspb-cli.php' ), 'BEPLUSPB_Minify::clear_cache()' ), 'pages are purged and counted before the assets' );
t_ok( 0 === $GLOBALS['cf_calls'], 'purge never calls Cloudflare without --cloudflare' );

reset_log();
$GLOBALS['opts'] = array();
$cli->purge( array(), array( 'cloudflare' => true ) );
t_ok( 0 === $GLOBALS['cf_calls'] && has( 'warn:Cloudflare is not enabled' ), '--cloudflare while Cloudflare is off is skipped with a warning' );

reset_log();
$GLOBALS['opts'] = array( 'cloudflare_enabled' => 1 );
$cli->purge( array(), array( 'cloudflare' => true ) );
t_ok( 1 === $GLOBALS['cf_calls'] && has( 'Cloudflare: purged' ), '--cloudflare purges the zone once when enabled' );

reset_log();
$GLOBALS['cf_ok'] = false;
t_ok( false === try_run( fn() => $cli->purge( array(), array( 'cloudflare' => true ) ) ) && has( 'warn:Cloudflare purge failed' ), 'a failed Cloudflare purge ends with an error exit' );
$GLOBALS['cf_ok'] = true;

reset_log();
$GLOBALS['page'] = 'failed';
t_ok( false === try_run( fn() => $cli->purge() ) && ! has( 'ok:' ), 'a failed local purge is an error, never "success"' );
$GLOBALS['page'] = 'success';

// preload.
reset_log();
$GLOBALS['preload_on'] = false;
t_ok( false === try_run( fn() => $cli->preload() ) && 0 === $GLOBALS['preload_started'], 'preload refuses when it is off' );
$GLOBALS['preload_on'] = true;
reset_log();
$cli->preload();
t_ok( 1 === $GLOBALS['preload_started'] && has( '5 URLs queued' ), 'preload starts once and reports the queue' );
reset_log(); $GLOBALS['preload_state'] = 'done';
$cli->preload();
t_ok( has( 'At most one run per 10 minutes' ) && ! has( 'queued' ), 'a second call says that the last run is recent' );

// Source guards: no request input, loaded only inside WP-CLI.
$src = file_get_contents( dirname( __DIR__ ) . '/includes/class-bepluspb-cli.php' );
t_ok( ! preg_match( '/\$_(GET|POST|REQUEST|SERVER|COOKIE)/', $src ), 'the CLI class reads no request superglobal' );
$main = file_get_contents( dirname( __DIR__ ) . '/beplus-performance-booster.php' );
t_ok( preg_match( "/if \( defined\( 'WP_CLI' \) && WP_CLI \) \{\s*require_once[^;]*class-bepluspb-cli\.php/", $main ) === 1, 'the CLI class is required only inside a WP_CLI guard' );

echo "OK: $n assertions\n";
