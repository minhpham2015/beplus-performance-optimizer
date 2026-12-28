<?php
/**
 * Delay JS exclusions by page type: Delay-only box with `re:` lines, presets matched by handle (Minify JS renames
 * files to bepluspb-cache/{handle}-{hash}.js), page type detection, validation and the debug report.
 *
 * Run: php -n tests/test-delay-rules.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/exclude-list.php';
define( 'ABSPATH', __DIR__ . '/' );
define( 'BEPLUSPB_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEPLUSPB_VERSION', 'test' );

$GLOBALS['opts'] = array( 'js_exclude' => '', 'js_delay_rdelay' => 0 );
$GLOBALS['page'] = ''; // product|shop|home|''
$GLOBALS['admin'] = false;

function __( $s ) { return $s; }
function add_action() {} function add_filter() {}
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_generate_password( $n = 12, $s = true ) { return substr( bin2hex( random_bytes( 16 ) ), 0, $n ); }
function bepluspb_get_options() { return $GLOBALS['opts']; }
function bepluspb_parse_exclude_list( $t ) { return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $t ) ) ) ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function is_product() { return 'product' === $GLOBALS['page']; }
function is_shop() { return 'shop' === $GLOBALS['page']; }
function is_product_taxonomy() { return false; }
function is_front_page() { return 'home' === $GLOBALS['page']; }
function is_home() { return false; }
function is_user_logged_in() { return $GLOBALS['admin']; }
function current_user_can( $c ) { return $GLOBALS['admin']; }
$GLOBALS['store'] = array(); $GLOBALS['writes'] = 0;
function get_option( $k, $d = false ) { if ( 'active_plugins' === $k ) { return $GLOBALS['plugins']; } return array_key_exists( $k, $GLOBALS['store'] ) ? $GLOBALS['store'][ $k ] : $d; }
function update_option( $k, $v, $autoload = null ) { $GLOBALS['store'][ $k ] = $v; $GLOBALS['writes']++; $GLOBALS['autoload'] = $autoload; return true; }
function get_template() { return $GLOBALS['theme']; }
function get_stylesheet() { return $GLOBALS['theme']; }
$GLOBALS['plugins'] = array();
$GLOBALS['theme'] = 'twentytwentyfive';

class WPS_Dep { public $deps; public $src; function __construct( $src, $deps ) { $this->src = $src; $this->deps = $deps; } }
class WPS_Stub { public $registered = array(); public $queue = array(); public $to_do = array(); public $done = array(); function get_data( $h, $k ) { return false; } }
$GLOBALS['wps'] = new WPS_Stub();
function wp_scripts() { return $GLOBALS['wps']; }
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

require dirname( __DIR__ ) . '/includes/class-bepluspb-utils.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-delay-rules.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-js.php';

// ---- Regex and text validation. ----
t_ok( '' !== BEPLUSPB_Delay_Rules::compile_regex( 'swiper(-bundle)?\.min\.js' ), 'valid regex compiles' );
t_ok( '' === BEPLUSPB_Delay_Rules::compile_regex( '(unclosed' ), 'invalid regex rejected' );
t_ok( '' === BEPLUSPB_Delay_Rules::compile_regex( str_repeat( 'a', 201 ) ), 'over-long regex rejected' );
t_ok( '' === BEPLUSPB_Delay_Rules::compile_regex( "a\0b" ), 'control characters rejected' );
t_ok( '' !== BEPLUSPB_Delay_Rules::compile_regex( 'a~b' ), 'delimiter inside the pattern is escaped' );

$errors = array();
$text   = BEPLUSPB_Delay_Rules::sanitize_text( "ppom-\nre:(bad\nre:ok\\.js\nab\n<script>\n" . str_repeat( 'x', 250 ) . "\nppom-", $errors );
t_ok( "ppom-\nre:ok\\.js" === $text, 'only valid, unique lines are kept: ' . json_encode( $text ) );
t_ok( 4 === count( $errors ), 'every dropped line is reported (' . count( $errors ) . ')' );
$many = implode( "\n", array_map( function ( $i ) { return 're:a' . $i; }, range( 1, 30 ) ) );
t_ok( 20 === substr_count( BEPLUSPB_Delay_Rules::sanitize_text( $many ), 're:' ), 'at most 20 regular expressions' );

$rules = BEPLUSPB_Delay_Rules::sanitize_rules(
	array(
		'product' => array( 'presets' => array( 'ppom' => '1', 'gallery' => '1', 'nonsense' => '1', 'xstore' => '' ), 'keywords' => 'my-script' ),
		'other'   => array( 'presets' => array( 'ppom' => '1' ) ),
		'home'    => array( 'presets' => array(), 'keywords' => '' ),
	)
);
t_ok( array( 'product' ) === array_keys( $rules ), 'only known page types with something ticked are stored' );
t_ok( array( 'ppom', 'gallery' ) === $rules['product']['presets'], 'unknown and unticked presets dropped: ' . json_encode( $rules ) );

// ---- Detection of the plugin/theme a preset is for, and prefix handles. ----
$presets = BEPLUSPB_Delay_Rules::presets();
t_ok( ! BEPLUSPB_Delay_Rules::preset_detected( $presets['flatsome'] ) && ! BEPLUSPB_Delay_Rules::preset_detected( $presets['xstore'] ) && ! BEPLUSPB_Delay_Rules::preset_detected( $presets['elementor'] ), 'nothing is detected on a plain site' );
t_ok( BEPLUSPB_Delay_Rules::preset_detected( $presets['jquery'] ), 'the jQuery group is always offered' );
$GLOBALS['theme'] = 'Flatsome';
t_ok( BEPLUSPB_Delay_Rules::preset_detected( $presets['flatsome'] ), 'theme detected (case-insensitive)' );
$GLOBALS['theme'] = 'twentytwentyfive';
$GLOBALS['plugins'] = array( 'elementor/elementor.php', 'woocommerce-product-addon/woocommerce-product-addon.php' );
t_ok( BEPLUSPB_Delay_Rules::preset_detected( $presets['elementor'] ) && BEPLUSPB_Delay_Rules::preset_detected( $presets['ppom'] ), 'plugins detected by path' );
$GLOBALS['plugins'] = array();
$GLOBALS['opts'] = array( 'js_delay_rules' => array( 'home' => array( 'presets' => array( 'flatsome', 'elementor' ) ) ) );
$GLOBALS['page'] = 'home'; BEPLUSPB_Delay_Rules::reset();
t_ok( '' !== BEPLUSPB_Delay_Rules::excluded_reason( 'flatsome-js', 'x.js' ) && '' !== BEPLUSPB_Delay_Rules::excluded_reason( 'Elementor-Frontend', 'x.js' ), 'a prefix handle (flatsome-*, elementor-*) matches' );
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( 'my-flatsome-js', 'x.js' ) && '' === BEPLUSPB_Delay_Rules::excluded_reason( 'elementor', 'x.js' ), 'a prefix only matches at the start of the handle' );

$GLOBALS['theme'] = 'woodmart';
t_ok( BEPLUSPB_Delay_Rules::preset_detected( BEPLUSPB_Delay_Rules::presets()['woodmart'] ), 'Woodmart detected by theme' );
$GLOBALS['theme'] = 'twentytwentyfive';
$GLOBALS['plugins'] = array( 'revslider/revslider.php', 'bb-plugin/fl-builder.php' );
t_ok( BEPLUSPB_Delay_Rules::preset_detected( $presets['revslider'] ) && BEPLUSPB_Delay_Rules::preset_detected( $presets['beaver'] ), 'Slider Revolution and Beaver Builder detected by plugin' );
$GLOBALS['plugins'] = array();
foreach ( BEPLUSPB_Delay_Rules::presets() as $pid => $pr ) {
	t_ok( isset( $pr['rec'] ) && is_array( $pr['rec'] ) && array() === array_diff( $pr['rec'], $pr['types'] ), "preset $pid: recommended page types are a subset of its page types" );
	foreach ( $pr['handles'] as $hh ) {
		t_ok( 1 === preg_match( '/^[A-Za-z0-9_.\-]{2,}\*?$/D', $hh ), "preset $pid: handle $hh is well formed" );
	}
}
t_ok( array() === $presets['jquery']['rec'], 'jQuery is never part of the recommended ticks' );

// ---- Page type. ----
foreach ( array( 'product', 'shop', 'home', '' ) as $p ) {
	BEPLUSPB_Delay_Rules::reset();
	$GLOBALS['page'] = $p;
	t_ok( $p === BEPLUSPB_Delay_Rules::page_type(), "page type $p" );
}
t_ok( array( 'home' ) === array_keys( BEPLUSPB_Delay_Rules::available_page_types() ), 'without WooCommerce only the home row is offered' );

// ---- Simple mode. ----
$u = 'https://x.test/wp-content/';
$GLOBALS['wps']->registered = array(
	'jquery'                   => new WPS_Dep( 'https://x.test/wp-includes/js/jquery/jquery.min.js', array() ),
	'jquery-ui-core'           => new WPS_Dep( 'https://x.test/wp-includes/js/jquery/ui/core.min.js', array( 'jquery' ) ),
	'jquery-ui-datepicker'     => new WPS_Dep( 'https://x.test/wp-includes/js/jquery/ui/datepicker.min.js', array( 'jquery-ui-core' ) ),
	'ppom-inputs'              => new WPS_Dep( $u . 'uploads/bepluspb-cache/ppom-inputs-0123456789ab.js', array( 'jquery', 'jquery-ui-datepicker' ) ),
	'et_swiper-slider'         => new WPS_Dep( $u . 'uploads/bepluspb-cache/et_swiper-slider-0123456789ab.js', array( 'jquery' ) ),
	'unrelated-slider'         => new WPS_Dep( $u . 'plugins/some-slider/slider.js', array( 'jquery' ) ),
);
$GLOBALS['wps']->queue = $GLOBALS['wps']->done = array( 'jquery', 'ppom-inputs', 'et_swiper-slider', 'unrelated-slider' );
$tag = function ( $h ) { return '<script src="' . $GLOBALS['wps']->registered[ $h ]->src . '" id="' . $h . '-js"></script>'; };
$is_delayed = function ( $h ) use ( $tag ) { return false !== strpos( BEPLUSPB_JS::delay_scripts( $tag( $h ), $h, $GLOBALS['wps']->registered[ $h ]->src ), 'data-bepluspb-delay' ); };
// The dependency list is built once per request; a new registered handle makes each scenario rebuild it.
$scenario = 0;
$reset = function ( $opts, $page ) use ( &$scenario ) { $GLOBALS['opts'] = array_merge( array( 'js_exclude' => '', 'js_delay_rdelay' => 0 ), $opts ); $GLOBALS['page'] = $page; BEPLUSPB_Delay_Rules::reset(); $GLOBALS['wps']->registered[ 'scenario-' . ( ++$scenario ) ] = new WPS_Dep( '', array() ); };

$reset( array(), 'product' );
t_ok( $is_delayed( 'ppom-inputs' ) && $is_delayed( 'et_swiper-slider' ), 'nothing is excluded by default' );

$reset( array( 'js_delay_rules' => array( 'product' => array( 'presets' => array( 'ppom' ), 'keywords' => '' ) ) ), 'product' );
t_ok( ! $is_delayed( 'ppom-inputs' ), 'PPOM preset keeps the renamed bepluspb-cache file (matched by handle)' );
t_ok( ! $is_delayed( 'jquery-ui-datepicker' ), 'Simple mode: the libraries of a kept script are kept too' );
t_ok( $is_delayed( 'unrelated-slider' ), 'Simple mode: an unrelated script is still delayed' );

t_ok( '' !== BEPLUSPB_Delay_Rules::excluded_reason( 'ppom-inputs', $u . 'uploads/bepluspb-cache/ppom-inputs-0123456789ab.js' ), 'preset matches the handle' );
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( 'unrelated-slider', $u . 'plugins/some-slider/slider.js' ), 'an unrelated script is not matched' );

$reset( array( 'js_delay_rules' => array( 'product' => array( 'presets' => array( 'ppom' ) ) ) ), 'home' );
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( 'ppom-inputs', 'x.js' ), 'product rules do not apply on the home page' );
$reset( array( 'js_delay_rules' => array( 'product' => array( 'presets' => array( 'ppom' ) ) ) ), 'shop' );
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( 'ppom-inputs', 'x.js' ), 'product rules do not apply on shop pages' );

$reset( array( 'js_delay_exclude' => "re:slider/slid\\w+\\.js\nre:(broken" ), 'home' );
t_ok( '' !== BEPLUSPB_Delay_Rules::excluded_reason( '', $u . 'plugins/some-slider/slider.js' ), 'global Delay-only regex matches on every page' );
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( '', $u . 'plugins/other/x.js' ), 'a regex that does not match leaves the script delayed' );
t_ok( '' === BEPLUSPB_Delay_Rules::inline_excluded_reason( 'var a = 1;' ), 'inline code that matches no rule is not excluded' );

// Delay-only: Defer and the shared exclude list do not see these rules.
$reset( array( 'js_delay_exclude' => 'some-slider' ), 'home' );
$deferred = BEPLUSPB_JS::defer_scripts( '<script src="' . $u . 'plugins/some-slider/slider.js"></script>', 'unrelated-slider', $u . 'plugins/some-slider/slider.js' );
t_ok( false !== strpos( $deferred, ' defer' ), 'the Delay-only box does not stop Defer' );

// ---- Advanced mode, end to end. ----
$rewrite = new ReflectionMethod( 'BEPLUSPB_JS', 'rewrite_scripts' ); $rewrite->setAccessible( true );
$html = '<!doctype html><html><head><title>t</title>'
	. '<script id="jquery-core-js" src="https://x.test/wp-includes/js/jquery/jquery.min.js"></script>'
	. '<script id="jquery-ui-core-js" src="https://x.test/wp-includes/js/jquery/ui/core.min.js"></script>'
	. '<script id="jquery-ui-datepicker-js" src="https://x.test/wp-includes/js/jquery/ui/datepicker.min.js"></script>'
	. '<script id="ppom-inputs-js-extra">var ppom_input_vars = {"a":1};</script>'
	. '<script id="ppom-inputs-js" src="' . $u . 'uploads/bepluspb-cache/ppom-inputs-0123456789ab.js"></script>'
	. '<script id="et_swiper-slider-js" src="' . $u . 'uploads/bepluspb-cache/et_swiper-slider-0123456789ab.js"></script>'
	. '<script id="unrelated-slider-js" src="' . $u . 'plugins/some-slider/slider.js"></script>'
	. '<script>console.log("plain inline");</script>'
	. '<script>window.keepMe = "ppom-special";</script>'
	. '</head><body></body></html>';
$tagof   = function ( $out, $id ) { return 1 === preg_match( '#<script[^>]*id="' . preg_quote( $id, '#' ) . '"[^>]*>#', $out, $m ) ? $m[0] : ''; };
$blocked = function ( $out, $id ) use ( $tagof ) { return false !== strpos( $tagof( $out, $id ), 'javascript/blocked' ); };

$GLOBALS['wps']->done = array( 'jquery', 'ppom-inputs', 'et_swiper-slider', 'unrelated-slider' );
$reset( array(), 'product' );
$out = $rewrite->invoke( null, $html );
foreach ( array( 'jquery-core-js', 'ppom-inputs-js', 'ppom-inputs-js-extra', 'et_swiper-slider-js', 'unrelated-slider-js' ) as $id ) {
	t_ok( $blocked( $out, $id ), "$id is delayed with no rule" );
}

$reset( array( 'js_delay_rules' => array( 'product' => array( 'presets' => array( 'ppom', 'gallery', 'jquery' ), 'keywords' => '' ) ) ), 'product' );
$out = $rewrite->invoke( null, $html );
foreach ( array( 'ppom-inputs-js', 'ppom-inputs-js-extra', 'et_swiper-slider-js', 'jquery-core-js', 'jquery-ui-datepicker-js', 'jquery-ui-core-js' ) as $id ) {
	t_ok( '' !== $tagof( $out, $id ) && ! $blocked( $out, $id ), "$id runs at once on a product page with the presets ticked" );
}
t_ok( $blocked( $out, 'unrelated-slider-js' ), 'a script outside the presets is still delayed' );

$reset( array( 'js_delay_rules' => array( 'product' => array( 'presets' => array( 'ppom', 'gallery', 'jquery' ) ) ) ), 'home' );
$out = $rewrite->invoke( null, $html );
t_ok( $blocked( $out, 'ppom-inputs-js' ) && $blocked( $out, 'et_swiper-slider-js' ) && $blocked( $out, 'jquery-core-js' ), 'the same page rules do nothing on the home page' );

$reset( array( 'js_delay_exclude' => "re:ppom-special\nre:slider/slider\\.js" ), 'home' );
$out = $rewrite->invoke( null, $html );
t_ok( ! $blocked( $out, 'unrelated-slider-js' ), 'a regex line excludes an external script' );
t_ok( false === strpos( $out, 'type="javascript/blocked" data-bepluspb-type="text/javascript" >window.keepMe' ) && false !== strpos( $out, 'data-bepluspb-nooptimize="true">window.keepMe' ), 'a regex line excludes an inline script by its code' );
t_ok( $blocked( $out, 'jquery-core-js' ), 'other scripts stay delayed' );

// ---- Debug report. ----
$GLOBALS['opts']['js_delay_debug'] = 1;
$_GET = array();
BEPLUSPB_Delay_Rules::reset();
t_ok( '' === BEPLUSPB_Delay_Rules::report(), 'no report without the URL parameter' );
$_GET['bepluspb-delay-debug'] = '1';
$GLOBALS['admin'] = false;
BEPLUSPB_Delay_Rules::reset();
t_ok( false === BEPLUSPB_Delay_Rules::debug_requested( $GLOBALS['opts'] ) && '' === BEPLUSPB_Delay_Rules::report(), 'a visitor never gets the report' );
$GLOBALS['admin'] = true;
$GLOBALS['opts']['js_delay_debug'] = 0;
t_ok( false === BEPLUSPB_Delay_Rules::debug_requested( $GLOBALS['opts'] ), 'the option must be on' );
$GLOBALS['opts']['js_delay_debug'] = 1;
BEPLUSPB_Delay_Rules::reset();
$GLOBALS['opts']['js_delay_rules'] = array( 'product' => array( 'presets' => array( 'ppom' ) ) );
$GLOBALS['page'] = 'product';
$out = $rewrite->invoke( null, $html );
t_ok( 1 === preg_match( '#<!--\nBeplus Delay JS debug.*KEPT\s+ppom-inputs.*preset ppom.*DELAYED.*-->\n</body>#s', $out ), 'administrator report lists kept scripts with the rule, before </body>' );
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'evil --> <script>alert(1)</script>', false, 'x --' );
$rep = BEPLUSPB_Delay_Rules::report();
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'a', false, 'preset ppom (handle ppom-inputs)' );
BEPLUSPB_Delay_Rules::record( 'b', false, 'preset ppom (handle ppom-price)' );
BEPLUSPB_Delay_Rules::record( 'c', true );
t_ok( false !== strpos( BEPLUSPB_Delay_Rules::report(), 'Kept by preset ppom: 2' ), 'the report counts the scripts kept by each preset' );
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'evil --> <script>alert(1)</script>', false, 'x --' );
$rep = BEPLUSPB_Delay_Rules::report();
t_ok( 1 === substr_count( $rep, '-->' ) && false === strpos( $rep, '<script' ), 'the report cannot close its comment or inject markup' );

// ---- Scripts seen on debug visits and the ticked files. ----
$GLOBALS['opts'] = array( 'js_delay_debug' => 1 );
$GLOBALS['admin'] = true; $_GET['bepluspb-delay-debug'] = '1'; $GLOBALS['page'] = 'product'; $GLOBALS['store'] = array(); $GLOBALS['writes'] = 0;
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'a', true, '', 'ppom-inputs', 'https://x.test/wp-content/uploads/bepluspb-cache/ppom-inputs-abc.js?ver=1' );
BEPLUSPB_Delay_Rules::record( 'b', false, 'built-in', 'woocommerce', 'https://x.test/woo.js' );
BEPLUSPB_Delay_Rules::record( 'c', true, '', 'bad handle <script>', 'https://x.test/c.js' );
BEPLUSPB_Delay_Rules::record( 'd', true, '', '', 'https://x.test/nohandle.js' );
BEPLUSPB_Delay_Rules::save_seen();
$seen = BEPLUSPB_Delay_Rules::seen( 'product' );
t_ok( array( 'ppom-inputs', 'woocommerce' ) === array_keys( $seen['items'] ), 'only valid handles are remembered: ' . json_encode( array_keys( $seen['items'] ) ) );
t_ok( 'd' === $seen['items']['ppom-inputs']['s'] && 'k' === $seen['items']['woocommerce']['s'], 'state delayed/kept is remembered' );
t_ok( false === strpos( $seen['items']['ppom-inputs']['u'], '?' ), 'the query string is not stored' );
t_ok( false === $GLOBALS['autoload'], 'the list is stored without autoload' );
$w = $GLOBALS['writes'];
BEPLUSPB_Delay_Rules::save_seen();
t_ok( $w === $GLOBALS['writes'], 'nothing is written when nothing changed' );
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'x', false, 'r', 'swiper', 'https://x.test/swiper.js' );
BEPLUSPB_Delay_Rules::save_seen();
t_ok( 3 === count( BEPLUSPB_Delay_Rules::seen( 'product' )['items'] ), 'visits are merged (union)' );
t_ok( array() === BEPLUSPB_Delay_Rules::seen( 'shop' )['items'], 'other page types are untouched' );
$GLOBALS['admin'] = false; $GLOBALS['writes'] = 0;
BEPLUSPB_Delay_Rules::reset();
BEPLUSPB_Delay_Rules::record( 'y', true, '', 'zzz', 'https://x.test/z.js' );
BEPLUSPB_Delay_Rules::save_seen();
t_ok( 0 === $GLOBALS['writes'], 'a visitor never writes the list' );
$GLOBALS['admin'] = true;
$GLOBALS['page'] = 'home'; BEPLUSPB_Delay_Rules::reset();
for ( $i = 0; $i < 250; $i++ ) { BEPLUSPB_Delay_Rules::record( "s$i", true, '', "script-$i", "https://x.test/s$i.js" ); }
BEPLUSPB_Delay_Rules::save_seen();
t_ok( BEPLUSPB_Delay_Rules::MAX_SEEN >= count( BEPLUSPB_Delay_Rules::seen( 'home' )['items'] ), 'the list is capped' );
BEPLUSPB_Delay_Rules::forget_seen( array( 'product', 'bogus' ) );
t_ok( array() === BEPLUSPB_Delay_Rules::seen( 'product' )['items'] && array() !== BEPLUSPB_Delay_Rules::seen( 'home' )['items'], 'Clear list forgets only the chosen page type' );

$files = BEPLUSPB_Delay_Rules::sanitize_rules( array( 'product' => array( 'files' => array( 'swiper' => '1', 'woo.js' => '1', 'bad handle' => '1', '<b>' => '1', 'off' => '' ) ) ) );
t_ok( array( 'swiper', 'woo.js' ) === $files['product']['files'], 'ticked files are validated: ' . json_encode( $files ) );
$GLOBALS['opts'] = array( 'js_delay_rules' => array( 'product' => array( 'files' => array( 'swiper' ) ) ) );
$GLOBALS['page'] = 'product'; BEPLUSPB_Delay_Rules::reset();
t_ok( '' !== BEPLUSPB_Delay_Rules::excluded_reason( 'Swiper', 'x.js' ) && '' === BEPLUSPB_Delay_Rules::excluded_reason( 'swiper-extra', 'x.js' ), 'a ticked file keeps exactly that handle' );
$GLOBALS['page'] = 'home'; BEPLUSPB_Delay_Rules::reset();
t_ok( '' === BEPLUSPB_Delay_Rules::excluded_reason( 'swiper', 'x.js' ), 'a file ticked for product does not apply on home' );

// Advanced end to end: the visit fills the list.
$GLOBALS['opts'] = array( 'js_delay_debug' => 1, 'js_exclude' => '', 'js_delay_rdelay' => 0 ); $GLOBALS['page'] = 'shop'; $GLOBALS['store'] = array();
$GLOBALS['wps']->done = array( 'jquery', 'ppom-inputs', 'et_swiper-slider', 'unrelated-slider' );
BEPLUSPB_Delay_Rules::reset(); $GLOBALS['wps']->registered['scenario-x'] = new WPS_Dep( '', array() );
$rewrite->invoke( null, $html ); BEPLUSPB_Delay_Rules::save_seen();
$s = BEPLUSPB_Delay_Rules::seen( 'shop' )['items'];
t_ok( isset( $s['unrelated-slider'] ) && 'd' === $s['unrelated-slider']['s'] && false !== strpos( $s['unrelated-slider']['u'], 'some-slider/slider.js' ), 'an Advanced visit lists the delayed scripts with their URL' );


// --- "Never delay": third-party services and plugins ---
$DR = 'BEPLUSPB_Delay_Rules';
$skip = $DR::sanitize_skip( array( 'services' => array( 'google_analytics' => '1', 'clarity' => '0', 'bogus' => '1' ), 'plugins' => array( 'slider' => '1', '../x' => '1', '..' => '1', 'a/b' => '1' ) ) );
t_ok( array( 'services' => array( 'google_analytics' ), 'plugins' => array( 'slider' ) ) === $skip, 'only known services and plain folder names are kept' );
t_ok( $skip === $DR::sanitize_skip( $skip ), 'the stored form survives another save' );
t_ok( array( 'services' => array(), 'plugins' => array() ) === $DR::sanitize_skip( 'x' ), 'not an array' );
foreach ( $DR::services() as $sid => $service ) {
	t_ok( 1 === preg_match( '/^[a-z_]+$/D', $sid ) && 4 === count( $service ) && isset( $DR::service_groups()[ $service[0] ] ) && $service[2], "service $sid is complete" );
	foreach ( $service[2] as $url ) {
		t_ok( 0 === strpos( $url, 're:' ) ? '' !== $DR::compile_regex( substr( $url, 3 ) ) : strlen( $url ) >= 8, "service $sid: $url is usable and not too general" );
	}
}
$GLOBALS['opts'] = array( 'js_delay_skip' => array( 'services' => array( 'google_analytics', 'facebook_sdk' ), 'plugins' => array( 'slider' ) ) );
$GLOBALS['page'] = ''; $DR::reset();
t_ok( '' !== $DR::excluded_reason( 'gtag', 'https://www.googletagmanager.com/gtag/js?id=G-1' ), 'service matched by address on every page' );
t_ok( '' === $DR::excluded_reason( '', 'https://www.googletagmanager.com/gtm.js?id=GTM-1' ), 'another service of the same host stays delayed' );
t_ok( '' !== $DR::inline_excluded_reason( "window.dataLayer=[];gtag('js',new Date());" ), 'its inline snippet runs at once' );
t_ok( '' === $DR::inline_excluded_reason( "fbq('init','1');" ) && '' === $DR::excluded_reason( '', 'https://connect.facebook.net/en_US/fbevents.js' ), 'the pixel is not the SDK' );
t_ok( '' !== $DR::excluded_reason( '', 'https://connect.facebook.net/vi_VN/sdk.js' ), 'SDK in any language' );
t_ok( '' === $DR::excluded_reason( 'x', 'https://s.test/gtag(.js' ), 'code keywords are not compared with addresses' );
t_ok( '' !== $DR::excluded_reason( '', 'https://cdn.test/wp-content/plugins/slider/a.js' ) && '' === $DR::excluded_reason( '', 'https://s.test/wp-content/plugins/my-slider/a.js' ), 'plugin matched by its exact folder' );
t_ok( '' === $DR::inline_excluded_reason( 'var u="/wp-content/plugins/slider/";' ), 'a plugin is not looked for in code' );
$GLOBALS['wps']->registered['Slide-JS'] = new WPS_Dep( 'https://s.test/wp-content/plugins/slider/a.js', array() );
t_ok( '' !== $DR::excluded_reason( 'Slide-JS', 'https://s.test/wp-content/uploads/bepluspb-cache/slide-js-0123456789ab.js' ), 'plugin file renamed by Minify JS' );

echo "PASS: Delay JS rules assertions ($n)\n";
