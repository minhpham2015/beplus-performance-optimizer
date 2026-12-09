<?php
/**
 * The Cloudflare tab's inline script: no leftover reference to an undeclared callback (it threw a
 * ReferenceError after every successful request, shown as "Request failed"), and cfAjax() returns its promise.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
require_once __DIR__ . '/helpers/admin-source.php';
$src = bepluspb_admin_source();
$n   = 0;
function t_ok( $c, $m ) { global $n; ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } }

$start = strpos( $src, 'function cfAjax(' );
t_ok( false !== $start, 'cfAjax exists' );
$fn = substr( $src, $start, 3200 );
t_ok( false === strpos( $fn, 'onSuccess' ), 'cfAjax does not use an undeclared onSuccess' );
t_ok( 1 === preg_match( '/return fetch\(/', $fn ), 'cfAjax returns its fetch promise (the Test Connection button chains on it)' );
t_ok( false !== strpos( $fn, 'JSON.parse(' ) && false !== strpos( $fn, "'HTTP '" ), 'a non-JSON answer reports the HTTP status' );
echo "OK ($n assertions)\n";
