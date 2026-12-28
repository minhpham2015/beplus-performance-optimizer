<?php
/**
 * The admin bar "Purge ALL Cache" entry is a link to #bepluspb-cache-actions. admin.js must open the tab panel
 * that contains that anchor (instead of the last-used tab restored from sessionStorage) and scroll to it.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$root = dirname( __DIR__ );
require_once __DIR__ . '/helpers/admin-source.php';
$admin = bepluspb_admin_source();
$js    = file_get_contents( $root . '/assets/js/admin.js' );
$n     = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

$bar = file_get_contents( $root . '/includes/admin/trait-bepluspb-admin-admin-bar.php' );
t_ok( false !== strpos( $bar, 'class="bepluspb-ab-purge-form bepluspb-purge-form"' ) && false !== strpos( $bar, 'method="post"' ), 'admin bar purge is a POST form' );
t_ok( false !== strpos( $bar, "wp_nonce_field( 'bepluspb_purge_all_cache', 'bepluspb_purge_nonce'" ) && false !== strpos( $bar, 'name="action" value="bepluspb_purge_all_cache"' ), 'it carries the purge nonce and action' );
t_ok( substr_count( $bar, 'return_url_field()' ) >= 3, 'both admin bar forms send the current page back' );
$anchor = 'bepluspb-cache-actions';
t_ok( 1 === substr_count( $admin, 'id="' . $anchor . '"' ), 'the dashboard anchor still exists exactly once (deep links)' );
t_ok( false !== strpos( $js, "closest('[id^=\"bepluspb-tab-\"]')" ), 'admin.js finds the tab panel that contains a deep-linked anchor' );
$p_anchor = strpos( $js, 'else if (anchorPanelId)' );
$p_saved  = strpos( $js, 'else if (saved &&' );
t_ok( false !== $p_anchor && false !== $p_saved && $p_anchor < $p_saved, 'an anchor deep link wins over the sessionStorage tab' );
t_ok( false !== strpos( $js, 'anchorTarget.scrollIntoView()' ), 'the anchor is scrolled into view' );
t_ok( false !== strpos( $js, '/^#bepluspb-[a-z0-9_-]+$/i' ), 'only plugin-prefixed hashes are looked up' );

$bar_form = substr( $bar, strpos( $bar, 'class="bepluspb-ab-purge-form' ), 400 );
t_ok( false !== strpos( $bar_form, 'bepluspb-purge-form' ) && false !== strpos( $bar_form, 'data-confirm=' ), 'the admin bar purge-all form asks for confirmation' );
$cls = file_get_contents( $root . '/includes/class-bepluspb-admin.php' );
t_ok( false !== strpos( $cls, "assets/js/adminbar.js" ) && 2 === substr_count( $cls, 'self::enqueue_adminbar_script()' ), 'adminbar.js is loaded on the front end and on admin screens (not twice on the settings page)' );
t_ok( false !== strpos( $cls, "'settings_page_beplus-performance-booster' !== \$hook_suffix ) {\n\t\t\tself::enqueue_adminbar_script()" ), 'the settings page leaves it to admin.js' );
$ab_js = file_get_contents( $root . '/assets/js/adminbar.js' );
t_ok( false !== strpos( $ab_js, 'window.confirm(message)' ) && false !== strpos( $ab_js, 'preventDefault' ), 'adminbar.js cancels the submit when the dialog is dismissed' );

$css = file_get_contents( $root . '/assets/css/admin.css' );
$menu = substr( $css, 0, strpos( $css, '/* ---- Result of' ) );
preg_match_all( '/^(?!\s|@|\/\*|\}| \*)([^{\n]+)[{,]/m', $menu, $rules );
$weak = array_filter( $rules[1], static fn( $r ) => 0 !== strpos( $r, '#wpadminbar ' ) && false === strpos( $r, '#wp-admin-bar-bepluspb-' ) );
t_ok( count( $rules[1] ) > 20 && array() === $weak, 'every admin bar rule beats the "#wpadminbar *" reset of core: ' . implode( ' | ', $weak ) );
t_ok( false !== strpos( $menu, '.bepluspb-ab-panel button {' ) && false !== strpos( $menu, '.bepluspb-ab-panel button:focus-visible' ), 'the clear buttons have their own style and a visible focus' );

// ---- the result in words ----
define( 'ABSPATH', $root . '/' );
function __( $t, $d = '' ) { return $t; }
function _n( $one, $many, $n, $d = '' ) { return 1 === $n ? $one : $many; }
function number_format_i18n( $n ) { return number_format( $n ); }
require_once $root . '/includes/class-bepluspb-admin.php';
$sum   = static fn( $r ) => ( new ReflectionMethod( 'BEPLUSPB_Admin', 'purge_summary' ) )->invoke( null, $r );
$files = static fn( $status, $deleted, $failed = 0 ) => array( 'status' => $status, 'matched' => $deleted + $failed, 'deleted' => $deleted, 'failed' => $failed );
$off   = array( 'status' => 'skipped', 'message' => 'Cloudflare is not enabled.' );
$r     = $sum( array( 'scope' => 'all', 'overall' => 'success', 'layers' => array( 'disk_assets' => $files( 'success', 1200 ), 'page_cache' => $files( 'success', 0 ), 'cloudflare' => $off ) ) );
t_ok( array( 'type' => 'success', 'title' => 'Cache cleared', 'rows' => array( array( 'CSS and JavaScript files', '1,200 files removed' ), array( 'Page cache', 'Already empty' ) ) ) === $r, 'success: counts in words, a layer that is off is left out' );
$r = $sum( array( 'scope' => 'all', 'overall' => 'partial', 'layers' => array( 'disk_assets' => $files( 'partial', 1, 2 ), 'page_cache' => $files( 'failed', 0 ), 'cloudflare' => array( 'status' => 'failed', 'message' => 'CF failed' ) ) ) );
t_ok( 'warning' === $r['type'] && '1 file removed, 2 files could not be removed' === $r['rows'][0][1] && 'Could not be cleared' === $r['rows'][1][1] && 'CF failed' === $r['rows'][2][1], 'partial: what failed is said, never "Already empty"' );
$r = $sum( array( 'scope' => 'all', 'overall' => 'failed', 'message' => 'Already being cleared.', 'layers' => array() ) );
t_ok( 'error' === $r['type'] && 'Already being cleared.' === $r['title'] && array() === $r['rows'], 'the reason of a refused clear is the heading' );
$r = $sum( array( 'scope' => 'object', 'overall' => 'success', 'layers' => array( 'object_cache' => array( 'status' => 'success', 'message' => 'Object cache cleared.' ) ) ) );
t_ok( 'Object cache cleared' === $r['title'] && array() === $r['rows'], 'object cache: said once' );

// ---- the menu itself, in every state ----
function current_user_can( $c ) { return true; }
function is_admin() { return $GLOBALS['t_admin']; }
function is_ssl() { return false; }
function admin_url( $p = '' ) { return 'http://x.test/wp-admin/' . $p; }
function esc_html( $t ) { return htmlspecialchars( $t, ENT_QUOTES ); }
function esc_attr( $t ) { return esc_html( $t ); }
function esc_html__( $t, $d = '' ) { return esc_html( $t ); }
function esc_attr__( $t, $d = '' ) { return esc_html( $t ); }
function esc_url( $u ) { return $u; }
function esc_url_raw( $u ) { return $u; }
function wp_unslash( $v ) { return $v; }
function sanitize_text_field( $v ) { return $v; }
function wp_nonce_field( $a, $name, $r = true, $e = true ) { return '<input type="hidden" name="' . $name . '">'; }
function add_query_arg( $k, $v ) { return '/page/?' . $k . '=' . $v; }
function remove_query_arg( $k ) { return '/page/'; }
function bepluspb_get_options() { return $GLOBALS['t_opts']; }
function bepluspb_is_bypass_request() { return $GLOBALS['t_bypass']; }
class BEPLUSPB_Minify { public static function get_cache_stats() { return array( 'count' => 2, 'size' => 2048 ); } public static function human_filesize( $b ) { return '2 KB'; } }
class BEPLUSPB_Object_Cache { public static function is_managed_here() { return false; } }
class T_Bar { public $nodes = array(); public function add_node( $a ) { $this->nodes[ $a['id'] ] = $a; } }
$menu_for = static function ( $opts, $is_admin = false, $bypass = false ) {
	$GLOBALS['t_opts'] = $opts; $GLOBALS['t_admin'] = $is_admin; $GLOBALS['t_bypass'] = $bypass;
	$b = new T_Bar();
	BEPLUSPB_Admin::add_admin_bar_menu( $b );
	return $b->nodes;
};
$on = array( 'cache_enabled' => 1, 'page_cache_enabled' => 1 );
$m  = $menu_for( $on );
t_ok( array( 'bepluspb-cache', 'bepluspb-state', 'bepluspb-cache-panel', 'bepluspb-off', 'bepluspb-lcp', 'bepluspb-ccss', 'bepluspb-settings' ) === array_keys( $m ), 'front end: state, clear, tools, settings; the ids the scripts use are kept' );
t_ok( false !== strpos( $m['bepluspb-cache']['title'], '<span class="screen-reader-text">Beplus Performance Booster: Optimizations are on</span>' ) && false !== strpos( $m['bepluspb-cache']['title'], '>On</span>' ), 'the short item says its state in a word, and everything to screen readers' );
t_ok( '#bepluspb-lcp' === $m['bepluspb-lcp']['href'] && '#bepluspb-ccss' === $m['bepluspb-ccss']['href'] && '/page/?bepluspb_off=1' === $m['bepluspb-off']['href'], 'links of the tools' );
$panel = $m['bepluspb-cache-panel']['title'];
t_ok( false !== strpos( $panel, '2 KB · 2 files' ) && false !== strpos( $panel, '<span>Page cache</span><strong>On</strong>' ) && false === strpos( $panel, 'Cloudflare</span>' ), 'what is stored; Cloudflare only when it is used' );
$m = $menu_for( $on, true );
t_ok( array( 'bepluspb-cache', 'bepluspb-state', 'bepluspb-cache-panel', 'bepluspb-settings' ) === array_keys( $m ), 'wp-admin: no page tools' );
$m = $menu_for( array( 'cache_enabled' => 0, 'safe_mode_admins_only' => 1, 'page_cache_enabled' => 1 ) );
t_ok( false !== strpos( $m['bepluspb-cache']['title'], 'is-off' ) && ! isset( $m['bepluspb-off'] ) && isset( $m['bepluspb-lcp'] ) && false !== strpos( $m['bepluspb-cache-panel']['title'], '<strong>Off</strong>' ), 'off wins over Safe testing, and there is nothing to compare with' );
$m = $menu_for( $on + array( 'safe_mode_admins_only' => 1, 'cloudflare_enabled' => 1 ) );
t_ok( false !== strpos( $m['bepluspb-cache']['title'], '>Testing</span>' ) && false !== strpos( $m['bepluspb-state']['title'], 'visitors see the original site' ) && false !== strpos( $m['bepluspb-cache-panel']['title'], '<strong>Paused</strong>' ) && false !== strpos( $m['bepluspb-cache-panel']['title'], '<span>Cloudflare</span><strong>On</strong>' ), 'Safe testing: said in the bar, page cache paused' );
$m = $menu_for( $on, false, true );
t_ok( '/page/' === $m['bepluspb-off']['href'] && false !== strpos( $m['bepluspb-state']['title'], 'This page is shown without optimizations' ), '?bepluspb_off=1: says so and leads back' );
t_ok( false !== strpos( $menu, '#wpadminbar #wp-admin-bar-bepluspb-cache { display: block;' ), 'shown on phones, where core hides items it does not know' );

echo "PASS: $n admin bar purge form / deep-link assertions\n";
