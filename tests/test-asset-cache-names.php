<?php
/**
 * Names of minified files: they follow the content of the source, not its modification time.
 * Run: php -n tests/test-asset-cache-names.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
define( 'ABSPATH', sys_get_temp_dir() . '/bepluspb-names-' . getmypid() . '/' );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' ); define( 'WP_CONTENT_URL', 'https://ex.com/wp-content' );
define( 'BEPLUSPB_CACHE_DIR', WP_CONTENT_DIR . '/cache/' );
mkdir( BEPLUSPB_CACHE_DIR, 0777, true );
function site_url() { return 'https://ex.com'; } function home_url() { return 'https://ex.com'; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', $p ); }
function wp_upload_dir() { return array( 'baseurl' => 'https://ex.com/wp-content', 'basedir' => WP_CONTENT_DIR ); }
function trailingslashit( $v ) { return rtrim( $v, '/\\' ) . '/'; } function untrailingslashit( $v ) { return rtrim( $v, '/\\' ); }
function sanitize_file_name( $n ) { return preg_replace( '/[^A-Za-z0-9._-]/', '-', $n ); }
function wp_delete_file( $f ) { return unlink( $f ); } function wp_mkdir_p( $p ) { return is_dir( $p ) || mkdir( $p, 0777, true ); } function wp_is_writable( $p ) { return is_writable( $p ); }
function get_transient( $k ) { return false; } function set_transient( ...$a ) { return true; } function delete_transient( $k ) { return true; }
function do_action( $h ) { if ( 'bepluspb_assets_cache_cleared' === $h ) { ++$GLOBALS['purges']; } } function apply_filters( $t, $v ) { return $v; }
require dirname( __DIR__ ) . '/includes/class-bepluspb-utils.php';
require dirname( __DIR__ ) . '/includes/class-bepluspb-minify.php';
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

// A theme that rewrites the same bytes on every page view must not change the name of the cached copy.
$asset = new ReflectionMethod( 'BEPLUSPB_Minify', 'cached_asset_url' );
$asset->setAccessible( true );
$src_file = ABSPATH . 'same-bytes.css';
$cached   = function ( $css, $age ) use ( $asset, $src_file ) {
	file_put_contents( $src_file, $css );
	touch( $src_file, time() - $age );
	return basename( (string) $asset->invoke( null, site_url() . '/same-bytes.css', 'theme-font', 'css' ) );
};
$GLOBALS['purges'] = 0;
$first = $cached( '.f { color: red; }', 500 );
t_ok( 1 === preg_match( '/^theme-font-[a-f0-9]{12}\.css$/', $first ) && file_exists( BEPLUSPB_CACHE_DIR . $first ), 'cached copy written: ' . $first );
t_ok( $first === $cached( '.f { color: red; }', 0 ) && $first === $cached( '.f { color: red; }', 90 ) && 0 === $GLOBALS['purges'], 'same content, new mtime: same name, page cache kept' );
$second = $cached( '.f { color: tan; }', 90 );
t_ok( $second !== $first && file_exists( BEPLUSPB_CACHE_DIR . $second ) && ! file_exists( BEPLUSPB_CACHE_DIR . $first ) && 1 === $GLOBALS['purges'], 'new content of the same size and mtime: new name, page cache purged' );
t_ok( $first === $cached( '.f { color: red; }', 90 ) && 2 === $GLOBALS['purges'], 'content put back: first name again, purged too' );
t_ok( false === BEPLUSPB_Minify::read_source( $src_file, md5( 'half a file' ) ) && '' === BEPLUSPB_Minify::source_hash( ABSPATH . 'missing.css' ), 'a file that changes while it is read is not cached' );
unlink( $src_file );

foreach ( glob( BEPLUSPB_CACHE_DIR . '{*,.[!.]*}', GLOB_BRACE ) as $f ) { unlink( $f ); }
rmdir( BEPLUSPB_CACHE_DIR ); rmdir( WP_CONTENT_DIR ); rmdir( ABSPATH );
echo "OK ($n assertions)\n";
