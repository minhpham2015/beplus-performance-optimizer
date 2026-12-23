<?php
/**
 * Settings page layout: tab labels, narrow-screen hooks, jump buttons.
 *
 * @package Performance_Optimizer_BePlus
 */

// phpcs:disable

require __DIR__ . '/helpers/admin-source.php';

$root   = dirname( __DIR__ );
$admin  = bepluspb_admin_source();
$js     = file_get_contents( $root . '/assets/js/admin.js' );
$css    = file_get_contents( $root . '/assets/css/admin.css' );
$failed = 0;

$check = function ( $ok, $what ) use ( &$failed ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
};

preg_match( '/\$tabs = array\((.*?)\n\t\t\);/s', $admin, $tabs );
$check( ! empty( $tabs[1] ) && ! preg_match( '/[^\x00-\x7F]/', $tabs[1] ), 'tab labels are plain text' );
$check( 3 === preg_match_all( '/<td[^>]*data-label=/', $admin ), 'the three value cells of a recommendation carry their column name' );
$check( false !== strpos( $css, 'content: attr( data-label )' ), 'the column names are shown on phones' );
$check( false !== strpos( $css, 'scroll-margin-top: 2000px' ), 'a tab link does not scroll the header away' );
$check( false !== strpos( $js, 'jump.textContent = title.textContent' ), 'jump buttons are built from text, never HTML' );
$check( false !== strpos( $admin, "'onThisPage'" ), 'the jump buttons have a translated label' );

exit( $failed ? 1 : 0 );
