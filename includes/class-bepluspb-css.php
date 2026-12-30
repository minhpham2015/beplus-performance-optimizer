<?php
/**
 * CSS optimization: non-render-blocking preload swap, inline style minification,
 * font preloading, inline-all-CSS, and per-handle CSS removal.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_CSS
 *
 * Uses a wp_head output buffer to transform stylesheet links and
 * minify inline <style> blocks without touching external .css files.
 */
class BEPLUSPB_CSS {

	/**
	 * The ob_get_level() value recorded immediately before we call ob_start().
	 *
	 * Stored so buffer_end() can verify it is consuming only the buffer it
	 * opened. We compare against self::$buffer_level + 1 (the exact level of
	 * our buffer) rather than just > self::$buffer_level to avoid accidentally
	 * cleaning a buffer opened by another plugin on top of ours.
	 *
	 * @var int|null
	 */
	private static $buffer_level = null;

	/**
	 * Whether a Content-Security-Policy seen in the buffered head blocks inline event handlers
	 * (null until the head buffer ran). Late stylesheets follow the same decision.
	 *
	 * @var bool|null
	 */
	private static $head_csp_blocks = null;

	/**
	 * Whether this page has critical CSS, decided once in wp_head (null until then). Late stylesheets follow
	 * the same decision: by the footer another loop can have changed the current post, and so the page type.
	 *
	 * @var bool|null
	 */
	private static $head_critical = null;

	/**
	 * Register wp_head output-buffer hooks when at least one CSS feature is enabled.
	 *
	 * @param array $opts Result of bepluspb_get_options().
	 */
	public static function init( $opts ) {
		if ( ! empty( $opts['font_preload'] ) ) {
			add_action( 'wp_head', array( __CLASS__, 'output_font_preload' ), 2 );
		}

		if ( ! empty( $opts['css_remove_handles'] ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'remove_css_handles' ), 9999 );
		}

		if ( $opts['css_non_blocking'] || $opts['css_minify'] || $opts['css_inline_all'] || ! empty( $opts['critical_css_enabled'] ) ) {
			add_action( 'wp_head', array( __CLASS__, 'buffer_start' ), 1 );
			add_action( 'wp_head', array( __CLASS__, 'buffer_end' ), 9999 );
		}

