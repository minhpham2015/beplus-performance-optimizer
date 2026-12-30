<?php
/**
 * Critical CSS: the CSS an above-the-fold render needs, stored per page type.
 *
 * With Non-Render-Blocking CSS the full stylesheets load after the first paint; the critical
 * CSS printed in the <head> is what draws the page meanwhile. This class owns the data only:
 * which page type the current request is, what is stored for it, and what may be stored. It
 * never fetches anything. The CSS comes from the administrator (typed in, or generated in the
 * administrator's browser by assets/js/critical-css-generator.js) and is cleaned before it is
 * stored AND is printed as inert text inside a <style> element.
 *
 * Storage: one non-autoloaded option (`bepluspb_critical_css`): key => { css, bytes, updated, source, theme }.
 * It is user data, so purging the CSS/JS cache or switching the theme never removes it.
 *
 * An entry made for another theme is kept but not used (theme_state()): it would draw the page with
 * the wrong rules while the real stylesheets are deferred, a flash of unstyled content. Such a page
 * loads its stylesheets normally, and the entry works again when its theme is back.
 *
 * Keys are page types, not URLs, so one entry serves every page of that type and every language:
 * `front`, `blog`, `single-{post type}`, `archive`, `search`, `other`, or `default` (the fallback
 * for any type without its own entry). Right-to-left sites get their own set (`…:rtl`): the RTL
 * stylesheet differs from the LTR one.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_Critical_CSS
 */
class BEPLUSPB_Critical_CSS {

	/** Option holding every entry. */
	const OPTION = 'bepluspb_critical_css';

	/** Largest CSS accepted per entry (bytes). Critical CSS is normally 10-40 KB; page-builder sites (Elementor) reach 150-200 KB. */
	const MAX_BYTES = 250000;

	/** Most entries stored. */
	const MAX_ENTRIES = 40;

	/** Valid keys. */
	const KEY_PATTERN = '/^(?:default|front|blog|search|archive|other|single-[a-z0-9_-]{1,40})(?::rtl)?$/D';

	/** Shape of theme_id(): two URL-encoded folder names. */
	const THEME_PATTERN = '/^[A-Za-z0-9._~%-]{1,255}\|[A-Za-z0-9._~%-]{1,255}$/D';

	/**
	 * Per-request copy of the stored entries (null = not loaded).
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Register the hook that must exist wherever a theme can be switched (wp-admin, WP-CLI, REST).
	 */
	public static function register_core_hooks() {
		add_action( 'switch_theme', array( __CLASS__, 'on_switch_theme' ), 10, 3 );
	}

	/**
	 * Forget the per-request copy.
	 */
	public static function reset() {
		self::$cache = null;
	}

	/**
	 * Whether $key is an allowed entry key.
	 *
	 * @param  mixed $key Candidate.
	 * @return bool
	 */
	public static function is_valid_key( $key ) {
		return is_string( $key ) && 1 === preg_match( self::KEY_PATTERN, $key );
	}

	/**
	 * Page-type key of the request being rendered.
	 *
	 * @return string
	 */
	public static function current_key() {
		$dir = is_rtl() ? ':rtl' : '';
		if ( is_front_page() ) {
			$type = 'front';
		} elseif ( is_home() ) {
			$type = 'blog';
		} elseif ( is_singular() ) {
			$type = 'single-' . substr( sanitize_key( (string) get_post_type() ), 0, 40 );
		} elseif ( is_search() ) {
			$type = 'search';
		} elseif ( is_archive() ) {
			$type = 'archive';
		} else {
			$type = 'other';
		}
		$key = $type . $dir;
		return self::is_valid_key( $key ) ? $key : 'other' . $dir;
	}

