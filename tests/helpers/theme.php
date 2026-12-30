<?php
/**
 * Theme stubs for tests that load BEPLUSPB_Critical_CSS: change $GLOBALS['theme_dirs'] = array( parent, child ) to switch.
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable
$GLOBALS['theme_dirs'] = $GLOBALS['theme_dirs'] ?? array( 't', 't' );
$GLOBALS['theme_root'] = 'https://ex.com/wp-content/themes';
function get_template() { return $GLOBALS['theme_dirs'][0]; }
function get_stylesheet() { return $GLOBALS['theme_dirs'][1]; }
function get_theme_root_uri() { return $GLOBALS['theme_root']; }
if ( ! function_exists( 'wp_parse_url' ) ) { function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); } }
class WP_Theme {
	private $dirs;
	public function __construct( $template, $stylesheet ) { $this->dirs = array( $template, $stylesheet ); }
	public function get_template() { return $this->dirs[0]; }
	public function get_stylesheet() { return $this->dirs[1]; }
}
