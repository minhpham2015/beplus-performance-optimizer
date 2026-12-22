<?php
/**
 * The Object Cache of a network belongs to the main site and to network administrators.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', sys_get_temp_dir() . '/' );
$root = dirname( __DIR__ );
$s    = array( 'multi' => true, 'net' => true, 'main' => true, 'cap' => true );
function is_multisite() { return $GLOBALS['s']['multi']; }
function is_main_network() { return $GLOBALS['s']['net']; }
function is_main_site() { return $GLOBALS['s']['main']; }
function current_user_can( $c ) { return 'manage_network_options' === $c && $GLOBALS['s']['cap']; }
function t_ok( $c, $m ) { static $n = 0; if ( null === $c ) { return $n; } ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
require $root . '/includes/class-bepluspb-object-cache.php';
$managed = function ( $over = array() ) { $GLOBALS['s'] = $over + array( 'multi' => true, 'net' => true, 'main' => true, 'cap' => true ); return BEPLUSPB_Object_Cache::is_managed_here(); };

t_ok( $managed(), 'network administrator on the main site' );
t_ok( ! $managed( array( 'cap' => false ) ), 'administrator of the main site without network rights' );
t_ok( ! $managed( array( 'main' => false ) ), 'network administrator on another site: its settings are not the ones in use' );
t_ok( ! $managed( array( 'net' => false ) ), 'main site of a second network' );
t_ok( $managed( array( 'multi' => false, 'cap' => false ) ), 'single site: unchanged (WP-CLI and cron have no user)' );

// Every way to reach the shared files is gated.
require __DIR__ . '/helpers/admin-source.php';
$src = bepluspb_admin_source();
preg_match_all( '/function (handle_ajax_(?:test|install|remove)_oc|authorize_dropin_action|handle_purge_object_cache|render_section_object_cache|render_object_cache_purge_control|maybe_show_object_cache_warning)\(.*?\n\t\}/s', $src, $m );
t_ok( 8 === count( $m[0] ), 'all entry points found' );
foreach ( $m[0] as $i => $body ) { t_ok( false !== strpos( $body, 'is_managed_here()' ), $m[1][ $i ] . ' checks is_managed_here()' ); }
t_ok( preg_match( '/if \( BEPLUSPB_Object_Cache::is_managed_here\(\) \) \{.*?write_config\(.*?\} else \{/s', $src ), 'saving settings writes the config only where it is managed' );
t_ok( is_file( $root . '/lib/object-cache.php' ) && false !== strpos( $src, "dirname( __DIR__, 2 ) . '/lib/object-cache.php'" ), 'the replace workflow finds the bundled drop-in' );
echo 'PASS: ' . t_ok( null, '' ) . " object cache multisite assertions\n";