	/**
	 * Human-readable name of a key.
	 *
	 * @param  string $key Entry key.
	 * @return string
	 */
	public static function key_label( $key ) {
		$rtl  = ' (RTL)';
		$base = preg_replace( '/:rtl$/', '', (string) $key );
		$map  = array(
			'default' => __( 'Default (every page type without its own entry)', 'beplus-performance-booster' ),
			'front'   => __( 'Front page', 'beplus-performance-booster' ),
			'blog'    => __( 'Blog index', 'beplus-performance-booster' ),
			'search'  => __( 'Search results', 'beplus-performance-booster' ),
			'archive' => __( 'Archives (category, tag, taxonomy, date, author)', 'beplus-performance-booster' ),
			'other'   => __( 'Other pages', 'beplus-performance-booster' ),
		);
		if ( isset( $map[ $base ] ) ) {
			$label = $map[ $base ];
		} elseif ( 0 === strpos( $base, 'single-' ) ) {
			/* translators: %s: post type name. */
			$label = sprintf( __( 'Single: %s', 'beplus-performance-booster' ), substr( $base, 7 ) );
		} else {
			$label = $base;
		}
		return $label . ( ':rtl' === substr( (string) $key, -4 ) ? $rtl : '' );
	}

	/**
	 * Every stored entry (validated shape).
	 *
	 * @return array key => { css, bytes, updated, source, theme } (theme: '' = saved before 2.0.0)
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$stored      = get_option( self::OPTION, array() );
		self::$cache = array();
		if ( ! is_array( $stored ) ) {
			return self::$cache;
		}
		foreach ( $stored as $key => $entry ) {
			// sanitize_css() never lets a "<" through: one here means the option was edited behind our back.
			if ( self::is_valid_key( $key ) && is_array( $entry ) && isset( $entry['css'] ) && is_string( $entry['css'] ) && '' !== $entry['css'] && false === strpos( $entry['css'], '<' ) ) {
				self::$cache[ $key ] = array(
					'css'     => $entry['css'],
					'bytes'   => strlen( $entry['css'] ),
					'updated' => isset( $entry['updated'] ) ? (int) $entry['updated'] : 0,
					'source'  => isset( $entry['source'] ) && 'generated' === $entry['source'] ? 'generated' : 'manual',
					'theme'   => isset( $entry['theme'] ) && self::is_valid_theme( $entry['theme'] ) ? $entry['theme'] : '',
				);
			}
		}
		return self::$cache;
	}

	/**
	 * Identifier of a theme: parent and child folder name (URL-encoded, so always ASCII).
	 *
	 * Without arguments: the theme this request runs with, theme previews and switchers included.
	 *
	 * @param  string|null $template   Parent theme folder.
	 * @param  string|null $stylesheet Child theme folder (the same as the parent's without a child theme).
	 * @return string
	 */
	public static function theme_id( $template = null, $stylesheet = null ) {
		$template   = null === $template ? get_template() : $template;
		$stylesheet = null === $stylesheet ? get_stylesheet() : $stylesheet;
		return rawurlencode( (string) $template ) . '|' . rawurlencode( (string) $stylesheet );
	}

	/**
	 * Whether a value has the shape of theme_id().
	 *
	 * @param  mixed $theme Candidate.
	 * @return bool
	 */
	public static function is_valid_theme( $theme ) {
		return is_string( $theme ) && 1 === preg_match( self::THEME_PATTERN, $theme );
	}

	/**
	 * Whether an entry fits a theme.
	 *
	 * An entry with a recorded theme fits that parent and child theme only. One saved before 2.0.0 has
	 * none: the theme folders its url()s point to decide. It is refused only when it points into a theme
	 * folder and never into one of this theme; without any such address nothing is known.
	 *
	 * @param  array       $entry Entry of all().
	 * @param  string|null $theme theme_id() to compare with (null = the theme of this request).
	 * @return string 'match', 'other' (must not be used) or 'unknown' (used as before).
	 */
	public static function theme_state( $entry, $theme = null ) {
		$theme = null === $theme ? self::theme_id() : $theme;
		if ( ! empty( $entry['theme'] ) ) {
			return $entry['theme'] === $theme ? 'match' : 'other';
		}
		// The full path of the themes folder: plugins and libraries have a "themes" folder of their own.
		$root = (string) wp_parse_url( get_theme_root_uri(), PHP_URL_PATH );
		if ( '' === trim( $root, '/' ) || false === strpos( $entry['css'], $root . '/' ) ) {
			return 'unknown';
		}
		foreach ( explode( '|', $theme ) as $folder ) {
			// Compared as written in a URL; a "/" inside a folder name (a theme in a sub-folder) stays a "/".
			foreach ( array( str_replace( '%2F', '/', $folder ), rawurldecode( $folder ) ) as $name ) {
				if ( '' !== $name && false !== strpos( $entry['css'], $root . '/' . $name . '/' ) ) {
					return 'match';
				}
			}
		}
		return 'other';
	}

