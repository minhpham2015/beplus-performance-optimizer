<?php
/**
 * Uninstall cache-folder cleanup, drop-in wp_cache_init() reuse and replace() of a cached false.
 * Run: php -n tests/test-uninstall-and-dropin-nits.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

// ---- uninstall: the real helper, lifted from uninstall.php ---------------------
$src = file_get_contents( dirname( __DIR__ ) . '/uninstall.php' );
t_ok( 1 === preg_match( '/function bepluspb_uninstall_cache_dir\(.*?\n\}\n/s', $src, $m ), 'cache dir helper exists' );
t_ok( 0 === preg_match( '/^\s*WP_Filesystem\(\)/m', $src ) && false === strpos( $src, '$wp_filesystem' ), 'uninstall no longer depends on WP_Filesystem()' );
t_ok( false !== strpos( $src, 'get_sites(' ) && false !== strpos( $src, 'switch_to_blog' ), 'multisite: every site is cleaned' );
function wp_delete_file( $f ) { unlink( $f ); }
eval( $m[0] );
$base = sys_get_temp_dir() . '/bpb-un-[x]-' . bin2hex( random_bytes( 3 ) ); // glob metacharacters in the path on purpose
$dir  = $base . '/bepluspb-cache/';
mkdir( $dir . 'fonts', 0777, true );
foreach ( array( 'a.css', 'b.js', 'ucss-tokens-abc123.txt', '.ucss-lock-1', '.ucss-Ab12', '.bepluspb-tmp-x', 'index.php', '.htaccess', 'fonts/0123456789abcdef.woff2', 'fonts/0123456789abcdef.css' ) as $f ) {
	file_put_contents( $dir . $f, 'x' );
}
bepluspb_uninstall_cache_dir( $dir );
t_ok( ! is_dir( $dir ), 'cache folder removed once only Beplus files were in it (token + lock files included)' );
mkdir( $dir, 0777, true );
file_put_contents( $dir . 'a.css', 'x' );
file_put_contents( $dir . 'keep.pdf', 'x' );
bepluspb_uninstall_cache_dir( $dir );
t_ok( is_file( $dir . 'keep.pdf' ) && ! is_file( $dir . 'a.css' ), 'foreign files are left alone, folder kept' );
unlink( $dir . 'keep.pdf' ); rmdir( $dir ); rmdir( $base );

// ---- drop-in ---------------------------------------------------------------------
define( 'ABSPATH', __DIR__ . '/' );
define( 'WPINC', 'wp-includes' );
$cdir = sys_get_temp_dir() . '/bpb-oc2-' . bin2hex( random_bytes( 4 ) );
mkdir( $cdir );
define( 'WP_CONTENT_DIR', $cdir );
function is_multisite() { return false; }
file_put_contents( $cdir . '/.bepluspb_oc.php', "<?php exit; ?>\n" . json_encode( array( 'enabled' => true, 'driver' => 'redis' ) ) );
require dirname( __DIR__ ) . '/lib/object-cache.php';
global $wp_object_cache;
$first = $wp_object_cache;
wp_cache_init(); // what core does right after loading the file
t_ok( $first === $wp_object_cache, 'a second wp_cache_init() reuses the instance' );
// No backend: everything lives in the per-request array.
wp_cache_set( 'k', false, 'g' );
t_ok( true === wp_cache_replace( 'k', 'v', 'g' ) && 'v' === wp_cache_get( 'k', 'g' ), 'replace() works on a cached false' );
t_ok( false === wp_cache_replace( 'missing', 'v', 'g' ), 'replace() still refuses a missing key' );
unlink( $cdir . '/.bepluspb_oc.php' ); rmdir( $cdir );

// ---- workflow messages/retention (source level) -------------------------------------
$wf = file_get_contents( dirname( __DIR__ ) . '/includes/class-bepluspb-dropin-workflow.php' );
t_ok( false === strpos( $wf, 'glob(' ) || 1 === preg_match( '/scandir, not glob/', $wf ), 'retain() does not use glob() on the backup path' );
t_ok( 1 === preg_match( '/empty\( \$b\[\'success\'\] \) \) \{ return \$this->fail\( isset\( \$b\[\'message\'\] \)/', $wf ), 'a failed backup reports its own message' );

echo "OK ($n assertions)\n";
