<?php
/**
 * Pro extension points in the free plugin (roadmap P0): bepluspb_is_pro(), validated extra tabs, the dismissible
 * "MCP (Pro)" information tab, and the rule that the free plugin carries no license/Pro code.
 * Run: php -n tests/test-pro-hooks.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['filters'] = array(); $GLOBALS['actions'] = array(); $GLOBALS['umeta'] = array(); $GLOBALS['order'] = array();
$GLOBALS['redirect'] = null; $GLOBALS['nonce_ok'] = true; $GLOBALS['can'] = true;
class Stop_Exception extends Exception {}
function add_action() {} function add_filter() {}
function apply_filters( $tag, $value ) { foreach ( $GLOBALS['filters'][ $tag ] ?? array() as $cb ) { $value = $cb( $value ); } return $value; }
function has_action( $tag ) { return ! empty( $GLOBALS['actions'][ $tag ] ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function get_current_user_id() { return 7; }
function get_user_meta( $u, $k, $single = false ) { return $GLOBALS['umeta'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['umeta'][ $u ][ $k ] = $v; return true; }
function wp_unslash( $s ) { return $s; }
function sanitize_text_field( $s ) { return $s; }
function check_admin_referer( $a, $b = '' ) { $GLOBALS['order'][] = 'nonce'; if ( ! $GLOBALS['nonce_ok'] ) { throw new Stop_Exception( 'bad nonce' ); } return 1; }
function current_user_can( $c ) { $GLOBALS['order'][] = 'cap'; return $GLOBALS['can']; }
function wp_die( $m = '', $code = 0 ) { throw new Stop_Exception( 'die:' . $code ); }
function esc_html__( $s ) { return $s; }
function admin_url( $p = '' ) { return 'http://x/wp-admin/' . $p; }
function wp_safe_redirect( $u ) { $GLOBALS['redirect'] = $u; }
// handle_dismiss_pro_tab() ends with exit: run it in a child process-free way by catching via a patched copy below.
require_once dirname( __DIR__ ) . '/includes/class-bepluspb-admin.php';

$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
$main = file_get_contents( dirname( __DIR__ ) . '/beplus-performance-booster.php' );

// bepluspb_is_pro(): defined in the main file; evaluate just that function.
preg_match( '/function bepluspb_is_pro\(\) \{.*?\n\}\n/s', $main, $m );
t_ok( ! empty( $m[0] ), 'bepluspb_is_pro() exists in the main file' );
eval( $m[0] );
t_ok( false === bepluspb_is_pro(), 'free plugin alone is not Pro' );
$GLOBALS['filters']['bepluspb_is_pro'][] = fn( $v ) => 'yes';
t_ok( false === bepluspb_is_pro(), 'only a real true counts (a truthy string does not)' );
$GLOBALS['filters']['bepluspb_is_pro'] = array( fn( $v ) => true );
t_ok( true === bepluspb_is_pro(), 'the Pro plugin can answer true' );

// extra_tabs(): validation of what a plugin adds through the filter.
$ref = new ReflectionMethod( 'BEPLUSPB_Admin', 'extra_tabs' ); $ref->setAccessible( true );
$existing = array( 'dashboard' => 'Dashboard', 'mcp' => 'MCP' );
$GLOBALS['filters']['bepluspb_admin_tabs'] = array( fn( $t ) => array(
	'automation'  => 'Automation',
	'dashboard'   => 'Hijack',          // existing id: refused
	'Bad-Id'      => 'Nope',            // upper case / dash: refused
	'x'           => '<b>Bold</b> tab', // tags stripped
	'empty'       => '  ',              // empty label: refused
	'toolongtoolongtoolongtoolongtoolong' => 'Nope', // over 30 chars: refused
	5             => 'Numeric id',      // not a string id: refused
	'arr'         => array( 'x' ),      // not a string label: refused
) );
$out = $ref->invoke( null, $existing );
t_ok( array( 'automation' => 'Automation', 'x' => 'Bold tab' ) === $out, 'extra tabs: only valid, new, plain-text entries survive (' . json_encode( $out ) . ')' );
$GLOBALS['filters']['bepluspb_admin_tabs'] = array( fn( $t ) => 'not an array' );
t_ok( array() === $ref->invoke( null, $existing ), 'a non-array filter result gives no extra tabs' );

// Dismiss: per-user meta, nonce before capability, POST only.
$pd = new ReflectionMethod( 'BEPLUSPB_Admin', 'pro_tab_dismissed' ); $pd->setAccessible( true );
t_ok( false === $pd->invoke( null ), 'the information tab is shown until dismissed' );
$_SERVER['REQUEST_METHOD'] = 'GET';
try { BEPLUSPB_Admin::handle_dismiss_pro_tab(); t_ok( false, 'GET must die' ); } catch ( Stop_Exception $e ) { t_ok( 'die:405' === $e->getMessage(), 'dismiss refuses GET' ); }
$_SERVER['REQUEST_METHOD'] = 'POST';
$GLOBALS['nonce_ok'] = false; $GLOBALS['order'] = array();
try { BEPLUSPB_Admin::handle_dismiss_pro_tab(); } catch ( Stop_Exception $e ) {}
t_ok( array( 'nonce' ) === $GLOBALS['order'] && false === $pd->invoke( null ), 'a bad nonce stops before the capability check and stores nothing' );
$GLOBALS['nonce_ok'] = true; $GLOBALS['can'] = false; $GLOBALS['order'] = array();
try { BEPLUSPB_Admin::handle_dismiss_pro_tab(); } catch ( Stop_Exception $e ) {}
t_ok( array( 'nonce', 'cap' ) === $GLOBALS['order'] && false === $pd->invoke( null ), 'nonce is checked before capability; without the capability nothing is stored' );

// The success path ends with exit(): check it from the source instead of running it.
$actions = file_get_contents( dirname( __DIR__ ) . '/includes/admin/trait-bepluspb-admin-actions.php' );
t_ok( preg_match( "/update_user_meta\( get_current_user_id\(\), 'bepluspb_pro_tab_dismissed', '1' \);\s*wp_safe_redirect/", $actions ) === 1, 'success stores the per-user flag, then redirects' );
$GLOBALS['umeta'][7]['bepluspb_pro_tab_dismissed'] = '1';
t_ok( true === $pd->invoke( null ), 'once stored, the tab counts as dismissed' );

// Source guards.
$admin = file_get_contents( dirname( __DIR__ ) . '/includes/class-bepluspb-admin.php' ) . $actions . file_get_contents( dirname( __DIR__ ) . '/includes/admin/trait-bepluspb-admin-tabs-misc.php' );
t_ok( false !== strpos( $admin, "! has_action( 'bepluspb_render_tab_mcp' ) && self::pro_tab_dismissed()" ), 'a Pro plugin that renders the MCP tab keeps it even if the information card was dismissed' );
t_ok( false !== strpos( $admin, "do_action( 'bepluspb_render_tab_' . \$extra_id )" ), 'extra tabs are rendered through bepluspb_render_tab_{id}' );
$tabs_misc = file_get_contents( dirname( __DIR__ ) . '/includes/admin/trait-bepluspb-admin-tabs-misc.php' );
t_ok( false === stripos( $tabs_misc, 'wp_remote_' ) && false === stripos( $tabs_misc, 'update_option' ), 'the information tab makes no request and changes no setting' );
foreach ( glob( dirname( __DIR__ ) . '/includes/*.php' ) as $f ) {
	t_ok( ! preg_match( '/license[_ ]?key|license_server|freemius|edd_sl/i', file_get_contents( $f ) ), basename( $f ) . ' holds no license/Pro-gating code' );
}
t_ok( ! preg_match( '/license[_ ]?key|license_server|freemius|edd_sl/i', $main ), 'the main file holds no license/Pro-gating code' );
echo "OK: $n assertions\n";