	/**
	 * The theme was switched: note the previous theme on entries that have none yet.
	 *
	 * They were in use with it until now. Nothing is removed, and entries already known to belong to
	 * another theme stay as they are.
	 *
	 * @param string $name      Name of the new theme (unused).
	 * @param mixed  $theme     New theme (unused).
	 * @param mixed  $old_theme Previous theme (WP_Theme).
	 */
	public static function on_switch_theme( $name = '', $theme = null, $old_theme = null ) {
		unset( $name, $theme );
		if ( ! $old_theme instanceof WP_Theme || '' === (string) $old_theme->get_template() || '' === (string) $old_theme->get_stylesheet() ) {
			return;
		}
		$old = self::theme_id( $old_theme->get_template(), $old_theme->get_stylesheet() );
		self::reset();
		$entries = self::all();
		$changed = false;
		foreach ( $entries as $key => $entry ) {
			if ( '' === $entry['theme'] && 'other' !== self::theme_state( $entry, $old ) ) {
				$entries[ $key ]['theme'] = $old;
				$changed                  = true;
			}
		}
		if ( $changed ) {
			update_option( self::OPTION, $entries, false );
		}
		self::reset();
	}

	/**
	 * CSS to print for the current request: its page type's entry, else the default one.
	 * Entries made for another theme do not count.
	 *
	 * @return string '' when nothing is stored.
	 */
	public static function css_for_request() {
		$entries = self::all();
		if ( ! $entries ) {
			return '';
		}
		$key = self::current_key();
		$dir = ':rtl' === substr( $key, -4 ) ? ':rtl' : '';
		foreach ( array( $key, 'default' . $dir ) as $candidate ) {
			if ( isset( $entries[ $candidate ] ) && 'other' !== self::theme_state( $entries[ $candidate ] ) ) {
				return $entries[ $candidate ]['css'];
			}
		}
		return '';
	}

