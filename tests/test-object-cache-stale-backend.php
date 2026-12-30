<?php
/**
 * Keys left in Redis from before a change must never be served: the drop-in was removed and installed again,
 * or Redis could not be reached while the database changed. Every step runs in its own PHP process, like a request.
 * Skips (exit 0) when redis-server or phpredis is missing.
 * Run: php tests/test-object-cache-stale-backend.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$root = dirname( __DIR__ );
function t_ok( $c, $m ) { if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

if ( isset( $argv[1] ) && 'request' === $argv[1] ) {
	list( , , $dir, $port, $op ) = $argv;
	define( 'WPINC', 'wp-includes' ); define( 'ABSPATH', '/tmp/x/' ); define( 'WP_CONTENT_DIR', $dir );
	function is_multisite() { return false; }
	file_put_contents( "$dir/.bepluspb_oc.php", "<?php exit; ?>\n" . json_encode( array( 'enabled' => true, 'driver' => 'redis', 'host' => '127.0.0.1', 'port' => (int) $port, 'persistent' => false, 'non_persistent_groups' => array( 'plugins' ) ) ) );
	require $root . '/lib/object-cache.php';
	switch ( $op ) {
		case 'read': // What core does: read, and on a miss load from the database and add.
			$v = wp_cache_get( 'alloptions', 'options' );
			if ( false === $v ) { $v = file_get_contents( "$dir/db" ); wp_cache_add( 'alloptions', $v, 'options' ); }
			echo $v; break;
		case 'set': file_put_contents( "$dir/db", $argv[5] ); wp_cache_set( 'alloptions', $argv[5], 'options' ); break;
		case 'delete': file_put_contents( "$dir/db", $argv[5] ); wp_cache_delete( 'alloptions', 'options' ); break;
		case 'delete_multiple': file_put_contents( "$dir/db", $argv[5] ); wp_cache_delete_multiple( array( 'alloptions' ), 'options' ); break;
		case 'flush': file_put_contents( "$dir/db", $argv[5] ); wp_cache_flush(); break;
		case 'flush_group': file_put_contents( "$dir/db", $argv[5] ); wp_cache_flush_group( 'options' ); break;
		case 'harmless': wp_cache_add( 'a', 1, 'x' ); wp_cache_set( 'b', 1, 'plugins' ); wp_cache_delete( 'b', 'plugins' ); wp_cache_get( 'c' ); break;
		case 'lost': // Redis goes away in the middle of the request.
			wp_cache_get( 'alloptions', 'options' );
			
			$c = new ReflectionProperty( 'WP_Object_Cache', 'client' ); $c->setAccessible( true );
			$c->setValue( $wp_object_cache, new class { public function __call( $n, $a ) { throw new RedisException( 'gone' ); } } );
			file_put_contents( "$dir/db", $argv[5] ); wp_cache_set( 'alloptions', $argv[5], 'options' ); break;
	}
	exit;
}

$bin = trim( (string) shell_exec( 'command -v redis-server 2>/dev/null' ) );
if ( '' === $bin || ! class_exists( 'Redis' ) ) { echo "SKIP: redis-server/phpredis not available\n"; exit( 0 ); }
$port = 30000 + random_int( 0, 9000 );
$dir  = sys_get_temp_dir() . '/bepluspb-stale-' . bin2hex( random_bytes( 4 ) );
mkdir( $dir );
exec( escapeshellarg( $bin ) . ' --port ' . $port . ' --save "" --daemonize yes --dir ' . escapeshellarg( $dir ) . ' >/dev/null 2>&1' );
register_shutdown_function( function () use ( $port, $dir ) { exec( 'redis-cli -p ' . (int) $port . ' shutdown nosave >/dev/null 2>&1; rm -rf ' . escapeshellarg( $dir ) ); } );
$probe = new Redis(); $up = false;
for ( $i = 0; $i < 30 && ! $up; $i++ ) { try { $up = @$probe->connect( '127.0.0.1', $port ); } catch ( Exception $e ) { usleep( 100000 ); } }
if ( ! $up ) { echo "SKIP: could not start redis-server\n"; exit( 0 ); }

$marker  = "$dir/.bepluspb_oc_stale";
$request = function ( $op, $value = '', $down = false ) use ( $dir, $port ) {
	return shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' request ' . escapeshellarg( $dir ) . ' ' . ( $down ? 1 : $port ) . " $op " . escapeshellarg( $value ) . ' 2>&1' );
};
$there = function () use ( $marker ) { clearstatcache(); return is_file( $marker ); };

// Normal use never creates the file, and a value of another program on the same Redis is left alone.
$probe->set( 'other-app:key', 'keep' );
$request( 'set', 'old' );
t_ok( 'old' === $request( 'read' ) && ! $there(), 'normal use' );

// The drop-in was not in use while the database changed; installing it writes the file.
file_put_contents( "$dir/db", 'new' );
t_ok( 'old' === $request( 'read' ), 'without the file the old value is served (the bug this guards against)' );
touch( $marker );
t_ok( 'new' === $request( 'read' ) && ! $there(), 'installed again: old keys are flushed first, once' );
t_ok( 'keep' === $probe->get( 'other-app:key' ), 'only keys of this site are flushed' );

// Redis cannot be reached while something changes, then it is back with its old keys.
foreach ( array( 'set', 'delete', 'delete_multiple', 'flush', 'flush_group' ) as $op ) {
	$request( 'set', 'old' );
	$request( $op, "new-$op", true );
	t_ok( $there(), "$op while Redis is down is remembered" );
	t_ok( "new-$op" === $request( 'read', '', true ) && $there(), "$op: Redis still down" );
	t_ok( "new-$op" === $request( 'read' ) && ! $there(), "$op: Redis is back, no old value" );
	t_ok( "new-$op" === $request( 'read' ), "$op: and cached again" );
}
$request( 'harmless', '', true );
t_ok( ! $there(), 'reading, filling a gap and non-persistent groups do not cost a flush' );

$request( 'set', 'old' );
$request( 'lost', 'new-lost' );
t_ok( $there() && 'new-lost' === $request( 'read' ) && ! $there(), 'Redis lost in the middle of a request' );

// The file cannot be removed: work without Redis rather than serve old values.
if ( is_dir( $marker ) || ! function_exists( 'posix_getuid' ) || 0 !== posix_getuid() ) {
	$request( 'set', 'old' ); touch( $marker ); file_put_contents( "$dir/db", 'new' ); chmod( $dir, 0555 );
	$v = $request( 'read' ); chmod( $dir, 0755 );
	t_ok( 'new' === $v, 'a file that cannot be removed' );
	@unlink( $marker );
}

// --- the plugin writes the file ---------------------------------------------
define( 'ABSPATH', '/tmp/x/' ); define( 'WP_CONTENT_DIR', $dir ); define( 'BEPLUSPB_PLUGIN_DIR', $root . '/' );
function __( $t ) { return $t; }
function sanitize_text_field( $t ) { return $t; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function wp_delete_file( $f ) { @unlink( $f ); }
function wp_is_writable( $f ) { return is_writable( $f ); }
require $root . '/includes/class-bepluspb-object-cache.php';
$OC = 'BEPLUSPB_Object_Cache';
$OC::set_filesystem_hooks( array( 'runtime_compatible' => function () { return true; } ) );
@unlink( "$dir/.bepluspb_oc.php" );
$on = array( 'object_cache_enabled' => 1, 'object_cache_port' => $port );
t_ok( $OC::write_config( $on ) && ! $there(), 'settings saved without the drop-in: nothing to flush' );
$r = $OC::install_with_config( $on );
t_ok( ! empty( $r['success'] ) && $there(), 'install asks for a flush: ' . json_encode( $r ) );
unlink( $marker );
t_ok( $OC::write_config( $on ) && ! $there(), 'saving the same settings again does not' );
t_ok( $OC::write_config( array( 'object_cache_enabled' => 0 ) + $on ) && $there(), 'switching it off does' );
unlink( $marker );
t_ok( $OC::write_config( $on ) && $there(), 'and so does switching it on again' );
t_ok( $OC::delete_config() && ! $there(), 'uninstall removes the file' );
$name = "'/.bepluspb_oc_stale'";
foreach ( array( 'lib/object-cache.php', 'includes/class-bepluspb-object-cache.php', 'includes/class-bepluspb-dropin-workflow.php' ) as $f ) {
	t_ok( false !== strpos( file_get_contents( "$root/$f" ), $name ), "same file name in $f" );
}
echo "PASS\n";
