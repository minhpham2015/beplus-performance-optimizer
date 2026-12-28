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

echo "PASS: $n admin bar purge form / deep-link assertions\n";