		if ( ! empty( $opts['css_non_blocking'] ) || ! empty( $opts['critical_css_enabled'] ) ) {
			add_filter( 'style_loader_tag', array( __CLASS__, 'defer_late_style' ), 10, 4 );
		}
	}

	/**
	 * Defer a stylesheet WordPress prints AFTER wp_head (footer/body), where the head buffer cannot reach.
	 *
	 * Only handles that the first paint never needs, by default Elementor Pro's popup stylesheet (`e-popup`,
	 * printed after the popup markup at the end of the page). Same swap as the head: preload + onload.
	 * Active when Non-Render-Blocking CSS is on, or Critical CSS is on and this page has an entry.
	 *
	 * @param  string $tag    The <link> tag.
	 * @param  string $handle Style handle.
	 * @param  string $href   Stylesheet URL (unused).
	 * @param  string $media  Media attribute (unused).
	 * @return string
	 */
	public static function defer_late_style( $tag, $handle, $href = '', $media = 'all' ) {
		unset( $href, $media );
		// Styles printed by wp_head are handled by the head buffer.
		if ( ! did_action( 'wp_head' ) || doing_action( 'wp_head' ) ) {
			return $tag;
		}
		/**
		 * Handles of stylesheets printed after wp_head that may load after the first paint.
		 *
		 * @param string[] $handles Default: array( 'e-popup' ).
		 */
		$handles = (array) apply_filters( 'bepluspb_late_css_defer_handles', array( 'e-popup' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- prefixed.
		if ( ! in_array( $handle, $handles, true ) ) {
			return $tag;
		}
		$opts = bepluspb_get_options();
		if ( ! empty( $opts['css_inline_all'] ) || true === self::$head_csp_blocks || BEPLUSPB_Utils::is_buffer_excluded_request() ) {
			return $tag;
		}
		$critical = null === self::$head_critical ? self::has_critical_css( $opts ) : self::$head_critical;
		if ( empty( $opts['css_non_blocking'] ) && ! $critical ) {
			return $tag; // Critical CSS only: pages without an entry stay untouched.
		}
		$context = $critical ? 'critical_css' : '';
		return BEPLUSPB_Utils::guard_transform( self::make_non_blocking( $tag, bepluspb_exclude_list( $opts, 'css', $context ), true ), $tag );
	}

	// -------------------------------------------------------------------------
	// Font preload
	// -------------------------------------------------------------------------

	/**
	 * Output <link rel="preload" as="font"> tags for each URL in font_preload.
	 */
	public static function output_font_preload() {
		$opts = bepluspb_get_options();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes attributes.
		echo BEPLUSPB_Font_Preload::render( $opts['font_preload'] );
	}


	// -------------------------------------------------------------------------
	// Remove CSS handles
	// -------------------------------------------------------------------------

	/**
	 * Dequeue and deregister CSS handles listed in the css_remove_handles option.
	 */
	public static function remove_css_handles() {
		$opts    = bepluspb_get_options();
		$handles = bepluspb_parse_exclude_list( $opts['css_remove_handles'] );

		foreach ( $handles as $handle ) {
			if ( ! empty( $handle ) ) {
				wp_dequeue_style( $handle );
				wp_deregister_style( $handle );
			}
		}
	}

	// -------------------------------------------------------------------------
	// Output buffer
	// -------------------------------------------------------------------------

	/**
	 * Start output buffering at the very start of wp_head (priority 1).
	 *
	 * Records the current ob nesting level so buffer_end() can verify it is
	 * closing exactly the buffer it opened (level + 1), not one opened by
	 * another plugin on top of ours.
	 */
	public static function buffer_start() {
		self::$buffer_level  = null;
		self::$head_critical = null;

		// Page-builder editors, Customizer/post previews, AMP, REST/JSON, login.
		if ( BEPLUSPB_Utils::is_buffer_excluded_request() ) {
			return;
		}

		// Critical CSS alone (all other switches off) only needs the buffer on pages that have an entry.
		$opts                = bepluspb_get_options();
		self::$head_critical = self::has_critical_css( $opts );
		if ( ! $opts['css_non_blocking'] && ! $opts['css_minify'] && ! $opts['css_inline_all'] && ! self::$head_critical ) {
			return;
		}

		self::$buffer_level = ob_get_level();
		ob_start();
	}

	/**
	 * End the buffer, apply transforms, and echo the result.
	 * Runs at priority 9999 — after all enqueued styles have been printed.
	 */
	public static function buffer_end() {
		// Safety: only clean the exact buffer level we opened (level + 1).
		// Using !== instead of <= prevents us from accidentally closing a buffer
		// opened by another plugin on top of ours.
		if ( null === self::$buffer_level || ob_get_level() !== self::$buffer_level + 1 ) {
			return;
		}

		$html = ob_get_clean();

		if ( false === $html ) {
			return;
		}

		self::$head_csp_blocks = self::csp_blocks_inline_handlers( self::collect_csp_policies( $html ) );

		$opts = bepluspb_get_options();

		if ( $opts['css_inline_all'] ) {
			$exclude = bepluspb_exclude_list( $opts, 'css' );
			$html    = BEPLUSPB_Utils::guard_transform( self::inline_all_css( $html, $exclude, ! empty( $opts['css_inline_skip_elementor'] ) ), $html );
		}

		// Critical CSS is independent of the Non-Render-Blocking switch: a page with an entry defers everything.
		$critical            = self::critical_css_for( $opts, $html );
		self::$head_critical = '' !== $critical;
		if ( '' !== $critical || $opts['css_non_blocking'] ) {
			// With critical CSS the first paint no longer needs the theme's or the page builder's stylesheets, so they may be deferred too.
			$exclude    = bepluspb_exclude_list( $opts, 'css', '' !== $critical ? 'critical_css' : '' );
			$after_load = '' !== $critical && ! empty( $opts['critical_css_after_load'] );
			$deferred   = BEPLUSPB_Utils::guard_transform( self::make_non_blocking( $html, $exclude, '' !== $critical, $after_load ), $html );
			if ( $deferred === $html ) {
				$critical = ''; // Nothing was deferred (e.g. a CSP blocks the swap): nothing to bridge.
			}
			if ( $after_load && false !== strpos( $deferred, 'data-bpb-late' ) ) {
				$deferred .= self::loader();
			}
			$html = $deferred;
		}

		if ( $opts['css_minify'] ) {
			$html = BEPLUSPB_Utils::guard_transform( self::minify_inline_styles( $html ), $html );
		}

		if ( '' !== $critical ) {
			// After the transforms so it is printed exactly as stored; first in the buffer = first in <head>.
			$html = '<style id="bepluspb-critical-css">' . $critical . "</style>\n" . $html;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $html;
	}

	/**
	 * Inline script that turns the `bpb-late-css` links into stylesheets once the page has loaded.
	 *
	 * It runs at the `load` event (when the page is already complete), after the first user input if that
	 * comes sooner (so nobody scrolls into unstyled content), and never later than the `load` event plus
	 * a browser-idle moment. It opts out of Delay JS and other optimisers (it is what loads the CSS). Without JavaScript the `<noscript>` copy of every link applies.
	 *
	 * @return string
	 */
	public static function loader() {
		return "\n<script id=\"bepluspb-late-css-loader\" data-no-optimize=\"1\" data-cfasync=\"false\">(function(){var d=0;function g(){if(d)return;d=1;var l=document.querySelectorAll('link[data-bpb-late]');for(var i=0;i<l.length;i++){l[i].rel='stylesheet';l[i].removeAttribute('data-bpb-late');}}"
			. 'function r(){if(window.requestIdleCallback){requestIdleCallback(g,{timeout:1500});}else{setTimeout(g,50);}}'
			. "['pointerdown','keydown','touchstart','scroll','wheel'].forEach(function(e){window.addEventListener(e,g,{once:true,passive:true});});"
			. "if(document.readyState==='complete'){r();}else{window.addEventListener('load',r);}})();</script>\n";
	}

	/**
	 * Whether Critical CSS is on and an entry that fits the theme is stored for this page.
	 *
	 * @param  array $opts Options.
	 * @return bool
	 */
	private static function has_critical_css( $opts ) {
		return ! empty( $opts['critical_css_enabled'] ) && '' !== BEPLUSPB_Critical_CSS::css_for_request();
	}

	/**
	 * Critical CSS to print for this page, or '' when it must not be used.
	 *
	 * Not used when the feature is off, when "Inline All CSS" already puts every stylesheet in the
	 * page, when nothing that fits the theme is stored for this page type, or when an enforced Content-Security-Policy
	 * (header or <meta>) would refuse a plain inline <style> (the page would then have no styles
	 * until the deferred sheets load).
	 *
	 * @param  array  $opts Options.
	 * @param  string $html Buffered wp_head output.
	 * @return string
	 */
	private static function critical_css_for( $opts, $html ) {
		if ( empty( $opts['critical_css_enabled'] ) || ! empty( $opts['css_inline_all'] ) ) {
			return '';
		}
		$css = BEPLUSPB_Critical_CSS::css_for_request();
		if ( '' === $css || BEPLUSPB_Critical_CSS::csp_blocks_inline_styles( self::collect_csp_policies( $html ) ) ) {
			return '';
		}
		return $css;
	}

	// -------------------------------------------------------------------------
	// Inline all CSS
	// -------------------------------------------------------------------------

	/**
	 * Replace every local <link rel="stylesheet"> with a <style> block
	 * containing the file's (minified) content.
	 *
	 * @param  string   $html            Buffered wp_head output.
	 * @param  string[] $exclude         URL keywords whose stylesheets must be kept as links.
	 * @param  bool     $skip_elementor  Keep Elementor's own stylesheets as links.
	 * @return string Modified HTML.
	 */
	public static function inline_all_css( $html, $exclude = array(), $skip_elementor = false ) {
		$elementor_fragments = $skip_elementor ? self::elementor_fragments() : array();
		$elementor_handles   = $elementor_fragments ? self::handles_by_src_fragment( $elementor_fragments ) : array();

		return preg_replace_callback(
			'/<link[^>]+rel=[\'"]stylesheet[\'"][^>]*>/i',
			function ( $matches ) use ( $exclude, $elementor_fragments, $elementor_handles ) {
				$tag = $matches[0];

				// Elementor writes, caches and optimises its own CSS (per-post files, CSS print
				// method, optimised loading): by href, or by handle once Minify/UCSS moved the file.
				if ( $elementor_fragments ) {
					foreach ( $elementor_fragments as $fragment ) {
						if ( false !== strpos( $tag, $fragment ) ) {
							return $tag;
						}
					}
					if ( preg_match( '/\bid=[\'"]([^\'"]+)-css[\'"]/i', $tag, $id_m ) && isset( $elementor_handles[ $id_m[1] ] ) ) {
						return $tag;
					}
				}

				foreach ( $exclude as $keyword ) {
					if ( ! empty( $keyword ) && false !== strpos( $tag, $keyword ) ) {
						return $tag;
					}
				}

				if ( ! preg_match( '/\bhref=[\'"]([^\'"]+)[\'"]/', $tag, $href_m ) ) {
					return $tag;
				}
				$href = $href_m[1];

				$path = BEPLUSPB_Minify::url_to_path( $href );
				if ( ! $path ) {
					return $tag;
				}

				$minified = self::get_inline_css( $path, $href );
				if ( null === $minified ) {
					return $tag;
				}

				$media = '';
				if ( preg_match( '/\bmedia=[\'"]([^\'"]*)[\'"]/', $tag, $media_m ) ) {
					$media = ' media="' . esc_attr( $media_m[1] ) . '"';
				}

				// Keep the link's id (e.g. elementor-frontend-css): scripts look stylesheets up by it.
				$id = '';
				if ( preg_match( '/\sid=([\'"])([^\'"]+)\1/i', $tag, $id_m ) ) {
					$id = ' id="' . esc_attr( $id_m[2] ) . '"';
				}

				return '<style' . $id . $media . '>' . $minified . '</style>';
			},
			$html
		);
	}

	/**
	 * Minified, URL-rewritten CSS for one stylesheet, cached on disk.
	 *
	 * Inlining runs on every page view, so the expensive part (url() rewriting
	 * and minification) is cached per stylesheet, keyed on its path, public URL
	 * (the rewrite depends on it) and content. Superseded generations of the
	 * same stylesheet are deleted when a new one is written.
	 *
	 * @param  string $path Absolute filesystem path of the stylesheet.
	 * @param  string $href Public URL the <link> pointed at.
	 * @return string|null Minified CSS, or null when the file is empty/unreadable.
	 */
	private static function get_inline_css( $path, $href ) {
		$source_hash = BEPLUSPB_Minify::source_hash( $path );

		$cache_file = null;
		$prefix     = '';
		$name       = '';
		if ( '' !== $source_hash ) {
			$prefix     = 'bepluspb-inline-' . substr( md5( $path . '|' . strtok( $href, '?' ) ), 0, 10 ) . '-';
			$name       = $prefix . substr( md5( $source_hash . '|u2' ), 0, 12 ) . '.css';
			$cache_file = BEPLUSPB_CACHE_DIR . $name;

			if ( is_file( $cache_file ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$cached = @file_get_contents( $cache_file );
				if ( false !== $cached && '' !== $cached ) {
					return $cached;
				}
			}
		}

		$content = BEPLUSPB_Minify::read_source( $path, $source_hash );
		if ( false === $content || '' === trim( $content ) ) {
			return null;
		}

		$minified = BEPLUSPB_Minify::minify_css( BEPLUSPB_Minify::absolutize_css_urls( $content, $href ) );

		if ( null !== $cache_file
			&& BEPLUSPB_Minify::ensure_cache_dir()
			&& BEPLUSPB_Minify::write_cache_file_atomic( $cache_file, $minified )
		) {
			BEPLUSPB_Minify::delete_stale_variants( $prefix, 'css', $name );
		}

		return $minified;
	}

	// -------------------------------------------------------------------------
	// Non-blocking CSS
	// -------------------------------------------------------------------------

	/**
	 * A media query that only asks for the size or orientation of the screen. The generator measures those,
	 * so critical CSS covers them. Not print or prefers-*: nobody measured the visitor's preferences.
	 * The strict character set also makes the value safe inside the inline onload handler.
	 */
	const SCREEN_SIZE_MEDIA = '/^(?:(?:only )?(?:screen|all) and )?(?:\((?:(?:min|max)-(?:width|height) ?: ?[0-9.]+(?:px|em|rem)|orientation ?: ?(?:portrait|landscape))\)(?: and (?=\()|$))+$/D';

	/**
	 * Replace <link rel="stylesheet"> tags with the preload + onload swap pattern.
	 *
	 * Left untouched (still render-blocking, on purpose): every stylesheet of the
	 * active theme and its parent (style.css and anything under the theme
	 * directories, e.g. assets/css/main.min.css) — matched by registered handle too,
	 * so it still works once Minify/Remove Unused CSS moved the file to the cache
	 * directory —, URL
	 * keywords in $exclude, links that already preload or carry their own
	 * onload, links with a conditional `media` (preload would never swap them
	 * in; with critical CSS the ones for a screen size are loaded as `print` and get
	 * their media back), and every link when a Content-Security-Policy forbids inline event
	 * handlers (the swap would never run and the site would stay unstyled).
	 *
	 * @param  string $html        Buffered wp_head output.
	 * @param  array  $exclude     URL keywords whose stylesheets must be left untouched.
	 * @param  bool   $defer_theme True when critical CSS covers the first paint: the theme's own
	 *                             stylesheets are then deferred like any other (the "Exclude CSS
	 *                             Files" list still applies).
	 * @param  bool   $after_load  True to fetch the deferred stylesheets only after the page has loaded
	 *                             (they get an unfetched rel that loader() turns into a stylesheet).
	 * @return string Modified HTML.
	 */
	public static function make_non_blocking( $html, $exclude, $defer_theme = false, $after_load = false ) {
		if ( self::csp_blocks_inline_handlers( self::collect_csp_policies( $html ) ) ) {
			return $html;
		}

		$theme_handles = array();
		if ( ! $defer_theme ) {
			// The theme's own stylesheets are what lays the page out: deferring them without
			// critical CSS makes the page flash unstyled. Most themes do not keep their main CSS
			// in style.css (Astra, Hello Elementor, GeneratePress, Kadence... load assets/css/*.css),
			// so everything inside the active theme and parent theme directories stays blocking.
			$theme_paths = array();
			foreach ( array( get_bloginfo( 'stylesheet_url' ), trailingslashit( get_template_directory_uri() ) . 'style.css' ) as $theme_url ) {
				$path = $theme_url ? wp_parse_url( $theme_url, PHP_URL_PATH ) : null;
				if ( $path ) {
					$theme_paths[ $path ] = true;
					$exclude[]            = $path;
				}
			}
			$theme_dirs = array();
			foreach ( array( get_stylesheet_directory_uri(), get_template_directory_uri() ) as $theme_dir_url ) {
				$dir_path = $theme_dir_url ? wp_parse_url( $theme_dir_url, PHP_URL_PATH ) : null;
				// Never fall back to a bare "/": it would match every stylesheet on the site.
				if ( $dir_path && '/' !== trim( $dir_path ) ) {
					$theme_dirs[ trailingslashit( $dir_path ) ] = true;
					$exclude[]                                  = trailingslashit( $dir_path );
				}
			}
			$theme_handles = self::theme_stylesheet_handles( $theme_paths, array_keys( $theme_dirs ) );
		}

		return preg_replace_callback(
			'/<link[^>]+rel=[\'"]stylesheet[\'"][^>]*>/i',
			function ( $matches ) use ( $exclude, $theme_handles, $defer_theme, $after_load ) {
				$tag = $matches[0];

				foreach ( $exclude as $keyword ) {
					if ( ! empty( $keyword ) && false !== strpos( $tag, $keyword ) ) {
						return $tag;
					}
				}

				if ( preg_match( '/\bid=[\'"]([^\'"]+)-css[\'"]/i', $tag, $id_m ) && isset( $theme_handles[ $id_m[1] ] ) ) {
					return $tag;
				}

				if ( false !== strpos( $tag, 'rel="preload"' ) || false !== strpos( $tag, "rel='preload'" ) ) {
					return $tag;
				}

				// Someone else already made this link async (media swap, loadCSS, ...).
				if ( preg_match( '/\sonload\s*=/i', $tag ) ) {
					return $tag;
				}

				// A preload only fetches when its media matches at load time, so a
				// conditional stylesheet would never be swapped in later.
				$size_media = '';
				if ( preg_match( '/\smedia=([\'"])(.*?)\1/i', $tag, $media_m ) ) {
					$media = strtolower( trim( $media_m[2] ) );
					if ( '' !== $media && 'all' !== $media && 'screen' !== $media ) {
						if ( ! $defer_theme || ! preg_match( self::SCREEN_SIZE_MEDIA, $media ) ) {
							return $tag;
						}
						$size_media = $media;
					}
				}

				if ( $after_load ) {
					// An unknown rel is not fetched at all: loader() turns it into a stylesheet once the page has loaded.
					$late = preg_replace( '/rel=[\'"]stylesheet[\'"]/i', 'rel="bpb-late-css" data-bpb-late="1"', $tag );
					return $late . "\n<noscript>" . $tag . '</noscript>';
				}

				if ( '' !== $size_media ) {
					// A print stylesheet is fetched without blocking, whatever the size of the screen.
					$swap = str_replace( $media_m[0], ' media="print" onload="this.onload=null;this.media=\'' . $size_media . '\'"', $tag );
					return $swap . "\n<noscript>" . $tag . '</noscript>';
				}

				$preload = preg_replace(
					'/rel=[\'"]stylesheet[\'"]/i',
					'rel="preload" as="style" onload="this.onload=null;this.rel=\'stylesheet\'"',
					$tag
				);

				return $preload . "\n<noscript>" . $tag . '</noscript>';
			},
			$html
		);
	}

	/**
	 * URL fragments identifying Elementor's stylesheets (plugin, Pro, and its uploads folder).
	 *
	 * @return string[]
	 */
	private static function elementor_fragments() {
		/**
		 * Filters the URL fragments treated as Elementor CSS by "Inline All CSS".
		 *
		 * @param string[] $fragments Default '/elementor/' and '/elementor-pro/'.
		 */
		$fragments = apply_filters( 'bepluspb_elementor_css_fragments', array( '/elementor/', '/elementor-pro/' ) );
		return is_array( $fragments ) ? array_values( array_filter( array_map( 'strval', $fragments ) ) ) : array();
	}

	/**
	 * Handles of registered styles whose source URL contains one of the fragments.
	 *
	 * @param  string[] $fragments URL fragments.
	 * @return array Handle set (handle => true).
	 */
	private static function handles_by_src_fragment( $fragments ) {
		$handles = array();
		$styles  = function_exists( 'wp_styles' ) ? wp_styles() : null;
		if ( ! $styles || empty( $styles->registered ) || ! is_array( $styles->registered ) ) {
			return $handles;
		}
		foreach ( $styles->registered as $handle => $dep ) {
			$src = is_object( $dep ) && isset( $dep->src ) && is_string( $dep->src ) ? $dep->src : '';
			foreach ( $fragments as $fragment ) {
				if ( '' !== $src && false !== strpos( $src, $fragment ) ) {
					$handles[ (string) $handle ] = true;
					break;
				}
			}
		}
		return $handles;
	}

	/**
	 * Handles of registered styles whose source is one of the theme stylesheets.
	 *
	 * @param  array    $theme_paths URL paths of the theme stylesheets (path => true).
	 * @param  string[] $theme_dirs  URL paths of the active/parent theme directories, with trailing slash.
	 * @return array Handle set (handle => true).
	 */
	private static function theme_stylesheet_handles( $theme_paths, $theme_dirs = array() ) {
		$handles = array();
		$styles  = function_exists( 'wp_styles' ) ? wp_styles() : null;
		if ( ! $styles || empty( $styles->registered ) || ! is_array( $styles->registered ) ) {
			return $handles;
		}
		foreach ( $styles->registered as $handle => $dep ) {
			$src  = is_object( $dep ) && isset( $dep->src ) && is_string( $dep->src ) ? $dep->src : '';
			$path = '' !== $src ? wp_parse_url( $src, PHP_URL_PATH ) : null;
			if ( ! $path ) {
				continue;
			}
			$in_theme = isset( $theme_paths[ $path ] );
			foreach ( $theme_dirs as $dir ) {
				if ( ! $in_theme && 0 === strpos( $path, $dir ) ) {
					$in_theme = true;
				}
			}
			if ( $in_theme ) {
				$handles[ (string) $handle ] = true;
			}
		}
		return $handles;
	}

	/**
	 * Every enforced Content-Security-Policy of this response: HTTP headers plus
	 * <meta http-equiv> tags already present in the buffered head.
	 *
	 * @param  string $html Buffered wp_head output.
	 * @return string[]
	 */
	public static function collect_csp_policies( $html ) {
		$policies = array();
		if ( function_exists( 'headers_list' ) ) {
			foreach ( headers_list() as $header ) {
				if ( 0 === stripos( $header, 'Content-Security-Policy:' ) ) {
					$policies[] = substr( $header, strlen( 'Content-Security-Policy:' ) );
				}
			}
		}
		if ( preg_match_all( '/<meta\b[^>]*http-equiv=[\'"]Content-Security-Policy[\'"][^>]*>/i', $html, $metas ) ) {
			foreach ( $metas[0] as $meta ) {
				if ( preg_match( '/\scontent=([\'"])(.*?)\1/is', $meta, $content_m ) ) {
					$policies[] = $content_m[2];
				}
			}
		}
		return $policies;
	}

	/**
	 * Whether any of the policies would block an inline event handler such as onload="".
	 *
	 * Blocked unless the governing directive (script-src-attr, else script-src,
	 * else default-src) allows 'unsafe-inline' without a nonce/hash/'strict-dynamic'
	 * (which make browsers ignore 'unsafe-inline'). No such directive = not blocked.
	 *
	 * @param  string[] $policies Policy strings.
	 * @return bool
	 */
	public static function csp_blocks_inline_handlers( $policies ) {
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
			foreach ( array( 'script-src-attr', 'script-src', 'default-src' ) as $name ) {
				if ( isset( $directives[ $name ] ) ) {
					$governing = $directives[ $name ];
					break;
				}
			}
			if ( null === $governing ) {
				continue;
			}
			$value = ' ' . implode( ' ', $governing ) . ' ';
			if ( false === strpos( $value, "'unsafe-inline'" ) || preg_match( "/'nonce-|'sha(?:256|384|512)-|'strict-dynamic'/", $value ) ) {
				return true;
			}
		}
		return false;
	}

	// -------------------------------------------------------------------------
	// Inline style minification
	// -------------------------------------------------------------------------

	/**
	 * Minify the content of every inline <style> block in the given HTML.
	 *
	 * @param  string $html Buffered HTML (wp_head output).
	 * @return string HTML with minified inline styles.
	 */
	public static function minify_inline_styles( $html ) {
		return preg_replace_callback(
			'/<style([^>]*)>(.*?)<\/style>/is',
			function ( $matches ) {
				$attrs = $matches[1];
				$css   = BEPLUSPB_Minify::minify_css( $matches[2] );
				return '<style' . $attrs . '>' . $css . '</style>';
			},
			$html
		);
	}
}