	/**
	 * Clean CSS for storage and for printing inside <style>.
	 *
	 * Removes `<` (nothing can close the element or open a tag), `@import`/`@charset`,
	 * script-ish constructs, minifies, and requires balanced braces and a size within limits.
	 *
	 * @param  mixed $raw CSS typed in or generated.
	 * @return array { css: string } or { error: string }
	 */
	public static function sanitize_css( $raw ) {
		if ( ! is_string( $raw ) || strlen( $raw ) > self::MAX_BYTES * 3 ) {
			return array( 'error' => __( 'The CSS is missing or far too large.', 'beplus-performance-booster' ) );
		}
		$css = (string) preg_replace( '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $raw );
		$css = self::database_safe( $css );
		$css = str_replace( '<', '', $css );
		$css = (string) preg_replace( '/@(?:import|charset)\b[^;{}]*;?/i', '', $css );
		$css = (string) preg_replace( '/expression\s*\(|javascript\s*:|vbscript\s*:|-moz-binding|behavior\s*:/i', '', $css );
		if ( class_exists( 'BEPLUSPB_Minify' ) ) {
			$css = BEPLUSPB_Minify::minify_css( $css );
		}
		$css = trim( $css );

		if ( '' === $css ) {
			return array( 'error' => __( 'The CSS is empty.', 'beplus-performance-booster' ) );
		}
		if ( false === strpos( $css, '{' ) ) {
			return array( 'error' => __( 'The CSS holds no rules.', 'beplus-performance-booster' ) );
		}
		if ( ! self::braces_balanced( $css ) ) {
			return array( 'error' => __( 'The CSS has unbalanced braces.', 'beplus-performance-booster' ) );
		}
		if ( strlen( $css ) > self::MAX_BYTES ) {
			/* translators: %d: maximum size in kilobytes. */
			return array( 'error' => sprintf( __( 'The CSS is larger than %d KB. Critical CSS should only hold what the first screen needs.', 'beplus-performance-booster' ), (int) ( self::MAX_BYTES / 1000 ) ) );
		}
		return array( 'css' => $css );
	}

	/**
	 * Make text storable in a wp_options row whatever the database's character set.
	 *
	 * The option is stored serialized and the length of every string is written in bytes. A database
	 * (table, connection or `$wpdb` conversion) that changes a non-ASCII character changes that
	 * length, and WordPress then cannot read the option back at all (get_option() returns false).
	 * So the stored CSS is pure ASCII: invalid UTF-8 is dropped and every other non-ASCII character
	 * becomes a CSS escape (`\f101 `, `\1F600 `), which means the same inside strings, identifiers
	 * and url().
	 *
	 * @param  string $css CSS.
	 * @return string
	 */
	private static function database_safe( $css ) {
		if ( ! preg_match( '//u', $css ) ) {
			$fixed = function_exists( 'iconv' ) ? @iconv( 'UTF-8', 'UTF-8//IGNORE', $css ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input is expected here.
			$css   = false !== $fixed ? $fixed : (string) preg_replace( '/[^\x09\x0a\x0d\x20-\x7e]/', '', $css );
		}
		$escaped = preg_replace_callback(
			'/[\x{80}-\x{10FFFF}]/u',
			static function ( $m ) {
				// Decoded by hand: mbstring is not always installed, and a wrong code point would change the glyph.
				$bytes = array_values( unpack( 'C*', $m[0] ) );
				$len   = count( $bytes );
				$cp    = 1 === $len ? $bytes[0] : ( $bytes[0] & ( 0xFF >> ( $len + 1 ) ) );
				for ( $i = 1; $i < $len; $i++ ) {
					$cp = ( $cp << 6 ) | ( $bytes[ $i ] & 0x3F );
				}
				return '\\' . dechex( $cp ) . ' ';
			},
			$css
		);
		return is_string( $escaped ) ? $escaped : $css;
	}

	/**
	 * Whether every `{` has its `}` (strings and escapes are skipped).
	 *
	 * @param  string $css CSS.
	 * @return bool
	 */
	private static function braces_balanced( $css ) {
		$depth  = 0;
		$quote  = '';
		$length = strlen( $css );
		for ( $i = 0; $i < $length; $i++ ) {
			$c = $css[ $i ];
			if ( '\\' === $c ) {
				++$i;
				continue;
			}
			if ( '' !== $quote ) {
				if ( $c === $quote ) {
					$quote = '';
				}
				continue;
			}
			if ( '"' === $c || "'" === $c ) {
				$quote = $c;
			} elseif ( '{' === $c ) {
				++$depth;
			} elseif ( '}' === $c ) {
				if ( --$depth < 0 ) {
					return false;
				}
			}
		}
		return 0 === $depth && '' === $quote;
	}

	/**
	 * Store (or replace) the entry of a page type.
	 *
	 * @param  mixed  $key    Entry key.
	 * @param  mixed  $css    CSS.
	 * @param  string $source 'manual' or 'generated'.
	 * @param  mixed  $theme  theme_id() the CSS was made with ('' or invalid = the theme of this request).
	 * @return array { ok: true, bytes: int } or { error: string }
	 */
	public static function save( $key, $css, $source = 'manual', $theme = '' ) {
		if ( ! self::is_valid_key( $key ) ) {
			return array( 'error' => __( 'Unknown page type.', 'beplus-performance-booster' ) );
		}
		$clean = self::sanitize_css( $css );
		if ( isset( $clean['error'] ) ) {
			return $clean;
		}
		self::reset();
		$entries = self::all();
		if ( ! isset( $entries[ $key ] ) && count( $entries ) >= self::MAX_ENTRIES ) {
			return array( 'error' => __( 'Too many Critical CSS entries. Delete one first.', 'beplus-performance-booster' ) );
		}
		$entries[ $key ] = array(
			'css'     => $clean['css'],
			'bytes'   => strlen( $clean['css'] ),
			'updated' => time(),
			'source'  => 'generated' === $source ? 'generated' : 'manual',
			'theme'   => self::is_valid_theme( $theme ) ? $theme : self::theme_id(),
		);
		// Autoload off: up to MAX_ENTRIES x 250 KB must never be read on every request.
		$written = update_option( self::OPTION, $entries, false );
		self::reset();
		// update_option() hides a refused or altered write: read it back (clearing its object-cache entries first).
		if ( function_exists( 'wp_cache_delete' ) ) {
			wp_cache_delete( self::OPTION, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
		}
		$stored = self::all();
		if ( ! isset( $stored[ $key ] ) || $stored[ $key ]['css'] !== $clean['css'] ) {
			self::reset();
			/* translators: 1: CSS size in bytes, 2: result of update_option(). */
			$detail = sprintf( __( '(CSS %1$d bytes; update_option: %2$s)', 'beplus-performance-booster' ), strlen( $clean['css'] ), $written ? 'true' : 'false' );
			return array( 'error' => __( 'The database did not keep the Critical CSS. Check that the site database is writable and accepts a row this large (MySQL max_allowed_packet), then try again.', 'beplus-performance-booster' ) . ' ' . $detail );
		}
		return array(
			'ok'    => true,
			'bytes' => strlen( $clean['css'] ),
		);
	}

	/**
	 * Remove the entry of a page type.
	 *
	 * @param  mixed $key Entry key.
	 * @return bool Whether an entry was removed.
	 */
	public static function delete( $key ) {
		self::reset();
		$entries = self::all();
		if ( ! self::is_valid_key( $key ) || ! isset( $entries[ $key ] ) ) {
			return false;
		}
		unset( $entries[ $key ] );
		update_option( self::OPTION, $entries, false );
		self::reset();
		return true;
	}

	/**
	 * Whether any enforced policy stops a plain inline <style> element from applying.
	 *
	 * Governed by style-src-elem, else style-src, else default-src; blocked unless that directive
	 * allows 'unsafe-inline' without a nonce/hash (which make browsers ignore 'unsafe-inline').
	 * No directive = not blocked.
	 *
	 * @param  string[] $policies Policy strings.
	 * @return bool
	 */
	public static function csp_blocks_inline_styles( $policies ) {
		foreach ( (array) $policies as $policy ) {
			$directives = array();
			foreach ( explode( ';', (string) $policy ) as $part ) {
				$tokens = preg_split( '/\s+/', trim( $part ) );
				if ( $tokens && '' !== $tokens[0] ) {
					$name = strtolower( array_shift( $tokens ) );
					if ( ! isset( $directives[ $name ] ) ) {
						$directives[ $name ] = array_map( 'strtolower', $tokens );
					}
				}
			}
			$governing = null;
			foreach ( array( 'style-src-elem', 'style-src', 'default-src' ) as $name ) {
				if ( isset( $directives[ $name ] ) ) {
					$governing = $directives[ $name ];
					break;
				}
			}
			if ( null === $governing ) {
				continue;
			}
			$value = ' ' . implode( ' ', $governing ) . ' ';
			if ( false === strpos( $value, "'unsafe-inline'" ) || preg_match( "/'nonce-|'sha(?:256|384|512)-/", $value ) ) {
				return true;
			}
		}
		return false;
	}
}
