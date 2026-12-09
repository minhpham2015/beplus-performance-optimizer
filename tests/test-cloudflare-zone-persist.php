<?php
/**
 * Test Connection must really store the zone it found. The Settings API runs sanitize_options() on every
 * update_option() of the option, and that function keeps the zone already in the database: the AJAX handler
 * therefore hands it the new zone for its own single save (otherwise "Purge Cloudflare Now" says
 * "No Cloudflare zone configured" right after a successful Test Connection).
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }
$root = dirname( __DIR__ ) . '/includes/';
$main = file_get_contents( $root . 'class-bepluspb-admin.php' );
$ajax = file_get_contents( $root . 'admin/trait-bepluspb-admin-ajax-cloudflare.php' );

// sanitize_options: the stored zone is the default, the one-shot override wins.
$p_default  = strpos( $main, "\$sanitized['cloudflare_zone_id']   = isset( \$existing_cf" );
$p_override = strpos( $main, 'if ( is_array( self::$cf_zone_override ) )' );
t_ok( false !== $p_default && false !== $p_override && $p_default < $p_override, 'the override is applied after the stored value' );
t_ok( false !== strpos( $main, "= self::\$cf_zone_override['id']" ) && false !== strpos( $main, "= self::\$cf_zone_override['name']" ), 'both id and name come from the override' );
t_ok( 1 === preg_match( '/private static \$cf_zone_override = null;/', $main ), 'the override is private and null by default' );

// The handler sets it right before the save and clears it right after.
$h_set    = strpos( $ajax, 'self::$cf_zone_override = array(' );
$h_update = strpos( $ajax, 'update_option( BEPLUSPB_OPTIONS_KEY, $opts );' );
$h_clear  = strpos( $ajax, 'self::$cf_zone_override = null;' );
t_ok( false !== $h_set && false !== $h_update && false !== $h_clear && $h_set < $h_update && $h_update < $h_clear, 'set, save, clear (in that order)' );
t_ok( 1 === substr_count( $ajax, 'self::$cf_zone_override = array(' ), 'only the Test Connection handler sets it' );
t_ok( false === strpos( $main, 'cf_zone_override = array(' ), 'the settings form can never set it' );

echo "OK ($n assertions)\n";
