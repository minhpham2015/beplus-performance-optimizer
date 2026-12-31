<?php
/**
 * Settings page layout: tab labels, narrow-screen hooks, the save bar.
 *
 * @package Performance_Optimizer_BePlus
 */

// phpcs:disable

require __DIR__ . '/helpers/admin-source.php';

$root   = dirname( __DIR__ );
$admin  = bepluspb_admin_source();
$js     = file_get_contents( $root . '/assets/js/admin.js' );
$css    = file_get_contents( $root . '/assets/css/admin-settings.css' );
$failed = 0;

$check = function ( $ok, $what ) use ( &$failed ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
};

preg_match( '/\$tabs = array\((.*?)\n\t\t\);/s', $admin, $tabs );
$check( ! empty( $tabs[1] ) && ! preg_match( '/[^\x00-\x7F]/', $tabs[1] ), 'tab labels are plain text' );
$check( 6 === preg_match_all( '/<td[^>]*data-label=/', $admin ), 'the three value cells of a recommendation and of an exclusion rule carry their column name (stacked on phones)' );
$check( false !== strpos( $css, 'content: attr( data-label )' ), 'the column names are shown on phones' );
$check( false !== strpos( $css, 'scroll-margin-top: 2000px' ), 'a tab link does not scroll the header away' );
$check( false === strpos( $js, 'innerHTML' ), 'the script never writes HTML' );
$check( 1 === preg_match( '/id="bepluspb-save-bar"[^>]*hidden/', $admin ) && false !== strpos( $admin, 'type="submit" form="bepluspb-settings-form"' ), 'the Save bar starts hidden and submits the settings form' );
$check( 1 === substr_count( $admin, 'id="bepluspb-settings-form"' ), 'one settings form' );
$check( false !== strpos( $admin, "'oneChange'" ) && false !== strpos( $admin, "'manyChanges'" ), 'the number of changes is translated' );
$check( 1 === preg_match( '/<div class="bepluspb-search"[^>]*hidden>.*?<\/div>/s', $admin, $found ) && false === strpos( $found[0], 'name=' ), 'the settings search needs JavaScript and is never saved' );
$check( false !== strpos( $js, "copy.querySelectorAll('textarea, script" ), 'the search does not index what was typed into a field' );
$check( false !== strpos( $js, 'beforeunload' ), 'leaving with unsaved changes warns' );
$check( false !== strpos( $js, "box.appendChild(marker)" ) && false !== strpos( $js, "'.bepluspb-notice, .settings-error'" ), 'notices of other plugins take one line, ours and "Settings saved" stay visible' );
$check( 2 === preg_match_all( '/class="notice notice-[^>]*bepluspb-notice"/', $admin ), 'both notices of this plugin carry the class that keeps them visible' );
$check( false === strpos( file_get_contents( $root . '/assets/css/admin.css' ), 'bepluspb-settings-wrap' ), 'the stylesheet every admin page loads has no settings page rules' );

exit( $failed ? 1 : 0 );
