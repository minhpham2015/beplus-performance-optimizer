<?php
/**
 * Add-on extension points of the settings page: tab filter, panel action and the dismissible Beplus Pro page.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/admin-source.php';

$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

$src  = bepluspb_admin_source();
$root = dirname( __DIR__ );

t_ok( false !== strpos( $src, "apply_filters( 'bepluspb_admin_tabs', \$tabs )" ), 'tab filter exists' );
t_ok( false !== strpos( $src, "do_action( 'bepluspb_admin_tab_panel', \$id, \$opts )" ), 'panel action exists' );
t_ok( strpos( $src, "do_action( 'bepluspb_admin_tab_panel'" ) > strpos( $src, 'class="bepluspb-settings-form"' ), 'add-on panels are drawn after the settings form' );
t_ok( false !== strpos( $src, '! in_array( $id, $builtin_ids, true )' ), 'an add-on cannot replace a built-in tab' );
t_ok( false !== strpos( $src, "apply_filters( 'bepluspb_admin_tab_meta', array() )" ), 'menu details filter exists' );
t_ok( strpos( $src, 'id="bepluspb-save-bar"' ) > strpos( $src, "do_action( 'bepluspb_admin_tab_panel'" ), 'the Save bar is outside every panel' );

// What an add-on may say about its page, with the real method.
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['meta'] = array();
function add_action() {}
function add_filter() {}
function apply_filters( $tag, $value ) { return $GLOBALS['meta']; }
require_once $root . '/includes/class-bepluspb-admin.php';
$menu_meta = new ReflectionMethod( 'BEPLUSPB_Admin', 'menu_meta' );
$menu_meta->setAccessible( true );
$tabs = array( 'dashboard' => 'Overview', 'images' => 'Images', 'extra' => 'Extra' );
$GLOBALS['meta'] = array( 'extra' => array( 'group' => 'care', 'icon' => 'mail', 'badge' => 'Pro', 'attach' => 'images', 'intro' => 'Hi' ), 'dashboard' => array( 'group' => 'care', 'attach' => 'images' ) );
$out = $menu_meta->invoke( null, $tabs );
t_ok( array( 'group' => 'care', 'icon' => 'mail', 'badge' => 'Pro', 'attach' => 'images', 'intro' => 'Hi' ) === $out['extra'], 'an added page chooses its group, icon, badge, host page and introduction' );
t_ok( 'start' === $out['dashboard']['group'] && '' === $out['dashboard']['attach'], 'a built-in page cannot be moved' );
$GLOBALS['meta'] = array( 'extra' => array( 'group' => 'nowhere', 'badge' => array( 'x' ), 'attach' => 'other' ) );
$out = $menu_meta->invoke( null, $tabs );
t_ok( 'insight' === $out['extra']['group'] && '' === $out['extra']['badge'] && '' === $out['extra']['attach'], 'unknown values fall back' );
$GLOBALS['meta'] = 'broken';
$out = $menu_meta->invoke( null, $tabs );
t_ok( 'insight' === $out['extra']['group'] && 'bolt' === $out['extra']['icon'], 'an add-on that says nothing still gets a menu item' );

$start = strpos( $src, 'function handle_dismiss_pro_tab' );
$body  = substr( $src, $start, strpos( $src, 'exit;', $start ) - $start );
$nonce = strpos( $body, 'check_admin_referer' );
$cap   = strpos( $body, 'current_user_can' );
t_ok( false !== $nonce && false !== $cap && $nonce < $cap, 'dismiss handler checks nonce before capability' );
t_ok( false !== strpos( file_get_contents( $root . '/uninstall.php' ), 'bepluspb_hide_pro_tab' ) && false !== strpos( file_get_contents( $root . '/uninstall.php' ), 'bepluspb_hide_pro_tip' ), 'uninstall removes both dismissals' );
t_ok( false === strpos( $src, 'bepluspb-ai-lock' ), 'no locked features are shown' );

echo "PASS: $n extension point assertions\n";
