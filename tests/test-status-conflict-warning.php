<?php
/**
 * Status tab: the "Another caching/minification plugin is active" warning must only list
 * real caching/minification plugins ('warn'), never page builders ('info', e.g. Elementor).
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/admin-source.php';
$src = bepluspb_admin_source();

$n = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

// Elementor stays in the plugin table as an 'info' entry.
t_ok( (bool) preg_match( "#'elementor/elementor\.php'\s*=>\s*array\(\s*'type'\s*=>\s*'info'#", $src ), 'Elementor is an info entry' );
t_ok( (bool) preg_match( "#'wp-rocket/wp-rocket\.php'\s*=>\s*array\(\s*'type'\s*=>\s*'warn'#", $src ), 'WP Rocket is a warn entry' );

// The warning is built from 'warn' entries only.
$pos = strpos( $src, "'Another caching/minification plugin is active'" );
t_ok( false !== $pos, 'warning exists' );
$before = substr( $src, max( 0, $pos - 700 ), 700 );
t_ok( false !== strpos( $before, "'warn' === \$data['type']" ), 'warning filters on type warn' );
t_ok( false === strpos( $before, 'if ( ! empty( $flagged_plugins ) )' ), 'warning no longer keyed on every flagged plugin' );

echo "OK ($n assertions)\n";
