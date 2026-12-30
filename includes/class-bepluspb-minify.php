<?php
/**
 * CSS and JS file minification with disk caching.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BEPLUSPB_Minify
 *
 * Intercepts every enqueued CSS and JS file via WordPress's
 * `style_loader_src` and `script_loader_src` filters, minifies the content
 * in PHP, writes the result to the uploads-based cache directory, and returns
 * the cached file's public URL so the browser loads the smaller version.
 *
 * Cache strategy
 * --------------
 * - Cache directory : wp-content/uploads/bepluspb-cache/
 * - Cache filename  : {handle}-{md5_12}.{ext}
 * - Already-minified files (*.min.css, *.min.js) are skipped.
 * - External URLs (CDN, Google Fonts, etc.) are skipped.
 * - If the cache directory is not writable the original URL is returned
 *   unchanged — the feature degrades gracefully.
 */
class BEPLUSPB_Minify {

	/**
	 * Per-request cache for the page-exclusion check (per-post "disable cache" box and
	 * the "Exclude pages from cache and minify" URL patterns).
	 *
	 * @var bool|null  null = not yet checked.
	 */
	private static $page_excluded = null;

	/**
	 * Cached public URL for the cache directory.
	 *
	 * @var string|null
	 */
	private static $cache_url = null;

	// -------------------------------------------------------------------------
	// Cache URL helper (lazy so wp_upload_dir() is always available)
	// -------------------------------------------------------------------------

	/**
	 * Return the public URL of the cache directory, with trailing slash.
	 *
	 * Uses wp_upload_dir() to resolve the URL so it is always in sync with
	 * BEPLUSPB_CACHE_DIR regardless of WordPress installation layout.
	 *
	 * @return string e.g. http://example.com/wp-content/uploads/bepluspb-cache/
	 */
	public static function cache_url() {
		if ( null === self::$cache_url ) {
			$upload_dir      = wp_upload_dir();
			self::$cache_url = trailingslashit( $upload_dir['baseurl'] . '/bepluspb-cache' );
		}
		return self::$cache_url;
	}

	// -------------------------------------------------------------------------
	// Bootstrap
	// -------------------------------------------------------------------------

	/**
	 * Register style/script src filters when minification is enabled.
	 *
	 * @param array $opts Result of bepluspb_get_options().
	 */
	public static function init( $opts ) {
		if ( empty( $opts['cache_enabled'] ) ) {
			return;
		}

		self::$page_excluded = null;

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			$css_on = $opts['minify_css_files'] ? 'ON' : 'OFF';
			$js_on  = $opts['minify_js_files'] ? 'ON' : 'OFF';
			error_log( "[BEPLUSPB] Minify::init() -- CSS:{$css_on} JS:{$js_on} CACHE_DIR:" . BEPLUSPB_CACHE_DIR ); // phpcs:ignore
		}

		if ( $opts['minify_css_files'] ) {
			add_filter( 'style_loader_src', array( __CLASS__, 'maybe_minify_css' ), 10, 2 );
		}

