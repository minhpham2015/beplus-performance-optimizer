<?php
/**
 * Standalone contract tests for the Predictive Navigation admin UI.
 *
 * Run: php -n tests/test-predictive-navigation-admin-ui.php
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable -- Standalone source contract test intentionally uses native file access and exception messages.

$root   = dirname( __DIR__ );
require_once __DIR__ . '/helpers/admin-source.php'; // phpcs:ignore
$admin  = bepluspb_admin_source();
$css    = file_get_contents( $root . '/assets/css/admin-settings.css' );
$script = file_get_contents( $root . '/assets/js/admin.js' );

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

// Semantic, accessible enable control and explicit progressive state.
assert_contains( 'id="bepluspb-predictive-enabled"', $admin, 'master toggle has a stable id' );
assert_contains( 'aria-describedby="bepluspb-predictive-toggle-help"', $admin, 'toggle has accessible help (the native checkbox exposes its state)' );
assert_contains( 'data-bpb-requires="bepluspb-predictive-enabled" data-bpb-hint=', $admin, 'the dependent settings say in words that they need the switch' );

// Mode selection uses native keyboard-accessible radios with preserved values.
assert_contains( '<fieldset class="bepluspb-predictive-mode-fieldset"', $admin, 'mode group is a fieldset' );
assert_contains( '<legend class="screen-reader-text">', $admin, 'mode group has a legend' );
assert_not_contains( '<select id="bepluspb-predictive-mode"', $admin, 'legacy mode select is removed' );
assert_contains( "'safe'     => array(", $admin, 'safe option value is preserved' );
assert_contains( "'balanced' => array(", $admin, 'balanced option value is preserved' );
assert_contains( "'fast'     => array(", $admin, 'fast option value is preserved' );
assert_contains( 'value="<?php echo esc_attr( $value ); ?>"', $admin, 'radio value is escaped from the fixed mode keys' );
assert_contains( "esc_html_e( 'Recommended', 'beplus-performance-booster' )", $admin, 'Safe mode has a recommended badge' );
assert_contains( 'Server load:', $admin, 'mode cards describe their cost' );

// The exclusions say what is protected anyway.
assert_contains( 'login and admin pages are always left out', $admin, 'exclusion help names the protected pages' );
assert_contains( '<code>/members/*</code>', $admin, 'exclusion help includes an example' );
assert_contains( 'No visitor data leaves your site.', $admin, 'the privacy note exists' );
assert_contains( 'test forms, checkout and analytics first', $admin, 'the Fast mode warning exists' );

// CSS covers interaction, responsive layout, disabled state, and reduced motion.
assert_contains( ':is( a, button, summary, input, select, textarea ):focus-visible', $css, 'radios have focus-visible styling' );
assert_contains( '.bepluspb-choice:has( input:checked )', $css, 'the chosen mode is highlighted' );
assert_contains( '.bepluspb-dep-off .bepluspb-form-row-field', $css, 'disabled controls are visually distinct' );
assert_contains( '@media ( max-width: 782px )', $css, 'mobile breakpoint is present' );
assert_contains( '.bepluspb-choices { display: grid; grid-template-columns: repeat( auto-fit', $css, 'mode grid has responsive rules' );
assert_contains( '.bepluspb-form-row-field:has( > .bepluspb-predictive-mode-fieldset ) { max-width: none; }', $css, 'the three modes get the whole width of the card, so they stay in one line' );
assert_contains( '@media ( prefers-reduced-motion: reduce )', $css, 'reduced motion is respected' );

// Progressive enhancement is external and updates disabled/ARIA state.
assert_contains( "'[data-bpb-requires]'", $script, 'external admin script owns the dependent state' );

// No new remote assets or telemetry in the UI implementation.
assert_not_contains( 'fonts.googleapis.com', $css, 'no external font is used' );
assert_not_contains( 'dataLayer', $script, 'no telemetry hook is added' );

echo "PASS: Predictive Navigation admin UI contract\n";
