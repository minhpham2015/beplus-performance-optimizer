<?php
/**
 * The full-page features must work whoever closes their buffers: alone, together, and with a later buffer
 * on top (WordPress 6.9+ opens one for classic themes and closes it at shutdown priority 1).
 * Run: php -n tests/test-page-buffers.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['hooks'] = array();
$GLOBALS['opts']  = array( 'html_minify' => 0, 'html_remove_comments' => 1, 'html_remove_js_comments' => 0, 'html_remove_css_comments' => 0 );
function add_action( $h, $cb, $p = 10 ) { $GLOBALS['hooks'][ $h ][ $p ][] = $cb; }
function add_filter() {}
function apply_filters( $h, $v ) { return $v; }
function bepluspb_get_options() { return $GLOBALS['opts']; }
function is_feed() { return false; }
function is_robots() { return false; }
function is_trackback() { return false; }
function is_admin() { return false; }
function is_404() { return false; }
function is_search() { return false; }
function is_preview() { return false; }
function is_customize_preview() { return false; }
function is_user_logged_in() { return false; }
function get_query_var() { return ''; }
function sanitize_text_field( $s ) { return $s; }
function wp_unslash( $s ) { return $s; }
function run( $h ) { ksort( $GLOBALS['hooks'][ $h ] ); foreach ( $GLOBALS['hooks'][ $h ] as $list ) { foreach ( $list as $cb ) { $cb(); } } }
function t_ok( $c, $m ) { if ( ! $c ) { while ( ob_get_level() ) { ob_end_clean(); } fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } $GLOBALS['n'] = ( $GLOBALS['n'] ?? 0 ) + 1; }
$inc = dirname( __DIR__ ) . '/includes/class-bepluspb-';
foreach ( array( 'utils', 'html', 'cdn', 'ucss' ) as $f ) { require $inc . $f . '.php'; }

// The real shutdown priorities, read from the source so that this test follows them.
function register( $class, $file ) {
	preg_match_all( "/add_action\( '(template_redirect|shutdown)', array\( __CLASS__, '(\w+)' \), (-?\d+) \)/", file_get_contents( $file ), $m, PREG_SET_ORDER );
	foreach ( $m as $r ) { add_action( $r[1], array( $class, $r[2] ), (int) $r[3] ); }
	return count( $m );
}
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function home_url() { return 'https://site.test'; }
function content_url() { return 'https://site.test/wp-content'; }
function includes_url() { return 'https://site.test/wp-includes/'; }
function bepluspb_parse_exclude_list( $l ) { return array_filter( explode( "\n", (string) $l ) ); }
BEPLUSPB_CDN::init( array( 'cdn_enabled' => 1, 'cdn_url' => 'https://cdn.test', 'cdn_exclude' => '', 'cdn_file_types' => 'jpg' ) );

$page = '<html><head></head><body><!-- note --><img src="https://site.test/wp-content/a.jpg"></body></html>';
$features = array( 'UCSS' => 'ucss', 'HTML' => 'html', 'CDN' => 'cdn' );

foreach ( array( 'HTML', 'CDN', 'UCSS', 'HTML CDN', 'UCSS HTML CDN' ) as $on ) {
	foreach ( array( 'nothing', 'core buffer', 'core buffer, no WordPress flush' ) as $top ) {
		$on_list = explode( ' ', $on );
		$GLOBALS['hooks'] = array( 'template_redirect' => array(), 'shutdown' => array() );
		foreach ( $features as $name => $file ) {
			if ( in_array( $name, $on_list, true ) ) { t_ok( register( 'BEPLUSPB_' . $name, $inc . $file . '.php' ) >= 2, "$name hooks found" ); }
		}
		$base = ob_get_level();
		ob_start();
		$own = ob_get_level();
		if ( 'core buffer, no WordPress flush' !== $top ) { add_action( 'shutdown', function () use ( $own ) { while ( ob_get_level() > $own ) { ob_end_flush(); } }, 1 ); }
		run( 'template_redirect' );
		if ( 'nothing' !== $top ) { ob_start( function ( $h ) { return $h . '<!--core-->'; } ); }
		echo $page;
		run( 'shutdown' );
		while ( ob_get_level() > $own ) { ob_end_flush(); } // PHP's own flush at the end of a request.
		$out = ob_get_clean();
		$label = "$on, on top: $top";
		t_ok( ob_get_level() === $base && false !== strpos( $out, '</html>' ), "$label: page complete" );
		t_ok( in_array( 'HTML', $on_list, true ) === ( false === strpos( $out, 'note' ) ), "$label: HTML comments" );
		t_ok( in_array( 'CDN', $on_list, true ) === ( false !== strpos( $out, 'https://cdn.test/wp-content/a.jpg' ) ), "$label: CDN address" );
	}
}

// Fail open.
$u = 'BEPLUSPB_Utils';
$x = function () { return 'X'; };
t_ok( 'X' === $u::transform_buffer( 'a', PHP_OUTPUT_HANDLER_START | PHP_OUTPUT_HANDLER_FINAL, $x ), 'final output is changed' );
t_ok( 'a' === $u::transform_buffer( 'a', PHP_OUTPUT_HANDLER_START, $x ), 'an early chunk is not' );
t_ok( 'a' === $u::transform_buffer( 'a', PHP_OUTPUT_HANDLER_FINAL | PHP_OUTPUT_HANDLER_CLEAN, $x ), 'discarded output is not' );
t_ok( 'a' === $u::transform_buffer( 'a', PHP_OUTPUT_HANDLER_FINAL, function () { throw new Exception( 'x' ); } ), 'an exception keeps the page' );
t_ok( 'a' === $u::transform_buffer( 'a', PHP_OUTPUT_HANDLER_FINAL, function () { return null; } ), 'a failed transform keeps the page' );

// ob_start() inside a callback is a fatal error: nothing in these classes may use it, directly or through print_r( , true ).
foreach ( $features as $name => $file ) {
	$code = php_strip_whitespace( $inc . $file . '.php' ); // Without comments.
	t_ok( 1 === substr_count( $code, 'ob_start(' ) && 1 === substr_count( $code, 'ob_start( array( __CLASS__' ) && ! preg_match( '/print_r\(|var_export\(|ob_get_clean/', $code ), "$name: one buffer, with a callback" );
}
echo "PASS: {$GLOBALS['n']} page buffer assertions\n";
