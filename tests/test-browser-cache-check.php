<?php
/**
 * "Browser cache" card: what is asked, how the answer is judged, the lines for nginx, and that a form without the switch
 * keeps the stored value.
 * Run: php -n tests/test-browser-cache-check.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$root = dirname( __DIR__ );
$tmp  = sys_get_temp_dir() . '/bpb-bc-' . getmypid() . '/';
define( 'ABSPATH', $tmp );
define( 'DAY_IN_SECONDS', 86400 );
define( 'BEPLUSPB_VERSION', 't' );
define( 'BEPLUSPB_OPTIONS_KEY', 'bepluspb_settings' );
class WP_Error {}
class T_Stop extends Exception { public $data; public $ok; }
$GLOBALS['db'] = array(); $GLOBALS['asked'] = array(); $GLOBALS['net'] = null; $GLOBALS['inc'] = 'https://shop.test/wp-includes/'; $GLOBALS['can'] = true; $GLOBALS['order'] = array();
function __( $t, $d = '' ) { return $t; }
function esc_html__( $t, $d = '' ) { return $t; }
function esc_html_e( $t, $d = '' ) { echo $t; }
function esc_attr_e( $t, $d = '' ) { echo $t; }
function esc_html( $t ) { return htmlspecialchars( $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( $t, ENT_QUOTES ); }
function apply_filters( $n, $v ) { return $v; }
function home_url( $p = '' ) { return 'https://shop.test' . $p; }
function includes_url( $p = '' ) { return $GLOBALS['inc'] . $p; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function get_option( $k, $d = false ) { return $GLOBALS['db'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['db'][ $k ] = $v; $GLOBALS['autoload'] = $a; return true; }
function wp_remote_get( $u, $a ) { $GLOBALS['asked'][] = array( $u, $a ); return ( $GLOBALS['net'] )( $u ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_header( $r, $h ) { return $r['h'][ $h ] ?? ''; }
function wp_unslash( $v ) { return $v; }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function map_deep( $v, $f ) { return is_array( $v ) ? array_map( static function ( $x ) use ( $f ) { return map_deep( $x, $f ); }, $v ) : $f( $v ); }
function human_time_diff( $a, $b = 0 ) { return abs( $b - $a ) . 's'; }
function check_ajax_referer( $a, $b ) { $GLOBALS['order'][] = $a; }
function current_user_can( $c ) { $GLOBALS['order'][] = $c; return $GLOBALS['can']; }
function wp_send_json_error( $d, $c = 0 ) { $e = new T_Stop(); $e->ok = false; throw $e; }
function wp_send_json_success( $d ) { $e = new T_Stop(); $e->ok = true; $e->data = $d; throw $e; }
function bepluspb_get_options() { return $GLOBALS['opts']; }
class BEPLUSPB_Page_Cache_Preload { static function is_own_url( $u ) { return 0 === strpos( $u, 'https://shop.test/' ); } }
require $root . '/includes/class-bepluspb-health.php';
require $root . '/includes/admin/trait-bepluspb-admin-browser-cache.php';
require $root . '/includes/admin/trait-bepluspb-admin-shell.php';
class T_Admin {
	use BEPLUSPB_Admin_Browser_Cache, BEPLUSPB_Admin_Shell;
	static function config( $a, $b ) { return self::nginx_config( $a, $b ); }
	static function html( $o ) { ob_start(); self::render_browser_cache_result( $o, BEPLUSPB_Health::last_files( $o ) ); return ob_get_clean(); }
}
foreach ( BEPLUSPB_Health::TEST_FILES as $f ) { @mkdir( dirname( $tmp . 'wp-includes/' . $f ), 0777, true ); touch( $tmp . 'wp-includes/' . $f ); }

$fail = 0;
function t_ok( $c, $m ) { global $fail; echo ( $c ? 'ok   ' : 'FAIL ' ) . $m . "\n"; $fail += $c ? 0 : 1; }
function answer( $control = '', $encoding = '', $server = 'nginx/1.24.0', $code = 200 ) { return array( 'code' => $code, 'h' => array( 'cache-control' => $control, 'content-encoding' => $encoding, 'server' => $server ) ); }
function call( $post = array() ) { $_POST = $post; $GLOBALS['asked'] = array(); $GLOBALS['order'] = array(); ob_start(); try { T_Admin::handle_ajax_browser_cache(); } catch ( T_Stop $e ) { ob_end_clean(); return $e; } }
$H = 'BEPLUSPB_Health';
$GLOBALS['opts'] = $opts = array( 'cache_headers' => 0 );
$_SERVER = array( 'SERVER_SOFTWARE' => 'nginx/1.24.0' );

// Nothing measured.
t_ok( null === $H::last_files( $opts ) && 'none' === $H::judge_files( null )['state'], 'no result: says nothing' );

// Not set up (the default of nginx).
$GLOBALS['net'] = static function () { return answer(); };
$r = $H::check_files( $opts );
t_ok( 4 === count( $GLOBALS['asked'] ) && ! array_filter( $GLOBALS['asked'], static function ( $a ) { return 0 !== strpos( $a[0], 'https://shop.test/wp-includes/' ) || 0 !== $a[1]['redirection'] || array() !== $a[1]['cookies']; } ), 'four WordPress files of this site, no redirect, no cookie' );
t_ok( false === $GLOBALS['autoload'] && $r === $H::last_files( $opts ) && null === $H::last_files( array( 'cache_headers' => 1 ) ), 'stored without autoload, dropped when the switch changes' );
$j = $H::judge_files( $r );
t_ok( 'open' === $j['cache'] && 'open' === $j['compression'] && array( 'off' ) === array_values( array_unique( array_column( $j['rows'], 'state' ) ) ), 'no header: off' );
$html = T_Admin::html( $opts );
t_ok( false !== strpos( $html, 'map $sent_http' ) && false !== strpos( $html, 'gzip on;' ) && false === strpos( $html, 'bepluspb-fold"' ), 'nginx, not set up: steps are open' );

// Set up.
$good = static function ( $u ) { return preg_match( '/\.(css|js)$/', $u ) ? answer( 'max-age=2592000', 'gzip' ) : answer( 'max-age=31536000' ); };
$GLOBALS['net'] = $good;
$j = $H::judge_files( $H::check_files( $opts ) );
t_ok( 'good' === $j['state'] && 2592000 === $j['rows']['text']['age'] && 'gzip' === $j['rows']['zip']['encoding'], 'headers sent: on, with the time' );
t_ok( false !== strpos( T_Admin::html( $opts ), 'bepluspb-fold"' ) && false === strpos( T_Admin::html( $opts ), 'bepluspb-bc-advice' ), 'set up: the lines are folded away' );

// Parts.
$GLOBALS['net'] = static function ( $u ) use ( $good ) { return strpos( $u, '.js' ) ? answer( 'max-age=14400' ) : $good( $u ); };
$j = $H::judge_files( $H::check_files( $opts ) );
t_ok( 'short' === $j['rows']['text']['state'] && 'off' === $j['rows']['zip']['state'] && 'on' === $j['rows']['image']['state'], 'the worst of CSS and JavaScript counts; hours are too short' );
$GLOBALS['net'] = static function ( $u ) use ( $good ) { return strpos( $u, '.js' ) ? answer( '', '', '', 403 ) : $good( $u ); };
$j = $H::judge_files( $H::check_files( $opts ) );
t_ok( 'unknown' === $j['state'] && 'unknown' === $j['rows']['text']['state'], 'one file not opened: no promise' );
$GLOBALS['net'] = static function ( $u ) use ( $good ) { return strpos( $u, '.css' ) || strpos( $u, '.js' ) ? answer( 'max-age=2592000' ) : $good( $u ); };
$H::check_files( $opts );
t_ok( false === strpos( T_Admin::html( $opts ), 'expires $' ) && false !== strpos( T_Admin::html( $opts ), 'gzip on;' ), 'only compression is missing: only its lines' );

// Apache in front, behind and alone.
$_SERVER['SERVER_SOFTWARE'] = 'Apache/2.4';
$on = array( 'cache_headers' => 1 );
$GLOBALS['net'] = static function () { return answer(); };
$H::check_files( $on );
t_ok( false !== strpos( T_Admin::html( $on ), 'Nginx answers for your files' ), 'PHP says Apache, nginx answers: the answer counts' );
$GLOBALS['net'] = static function () { return answer( '', '', 'Apache' ); };
$H::check_files( $on );
t_ok( false !== strpos( T_Admin::html( $on ), 'does not follow all of them' ) && false === strpos( T_Admin::html( $on ), 'map $' ), 'Apache ignores .htaccess: says so, no lines for nginx' );
$H::check_files( $opts );
t_ok( false !== strpos( T_Admin::html( $opts ), 'Switch on' ), 'Apache, switch off: points to the switch' );
$_SERVER['SERVER_SOFTWARE'] = 'nginx/1.24.0';

// The server cannot reach itself: one try, then the browser.
$GLOBALS['net'] = static function () { return new WP_Error(); };
$e = call();
t_ok( array( 'bepluspb_browser_cache', 'manage_options' ) === $GLOBALS['order'] && 1 === count( $GLOBALS['asked'] ), 'nonce, then capability; stops after the first failure' );
t_ok( 4 === count( $e->data['ask'] ) && 0 === strpos( $e->data['ask']['css'], 'https://shop.test/' ), 'the browser is asked to look' );
$file = array( 'code' => '200', 'control' => 'max-age=2592000', 'expires' => '', 'encoding' => 'br', 'server' => '<b>nginx' );
$e    = call( array( 'seen' => array( 'css' => $file, 'js' => $file, 'image' => $file, 'evil' => $file, 'font' => 'x' ), 'url' => 'https://evil.test/' ) );
$l    = $H::last_files( $opts );
t_ok( array() === $GLOBALS['asked'] && null === $e->data['ask'] && 'browser' === $l['by'] && array_keys( $H::TEST_FILES ) === array_keys( $l['files'] ), 'headers from the browser: known files only, no request' );
t_ok( 2592000 === $l['files']['css']['age'] && 'br' === $l['files']['js']['encoding'] && null === $l['files']['font'] && 'unknown' === $H::judge_files( $l )['state'], 'judged by the same rules' );
$GLOBALS['net'] = $good; call();
$e = call( array( 'seen' => array( 'css' => array( 'encoding' => array( 'x' ) ) + $file ) ) );
$l = $H::last_files( $opts );
t_ok( '' === $l['files']['css']['encoding'] && 31536000 === $l['files']['font']['age'], 'junk is dropped; what the browser did not open keeps the answer of the server' );
$e = call();
t_ok( null === $e->data['ask'], 'all answered, no proxy: the browser is not needed' );
$_SERVER['HTTP_CF_RAY'] = 'x';
t_ok( null !== call()->data['ask'], 'Cloudflare in front: the browser looks too' );
unset( $_SERVER['HTTP_CF_RAY'] );
$GLOBALS['can'] = false;
t_ok( false === call()->ok && array() === $GLOBALS['asked'], 'other users: nothing' );
$GLOBALS['can'] = true;
$GLOBALS['inc'] = 'https://cdn.test/'; $GLOBALS['asked'] = array();
$H::check_files( $opts );
t_ok( array() === $GLOBALS['asked'], 'files on another host are not asked for' );

// Score on the Overview: a newer look at the files wins.
$env = array( 'pages_on' => true, 'pages_error' => false, 'writable' => true, 'nginx' => true );
$s   = static function ( $kept ) use ( $env, $H ) { return array_column( $H::evaluate( array( 'cache_enabled' => 1 ), array(), $env + array( 'kept' => $kept ) )['items'], 'state', 'id' )['browser_cache']; };
t_ok( 'ok' === $s( true ) && 'off' === $s( false ) && 'off' === $s( null ), 'Overview uses the result' );

// Lines for nginx: nothing that wins over, or drops, what the site has.
$c = T_Admin::config( true, true );
t_ok( ! preg_match( '/\blocation\b|add_header|woff2;|font\//', $c['server'] ) && ! preg_match( '/\blocation\b|add_header/', $c['http'] ), 'no location block, no second header, fonts not compressed again' );
t_ok( 0 === strpos( $c['http'], '#' ) && 1 === substr_count( $c['http'], '{' ) && 1 === substr_count( $c['server'], 'expires ' ) && false !== strpos( $c['server'], 'gzip_vary on;' ), 'complete, starts at the edge' );
t_ok( ! preg_match( '/<pre[^>]*>\s/', file_get_contents( $root . '/includes/admin/trait-bepluspb-admin-browser-cache.php' ) ) && false === strpos( file_get_contents( $root . '/includes/admin/trait-bepluspb-admin-browser-cache.php' ), 'style=' ), 'first line is not indented, no inline style' );

// Saving: only a form that offers the switch can switch it off.
$admin = file_get_contents( $root . '/includes/class-bepluspb-admin.php' );
$from  = strpos( $admin, "if ( ! isset( \$input['cache_headers'] )" );
$rule  = substr( $admin, $from, strpos( $admin, "\t\t}\n", $from ) + 4 - $from );
$save  = static function ( $input, $stored ) use ( $rule ) {
	$GLOBALS['opts'] = array( 'cache_headers' => $stored );
	$sanitized       = array( 'cache_headers' => empty( $input['cache_headers'] ) ? 0 : 1 );
	eval( $rule );
	return $sanitized['cache_headers'];
};
t_ok( false !== $from && 1 === $save( array(), 1 ) && 0 === $save( array(), 0 ), 'no switch in the form (nginx, locked): the stored value stays' );
t_ok( 0 === $save( array( 'cache_headers_form' => '1' ), 1 ) && 1 === $save( array( 'cache_headers_form' => '1', 'cache_headers' => '1' ), 0 ), 'switch in the form: its state is saved' );
t_ok( 0 === $save( array( 'cache_headers' => 0 ), 1 ), 'other switches that save the whole row can switch it off' );

foreach ( $H::TEST_FILES as $f ) { unlink( $tmp . 'wp-includes/' . $f ); }
foreach ( array( 'css', 'js/jquery', 'js', 'images', 'fonts', '' ) as $d ) { @rmdir( $tmp . 'wp-includes/' . $d ); }
@rmdir( $tmp );
exit( $fail ? 1 : 0 );
