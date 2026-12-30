<?php
/**
 * Standalone contract tests: every page of the settings screen has one
 * panel with its own content, and links to the tabs of older versions still work.
 *
 * Run: php -n tests/test-admin-pages.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable -- Standalone source contract test intentionally uses native file access and exception messages.

$root   = dirname( __DIR__ );
require_once __DIR__ . '/helpers/admin-source.php'; // phpcs:ignore
$admin  = bepluspb_admin_source();
$script = file_get_contents( $root . '/assets/js/admin.js' );

function assert_true( $cond, $message ) {
	if ( ! $cond ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
}

function assert_contains( $needle, $haystack, $message ) {
	if ( false === strpos( $haystack, $needle ) ) {
		throw new RuntimeException( 'FAIL: ' . $message . "\nMissing: " . $needle );
	}
}

function assert_not_contains( $needle, $haystack, $message ) {
	if ( false !== strpos( $haystack, $needle ) ) {
		throw new RuntimeException( 'FAIL: ' . $message . "\nUnexpected: " . $needle );
	}
}

function count_occurrences( $needle, $haystack ) {
	return substr_count( $haystack, $needle );
}

// ---------------------------------------------------------------------------
// 1. Page => what is drawn in it. Everything is defined and called exactly once, in its own panel.
// ---------------------------------------------------------------------------

$pages = array(
	'dashboard'    => array( 'render_section_dashboard' ),
	'page_cache'   => array( 'render_section_page_cache', 'render_card_browser_cache' ),
	'javascript'   => array( 'render_section_javascript' ),
	'css'          => array( 'render_section_css' ),
	'images'       => array( 'render_section_images' ),
	'fonts'        => array( 'render_section_fonts' ),
	'predictive'   => array( 'render_section_predictive_navigation', 'render_card_resource_hints' ),
	'cdn'          => array( 'render_section_cdn' ),
	'cloudflare'   => array( 'render_section_cloudflare' ),
	'object_cache' => array( 'render_section_object_cache' ),
	'cleanup'      => array( 'render_section_cleanup_all' ),
	'exclusions'   => array( 'render_section_exclusions' ),
	'status'       => array( 'render_section_status' ),
	'transfer'     => array( 'render_section_transfer' ),
	'ai_optimizer' => array( 'render_section_ai_optimizer' ),
);
preg_match( '/\$tabs = array\((.*?)\n\t\t\);/s', $admin, $tab_list );
foreach ( $pages as $id => $renderers ) {
	if ( 'ai_optimizer' !== $id ) { // Added separately: it can be hidden.
		assert_contains( "'{$id}'", $tab_list[1], "menu entry '{$id}'" );
	}
	$open = 'id="bepluspb-tab-' . $id . '"';
	assert_true( 1 === count_occurrences( $open, $admin ), "exactly one panel for '{$id}'" );
	assert_contains( $open . ' class="bepluspb-tab-panel" role="region" aria-labelledby="bepluspb-tab-btn-' . $id . '"', $admin, "the panel of '{$id}' is labelled by its menu button" );
	$start = strpos( $admin, $open );
	$end   = strpos( $admin, 'id="bepluspb-tab-', $start + 10 );
	$panel = substr( $admin, $start, $end - $start );
	foreach ( $renderers as $fn ) {
		assert_true( 1 === count_occurrences( "private static function {$fn}(", $admin ), "{$fn}() is defined exactly once" );
		assert_true( 1 === count_occurrences( "self::{$fn}(", $admin ), "{$fn}() is called exactly once" );
		assert_contains( "self::{$fn}(", $panel, "{$fn}() is drawn on the page '{$id}'" );
	}
}
assert_contains( 'id="bepluspb-tab-btn-<?php echo esc_attr( $id ); ?>"', $admin, 'menu buttons have a stable id' );

// Without JavaScript: the menu entries are links, and the stylesheet opens the page they name and shows the save button.
assert_contains( '<a href="#bepluspb-tab-<?php echo esc_attr( $id ); ?>"', $admin, 'a menu entry links to its page' );
$page_css = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/admin-settings.css' );
foreach ( array( '.no-js .bepluspb-tab-panel:is( :target', '.no-js .bepluspb-save-bar[hidden]', '.no-js .bepluspb-menu-list { display: flex; }' ) as $rule ) {
	assert_contains( $rule, $page_css, "without JavaScript: {$rule}" );
}

// ---------------------------------------------------------------------------
// 2. Every existing option field name/id of fonts/cdn/exclusions exists exactly once.
// ---------------------------------------------------------------------------

$field_names = array(
	'[font_preload]',
	'[cdn_enabled]',
	'[cdn_url]',
	'[cdn_file_types]',
	'[cdn_exclude]',
	'[cdn_webp_avif]',
	'[cache_exclude_pages]',
	'[cache_headers]',
);
foreach ( $field_names as $name ) {
	assert_true(
		1 === count_occurrences( $name, $admin ),
		"option field {$name} appears exactly once in the whole file (found " . count_occurrences( $name, $admin ) . ')'
	);
}

$field_ids = array(
	'id="bepluspb_font_preload"',
	'id="bepluspb_cdn_enabled"',
	'id="bepluspb_cdn_url"',
	'id="bepluspb_cdn_file_types"',
	'id="bepluspb_cdn_exclude"',
	'id="bepluspb_cdn_webp_avif"',
	'id="bepluspb_cache_exclude_pages"',
	'id="bepluspb_cache_headers"',
);
// The "Enable Cache for Logged-In Users" option and its "User-Based Exclusions" card were removed.
foreach ( array( '[cache_for_logged_in]', 'bepluspb_cache_for_logged_in', 'User-Based Exclusions', 'Enable Cache for Logged-In Users' ) as $gone ) {
	assert_true( 0 === count_occurrences( $gone, $admin ), "{$gone} no longer appears in the admin UI (found " . count_occurrences( $gone, $admin ) . ')' );
}
foreach ( $field_ids as $id ) {
	assert_true(
		1 === count_occurrences( $id, $admin ),
		"field {$id} appears exactly once (found " . count_occurrences( $id, $admin ) . ')'
	);
}

// ---------------------------------------------------------------------------
// 3. Save bar remains exactly once, outside every panel.
// ---------------------------------------------------------------------------

assert_true(
	1 === count_occurrences( 'id="bepluspb-save-bar"', $admin ),
	'save bar exists exactly once'
);

// ---------------------------------------------------------------------------
// 4. Tab ids of older versions (bookmarks, links in posts, the stored last tab) still open a page, on the client only.
// ---------------------------------------------------------------------------

assert_contains( "tabIdAliases = { cache_files: 'page_cache', advanced: 'exclusions' }", $script, 'old tab ids have a page' );
foreach ( array( 'cache_files', 'advanced' ) as $old ) {
	assert_not_contains( "\$tab_link( '{$old}'", $admin, "no internal link still uses '{$old}'" );
	assert_not_contains( '#bepluspb-tab-' . $old, $admin, "no address still uses '{$old}'" );
}
foreach ( array( 'location.href', 'location.replace', 'location.assign' ) as $redirect ) {
	assert_not_contains( $redirect, $script, "no {$redirect} redirect" );
}

echo "PASS: settings pages contract\n";
