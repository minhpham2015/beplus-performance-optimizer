<?php
/**
 * Add-on extension points of the settings page: tab filter, panel action and the dismissible MCP (Pro) notice.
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
t_ok( false !== strpos( file_get_contents( $root . '/assets/js/admin.js' ), 'data-no-save-bar' ), 'add-on tabs hide the Save bar' );

$start = strpos( $src, 'function handle_dismiss_pro_tab' );
$body  = substr( $src, $start, strpos( $src, 'exit;', $start ) - $start );
$nonce = strpos( $body, 'check_admin_referer' );
$cap   = strpos( $body, 'current_user_can' );
t_ok( false !== $nonce && false !== $cap && $nonce < $cap, 'dismiss handler checks nonce before capability' );
t_ok( false !== strpos( file_get_contents( $root . '/uninstall.php' ), 'bepluspb_hide_pro_tab' ), 'uninstall removes the dismissal' );
t_ok( false === strpos( $src, 'bepluspb-ai-lock' ), 'no locked features are shown' );

echo "PASS: $n extension point assertions\n";
