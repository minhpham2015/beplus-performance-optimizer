<?php
/**
 * Critical CSS in the CSS module: printed only when it can bridge a deferral, never with Inline All CSS
 * or a CSP that blocks inline styles; theme CSS is deferred only then. Runs the real wp_head buffer.
 * Run: php -n tests/test-critical-css-injection.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . "/helpers/exclude-list.php";
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['db'] = array(); $GLOBALS['opts'] = array(); $GLOBALS['q'] = array( 'front' => true );
function __( $s ) { return $s; }
function get_option( $k, $d = false ) { return $GLOBALS['db'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['db'][ $k ] = $v; return true; }
function is_rtl() { return false; } function is_front_page() { return ! empty( $GLOBALS['q']['front'] ); } function is_home() { return false; }
function is_singular() { return false; } function get_post_type() { return 'post'; } function is_search() { return false; } function is_archive() { return false; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function trailingslashit( $s ) { return rtrim( $s, '/\\' ) . '/'; }
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); }
function site_url() { return 'https://ex.com'; } function home_url() { return 'https://ex.com'; }
function wp_normalize_path( $p ) { return preg_replace( '|(?<=.)/+|', '/', str_replace( '\\', '/', $p ) ); }
define( 'WP_CONTENT_URL', 'https://ex.com/wp-content' ); define( 'WP_CONTENT_DIR', '/nonexistent/wp-content' );
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function get_bloginfo( $k ) { return 'stylesheet_url' === $k ? 'https://ex.com/wp-content/themes/t/style.css' : ''; }
function get_template_directory_uri() { return 'https://ex.com/wp-content/themes/t'; }
function get_stylesheet_directory_uri() { return 'https://ex.com/wp-content/themes/t'; }
function wp_styles() { $o = new stdClass(); $o->registered = array( 'theme-main' => (object) array( 'src' => 'https://ex.com/wp-content/themes/t/assets/main.css' ) ); return $o; }
function bepluspb_get_options() { return $GLOBALS['opts']; }
function bepluspb_parse_exclude_list( $t ) { return empty( $t ) ? array() : array_values( array_filter( array_map( 'trim', explode( "\n", $t ) ) ) ); }
function add_action( $h, $cb = null, $p = 10, $a = 1 ) { $GLOBALS['hooks'][] = $h . ':' . ( is_array( $cb ) ? $cb[1] : $cb ); }
function add_filter( $h, $cb = null, $p = 10, $a = 1 ) { $GLOBALS['hooks'][] = $h . ':' . ( is_array( $cb ) ? $cb[1] : $cb ); }
function apply_filters( $tag, $value ) { return 'bepluspb_late_css_defer_handles' === $tag && isset( $GLOBALS['late_handles'] ) ? $GLOBALS['late_handles'] : $value; }
function did_action( $h ) { return ! empty( $GLOBALS['late_ctx']['did'] ) ? 1 : 0; }
function doing_action( $h ) { return ! empty( $GLOBALS['late_ctx']['doing'] ); }
require_once __DIR__ . '/helpers/theme.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-utils.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-minify.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-critical-css.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-css.php';

$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
$defaults = array( 'css_minify' => 0, 'css_non_blocking' => 1, 'css_inline_all' => 0, 'css_exclude' => '', 'critical_css_enabled' => 1, 'css_inline_skip_elementor' => 0 );
$head = "<meta name='x'>\n<link rel='stylesheet' id='theme-main-css' href='https://ex.com/wp-content/themes/t/assets/main.css' media='all' />\n<link rel='stylesheet' id='plug-css' href='https://ex.com/wp-content/plugins/p/p.css' media='all' />\n";
function run_head( $html, $over = array() ) {
	global $defaults; $GLOBALS['opts'] = array_merge( $defaults, $over ); BEPLUSPB_Critical_CSS::reset();
	$base = ob_get_level(); ob_start(); BEPLUSPB_CSS::buffer_start(); echo $html; BEPLUSPB_CSS::buffer_end(); $out = ob_get_clean();
	if ( ob_get_level() !== $base ) { fwrite( STDERR, "buffer level leaked\n" ); exit( 1 ); }
	return $out;
}
function deferred( $out, $id ) { return 1 === preg_match( '/<link[^>]*rel="preload" as="style"[^>]*id=\'' . preg_quote( $id, '/' ) . '\'/', $out ); }
BEPLUSPB_Critical_CSS::save( 'front', 'body{margin:0}.hero{height:400px}' );

$out = run_head( $head );
t_ok( 0 === strpos( $out, '<style id="bepluspb-critical-css">body{margin:0}.hero{height:400px}</style>' . "\n" ), 'critical CSS is the very first thing of the head buffer' );
t_ok( deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), 'with critical CSS the theme stylesheet is deferred as well' );
t_ok( 1 === substr_count( $out, 'bepluspb-critical-css' ), 'printed once' );

// ---- "Load the rest after the page has loaded" ----
$out = run_head( $head, array( 'critical_css_after_load' => 1 ) );
t_ok( 2 === substr_count( $out, 'rel="bpb-late-css" data-bpb-late="1"' ) && false === strpos( $out, 'rel="preload" as="style"' ), 'after-load: links get an unfetched rel instead of a preload' );
t_ok( 1 === preg_match( '/<link rel="bpb-late-css" data-bpb-late="1"[^>]*id=\'theme-main-css\'/', $out ), 'after-load: id and href are kept' );
t_ok( 2 === substr_count( $out, '<noscript><link rel=\'stylesheet\'' ), 'after-load: every link keeps its no-JS fallback' );
t_ok( 1 === substr_count( $out, 'id="bepluspb-late-css-loader"' ) && false !== strpos( $out, "addEventListener('load'" ), 'after-load: one loader script, bound to load' );
t_ok( 0 === strpos( $out, '<style id="bepluspb-critical-css">' ), 'after-load: critical CSS still first' );
t_ok( 1 === preg_match( '/<script id="bepluspb-late-css-loader"[^>]*data-no-optimize=/', $out ) && false !== strpos( BEPLUSPB_CSS::loader(), 'data-cfasync="false"' ), 'after-load: the loader opts out of Delay JS / other optimisers' );

$out = run_head( $head );
t_ok( false === strpos( $out, 'bpb-late' ) && false === strpos( $out, 'bepluspb-late-css-loader' ), 'option off: unchanged preload swap, no loader' );
$out = run_head( $head, array( 'critical_css_after_load' => 1, 'critical_css_enabled' => 0 ) );
t_ok( false === strpos( $out, 'bpb-late' ), 'after-load needs critical CSS on this page' );

$out = run_head( $head, array( 'critical_css_enabled' => 0 ) );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ) && ! deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), 'feature off: no critical CSS, theme CSS stays blocking (as before)' );
$out = run_head( $head, array( 'css_non_blocking' => 0 ) );
t_ok( 1 === substr_count( $out, 'bepluspb-critical-css' ) && deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), 'independent of Non-Render-Blocking: entry + switch off -> critical printed, all CSS (theme too) deferred' );
$out = run_head( $head, array( 'css_non_blocking' => 0, 'css_minify' => 1 ) );
t_ok( 1 === substr_count( $out, 'bepluspb-critical-css' ) && deferred( $out, 'theme-main-css' ), 'also with Minify Inline CSS alone on' );
$out = run_head( $head, array( 'css_inline_all' => 1 ) );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ), 'with Inline All CSS it is pointless and not printed' );

$GLOBALS['q'] = array( 'front' => false );
$out = run_head( $head );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ) && ! deferred( $out, 'theme-main-css' ), 'page type without an entry (and no default): nothing printed, theme CSS blocking' );
$out = run_head( $head, array( 'css_non_blocking' => 0 ) );
t_ok( $out === $head, 'no entry + Non-Render-Blocking off: head byte-for-byte unchanged' );
$base = ob_get_level(); BEPLUSPB_CSS::buffer_start(); $opened = ob_get_level() > $base; while ( ob_get_level() > $base ) { ob_end_clean(); }
t_ok( ! $opened, 'no entry + only Critical CSS on: no buffer opened' );
$out = run_head( $head, array( 'css_non_blocking' => 1 ) );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ) && ! deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), 'no entry + switch on: partial deferral as before' );
BEPLUSPB_Critical_CSS::save( 'default', '.d{color:red}' );
$out = run_head( $head );
t_ok( 0 === strpos( $out, '<style id="bepluspb-critical-css">.d{color:red}</style>' ) && deferred( $out, 'theme-main-css' ), 'default entry used for other page types' );
$GLOBALS['q'] = array( 'front' => true );

// CSP
$csp_style = "<meta http-equiv=\"Content-Security-Policy\" content=\"style-src 'self'\">\n";
$out = run_head( $csp_style . $head );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ), "a CSP that blocks inline <style> (meta): critical CSS is not printed" );
t_ok( ! deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), 'and the theme stylesheet is not deferred without critical CSS' );
$csp_ok = "<meta http-equiv=\"Content-Security-Policy\" content=\"style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'\">\n";
$out = run_head( $csp_ok . $head );
t_ok( false !== strpos( $out, 'bepluspb-critical-css' ), "'unsafe-inline' for both styles and scripts: printed" );
$csp_script = "<meta http-equiv=\"Content-Security-Policy\" content=\"script-src 'self'\">\n";
$out = run_head( $csp_script . $head );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ) && ! deferred( $out, 'plug-css' ), 'a CSP that blocks the inline onload: nothing is deferred, so no critical CSS is printed' );

// exclusions still win
$out = run_head( $head, array( 'css_exclude' => 'assets/main.css' ) );
t_ok( 0 === strpos( $out, '<style id="bepluspb-critical-css">' ) && ! deferred( $out, 'theme-main-css' ) && deferred( $out, 'plug-css' ), '"Exclude CSS Files" keeps a stylesheet blocking even with critical CSS' );
// nothing to defer
$out = run_head( "<meta name='x'>\n" );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ), 'a head without stylesheets gets no critical CSS' );
$out = run_head( "<link rel='stylesheet' href='/a.css' media='print'>\n" );
t_ok( false === strpos( $out, 'bepluspb-critical-css' ), 'only print stylesheets: nothing deferred, nothing printed' );

// ---- stylesheets for a screen size (Elementor's base-mobile.css): loaded as print, then given their media back ----
$phone = "<link rel='stylesheet' id='base-mobile-css' href='https://ex.com/wp-content/uploads/elementor/css/base-mobile.css' media='(max-width:767px)' />\n";
$out   = run_head( $head . $phone );
t_ok( false !== strpos( $out, "<link rel='stylesheet' id='base-mobile-css' href='https://ex.com/wp-content/uploads/elementor/css/base-mobile.css' media=\"print\" onload=\"this.onload=null;this.media='(max-width:767px)'\" />\n<noscript>" . trim( $phone ) . '</noscript>' ), 'phone-only stylesheet does not block; original kept in <noscript>' );
t_ok( false !== strpos( run_head( $phone ), 'bepluspb-critical-css' ), 'it counts as deferred' );
foreach ( array( 'only screen and (max-width: 768px)', 'screen and (min-width:768px) and (max-width:1024px)', '(orientation: landscape)', '(min-width:48.5em)' ) as $m ) {
	t_ok( false !== strpos( run_head( str_replace( '(max-width:767px)', $m, $phone ) ), "this.media='$m'" ), "media=$m does not block" );
}
foreach ( array( 'print', '(prefers-color-scheme:dark)', 'screen and (prefers-reduced-motion:reduce)', '(max-width:767px) and (prefers-color-scheme:dark)', 'print and (max-width:9px)', '(max-width:767px) and ', '(max-width:767px)(min-width:1px)', "(max-width:1px);alert(1)", '(max-width:767px), print' ) as $m ) {
	$tag = str_replace( '(max-width:767px)', $m, $phone );
	t_ok( false !== strpos( run_head( $head . $tag ), "\n" . $tag ), "media=$m stays as it is" );
}
t_ok( false !== strpos( run_head( $head . $phone, array( 'critical_css_enabled' => 0 ) ), "\n" . $phone ), 'without critical CSS it stays blocking' );
t_ok( false !== strpos( run_head( $head . $phone, array( 'css_exclude' => 'base-mobile' ) ), "\n" . $phone ), '"Exclude CSS Files" still wins' );
$out = run_head( $head . $phone, array( 'critical_css_after_load' => 1 ) );
t_ok( 1 === preg_match( '/<link rel="bpb-late-css" data-bpb-late="1" id=\'base-mobile-css\'[^>]*media=\'\(max-width:767px\)\'/', $out ), 'after-load: fetched by the loader, media kept' );

// a tampered option (HTML in the stored CSS) is never printed
$GLOBALS['db'][ BEPLUSPB_Critical_CSS::OPTION ]['front'] = array( 'css' => 'a{b:c}</style><script>alert(1)</script>' );
$out = run_head( $head );
t_ok( false === strpos( $out, '<script>' ) && 1 === substr_count( $out, '</style>' ) && 0 === strpos( $out, '<style id="bepluspb-critical-css">.d{color:red}</style>' ), 'a stored entry containing "<" is ignored (the valid default entry is used instead), never printed' );

// ---- stylesheets printed after wp_head (footer/body): the popup stylesheet of Elementor Pro ---------------------------------
$popup = "<link rel='stylesheet' id='e-popup-css' href='https://ex.com/wp-content/plugins/elementor-pro/assets/css/conditionals/popup.min.css?ver=4.4.1' media='all' />\n";
$other = "<link rel='stylesheet' id='widget-x-css' href='https://ex.com/wp-content/plugins/p/x.css' media='all' />\n";
$late  = function ( $over, $tag = null, $handle = 'e-popup', $state = array( 'did' => 1 ) ) use ( $defaults, $popup ) {
	$GLOBALS['opts'] = array_merge( $defaults, array( 'css_non_blocking' => 0, 'critical_css_enabled' => 0 ), $over ); $GLOBALS['late_ctx'] = $state; BEPLUSPB_Critical_CSS::reset();
	( new ReflectionProperty( 'BEPLUSPB_CSS', 'head_critical' ) )->setValue( null, null ); // A new request: wp_head decided nothing yet.
	return BEPLUSPB_CSS::defer_late_style( null === $tag ? $popup : $tag, $handle, 'x', 'all' );
};
$swapped = function ( $out ) { return 1 === preg_match( '/<link rel="preload" as="style" onload="[^"]*"[^>]*id=\'e-popup-css\'/', $out ) && false !== strpos( $out, "<noscript><link rel='stylesheet' id='e-popup-css'" ); };
t_ok( $swapped( $late( array( 'css_non_blocking' => 1 ) ) ), 'Non-Render-Blocking on: the popup stylesheet printed after wp_head is deferred (preload + swap + noscript)' );
t_ok( $popup === $late( array( 'css_non_blocking' => 1 ), null, 'e-popup', array( 'did' => 1, 'doing' => 1 ) ), 'a stylesheet printed BY wp_head is left to the head buffer' );
t_ok( $popup === $late( array( 'css_non_blocking' => 1 ), null, 'e-popup', array( 'did' => 0 ) ), 'a stylesheet printed before wp_head is left alone' );
t_ok( $other === $late( array( 'css_non_blocking' => 1 ), $other, 'widget-x' ), 'only the listed handles are deferred' );
$GLOBALS['late_handles'] = array( 'e-popup', 'widget-x' );
t_ok( false !== strpos( $late( array( 'css_non_blocking' => 1 ), $other, 'widget-x' ), 'rel="preload"' ), 'the bepluspb_late_css_defer_handles filter extends the list' );
unset( $GLOBALS['late_handles'] );
BEPLUSPB_Critical_CSS::save( 'front', 'body{margin:0}' );
$GLOBALS['q'] = array( 'front' => true );
t_ok( $swapped( $late( array( 'critical_css_enabled' => 1 ) ) ), 'Critical CSS alone, page has an entry: deferred' );
$GLOBALS['q'] = array( 'front' => false ); BEPLUSPB_Critical_CSS::delete( 'default' );
t_ok( $popup === $late( array( 'critical_css_enabled' => 1 ) ), 'Critical CSS alone, page has no entry: untouched' );
$GLOBALS['q'] = array( 'front' => true );
t_ok( $popup === $late( array() ), 'both switches off: untouched even though an entry exists' );
t_ok( $popup === $late( array( 'css_non_blocking' => 1, 'css_inline_all' => 1 ) ), 'Inline All CSS: untouched' );
$meta = "<meta http-equiv=\"Content-Security-Policy\" content=\"script-src 'self' 'nonce-abc'\">";
run_head( "<meta name='x'>\n$meta\n" . $other );
t_ok( $popup === $late( array( 'css_non_blocking' => 1 ) ), 'a Content-Security-Policy seen in the head blocks the late swap too' );
run_head( "<meta name='x'>\n" . $other );
t_ok( $swapped( $late( array( 'css_non_blocking' => 1 ) ) ), 'without that policy it is deferred again' );
$GLOBALS['hooks'] = array(); BEPLUSPB_CSS::init( array_merge( $defaults, array( 'css_non_blocking' => 1 ) ) );
t_ok( in_array( 'style_loader_tag:defer_late_style', $GLOBALS['hooks'], true ), 'init registers the late-style filter with Non-Render-Blocking on' );
$GLOBALS['hooks'] = array(); BEPLUSPB_CSS::init( array_merge( $defaults, array( 'css_non_blocking' => 0, 'critical_css_enabled' => 0, 'css_minify' => 1 ) ) );
t_ok( ! in_array( 'style_loader_tag:defer_late_style', $GLOBALS['hooks'], true ), 'not registered when neither deferral feature is on' );

// ---- critical CSS made for another theme: the page must load its stylesheets as if nothing was stored -------------
$GLOBALS['db'] = array(); $GLOBALS['q'] = array( 'front' => true ); $GLOBALS['late_ctx'] = array( 'did' => 1 );
$only = array( 'css_non_blocking' => 0 );
$page = function ( $over ) use ( $head, $popup ) { $h = run_head( $head, $over ); return array( $h, BEPLUSPB_CSS::defer_late_style( $popup, 'e-popup' ) ); };
BEPLUSPB_Critical_CSS::save( 'front', '.wp-site-blocks{margin:0}', 'generated' );
list( $h, $l ) = $page( $only );
t_ok( false !== strpos( $h, '.wp-site-blocks' ) && deferred( $h, 'theme-main-css' ) && $swapped( $l ), 'its own theme: printed, head and late stylesheets deferred' );
$GLOBALS['theme_dirs'] = array( 'oceanwp', 'oceanwp-child' );
t_ok( array( $head, $popup ) === $page( $only ), 'another theme: head and late stylesheets byte-for-byte unchanged' );
list( $h ) = $page( array( 'css_minify' => 1, 'css_non_blocking' => 0, 'critical_css_after_load' => 1 ) );
t_ok( false === strpos( $h, 'rel="preload"' ) && false === strpos( $h, 'bpb-late' ) && false === strpos( $h, 'bepluspb-critical-css' ), '... also with Minify and "after load" on' );
list( $h ) = $page( array() );
t_ok( ! deferred( $h, 'theme-main-css' ) && deferred( $h, 'plug-css' ), '... with Non-blocking CSS on the theme CSS still blocks, as on a page without an entry' );
$GLOBALS['theme_dirs'] = array( 't', 't' );
list( $h ) = $page( $only );
t_ok( false !== strpos( $h, '.wp-site-blocks' ), 'back to the first theme: used again' );
// The footer follows the decision of wp_head, even when a loop on the page changed the current post type.
run_head( $head, $only ); $GLOBALS['q'] = array( 'front' => false );
t_ok( $swapped( BEPLUSPB_CSS::defer_late_style( $popup, 'e-popup' ) ), 'late stylesheet: same decision as the head (entry)' );
run_head( $head, $only ); $GLOBALS['q'] = array( 'front' => true );
t_ok( $popup === BEPLUSPB_CSS::defer_late_style( $popup, 'e-popup' ), 'late stylesheet: same decision as the head (no entry)' );
run_head( $csp_style . $head, $only );
t_ok( $popup === BEPLUSPB_CSS::defer_late_style( $popup, 'e-popup' ), 'late stylesheet: not deferred when a CSP kept the critical CSS out' );

echo "OK ($n assertions)\n";
