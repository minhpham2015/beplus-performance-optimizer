<?php
/**
 * Overview score: what counts, what a check changes, and that a check opens this site only.
 * Run: php -n tests/test-health-score.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'BEPLUSPB_VERSION', 't' );
require_once __DIR__ . '/helpers/admin-source.php';
class WP_Error {}
$GLOBALS['db'] = array(); $GLOBALS['asked'] = array(); $GLOBALS['net'] = null;
function __( $t, $d = '' ) { return $t; }
function apply_filters( $n, $v ) { return $v; }
function home_url( $p = '' ) { return 'https://shop.test' . $p; }
function includes_url( $p = '' ) { return ( $GLOBALS['inc'] ?? 'https://shop.test/wp-includes/' ) . $p; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function sanitize_file_name( $v ) { return $v; }
function get_option( $k, $d = false ) { return $GLOBALS['db'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['db'][ $k ] = $v; $GLOBALS['autoload'] = $a; return true; }
function wp_remote_get( $u, $a ) { $GLOBALS['asked'][] = array( $u, $a ); return ( $GLOBALS['net'] )( $u, count( $GLOBALS['asked'] ) ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body'] ?? ''; }
function wp_remote_retrieve_header( $r, $h ) { return $r['h'][ $h ] ?? ''; }
class BEPLUSPB_Minify { static function cache_url() { return 'http://shop.test/wp-content/uploads/bepluspb-cache/'; } }
class BEPLUSPB_Page_Cache_Preload { static function is_own_url( $u ) { return 0 === strpos( $u, 'https://shop.test/' ) && false === strpos( $u, '?' ); } }
require dirname( __DIR__ ) . '/includes/class-bepluspb-health.php';

$fail = 0;
function t_ok( $c, $m ) { global $fail; echo ( $c ? 'ok   ' : 'FAIL ' ) . $m . "\n"; $fail += $c ? 0 : 1; }
function item( $r, $id ) { foreach ( $r['items'] as $i ) { if ( $id === $i['id'] ) { return $i; } } return null; }

$plan = array( 'lazy_load' => 1, 'minify_css_files' => 1, 'minify_js_files' => 1, 'js_defer' => 1, 'html_minify' => 1, 'remove_emoji' => 1, 'predictive_navigation_enabled' => 1 );
$all  = $plan + array( 'cache_enabled' => 1, 'remove_embed' => 1, 'cache_headers' => 1 );
$env  = array( 'pages_on' => true, 'pages_error' => false, 'writable' => true, 'nginx' => false );
$live = array( 'time' => time(), 'code' => 200, 'hit' => true, 'ms' => 9, 'compressed' => true, 'max_age' => 2592000, 'broken' => array() );
$E    = static function ( $o, $e = array(), $l = null, $p = null ) use ( $env, $plan ) { return BEPLUSPB_Health::evaluate( $o, $p ?? $plan, array_merge( $env, $e ), $l ); };

$r = $E( $all, array(), $live );
t_ok( 100 === $r['percent'] && 'good' === $r['status'] && $r['done'] === $r['total'], 'everything on and working: 100 %' );
$r = $E( array( 'cache_enabled' => 0 ) + $all, array( 'pages_on' => false ), $live );
t_ok( 0 === $r['percent'] && 'off' === $r['status'] && 0 === $r['done'], 'master switch off: 0 %' );
t_ok( 'ok' === item( $E( array( 'cache_enabled' => 0, 'page_cache_enabled' => 1 ) + $all, array( 'pages_on' => false ) ), 'page_cache' )['state'], '... but Page cache counts as set up, not as missing' );
$r = $E( array( 'cache_enabled' => 1 ), array( 'pages_on' => false ), array( 'max_age' => 0, 'compressed' => false ) + $live );
t_ok( 0 === $r['percent'] && 'low' === $r['status'], 'nothing on: 0 %' );
t_ok( abs( array_sum( array_column( $r['items'], 'missing' ) ) - 100 ) <= 4, 'the gains add up to about 100' );

$shop = array( 'lazy_load' => 1, 'minify_css_files' => 1, 'minify_js_files' => 0, 'js_defer' => 0, 'html_minify' => 1, 'remove_emoji' => 1 );
$r    = $E( array_merge( $all, array( 'js_defer' => 0, 'minify_js_files' => 0, 'predictive_navigation_enabled' => 0 ) ), array(), $live, $shop );
t_ok( 100 === $r['percent'] && ! item( $r, 'js_defer' ) && ! item( $r, 'minify_js_files' ), 'what does not fit a shop is not asked for' );
t_ok( 'ok' === item( $E( array_merge( $all, array( 'js_defer' => 0, 'js_delay' => 1 ) ) ), 'js_defer' )['state'], 'Delay JS counts like Defer' );

$r = $E( $all, array(), array( 'hit' => false ) + $live );
t_ok( 'part' === item( $r, 'page_cache' )['state'] && $r['percent'] < 90, 'page cache on, but no stored copy: half' );
t_ok( 'bad' === item( $E( $all, array( 'pages_error' => true ), $live ), 'page_cache' )['state'], 'pages cannot be stored: nothing' );
t_ok( 'bad' === item( $E( $all, array( 'writable' => false ), $live ), 'minify_css_files' )['state'], 'folder not writable: nothing' );
t_ok( 'broken' === $E( $all, array(), array( 'broken' => array( 'a.css' ) ) + $live )['status'], 'missing file: says so' );
t_ok( 'broken' === $E( $all, array(), array( 'code' => 500 ) + $live )['status'], 'server error: says so' );
$r = $E( $all, array(), array( 'code' => 401, 'hit' => false ) + $live );
t_ok( 'good' === $r['status'] && 'ok' === item( $r, 'page_cache' )['state'], 'site closed to the check: settings only, no false alarm' );

t_ok( ! item( $E( $all ), 'compression' ), 'compression only counts after a check' );
t_ok( 'off' === item( $E( $all, array( 'nginx' => true ) ), 'browser_cache' )['state'], 'nginx ignores .htaccess' );
t_ok( 'ok' === item( $E( $all, array( 'nginx' => true ), $live ), 'browser_cache' )['state'], 'nginx set up by hand: the answer counts' );
t_ok( 'off' === item( $E( $all, array(), array( 'max_age' => 0 ) + $live ), 'browser_cache' )['state'], 'setting on, server does not send it: not done' );
$r = $E( array( 'safe_mode_admins_only' => 1, 'page_cache_enabled' => 1 ) + $all, array( 'pages_on' => false ), array( 'hit' => false, 'broken' => array( 'x.js' ) ) + $live );
t_ok( 'testing' === $r['status'] && 'ok' === item( $r, 'page_cache' )['state'], 'Safe testing: visitors are not judged' );

t_ok( 60 === BEPLUSPB_Health::max_age( 'public, max-age=60', '', 0 ) && 0 === BEPLUSPB_Health::max_age( 'no-store, max-age=60', '', 0 ) && 100 === BEPLUSPB_Health::max_age( '', 'Thu, 01 Jan 1970 00:01:40 GMT', 0 ) && 0 === BEPLUSPB_Health::max_age( '', '', 0 ), 'max age' );

// The check itself.
$html = '<link href="https://shop.test/wp-content/uploads/bepluspb-cache/a-1.min.css"><script src="//shop.test/wp-content/uploads/bepluspb-cache/b.js?ver=1"></script>'
	. '<script src="https://evil.test/wp-content/uploads/bepluspb-cache/x.js"></script><script src="https://shop.test/wp-content/uploads/bepluspb-cache/../../../wp-config.js"></script><script src="https://shop.test/theme.js"></script>'
	. str_repeat( '<link href="https://shop.test/wp-content/uploads/bepluspb-cache/a-1.min.css">', 3 );
for ( $i = 0; $i < 9; $i++ ) { $html .= '<link href="https://shop.test/wp-content/uploads/bepluspb-cache/n' . $i . '.css">'; }
$files = BEPLUSPB_Health::own_files( $html );
t_ok( BEPLUSPB_Health::MAX_FILES === count( $files ) && 'https://shop.test/wp-content/uploads/bepluspb-cache/a-1.min.css' === $files[0] && 'https://shop.test/wp-content/uploads/bepluspb-cache/b.js' === $files[1], 'files: own ones only, once, limited' );
t_ok( ! preg_grep( '/evil|config|theme/', BEPLUSPB_Health::own_files( substr( $html, 0, 700 ) ) ), 'files: no other host, no way out of the folder' );

$GLOBALS['net'] = static function ( $u, $n ) use ( $html ) {
	if ( 'https://shop.test/' === $u ) { return array( 'code' => 200, 'body' => $html, 'h' => array( 'x-beplus-page-cache' => 2 === $n ? 'HIT' : '', 'content-encoding' => 'gzip' ) ); }
	return array( 'code' => strpos( $u, 'b.js' ) ? 404 : 200, 'h' => array( 'cache-control' => array( 'public', 'max-age=99999' ) ) );
};
$l = BEPLUSPB_Health::check( $all );
t_ok( $l['hit'] && $l['compressed'] && 99999 === $l['max_age'] && array( 'b.js' ) === $l['broken'], 'check: second visit, headers and missing file are read' );
t_ok( ! array_filter( $GLOBALS['asked'], static function ( $a ) { return 0 !== strpos( $a[0], 'https://shop.test/' ) || 0 !== $a[1]['redirection'] || array() !== $a[1]['cookies']; } ), 'check: this site only, no redirect, no cookie' );
t_ok( false === $GLOBALS['autoload'] && $l === BEPLUSPB_Health::last( $all ) && null === BEPLUSPB_Health::last( array( 'lazy_load' => 0 ) + $all ), 'stored without autoload, valid for these settings only' );
t_ok( ! BEPLUSPB_Health::is_due( $all, $l ) && BEPLUSPB_Health::is_due( $all, null ) && BEPLUSPB_Health::is_due( $all, array( 'time' => time() - 90000 ) + $l ) && ! BEPLUSPB_Health::is_due( array( 'cache_enabled' => 0 ) + $all, null ), 'checks again after a change or a day, never when off' );

// A page without a file of the plugin (every file was small already): the browser cache is still measured.
$GLOBALS['net'] = static function ( $u ) { return 'https://shop.test/' === $u ? array( 'code' => 200, 'body' => '<p>', 'h' => array() ) : array( 'code' => 200, 'h' => array( 'cache-control' => 'max-age=2592000' ) ); };
$GLOBALS['asked'] = array();
$l = BEPLUSPB_Health::check( $all );
t_ok( 2592000 === $l['max_age'] && 3 === count( $GLOBALS['asked'] ) && 'ok' === item( $E( $all, array( 'nginx' => true ), $l ), 'browser_cache' )['state'], 'no own file in the page: a WordPress file is asked, nginx set up by hand counts' );
$GLOBALS['inc'] = 'https://cdn.test/wp-includes/'; $GLOBALS['asked'] = array();
t_ok( null === BEPLUSPB_Health::check( $all )['max_age'] && 2 === count( $GLOBALS['asked'] ), 'WordPress files on another host are not asked for' );

$GLOBALS['asked'] = array(); $GLOBALS['net'] = static function () { return new WP_Error(); };
$l = BEPLUSPB_Health::check( $all );
t_ok( 0 === $l['code'] && 1 === count( $GLOBALS['asked'] ), 'no answer: stops after the first try' );

$admin = bepluspb_admin_source();
$h     = substr( $admin, strpos( $admin, 'function handle_ajax_health' ), 900 );
t_ok( strpos( $h, "check_ajax_referer( 'bepluspb_health'" ) < strpos( $h, "current_user_can( 'manage_options' )" ) && 1 === substr_count( $h, '$_POST' ), 'handler: nonce, then capability; takes only the check flag' );
exit( $fail ? 1 : 0 );
