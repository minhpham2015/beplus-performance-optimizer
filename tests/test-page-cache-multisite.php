<?php
/**
 * Page cache engine on a network: each site has its own config and pages, found by address before WordPress loads.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$root = dirname( __DIR__ );
$tmp  = sys_get_temp_dir() . '/bepluspb-pcms-test-' . bin2hex( random_bytes( 4 ) );
mkdir( $tmp . '/wp-content/.bepluspb_pc_sites', 0755, true );
define( 'ABSPATH', $tmp . '/' );
define( 'WP_CONTENT_DIR', $tmp . '/wp-content' );
define( 'MULTISITE', true );
require $root . '/lib/class-bepluspb-page-cache-engine.php';
$E = 'BEPLUSPB_Page_Cache_Engine';
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
function put( $file, $data ) { file_put_contents( $file, BEPLUSPB_Page_Cache_Engine::CONFIG_GUARD . json_encode( $data ) ); BEPLUSPB_Page_Cache_Engine::reset(); }
function site( $id, $host, $path, $over = array() ) {
	put( BEPLUSPB_Page_Cache_Engine::sites_dir() . "/$id.php", $over + array( 'enabled' => true, 'ttl' => 3600, 'hosts' => array( $host ), 'path' => $path ) );
	put( BEPLUSPB_Page_Cache_Engine::pointer_file( $host, $path ), array( 'site' => $id ) );
}
// As advanced-cache.php sees it: WordPress has already set $blog_id to 1, but knows no site yet.
$GLOBALS['blog_id'] = 1;
function visit( $host, $uri, $cookies = array() ) {
	$_SERVER = array( 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => $host, 'REQUEST_URI' => $uri );
	BEPLUSPB_Page_Cache_Engine::reset();
	return BEPLUSPB_Page_Cache_Engine::request_context( null, $cookies );
}
$base = $E::base_root();

t_ok( null === visit( 'net.test', '/' ), 'nothing configured => bypass' );
site( 1, 'net.test', '/', array( 'exclude_cookies' => array( 'member' ) ) );
site( 2, 'net.test', '/two/', array( 'ttl' => 7200 ) );
site( 3, 'three.test', '/' );

t_ok( "$base/site-1/net.test/about/index.html" === visit( 'net.test', '/about/' )['file'], 'main site has its own root' );
t_ok( "$base/site-2/net.test/two/about/index.html" === visit( 'net.test', '/two/about/' )['file'], 'subdirectory site: the longest path wins' );
t_ok( "$base/site-2/net.test/two/index.html" === visit( 'net.test', '/two' )['file'], 'subdirectory home without slash' );
t_ok( "$base/site-1/net.test/twofold/index.html" === visit( 'net.test', '/twofold/' )['file'], 'a path that only starts alike is the main site' );
t_ok( "$base/site-3/three.test/index.html" === visit( 'three.test', '/' )['file'], 'subdomain / mapped domain' );
t_ok( null === visit( 'evil.test', '/' ) && null === visit( '../x', '/' ), 'unknown or malformed Host => bypass' );
t_ok( null === visit( 'net.test', '/a/', array( 'member' => '1' ) ) && null !== visit( 'net.test', '/two/a/', array( 'member' => '1' ) ), 'exclusions of one site do not leak into another' );
visit( 'net.test', '/two/' );
t_ok( 7200 === $E::load_config()['ttl'], 'each site keeps its own lifetime' );

// Pointers are only hints.
put( $E::pointer_file( 'three.test', '/' ), array( 'site' => 1 ) );
t_ok( null === visit( 'three.test', '/' ), 'a pointer to a site that does not list the address is ignored' );
put( $E::pointer_file( 'three.test', '/' ), array( 'site' => '../../x' ) );
t_ok( null === visit( 'three.test', '/' ), 'a malformed pointer is ignored' );
file_put_contents( $E::pointer_file( 'three.test', '/' ), '{"site":3}' );
t_ok( null === visit( 'three.test', '/' ), 'a pointer without the exit guard is ignored' );
site( 3, 'three.test', '/' );

// Once WordPress knows the site, it decides (switch_to_blog() included), not the address.
$GLOBALS['current_blog'] = (object) array( 'blog_id' => 1 );
$html = str_repeat( 'x', 300 );
foreach ( array( 1 => array( 'net.test', '/a/' ), 2 => array( 'net.test', '/two/a/' ), 3 => array( 'three.test', '/a/' ) ) as $id => $where ) {
	$GLOBALS['blog_id'] = $id;
	t_ok( $E::store( visit( ...$where ), $html ), "site $id stores a page" );
}
$GLOBALS['blog_id'] = 2;
t_ok( 1 === $E::count_files()['files'], 'statistics are per site' );
$E::purge_all();
$left = fn( $id ) => $E::count_files( "$base/site-$id" )['files'];
t_ok( 0 === $left( 2 ) && 1 === $left( 1 ) && 1 === $left( 3 ), 'clearing one site keeps the others' );
$E::purge_network();
t_ok( 0 === $left( 1 ) + $left( 3 ), 'a network purge clears every site' );
t_ok( is_file( "$base/site-1/index.php" ), 'and keeps the protection files' );
$ids = $E::configured_sites(); sort( $ids );
t_ok( array( 1, 2, 3 ) === $ids, 'pointers are not counted as sites' );

// Upgrade from the shared layout.
put( WP_CONTENT_DIR . '/.bepluspb_pc.php', array( 'enabled' => true, 'hosts' => array( 'net.test' ) ) );
mkdir( "$base/net.test/old", 0755, true ); touch( "$base/net.test/old/index.html" );
$E::remove_shared_leftovers();
t_ok( ! is_dir( "$base/net.test" ) && ! is_file( WP_CONTENT_DIR . '/.bepluspb_pc.php' ) && is_dir( "$base/site-1" ), 'the old shared config and pages are removed' );

echo "PASS: $n page cache multisite assertions\n";
