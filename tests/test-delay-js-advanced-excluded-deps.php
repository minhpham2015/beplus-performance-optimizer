<?php
/**
 * Advanced delay: an excluded script (Elementor) runs at once, so the inline data, translations and libraries it
 * needs must not wait for the first touch. Reported: "elementorFrontendConfig is not defined",
 * "elementorVendors is not defined", "React is not defined", "wp is not defined".
 *
 * Run: php -n tests/test-delay-js-advanced-excluded-deps.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/exclude-list.php';
define( 'ABSPATH', __DIR__ . '/' );
define( 'BEPLUSPB_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEPLUSPB_VERSION', 'test' );
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_generate_password( $n = 12, $s = true ) { return substr( bin2hex( random_bytes( 16 ) ), 0, $n ); }
function bepluspb_get_options() { return array( 'js_exclude' => 'elementor/assets/js/', 'js_delay_rdelay' => 0 ); }
function bepluspb_parse_exclude_list( $t ) { return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $t ) ) ) ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }

class WPS_Dep { public $deps; public $src; function __construct( $src, $deps ) { $this->src = $src; $this->deps = $deps; } }
class WPS_Stub { public $registered = array(); public $queue = array(); public $to_do = array(); public $done = array(); function get_data( $h, $k ) { return false; } }
$GLOBALS['wps'] = new WPS_Stub();
function wp_scripts() { return $GLOBALS['wps']; }
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

$u = 'https://x.test/wp-content/plugins/';
$GLOBALS['wps']->registered = array(
	'jquery'             => new WPS_Dep( 'https://x.test/wp-includes/js/jquery/jquery.min.js', array() ),
	'wp-i18n'            => new WPS_Dep( 'https://x.test/wp-includes/js/dist/i18n.min.js', array() ),
	'react'              => new WPS_Dep( 'https://x.test/wp-includes/js/dist/vendor/react.min.js', array() ),
	'elementor-frontend' => new WPS_Dep( $u . 'elementor/assets/js/frontend.min.js', array( 'jquery', 'wp-i18n', 'react' ) ),
	'slider'             => new WPS_Dep( $u . 'some-slider/slider.js', array( 'jquery' ) ),
	'tracker'            => new WPS_Dep( 'https://x.test/wp-content/themes/t/track.js', array() ),
);
$GLOBALS['wps']->done = array( 'jquery', 'wp-i18n', 'react', 'elementor-frontend', 'slider', 'tracker' );

require dirname( __DIR__ ) . '/includes/class-bepluspb-utils.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-js.php';
$rewrite = new ReflectionMethod( 'BEPLUSPB_JS', 'rewrite_scripts' ); $rewrite->setAccessible( true );

$html = '<!doctype html><html><head><title>t</title>'
	. '<script id="jquery-core-js" src="https://x.test/wp-includes/js/jquery/jquery.min.js"></script>'
	. '<script id="wp-i18n-js" src="https://x.test/wp-includes/js/dist/i18n.min.js"></script>'
	. '<script id="wp-i18n-js-translations">wp.i18n.setLocaleData({});</script>'
	. '<script id="react-js" src="https://x.test/wp-includes/js/dist/vendor/react.min.js"></script>'
	. '<script id="elementor-frontend-js-before">var elementorFrontendConfig = {"x":1};</script>'
	. '<script id="elementor-frontend-js" src="' . $u . 'elementor/assets/js/frontend.min.js"></script>'
	. '<script id="slider-js" src="' . $u . 'some-slider/slider.js"></script>'
	. '<script id="slider-js-extra">var sliderCfg = {"y":2};</script>'
	. '<script id="tracker-js" src="https://x.test/wp-content/themes/t/track.js"></script>'
	. '<script>console.log("plain inline");</script>'
	. '</head><body></body></html>';
$out = $rewrite->invoke( null, $html );

$tag = function ( $id ) use ( $out ) { return 1 === preg_match( '#<script[^>]*id="' . preg_quote( $id, '#' ) . '"[^>]*>#', $out, $m ) ? $m[0] : ''; };
$delayed = function ( $id ) use ( $tag ) { return false !== strpos( $tag( $id ), 'javascript/blocked' ); };

foreach ( array( 'elementor-frontend-js', 'elementor-frontend-js-before', 'wp-i18n-js', 'wp-i18n-js-translations', 'react-js' ) as $id ) {
	t_ok( '' !== $tag( $id ) && ! $delayed( $id ), "$id runs at once" );
}
t_ok( $delayed( 'slider-js' ) && $delayed( 'slider-js-extra' ), 'an unrelated script and its inline data are still delayed' );
t_ok( $delayed( 'jquery-core-js' ), 'Advanced mode still delays jQuery with everything else (it replays in order)' );
t_ok( $delayed( 'tracker-js' ), 'another unrelated script is still delayed' );
t_ok( false !== strpos( $out, 'type="javascript/blocked"' ) && preg_match( '#<script[^>]*javascript/blocked[^>]*>(?:BEPLUSPB|console)#', $out ) >= 0, 'rewrite ran' );

echo "PASS: Delay JS (Advanced) excluded-script dependency assertions ($n)\n";
