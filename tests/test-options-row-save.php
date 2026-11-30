<?php
/**
 * (1) bepluspb_save_options_row() merges defaults before saving, so a partial row never zeroes default-on options.
 * (2) The object-cache drop-in and config writer force 'users' / 'site-transient' to stay non-persistent.
 * (3) The drop-in sets connect/read timeouts on the backend.
 * Run: php -n tests/test-options-row-save.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

// ---- (1) the real helper, lifted from the bootstrap file -----------------------
$boot = file_get_contents( dirname( __DIR__ ) . '/beplus-performance-booster.php' );
t_ok( 1 === preg_match( '/function bepluspb_save_options_row\(.*?\n\}\n/s', $boot, $m ), 'helper exists in the bootstrap file' );
define( 'BEPLUSPB_OPTIONS_KEY', 'bepluspb_settings' );
$GLOBALS['written'] = null;
function bepluspb_default_options() { return array( 'auto_exclude' => 1, 'lazy_html_iframes' => 1, 'js_delay' => 0 ); }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function update_option( $k, $v ) { $GLOBALS['written'] = array( $k, $v ); return true; }
eval( $m[0] );
bepluspb_save_options_row( array( 'js_delay' => 1, 'custom' => 'keep' ) );
t_ok( 'bepluspb_settings' === $GLOBALS['written'][0], 'writes the settings option' );
t_ok( 1 === $GLOBALS['written'][1]['auto_exclude'] && 1 === $GLOBALS['written'][1]['lazy_html_iframes'], 'default-on options missing from the saved row stay on' );
t_ok( 1 === $GLOBALS['written'][1]['js_delay'] && 'keep' === $GLOBALS['written'][1]['custom'], 'saved values win over defaults, unknown keys kept' );
bepluspb_save_options_row( array( 'auto_exclude' => 0 ) );
t_ok( 0 === $GLOBALS['written'][1]['auto_exclude'], 'an explicit 0 is not overwritten by the default' );
bepluspb_save_options_row( 'garbage' );
t_ok( 1 === $GLOBALS['written'][1]['auto_exclude'], 'a non-array row falls back to the defaults' );

// No toggle handler may write the options row directly any more.
$src = file_get_contents( dirname( __DIR__ ) . '/includes/admin/trait-bepluspb-admin-actions.php' );
t_ok( false === strpos( $src, 'update_option( BEPLUSPB_OPTIONS_KEY' ), 'handlers save through bepluspb_save_options_row()' );
t_ok( 5 <= substr_count( $src, 'bepluspb_save_options_row(' ), 'all five handler writes use the helper' );

// ---- (2) plugin-side config writer ---------------------------------------------
define( 'ABSPATH', __DIR__ . '/' );
function sanitize_text_field( $s ) { return trim( (string) $s ); }
function __( $s ) { return $s; }
require dirname( __DIR__ ) . '/includes/class-bepluspb-object-cache.php';
$ref = new ReflectionMethod( 'BEPLUSPB_Object_Cache', 'config_from_options' );
$ref->setAccessible( true );
$cfg = $ref->invoke( null, array(
	'object_cache_enabled'               => 1,
	'object_cache_global_groups'         => "userlogins\nusers\nsite-transient\nsite-options",
	'object_cache_non_persistent_groups' => '',
) );
t_ok( array( 'userlogins', 'site-options' ) === $cfg['global_groups'], 'users / site-transient are removed from the global (persisted) list' );
t_ok( array( 'users', 'site-transient' ) === $cfg['non_persistent_groups'], 'an empty non-persistent box still gets users + site-transient' );
$cfg = $ref->invoke( null, array( 'object_cache_non_persistent_groups' => "comment\nusers" ) );
t_ok( array( 'comment', 'users', 'site-transient' ) === $cfg['non_persistent_groups'], 'merged without duplicates' );

// ---- (2b) the drop-in enforces it too (older config files on disk) -----------------
$dir = sys_get_temp_dir() . '/bpb-oc-' . bin2hex( random_bytes( 4 ) );
mkdir( $dir );
define( 'WP_CONTENT_DIR', $dir );
define( 'WPINC', 'wp-includes' );
function is_multisite() { return false; }
file_put_contents( $dir . '/.bepluspb_oc.php', "<?php exit; ?>\n" . json_encode( array(
	'enabled' => true, 'driver' => 'redis',
	'global_groups' => array( 'users', 'userlogins', 'site-transient' ),
	'non_persistent_groups' => array( 'comment' ),
) ) );
function bpb_load_dropin() { global $wp_object_cache; require dirname( __DIR__ ) . '/lib/object-cache.php'; return $wp_object_cache; }
$oc = bpb_load_dropin();
$get = function ( $prop ) use ( $oc ) { $r = new ReflectionProperty( $oc, $prop ); $r->setAccessible( true ); return $r->getValue( $oc ); };
t_ok( array( 'userlogins' ) === $get( 'global_groups' ), 'drop-in: object groups are not global/persisted' );
t_ok( array( 'comment', 'users', 'site-transient' ) === $get( 'non_persistent_groups' ), 'drop-in: users + site-transient forced non-persistent' );
unlink( $dir . '/.bepluspb_oc.php' );
rmdir( $dir );

// ---- (3) timeouts ------------------------------------------------------------
$dropin = file_get_contents( dirname( __DIR__ ) . '/lib/object-cache.php' );
t_ok( 1 === preg_match( '/pconnect\( \$host, \$port, self::CONNECT_TIMEOUT \)/', $dropin ), 'pconnect() has a timeout' );
t_ok( 1 === preg_match( '/[^p]connect\( \$host, \$port, self::CONNECT_TIMEOUT \)/', $dropin ), 'connect() has a timeout' );
t_ok( false !== strpos( $dropin, 'Redis::OPT_READ_TIMEOUT' ), 'Redis read timeout is set' );
t_ok( false !== strpos( $dropin, 'Memcached::OPT_CONNECT_TIMEOUT' ), 'Memcached connect timeout is set' );
t_ok( 1 === preg_match( '/const CONNECT_TIMEOUT = [0-9.]+;/', $dropin ) && (float) preg_replace( '/.*const CONNECT_TIMEOUT = ([0-9.]+);.*/s', '$1', $dropin ) <= 3.0, 'connect timeout is short (<= 3 s)' );

echo "OK ($n assertions)\n";
