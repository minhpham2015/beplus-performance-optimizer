<?php
/**
 * Simple delay: a script that is NOT delayed (excluded by a keyword) pulls its libraries in with it. Reported on an
 * Elementor/XStore page: frontend scripts ran at once while Marionette, SmartMenus and jquery-ui-core were delayed
 * ("Marionette is not defined", "smartmenus is not a function", "unsupported pseudo: focusable").
 *
 * Run: php -n tests/test-delay-js-excluded-deps.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/exclude-list.php';
define( 'ABSPATH', __DIR__ . '/' );
define( 'BEPLUSPB_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEPLUSPB_VERSION', 'test' );

function add_action() {} function add_filter() {}
function bepluspb_get_options() { return array( 'js_exclude' => "elementor/assets/js/\nmy-excluded-plugin/", 'js_delay_rdelay' => 0 ); }
function bepluspb_parse_exclude_list( $t ) { return empty( $t ) ? array() : array_values( array_filter( array_map( 'trim', explode( "\n", $t ) ) ) ); }
function esc_attr( $s ) { return $s; } function esc_url( $s ) { return $s; }

class WPS_Dep { public $deps; public $src; function __construct( $src, $deps ) { $this->src = $src; $this->deps = $deps; } }
class WPS_Stub {
	public $registered = array();
	public $queue      = array();
	public $to_do      = array();
	function get_data( $h, $k ) { return false; }
}
$GLOBALS['wps'] = new WPS_Stub();
function wp_scripts() { return $GLOBALS['wps']; }
function t_ok( $c, $m ) { if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

$u = 'http://example.test/wp-content/plugins/';
$GLOBALS['wps']->registered = array(
	'jquery'               => new WPS_Dep( 'http://example.test/wp-includes/js/jquery.js', array() ),
	'jquery-ui-core'       => new WPS_Dep( 'http://example.test/wp-includes/js/jquery/ui/core.min.js', array( 'jquery' ) ),
	'backbone-marionette'  => new WPS_Dep( $u . 'elementor/assets/lib/backbone/backbone.marionette.min.js', array( 'jquery' ) ),
	'smartmenus'           => new WPS_Dep( $u . 'elementor-pro/assets/lib/smartmenus/jquery.smartmenus.min.js', array( 'jquery' ) ),
	'elementor-frontend'   => new WPS_Dep( $u . 'elementor/assets/js/frontend.min.js', array( 'jquery-ui-core', 'backbone-marionette', 'smartmenus' ) ),
	'unrelated-lib'        => new WPS_Dep( $u . 'some-slider/lib.js', array( 'jquery' ) ),
	'unrelated'            => new WPS_Dep( $u . 'some-slider/slider.js', array( 'unrelated-lib' ) ),
	'excl-dep'             => new WPS_Dep( $u . 'shared-lib/lib.js', array() ),
	'excluded-by-keyword'  => new WPS_Dep( $u . 'my-excluded-plugin/app.js', array( 'excl-dep' ) ),
	'footer-lib'           => new WPS_Dep( $u . 'footer-lib/lib.js', array() ),
	'footer-app'           => new WPS_Dep( $u . 'my-excluded-plugin/footer.js', array( 'footer-lib' ) ),
);
$GLOBALS['wps']->queue = array( 'elementor-frontend', 'unrelated', 'excluded-by-keyword' );

require dirname( __DIR__ ) . '/includes/class-bepluspb-utils.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-js.php';

$tag = function ( $src ) { return '<script src="' . $src . '"></script>'; };
$run = function ( $handle ) use ( $tag ) {
	$src = $GLOBALS['wps']->registered[ $handle ]->src;
	return BEPLUSPB_JS::delay_scripts( $tag( $src ), $handle, $src );
};
$delayed = function ( $handle ) use ( $run ) { return false !== strpos( $run( $handle ), 'data-bepluspb-delay="1"' ); };

// The excluded script itself, and the libraries it needs, run at once.
t_ok( ! $delayed( 'elementor-frontend' ), 'the excluded script is not delayed' );
foreach ( array( 'jquery-ui-core', 'backbone-marionette', 'smartmenus' ) as $h ) { t_ok( ! $delayed( $h ), "$h (needed by an undelayed script) is not delayed" ); }
t_ok( ! $delayed( 'excl-dep' ), 'a dependency of a keyword-excluded script is not delayed' );

// Unrelated scripts are still delayed.
t_ok( $delayed( 'unrelated' ), 'an unrelated script is still delayed' );
t_ok( $delayed( 'unrelated-lib' ), 'its library is still delayed' );

// A script enqueued later (footer) is picked up.
t_ok( $delayed( 'footer-lib' ), 'before the footer script is enqueued, its library is delayed' );
$GLOBALS['wps']->queue[] = 'footer-app';
t_ok( ! $delayed( 'footer-lib' ), 'after it is enqueued, its library is not delayed' );

echo "PASS: Delay JS excluded-script dependency assertions\n";
