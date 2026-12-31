<?php
/**
 * "Check your site" after an update from before 2.0.0: who sees it, where, and that confirming ends it.
 * Run: php tests/test-update-notice.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', '/tmp/x/' ); define( 'BEPLUSPB_OPTIONS_KEY', 'bepluspb_settings' ); define( 'BEPLUSPB_VERSION', '2.0.0' );
function t_ok( $c, $m ) { if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
$GLOBALS['o'] = array(); $GLOBALS['screen'] = 'dashboard'; $GLOBALS['can'] = true; $GLOBALS['nonce'] = true;
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['o'] ) ? $GLOBALS['o'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['o'][ $k ] = $v; t_ok( false === $a, 'not autoloaded' ); }
function get_current_screen() { return (object) array( 'id' => $GLOBALS['screen'] ); }
function current_user_can( $c ) { return 'manage_options' === $c && $GLOBALS['can']; }
function check_admin_referer( $a ) { if ( ! $GLOBALS['nonce'] ) { throw new Exception( 'nonce' ); } }
function wp_die( $m ) { throw new Exception( 'denied' ); }
function wp_get_referer() { return false; }
function wp_safe_redirect( $u ) { throw new Exception( 'redirect' ); }
function admin_url( $p ) { return '/wp-admin/' . $p; }
function esc_url( $u ) { return $u; }
function esc_html__( $t ) { return $t; }
function esc_html_e( $t ) { echo $t; }
function wp_nonce_field( $a ) { echo "nonce:$a"; }
require dirname( __DIR__ ) . '/includes/admin/trait-bepluspb-admin-actions.php';
class T { use BEPLUSPB_Admin_Actions; }
$show = function () { ob_start(); T::maybe_show_update_notice(); return ob_get_clean(); };
$post = function () { try { T::handle_dismiss_update_notice(); } catch ( Exception $e ) { return $e->getMessage(); } };

t_ok( '' === $show() && '2.0.0' === get_option( 'bepluspb_seen_version' ), 'new installation: nothing, and remembered' );
$GLOBALS['o'] = array( 'bepluspb_settings' => array( 'x' => 1 ) );
t_ok( false !== strpos( $show(), 'check how your site looks' ), 'settings of an older version: shown' );
foreach ( array( 'plugins', 'update-core', 'settings_page_beplus-performance-booster' ) as $s ) { $GLOBALS['screen'] = $s; t_ok( '' !== $show(), "shown on $s" ); }
$GLOBALS['screen'] = 'edit-post'; t_ok( '' === $show(), 'not on every screen' );
$GLOBALS['screen'] = 'dashboard'; $GLOBALS['can'] = false; t_ok( '' === $show(), 'administrators only' );
t_ok( 'denied' === $post() && ! isset( $GLOBALS['o']['bepluspb_seen_version'] ), 'capability' );
$GLOBALS['can'] = true; $GLOBALS['nonce'] = false; t_ok( 'nonce' === $post() && ! isset( $GLOBALS['o']['bepluspb_seen_version'] ), 'nonce first' );
$GLOBALS['nonce'] = true; t_ok( 'redirect' === $post() && '' === $show(), 'confirmed: gone' );
$GLOBALS['o']['bepluspb_seen_version'] = '2.1.0'; t_ok( '' === $show(), 'later versions stay quiet' );
echo "PASS\n";
