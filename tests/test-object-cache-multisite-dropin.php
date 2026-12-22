<?php
/**
 * Object cache drop-in on a network: switch_to_blog() must not leak one site's data into another.
 * No backend needed: without the Redis extension or server the drop-in uses the same in-memory layer.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$dir = sys_get_temp_dir() . '/bepluspb-ocms-' . bin2hex( random_bytes( 4 ) );
mkdir( $dir );
file_put_contents( "$dir/.bepluspb_oc.php", "<?php exit; ?>\n" . json_encode( array( 'enabled' => true, 'driver' => 'redis', 'host' => '127.0.0.1', 'port' => 1, 'persistent' => false, 'global_groups' => array( 'site-options' ) ) ) );
register_shutdown_function( function () use ( $dir ) { unlink( "$dir/.bepluspb_oc.php" ); rmdir( $dir ); } );
define( 'WPINC', 'wp-includes' ); define( 'ABSPATH', $dir . '/' ); define( 'WP_CONTENT_DIR', $dir );
function is_multisite() { return true; }
$blog_id = 1; $n = 0;
function t_ok( $c, $m ) { ++$GLOBALS['n']; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
require dirname( __DIR__ ) . '/lib/object-cache.php';

foreach ( array( 'options', 'counts' ) as $group ) { // Persistent and non-persistent.
	wp_cache_switch_to_blog( 1 );
	wp_cache_set( 'alloptions', 'one', $group );
	wp_cache_switch_to_blog( 2 );
	t_ok( false === wp_cache_get( 'alloptions', $group ), "$group: another site's value is not found" );
	t_ok( true === wp_cache_add( 'alloptions', 'two', $group ), "$group: and does not block add()" );
	wp_cache_switch_to_blog( 1 );
	t_ok( 'one' === wp_cache_get( 'alloptions', $group ), "$group: the first site keeps its value" );
	wp_cache_delete( 'alloptions', $group );
	wp_cache_switch_to_blog( 2 );
	t_ok( 'two' === wp_cache_get( 'alloptions', $group ), "$group: delete is per site" );
	wp_cache_flush_group( $group );
	t_ok( false === wp_cache_get( 'alloptions', $group ), "$group: flush_group" );
}
foreach ( array( 'site-options', 'users' ) as $group ) {
	wp_cache_add_global_groups( $group );
	wp_cache_switch_to_blog( 1 );
	wp_cache_set( 'k', 'shared', $group );
	wp_cache_switch_to_blog( 2 );
	t_ok( 'shared' === wp_cache_get( 'k', $group ), "$group: global groups stay shared" );
}
echo "PASS: $n object cache drop-in multisite assertions\n";