		if ( $opts['minify_js_files'] ) {
			add_filter( 'script_loader_src', array( __CLASS__, 'maybe_minify_js' ), 10, 2 );
		}
	}

	// -------------------------------------------------------------------------
	// Filter callbacks
	// -------------------------------------------------------------------------

	/**
	 * Minify one enqueued CSS file.
	 *
	 * @param  string $src    Stylesheet URL.
	 * @param  string $handle Registered style handle.
	 * @return string Possibly replaced URL pointing to the cached/minified file.
	 */
	public static function maybe_minify_css( $src, $handle ) {
		if ( self::is_page_excluded() ) {
			return $src;
		}

		if ( self::is_css_file_excluded( $src ) ) {
			self::debug_log( "CSS skip (excluded): {$handle} -> {$src}" );
			return $src;
		}

		if ( self::is_pre_minified( $src, 'css' ) ) {
			self::debug_log( "CSS skip (pre-minified): {$handle} -> {$src}" );
			return $src;
		}

		return self::cached_asset_url( $src, $handle, 'css' );
	}

	/**
	 * Minify one enqueued JS file.
	 *
	 * @param  string $src    Script URL.
	 * @param  string $handle Registered script handle.
	 * @return string Possibly replaced URL pointing to the cached/minified file.
	 */
	public static function maybe_minify_js( $src, $handle ) {
		// "Exclude JS Files" (keywords in the URL) also keeps a script out of minify, as the setting says.
		if ( function_exists( 'bepluspb_get_options' ) && function_exists( 'bepluspb_exclude_list' ) ) {
			$opts = bepluspb_get_options();
			foreach ( bepluspb_exclude_list( $opts, 'js' ) as $keyword ) {
				if ( '' !== $keyword && false !== strpos( (string) $src, $keyword ) ) {
					return $src;
				}
			}
		}

		if ( self::is_page_excluded() ) {
			return $src;
		}

		if ( self::is_pre_minified( $src, 'js' ) ) {
			self::debug_log( "JS skip (pre-minified): {$handle} -> {$src}" );
			return $src;
		}

		if ( in_array( $handle, array( 'bepluspb-lazy-fallback', 'bepluspb-delay-js' ), true ) ) {
			return $src;
		}

		return self::cached_asset_url( $src, $handle, 'js' );
	}

	/**
	 * Whether $src already points at a *.min.css / *.min.js file.
	 *
	 * Matches the file extension of the path only, so a directory or query
	 * string that merely contains ".min.js" no longer causes a skip.
	 *
	 * @param  string $src Asset URL.
	 * @param  string $ext 'css' or 'js'.
	 * @return bool
	 */
	private static function is_pre_minified( $src, $ext ) {
		return 1 === preg_match( '/\.min\.' . $ext . '$/i', (string) strtok( $src, '?#' ) );
	}

	/**
	 * Resolve $src to its minified cache copy, generating it on a miss.
	 *
	 * The cache key is the source file's path and content, never its mtime: some themes rewrite a
	 * stylesheet with the same bytes on every page view (Ocean Extra's local Google Fonts), and a new
	 * name each time deleted the file other pages link and emptied the page cache. Hashing costs about
	 * 2 ms per MB; *.min.* files never get here and stored pages run none of this.
	 *
	 * @param  string $src    Asset URL.
	 * @param  string $handle Registered handle.
	 * @param  string $ext    'css' or 'js'.
	 * @return string Cached asset URL, or $src when it cannot be cached.
	 */
	private static function cached_asset_url( $src, $handle, $ext ) {
		$label = strtoupper( $ext );

		$file_path = self::url_to_path( $src );
		if ( ! $file_path ) {
			self::debug_log( "{$label} skip (url_to_path failed): {$handle} -> {$src}" );
			return $src;
		}

		$source_hash = self::source_hash( $file_path );
		if ( '' === $source_hash ) {
			self::debug_log( "{$label} skip (unreadable): {$handle} -> {$file_path}" );
			return $src;
		}

		$prefix     = sanitize_file_name( $handle ) . '-';
		$hash       = substr( md5( $file_path . '|' . $source_hash . '|' . ( 'css' === $ext ? 'u2' : 'j2' ) ), 0, 12 );
		$cache_name = $prefix . $hash . '.' . $ext;
		$cache_file = BEPLUSPB_CACHE_DIR . $cache_name;

		if ( ! file_exists( $cache_file ) ) {
			if ( ! self::ensure_cache_dir() ) {
				self::debug_log( "{$label} skip (cache dir not writable): " . BEPLUSPB_CACHE_DIR );
				return $src;
			}

			$content = self::read_source( $file_path, $source_hash );
			if ( false === $content || '' === trim( $content ) ) {
				self::debug_log( "{$label} skip (unreadable): {$handle} -> {$file_path}" );
				return $src;
			}

			if ( 'css' === $ext ) {
				// The copy lives in the cache directory: keep relative url()/@import working.
				$content  = self::absolutize_css_urls( $content, $src );
				$minified = self::minify_css( $content );
			} else {
				$minified = self::minify_js( $content );
			}
			if ( ! self::write_cache_file_atomic( $cache_file, $minified ) ) {
				self::debug_log( "{$label} WRITE FAILED: {$cache_file}" );
				return $src;
			}

			if ( self::delete_stale_variants( $prefix, $ext, $cache_name ) > 0 ) {
				// Pages stored in the page cache still link the files just deleted.
				do_action( 'bepluspb_assets_cache_cleared' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- prefixed.
			}
			self::debug_log( "{$label} cached: {$handle} -> {$cache_file}" );
		}

		$cache_url = self::cache_url() . $cache_name;
		$query     = wp_parse_url( $src, PHP_URL_QUERY );
		return $query ? $cache_url . '?' . $query : $cache_url;
	}

	/**
	 * Hash of a source file's content.
	 *
	 * @param  string $path Absolute path.
	 * @return string '' when the file is empty or unreadable.
	 */
	public static function source_hash( $path ) {
		$hash = @md5_file( $path );
		return false === $hash || md5( '' ) === $hash ? '' : $hash;
	}

	/**
	 * Read a source file to build its cached copy, refusing one that is being written right now.
	 *
	 * @param  string $path Absolute path.
	 * @param  string $hash source_hash() the cached copy is named after.
	 * @return string|false False when unreadable or changing: use the original this time.
	 */
	public static function read_source( $path, $hash ) {
		clearstatcache( true, $path );
		if ( time() - (int) @filemtime( $path ) < 2 ) {
			usleep( 50000 ); // Just written: another request may be halfway through writing it.
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$content = @file_get_contents( $path );
		return false !== $content && md5( $content ) === $hash ? $content : false;
	}

	/**
	 * Rewrite relative url() and @import references so they keep resolving
	 * after the stylesheet moves from its own directory into the cache folder.
	 *
	 * @param  string $css      CSS content.
	 * @param  string $base_url Public URL of the ORIGINAL stylesheet (query string ignored).
	 * @return string
	 */
	public static function absolutize_css_urls( $css, $base_url ) {
		$base = trailingslashit( dirname( strtok( (string) $base_url, '?#' ) ) );
		if ( '/' === $base || '.' === $base || './' === $base ) {
			return $css;
		}

		$resolve = static function ( $url ) use ( $base ) {
			$url = trim( $url );
			if ( '' === $url || preg_match( '#^(?:[a-z][a-z0-9+.-]*:|//|/|\#)#i', $url ) ) {
				return null; // Absolute, protocol-relative, root-relative, data:, fragment.
			}
			return $base . $url;
		};

		$css = preg_replace_callback(
			'/url\(\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s\'")]+))\s*\)/i',
			static function ( $m ) use ( $resolve ) {
				$raw = '' !== ( $m[1] ?? '' ) ? $m[1] : ( '' !== ( $m[2] ?? '' ) ? $m[2] : ( $m[3] ?? '' ) );
				$new = $resolve( $raw );
				return null === $new ? $m[0] : 'url("' . str_replace( '"', '%22', $new ) . '")';
			},
			$css
		);

		// @import "file.css"; (the url() form is handled above).
		return preg_replace_callback(
			'/@import\s+(?:"([^"]*)"|\'([^\']*)\')/i',
			static function ( $m ) use ( $resolve ) {
				$raw = '' !== ( $m[1] ?? '' ) ? $m[1] : ( $m[2] ?? '' );
				$new = $resolve( $raw );
				return null === $new ? $m[0] : '@import "' . str_replace( '"', '%22', $new ) . '"';
			},
			$css
		);
	}

	/**
	 * Write a cache file via temp file + rename so a concurrent request can
	 * never see (and permanently cache) a half-written file.
	 *
	 * @param  string $cache_file Destination path.
	 * @param  string $content    Minified content.
	 * @return bool
	 */
	public static function write_cache_file_atomic( $cache_file, $content ) {
		$dir  = dirname( $cache_file ) . '/';
		$temp = tempnam( $dir, '.bepluspb-tmp-' );
		if ( false === $temp ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_file_put_contents
		if ( false === @file_put_contents( $temp, $content ) ) {
			wp_delete_file( $temp );
			return false;
		}

		@chmod( $temp, 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod,WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! @rename( $temp, $cache_file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.rename_rename
			wp_delete_file( $temp );
			return false;
		}

		return true;
	}

	/**
	 * Remove older content-hash generations of the same handle once a new one
	 * is in place, so source updates don't leave orphaned files behind.
	 *
	 * @param string $prefix  "{handle}-" filename prefix.
	 * @param string $ext     'css' or 'js'.
	 * @param string $current Filename of the generation to keep.
	 * @return int Number of stale files deleted.
	 */
	public static function delete_stale_variants( $prefix, $ext, $current ) {
		$files   = glob( BEPLUSPB_CACHE_DIR . $prefix . '*.' . $ext );
		$deleted = 0;
		if ( ! is_array( $files ) ) {
			return 0;
		}

		$pattern = '/^' . preg_quote( $prefix, '/' ) . '[a-f0-9]{12}\.' . $ext . '$/';
		foreach ( $files as $file ) {
			$name = basename( $file );
			if ( $name !== $current && preg_match( $pattern, $name ) ) {
				wp_delete_file( $file );
				++$deleted;
			}
		}
		return $deleted;
	}

	/**
	 * Emit a diagnostic line when WP_DEBUG and WP_DEBUG_LOG are both on.
	 *
	 * @param string $message Message without the plugin prefix.
	 */
	private static function debug_log( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[BEPLUSPB] ' . $message ); // phpcs:ignore
		}
	}

	// -------------------------------------------------------------------------
	// Per-page cache-disable check
	// -------------------------------------------------------------------------

	/**
	 * Return true if the current page is excluded from caching: its per-post "disable
	 * cache" box is ticked, or its URL matches "Exclude pages from cache and minify".
	 *
	 * Who is logged in is deliberately not considered here. Administrators are handled
	 * once, in bepluspb_boot_frontend() (they see the untouched page), and the Page Cache
	 * checks the visitor itself.
	 *
	 * @return bool
	 */
	public static function is_cache_disabled_for_page() {
		return self::is_page_excluded();
	}

	/**
	 * Return true if the current page is excluded from caching via per-page meta
	 * or URL pattern.
	 *
	 * @return bool
	 */
	private static function is_page_excluded() {
		if ( null !== self::$page_excluded ) {
			return self::$page_excluded;
		}

		$opts = bepluspb_get_options();

		$post_id = get_queried_object_id();
		if ( $post_id ) {
			$meta = get_post_meta( $post_id, '_bepluspb_disable_cache', true );
			if ( ! empty( $meta ) ) {
				self::$page_excluded = true;
				return true;
			}
		}

		$patterns = bepluspb_exclude_list( $opts, 'pages' );
		if ( ! empty( $patterns ) ) {
			$current_url = isset( $_SERVER['REQUEST_URI'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
				: '';
			$full_url    = home_url( $current_url );

			foreach ( $patterns as $pattern ) {
				if ( empty( $pattern ) ) {
					continue;
				}
				if (
					false !== strpos( $current_url, $pattern ) ||
					false !== strpos( $full_url, $pattern )
				) {
					self::$page_excluded = true;
					return true;
				}
			}
		}

		self::$page_excluded = false;
		return false;
	}

	/**
	 * Whether $src matches a keyword in the css_exclude ("Exclude CSS Files")
	 * setting. Shared with BEPLUSPB_UCSS so the same list protects a
	 * stylesheet from Minify CSS Files and Remove Unused CSS alike.
	 *
	 * @param  string $src Stylesheet URL.
	 * @return bool
	 */
	public static function is_css_file_excluded( $src ) {
		$opts     = bepluspb_get_options();
		$patterns = bepluspb_exclude_list( $opts, 'css' );

		foreach ( $patterns as $pattern ) {
			if ( '' !== $pattern && false !== strpos( $src, $pattern ) ) {
				return true;
			}
		}

		return false;
	}

	// -------------------------------------------------------------------------
	// URL -> filesystem path
	// -------------------------------------------------------------------------

	/**
	 * Convert a local asset URL to an absolute filesystem path.
	 *
	 * @param  string $src Full URL (may include query string).
	 * @return string|false Absolute path or false.
	 */
	public static function url_to_path( $src ) {
		$url = strtok( $src, '?' );

		// Only ever resolve genuine CSS/JS asset URLs to a filesystem path.
		// Every caller (maybe_minify_css/js, css.php inline, ucss.php) feeds
		// this enqueued stylesheet/script URLs, so anything that isn't a
		// .css/.js file has no legitimate reason to be turned into a path and
		// read from disk. Without this, a URL pointing at (say) wp-config.php
		// — which lives inside ABSPATH and therefore survives the realpath
		// prefix check below — could be read, "minified", and cached as a
		// world-readable .css file, leaking DB credentials. Extension gate
		// closes that off before any filesystem access happens.
		$ext = strtolower( pathinfo( $url, PATHINFO_EXTENSION ) );
		if ( 'css' !== $ext && 'js' !== $ext ) {
			return false;
		}

		$url_nr = preg_replace( '#^https?://#i', '//', $url );

		// Attempt 1: WP_CONTENT_URL -> WP_CONTENT_DIR.
		$content_url_nr = preg_replace( '#^https?://#i', '//', untrailingslashit( WP_CONTENT_URL ) );
		if ( '' !== $content_url_nr && 0 === strpos( $url_nr, $content_url_nr ) ) {
			$path = wp_normalize_path( WP_CONTENT_DIR . substr( $url_nr, strlen( $content_url_nr ) ) );
			$safe = self::validate_local_path( $path, WP_CONTENT_DIR );
			if ( false !== $safe ) {
				return $safe;
			}
		}

		// Attempt 2: site_url() -> ABSPATH.
		$site_url_nr = preg_replace( '#^https?://#i', '//', trailingslashit( site_url() ) );
		if ( '' !== $site_url_nr && 0 === strpos( $url_nr, $site_url_nr ) ) {
			$path = wp_normalize_path( trailingslashit( ABSPATH ) . substr( $url_nr, strlen( $site_url_nr ) ) );
			$safe = self::validate_local_path( $path, ABSPATH );
			if ( false !== $safe ) {
				return $safe;
			}
		}

		// Attempt 3: home_url() -> ABSPATH.
		$home_url_nr = preg_replace( '#^https?://#i', '//', trailingslashit( home_url() ) );
		if ( '' !== $home_url_nr && 0 === strpos( $url_nr, $home_url_nr ) ) {
			$path = wp_normalize_path( trailingslashit( ABSPATH ) . substr( $url_nr, strlen( $home_url_nr ) ) );
			$safe = self::validate_local_path( $path, ABSPATH );
			if ( false !== $safe ) {
				return $safe;
			}
		}

		return false;
	}

	/**
	 * Resolve a candidate path with realpath() and confirm it stays inside an
	 * allowed base directory.
	 *
	 * `wp_normalize_path()` only unifies slashes — it does NOT collapse `../`
	 * segments, so a crafted URL like `.../wp-content/../../etc/passwd` would
	 * still pass the earlier `strpos()` prefix check while pointing outside
	 * the intended tree. `realpath()` resolves `..`, `.`, and symlinks to the
	 * true canonical path (returning false if the file does not exist), after
	 * which we re-verify the canonical path is a descendant of the (also
	 * canonicalized) allowed base. Defence-in-depth: the src here comes from
	 * enqueued styles/scripts, but this function is shared by minify.php,
	 * css.php and ucss.php, and later features may feed it less-trusted input.
	 *
	 * @param  string $path Candidate absolute path (already slash-normalized).
	 * @param  string $base Allowed base directory the path must stay within.
	 * @return string|false Canonical path on success, false if invalid/outside.
	 */
	private static function validate_local_path( $path, $base ) {
		$real_path = realpath( $path );
		if ( false === $real_path || ! is_file( $real_path ) ) {
			return false;
		}

		$real_base = realpath( $base );
		if ( false === $real_base ) {
			return false;
		}

		$real_path = wp_normalize_path( $real_path );
		$real_base = trailingslashit( wp_normalize_path( $real_base ) );

		// Re-check the extension on the RESOLVED file: a `.css`/`.js`-named symlink
		// may point at wp-config.php, which the URL-level allowlist alone cannot see.
		$real_ext = strtolower( pathinfo( $real_path, PATHINFO_EXTENSION ) );
		if ( 'css' !== $real_ext && 'js' !== $real_ext ) {
			return false;
		}

		if ( 0 !== strpos( $real_path, $real_base ) ) {
			return false;
		}

		return $real_path;
	}

	// -------------------------------------------------------------------------
	// CSS minification
	// -------------------------------------------------------------------------

	/**
	 * Minify a CSS string.
	 *
	 * @param  string $css Raw CSS content.
	 * @return string Minified CSS.
	 */
	public static function minify_css( $css ) {
		$license_tokens = array();
		$lic_idx        = 0;
		$css            = preg_replace_callback(
			'/\/\*![\s\S]*?\*\//',
			function ( $m ) use ( &$license_tokens, &$lic_idx ) {
				$token                    = 'BEPLUSPBLIC' . $lic_idx . 'END';
				$license_tokens[ $token ] = $m[0];
				$lic_idx++;
				return $token;
			},
			$css
		);

		$css = preg_replace( '/\/\*[\s\S]*?\*\//', '', $css );

		// Protect quoted strings so whitespace/punctuation inside them is never altered.
		$strings = array();
		$css     = preg_replace_callback(
			'/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'/',
			function ( $m ) use ( &$strings ) {
				$token             = 'BEPLUSPBSTR' . count( $strings ) . 'END';
				$strings[ $token ] = $m[0];
				return $token;
			},
			$css
		);

		$css = preg_replace( '/\s+/', ' ', $css );
		$css = preg_replace( '/\s*([{};,>~])\s*/', '$1', $css );
		// Space AFTER a colon is never significant. Space BEFORE a colon is only safe to drop
		// inside declaration blocks: in a selector, `.a :hover` (descendant) != `.a:hover`.
		$css = preg_replace( '/:\s+/', ':', $css );
		$css = preg_replace_callback(
			'/\{([^{}]*)\}/',
			function ( $m ) {
				return '{' . preg_replace( '/\s+:/', ':', $m[1] ) . '}';
			},
			$css
		);
		$css = str_replace( ';}', '}', $css );

		foreach ( $strings as $token => $literal ) {
			$css = str_replace( $token, $literal, $css );
		}

		foreach ( $license_tokens as $token => $comment ) {
			$css = str_replace( $token, "\n" . $comment . "\n", $css );
		}

		return trim( $css );
	}

	// -------------------------------------------------------------------------
	// JS minification
	// -------------------------------------------------------------------------

	/**
	 * Minify a JavaScript string.
	 *
	 * @param  string $js Raw JavaScript content.
	 * @return string Minified JavaScript.
	 */
	public static function minify_js( $js ) {
		// Bundler output (webpack/terser: one very long line) is already minified, whatever its file
		// name: leave it alone. Rewriting it gains nothing and one wrong guess corrupts the file.
		if ( strlen( $js ) > 1000 && substr_count( $js, "\n" ) * 500 < strlen( $js ) ) {
			return $js;
		}
		$js = self::strip_js_comments( $js );
		$js = preg_replace( '/^[ \t]+/m', '', $js );
		$js = preg_replace( '/[ \t]+$/m', '', $js );
		$js = preg_replace( '/\n{3,}/', "\n\n", $js );

		return trim( $js );
	}

	/**
	 * Strip // and block comments from a JavaScript string.
	 *
	 * @param  string $js Raw JavaScript.
	 * @return string JS with comments stripped.
	 */
	private static function strip_js_comments( $js ) {
		return BEPLUSPB_Utils::strip_js_comments( $js, true );
	}

	// -------------------------------------------------------------------------
	// Cache directory management
	// -------------------------------------------------------------------------

	/**
	 * Create the cache directory if it does not already exist.
	 *
	 * @return bool True if the directory exists and is writable after the call.
	 */
	public static function ensure_cache_dir() {
		$dir = BEPLUSPB_CACHE_DIR;

		if ( ! file_exists( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_file_put_contents
			@file_put_contents( $dir . 'index.php', '<?php // Silence is golden.' );

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_file_put_contents
			@file_put_contents(
				$dir . '.htaccess',
				"Options -Indexes\n<FilesMatch \"\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|cgi|sh)$\">\n  Deny from all\n</FilesMatch>\n"
			);
		}

		return wp_is_writable( $dir );
	}

	/**
	 * Delete plugin-managed CSS, JS and UCSS disk artifacts.
	 *
	 * @return array{status:string,matched:int,deleted:int,failed:int}
	 */
	public static function clear_cache() {
		$dir    = BEPLUSPB_CACHE_DIR;
		$result = array(
			'status'  => 'skipped',
			'matched' => 0,
			'deleted' => 0,
			'failed'  => 0,
		);

		if ( ! file_exists( $dir ) || ! is_dir( $dir ) ) {
			delete_transient( 'bepluspb_cache_stats' );
			return $result;
		}

		// Dot-prefixed UCSS lock files and interrupted temp files are not matched
		// by the *.{css,js} glob below, so remove them explicitly.
		foreach ( array( '.ucss-*', '.bepluspb-tmp-*' ) as $hidden ) {
			$leftovers = glob( $dir . $hidden );
			if ( is_array( $leftovers ) ) {
				foreach ( $leftovers as $leftover ) {
					if ( is_file( $leftover ) ) {
						wp_delete_file( $leftover );
					}
				}
			}
		}

		$files             = glob( $dir . '*.{css,js}', GLOB_BRACE );
		$files             = is_array( $files ) ? array_filter( $files, 'is_file' ) : array();
		$result['matched'] = count( $files );
		foreach ( $files as $file ) {
			wp_delete_file( $file );
			if ( file_exists( $file ) ) {
				++$result['failed'];
			} else {
				++$result['deleted'];
			}
		}
		if ( 0 === $result['matched'] ) {
			$result['status'] = 'success';
		} elseif ( 0 === $result['failed'] ) {
			$result['status'] = 'success';
		} elseif ( 0 === $result['deleted'] ) {
			$result['status'] = 'failed';
		} else {
			$result['status'] = 'partial';
		}
		delete_transient( 'bepluspb_cache_stats' );
		// Stored pages link these files; keep them in step.
		do_action( 'bepluspb_assets_cache_cleared' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- prefixed.
		return $result;
	}

	/**
	 * Return detailed statistics about the cache directory.
	 *
	 * @return array
	 */
	public static function get_cache_stats() {
		$cached = get_transient( 'bepluspb_cache_stats' );
		if ( is_array( $cached ) ) {
			$dir                = BEPLUSPB_CACHE_DIR;
			$cached['exists']   = file_exists( $dir ) && is_dir( $dir );
			$cached['writable'] = ( $cached['exists'] && wp_is_writable( $dir ) );
			return $cached;
		}

		$dir = BEPLUSPB_CACHE_DIR;

		$stats = array(
			'count'    => 0,
			'size'     => 0,
			'oldest'   => false,
			'newest'   => false,
			'exists'   => file_exists( $dir ) && is_dir( $dir ),
			'writable' => ( file_exists( $dir ) && wp_is_writable( $dir ) ),
			'dir'      => $dir,
		);

		if ( ! $stats['exists'] ) {
			return $stats;
		}

		$files = glob( $dir . '*.{css,js}', GLOB_BRACE );
		if ( ! is_array( $files ) || empty( $files ) ) {
			set_transient( 'bepluspb_cache_stats', $stats, 60 );
			return $stats;
		}

		$stats['count'] = count( $files );

		$oldest = PHP_INT_MAX;
		$newest = 0;
		$total  = 0;

		foreach ( $files as $file ) {
			if ( ! is_file( $file ) ) {
				continue;
			}
			$mtime  = filemtime( $file );
			$total += filesize( $file );
			if ( $mtime < $oldest ) {
				$oldest = $mtime;
			}
			if ( $mtime > $newest ) {
				$newest = $mtime;
			}
		}

		$stats['size']   = $total;
		$stats['oldest'] = ( PHP_INT_MAX !== $oldest ) ? $oldest : false;
		$stats['newest'] = ( 0 !== $newest ) ? $newest : false;

		set_transient( 'bepluspb_cache_stats', $stats, 60 );

		return $stats;
	}

	/**
	 * Format a byte count as a human-readable string.
	 *
	 * @param  int $bytes Number of bytes.
	 * @return string
	 */
	public static function human_filesize( $bytes ) {
		$bytes = (int) $bytes;
		if ( $bytes >= 1048576 ) {
			return round( $bytes / 1048576, 2 ) . ' MB';
		}
		if ( $bytes >= 1024 ) {
			return round( $bytes / 1024, 1 ) . ' KB';
		}
		return $bytes . ' B';
	}
}
