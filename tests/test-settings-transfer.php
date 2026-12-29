<?php
/**
 * Export, import and "defaults": no secret may reach the file, and nothing but the settings form is filled in.
 *
 * Run: php -n tests/test-settings-transfer.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable -- Standalone contract test.
$root = dirname( __DIR__ );
$n    = 0;
$ok   = function ( $c, $m ) use ( &$n ) { ++$n; if ( ! $c ) { fwrite( STDERR, "FAIL: $m\n" ); exit( 1 ); } };
require_once __DIR__ . '/helpers/admin-source.php';
$admin = bepluspb_admin_source();
$js    = file_get_contents( $root . '/assets/js/admin.js' );
$main  = file_get_contents( $root . '/beplus-performance-booster.php' );

$ok( 1 === preg_match( '#var ONE_SITE = /(.+)/;#', $js, $one ) && 1 === preg_match( '#var SECRETS = /(.+)/;#', $js, $secret ), 'both lists are there' );
$ok( 1 === preg_match( '/function bepluspb_default_options\(\) \{(.+?)\n\}/s', $main, $m ) && preg_match_all( "/^\t\t'([a-z0-9_]+)'\s*=>/m", $m[1], $keys ) > 80, 'the options are listed' );
$hidden = array_filter( $keys[1], fn( $k ) => 1 === preg_match( '/' . $one[1] . '/D', $k ) );
foreach ( $keys[1] as $key ) {
	if ( preg_match( '/token|password|secret|zone|_host$|api_key/', $key ) ) {
		$ok( in_array( $key, $hidden, true ), "$key is never exported or imported" );
	}
}
foreach ( array( 'safe_mode_admins_only', 'cdn_url', 'cdn_enabled', 'priority_images', 'font_preload' ) as $key ) {
	$ok( in_array( $key, $hidden, true ), "$key belongs to one site" );
}
foreach ( array( 'js_delay', 'page_cache_enabled', 'cdn_exclude', 'css_exclude' ) as $key ) {
	$ok( ! in_array( $key, $hidden, true ), "$key is exported" );
}
foreach ( array( 'cloudflare_api_token', 'object_cache_password' ) as $key ) {
	$ok( 1 === preg_match( '/' . $secret[1] . '/D', $key ), "defaults never empty $key" );
}
$ok( 2 === substr_count( $js, "el.type === 'password'" ), 'password fields are skipped by type as well, both ways' );
$ok( false !== strpos( $admin, "'defaults'       => bepluspb_default_options()," ), 'the browser gets the shipped defaults, not the stored options' );
$ok( false === strpos( $admin, '$_FILES' ) && false === strpos( $admin, 'bepluspb_import' ) && false === strpos( $admin, 'wp_handle_upload' ), 'no server code accepts a settings file' );
$a = strpos( $js, '// Defaults per page, export and import.' );
$b = strpos( $js, '// Confirm destructive purge forms', $a );
$part = substr( $js, $a, $b - $a );
$ok( false === strpos( $part, 'fetch(' ) && false === strpos( $part, '.submit(' ) && false === strpos( $part, 'innerHTML' ), 'it sends nothing, saves nothing by itself and prints the file only as text' );

// The page: outside the settings form (no option of its own, so no "defaults" button.
$form_end = strpos( $admin, '</form>', strpos( $admin, 'id="bepluspb-settings-form"' ) );
$page     = strpos( $admin, 'id="bepluspb-tab-transfer"' );
$ok( $page > $form_end, 'the page is outside the settings form' );
$ok( 1 === substr_count( $admin, 'id="bepluspb-transfer"' ), 'links to the former card in System status still have a target' );
$card = substr( $admin, strpos( $admin, 'function render_section_transfer(' ), 4500 );
foreach ( array( 'bepluspb-export', 'bepluspb-import', 'bepluspb-drop', 'bepluspb-import-result', 'bepluspb-transfer-status', 'bepluspb-import-list' ) as $id ) {
	$ok( 1 === substr_count( $admin, 'id="' . $id . '"' ) && false !== strpos( $card, 'id="' . $id . '"' ), "#$id is on the page, once" );
}
$ok( 1 === preg_match( '/<input type="file" id="bepluspb-import" accept="[^"]+">/', $card ), 'the file field has no name' );
foreach ( array( 'backup', 'transfer' ) as $word ) {
	$ok( 2 === preg_match_all( '/data-keywords="[^"]*' . $word . '/', $card ), "the search finds both parts with \"$word\"" );
}
foreach ( array( 'importDone', 'importNext', 'importNone', 'importSkipped', 'importOff', 'importBad', 'importBig', 'importNewer' ) as $text ) {
	$ok( false !== strpos( $admin, "'$text'" ) && false !== strpos( $part, "i18n.$text" ), "$text is passed and used" );
}
$ok( false !== strpos( $part, 'fieldChanged(el)' ), 'the result is compared with the saved values' );

echo "OK ($n assertions)\n";
