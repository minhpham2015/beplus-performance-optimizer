<?php
/**
 * Dashboard Cache Actions UI contract tests.
 *
 * @package Beplus_Performance_Booster
 */

$root = dirname( __DIR__ );
require_once __DIR__ . '/helpers/admin-source.php'; // phpcs:ignore
$admin = bepluspb_admin_source(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- standalone CLI test harness (php -n, no WordPress loaded); reads this plugin's own local source file, not a remote URL, so wp_remote_get() is not applicable.
$css   = file_get_contents( $root . '/assets/css/admin-settings.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- standalone CLI test harness (php -n, no WordPress loaded); reads this plugin's own local source file, not a remote URL, so wp_remote_get() is not applicable.

$dashboard_start = strpos( $admin, 'id="bepluspb-cache-actions"' );
$dashboard_end   = strpos( $admin, '<!-- Recommended Settings v2 -->', $dashboard_start );
$dashboard       = substr( $admin, $dashboard_start, $dashboard_end - $dashboard_start );

$header_start = strpos( $admin, 'function render_header' );
$header       = substr( $admin, $header_start, strpos( $admin, 'function render_menu' ) - $header_start );

$checks = array(
	'two named sections'         => 2 === substr_count( $dashboard, 'class="bepluspb-cache-action-section' ),
	'sections labelled'          => strpos( $dashboard, 'aria-label="<?php esc_attr_e( \'Generated cache statistics\'' ) !== false
		&& strpos( $dashboard, 'aria-labelledby="bepluspb-object-cache-title"' ) !== false
		&& strpos( $dashboard, '<h3 id="bepluspb-object-cache-title">' ) !== false,
	'stats semantically grouped' => strpos( $dashboard, '<dl class="bepluspb-cache-metrics">' ) !== false
		&& strpos( $dashboard, 'class="bepluspb-cache-metric"><dt>' ) !== false,
	'truthful scope'             => strpos( $dashboard, 'It does not touch the object cache' ) !== false,
	'object status semantics'    => strpos( $admin, 'bepluspb-object-cache-status' ) !== false
		&& strpos( $admin, 'role="status"' ) !== false
		&& strpos( $admin, "'Available'" ) !== false
		&& strpos( $admin, "'Unavailable'" ) !== false,
	'object settings link'       => strpos( $admin, 'bepluspb-object-cache-settings-link' ) !== false,
	'action rows wrap'           => 1 === preg_match( '/\.bepluspb-cache-action-row \{[^}]*flex-wrap: wrap/', $css ),
	'touch targets on phones'    => strpos( $css, '@media ( max-width: 782px )' ) !== false
		&& strpos( $css, 'min-height: 44px' ) !== false
		&& strpos( $css, 'overflow-wrap: anywhere' ) !== false,
	'one clear button, by POST'  => 1 === substr_count( $admin, 'id="bepluspb-clear-cache-btn"' )
		&& strpos( $header, 'id="bepluspb-clear-cache-btn"' ) !== false
		&& strpos( $header, '<form method="post"' ) !== false
		&& strpos( $header, "wp_nonce_field( 'bepluspb_purge_all_cache'" ) !== false,
	'handlers unchanged'         => strpos( $admin, 'admin_post_bepluspb_purge_all_cache' ) !== false
		&& strpos( $admin, 'admin_post_bepluspb_purge_object_cache' ) !== false
		&& strpos( $header, 'value="bepluspb_purge_all_cache"' ) !== false
		&& strpos( $admin, 'value="bepluspb_purge_object_cache"' ) !== false,
);

$failed = array_keys(
	array_filter(
		$checks,
		static function ( $ok ) {
			return ! $ok;
		}
	)
);
if ( $failed ) {
	fwrite( STDERR, 'FAIL: ' . implode( ', ', $failed ) . PHP_EOL ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- standalone CLI test reports assertion failures to STDERR; WP_Filesystem is unavailable under php -n.
	exit( 1 );
}
echo 'PASS: ' . count( $checks ) . " dashboard cache action UI contracts\n";
