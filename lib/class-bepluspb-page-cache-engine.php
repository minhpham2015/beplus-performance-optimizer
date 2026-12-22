<?php
/**
 * Beplus Performance Booster — page cache engine.
 *
 * Loaded EXTREMELY early: either from the tiny wp-content/advanced-cache.php
 * stub (before plugins, the theme, and most of WordPress exist) or from the
 * plugin file itself as a fallback. It therefore uses only plain PHP — no
 * WordPress functions — and every failure path must fall through to a normal
 * WordPress render ("fail open"). It never trusts request data: the Host is
 * checked against an allowlist, the URL path is reduced to a strict character
 * set before it becomes a filesystem path, and every delete is confined to the
 * cache root (CLAUDE.md hard rule #3 applies to this class too).
 *
 * @package Beplus_Performance_Booster
 */

// phpcs:disable WordPress.Security, WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors, WordPress.NamingConventions.PrefixAllGlobals

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'BEPLUSPB_Page_Cache_Engine', false ) ) {

	/** Static-HTML page cache: request matching, serving, writing and purging. */
	class BEPLUSPB_Page_Cache_Engine {

		/** Exact executable guard before the JSON payload of the config file. */
		const CONFIG_GUARD = "<?php exit; ?>\n";

		/** Config file name inside wp-content/. */
		const CONFIG_FILE = '.bepluspb_pc.php';

		/** Cache root, relative to wp-content/. */
		const CACHE_SUBDIR = '/cache/bepluspb-pages';

		/**
		 * Multisite only: directory inside wp-content/ with one "<site id>.php" config per site and one
		 * "h-<hash>.php" pointer per address (host + site path). Sites never write each other's files.
		 */
		const SITES_DIR = '.bepluspb_pc_sites';

		/** Never cache a body larger than this. */
		const MAX_BYTES = 5242880;

		/**
		 * Most variant files (scheme x device x language/currency x image format) kept for ONE URL.
		 * Cookie values are chosen by the visitor, so without a cap a single URL could be filled
		 * with unlimited copies.
		 */
		const MAX_VARIANTS = 96;

		/** Shape of a language or currency cookie value that may name a cached copy: en, vi, USD, en-US, pt_BR, zh-hant-tw. */
		const VARY_VALUE_REGEX = '/^[A-Za-z]{2,3}(?:[-_][A-Za-z0-9]{2,6}){0,2}$/D';

		/**
		 * Cookie-name prefixes that mean "this visitor sees personalised output".
		 * Matched against the START of the cookie name.
		 */
		const BYPASS_COOKIES = array(
			'wordpress_logged_in_',
			'wordpress_sec_',
			'wp-postpass_',
			'comment_author_',
			'wp_woocommerce_session_',
			'woocommerce_items_in_cart',
			'woocommerce_cart_hash',
			'woocommerce_recently_viewed',
			'edd_items_in_cart',
			'wordpress_no_cache',
			'bepluspb_nocache',
		);

		/** Path fragments that are never cached, whatever the settings say. */
		const BYPASS_PATHS = array(
			'/wp-admin',
			'/wp-login.php',
			'/wp-json',
			'/wp-cron.php',
			'/xmlrpc.php',
			'/wp-comments-post.php',
			'/wp-trackback.php',
			'/wp-sitemap',
			'/feed/',
			'/cart/',
			'/checkout/',
			'/my-account/',
			'/wc-api/',
		);

		/**
		 * Response headers PHP may have set that a cached copy must replay, because
		 * on a HIT neither the theme nor any plugin runs. Lower-case names only;
		 * Set-Cookie, Location, Cache-Control, Content-Type etc. are deliberately absent.
		 */
		const REPLAY_HEADERS = array(
			'x-frame-options',
			'content-security-policy',
			'content-security-policy-report-only',
			'x-content-type-options',
			'referrer-policy',
			'permissions-policy',
			'strict-transport-security',
			'cross-origin-opener-policy',
			'cross-origin-embedder-policy',
			'cross-origin-resource-policy',
			'x-robots-tag',
			'x-ua-compatible',
			'content-language',
			'x-pingback',
			'link',
		);

		/** A CSP nonce source such as 'nonce-abc123=='. */
		const NONCE_SOURCE_REGEX = "/'nonce-([A-Za-z0-9+\\/=_-]{8,128})'/";

		/** User-Agent fragments WordPress wp_is_mobile() treats as mobile. */
		const MOBILE_AGENTS = array( 'Mobile', 'Android', 'Silk/', 'Kindle', 'BlackBerry', 'Opera Mini', 'Opera Mobi' );

		/** Query parameters that do not change the rendered page. */
		const IGNORED_PARAMS = array( 'fbclid', 'gclid', 'msclkid', 'dclid', 'yclid', 'mc_cid', 'mc_eid', '_ga', '_gl', 'gad_source' );

		/**
		 * Request-level memo of the loaded configs: site id => config, or false when there is none.
		 * A single site is always id 0; on multisite the current site can change (switch_to_blog()).
		 *
		 * @var array
		 */
		private static $config = array();

		/**
		 * Memo of the site the address of this request belongs to (multisite, before WordPress knows it).
		 *
		 * @var int|null
		 */
		private static $request_site = null;

		/**
		 * Whether this is a network. Same constants as WordPress is_multisite(), which may not exist yet.
		 *
		 * @return bool
		 */
		public static function is_multisite() {
			if ( defined( 'MULTISITE' ) ) {
				return (bool) constant( 'MULTISITE' ); // is_multisite() may not exist yet.
			}
			return defined( 'SUBDOMAIN_INSTALL' ) || defined( 'VHOST' ) || defined( 'SUNRISE' );
		}

		/**
		 * The site this request (or the current switch_to_blog()) is about.
		 *
		 * WordPress sets $blog_id to 1 long before it knows the site of a network, so $current_blog
		 * tells whether $blog_id can be trusted. Until then the address decides.
		 *
		 * @return int Site id; 0 on a single site, or when the address belongs to no cached site.
		 */
		private static function site_id() {
			if ( ! self::is_multisite() ) {
				return 0;
			}
			if ( isset( $GLOBALS['current_blog'], $GLOBALS['blog_id'] ) ) {
				return (int) $GLOBALS['blog_id'];
			}
			if ( null === self::$request_site ) {
				self::$request_site = self::site_of_request( $_SERVER );
			}
			return self::$request_site;
		}

		/**
		 * Find the site an address belongs to: the longest site path wins ("/two/" before "/").
		 *
		 * @param array $server $_SERVER.
		 * @return int Site id, or 0.
		 */
		private static function site_of_request( array $server ) {
			$host = strtolower( (string) ( $server['HTTP_HOST'] ?? '' ) );
			if ( ! preg_match( '/^[a-z0-9.-]+(:[0-9]{1,5})?$/D', $host ) ) {
				return 0;
			}
			$segments = self::path_segments( explode( '?', (string) ( $server['REQUEST_URI'] ?? '' ), 2 )[0] );
			if ( null === $segments ) {
				return 0;
			}
			for ( $depth = min( 4, count( $segments ) ); $depth >= 0; $depth-- ) {
				$path = $depth ? '/' . implode( '/', array_slice( $segments, 0, $depth ) ) . '/' : '/';
				$site = self::pointer_target( $host, $path );
				if ( $site ) {
					return $site;
				}
			}
			return 0;
		}

		/**
		 * The site that owns an address. A pointer only counts while the config it names still lists
		 * that address, so a pointer left behind by a moved or deleted site is harmless.
		 *
		 * @param string $host Lower-case host[:port].
		 * @param string $path Site path with leading and trailing slash.
		 * @return int Site id, or 0.
		 */
		public static function pointer_target( $host, $path ) {
			$data = self::read_guarded( self::pointer_file( $host, $path ) );
			$site = is_array( $data ) ? (int) ( $data['site'] ?? 0 ) : 0;
			if ( $site < 1 ) {
				return 0;
			}
			$cfg = self::read_guarded( self::sites_dir() . '/' . $site . '.php' );
			$ok  = is_array( $cfg ) && ( $cfg['path'] ?? '' ) === $path && is_array( $cfg['hosts'] ?? null ) && in_array( $host, $cfg['hosts'], true );
			return $ok ? $site : 0;
		}

		/**
		 * Pointer file of one address. The hash keeps request data out of the file name.
		 *
		 * @param string $host Lower-case host[:port].
		 * @param string $path Site path.
		 * @return string
		 */
		public static function pointer_file( $host, $path ) {
			return self::sites_dir() . '/h-' . md5( $host . '|' . $path ) . '.php';
		}

		/**
		 * Directory of the per-site configs of a network.
		 *
		 * @return string
		 */
		public static function sites_dir() {
			return self::content_dir() . '/' . self::SITES_DIR;
		}

		/**
		 * Ids of the sites of a network that have a config, i.e. use the page cache.
		 *
		 * @return int[]
		 */
		public static function configured_sites() {
			$ids = array();
			foreach ( self::list_dir( self::sites_dir(), '', '.php' ) as $file ) {
				if ( preg_match( '/^([1-9][0-9]*)\.php$/D', basename( $file ), $m ) ) {
					$ids[] = (int) $m[1];
				}
			}
			return $ids;
		}

		/**
		 * Decode a file that starts with the exit guard.
		 *
		 * @param string $file File.
		 * @return mixed Decoded JSON, or null.
		 */
		private static function read_guarded( $file ) {
			$raw = is_file( $file ) ? @file_get_contents( $file ) : false;
			if ( false === $raw || 0 !== strpos( $raw, self::CONFIG_GUARD ) ) {
				return null;
			}
			return json_decode( substr( $raw, strlen( self::CONFIG_GUARD ) ), true );
		}

		/**
		 * Path to the guarded config file (of the current site on multisite).
		 *
		 * @return string
		 */
		public static function config_file() {
			if ( self::is_multisite() ) {
				return self::sites_dir() . '/' . self::site_id() . '.php';
			}
			return self::content_dir() . '/' . self::CONFIG_FILE;
		}

		/**
		 * Absolute cache root (no trailing slash). On multisite each site has its own, so storing,
		 * purging, counting and the size limit never reach another site's pages.
		 *
		 * @return string
		 */
		public static function cache_root() {
			return self::base_root() . ( self::is_multisite() ? '/site-' . self::site_id() : '' );
		}

		/**
		 * The directory that holds every cached page of the installation.
		 *
		 * @return string
		 */
		public static function base_root() {
			return self::content_dir() . self::CACHE_SUBDIR;
		}

		/**
		 * The wp-content directory without a trailing slash.
		 *
		 * @return string
		 */
		private static function content_dir() {
			return rtrim( defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content', '/\\' );
		}

		/**
		 * Read and validate the guarded config. Fails closed.
		 *
		 * @return array|null Config, or null when missing/invalid/disabled.
		 */
		public static function load_config() {
			$site = self::site_id();
			if ( isset( self::$config[ $site ] ) ) {
				return self::$config[ $site ] ? self::$config[ $site ] : null;
			}
			self::$config[ $site ] = false;

			$cfg = self::read_guarded( self::config_file() );
			if ( ! is_array( $cfg ) || empty( $cfg['enabled'] ) || empty( $cfg['hosts'] ) || ! is_array( $cfg['hosts'] ) ) {
				return null;
			}

			self::$config[ $site ] = array(
				'ttl'             => max( 60, (int) ( $cfg['ttl'] ?? 36000 ) ),
				'max_bytes'       => max( 0, min( 10240, (int) ( $cfg['max_mb'] ?? 0 ) ) ) * 1048576,
				'hosts'           => array_values( array_filter( array_map( 'strtolower', array_map( 'strval', $cfg['hosts'] ) ) ) ),
				'exclude_paths'   => isset( $cfg['exclude_paths'] ) && is_array( $cfg['exclude_paths'] ) ? array_map( 'strval', $cfg['exclude_paths'] ) : array(),
				'exclude_cookies' => isset( $cfg['exclude_cookies'] ) && is_array( $cfg['exclude_cookies'] ) ? array_map( array( __CLASS__, 'php_cookie_name' ), $cfg['exclude_cookies'] ) : array(),
				'accept_variants' => ! empty( $cfg['accept_variants'] ),
				'mobile'          => isset( $cfg['mobile'] ) && in_array( $cfg['mobile'], array( 'same', 'separate', 'auto', 'bypass' ), true ) ? $cfg['mobile'] : 'same',
				'vary_cookies'    => isset( $cfg['vary_cookies'] ) && is_array( $cfg['vary_cookies'] ) ? array_slice( array_values( array_filter( array_map( array( __CLASS__, 'php_cookie_name' ), $cfg['vary_cookies'] ), 'strlen' ) ), 0, 8 ) : array(),
				'path'            => isset( $cfg['path'] ) ? (string) $cfg['path'] : '/',
			);
			return self::$config[ $site ];
		}

		/**
		 * The name PHP will use in $_COOKIE for a configured cookie: it rewrites
		 * ".", " " and "[" to "_" in incoming names, so "my.cookie" arrives as "my_cookie".
		 *
		 * @param mixed $name Configured cookie name.
		 * @return string
		 */
		public static function php_cookie_name( $name ) {
			return strtr( (string) $name, ' .[', '___' );
		}

		/**
		 * Forget the memoised config (tests, config rewrites in the same request).
		 */
		public static function reset() {
			self::$config       = array();
			self::$request_site = null;
		}

		/**
		 * Whether the request is HTTPS, using the same signals as WordPress is_ssl().
		 *
		 * @param array $server $_SERVER.
		 * @return bool
		 */
		public static function is_https( array $server ) {
			if ( isset( $server['HTTPS'] ) && ( 'on' === strtolower( (string) $server['HTTPS'] ) || '1' === (string) $server['HTTPS'] ) ) {
				return true;
			}
			return isset( $server['SERVER_PORT'] ) && '443' === (string) $server['SERVER_PORT'];
		}

		/**
		 * Reduce a request path to a safe, canonical set of directory segments.
		 *
		 * @param string $path Request path (no query string), starting with "/".
		 * @return array|null List of segments ('' for the home page), or null to bypass.
		 */
		public static function path_segments( $path ) {
			if ( ! is_string( $path ) || '' === $path || '/' !== $path[0] || strlen( $path ) > 400 ) {
				return null;
			}
			if ( false !== strpos( $path, '//' ) || false !== strpos( $path, '\\' ) || preg_match( '/[\x00-\x20\x7f]/', $path ) ) {
				return null;
			}
			// Encoded dot, slash, backslash or NUL would be decoded by the web server / WP.
			if ( preg_match( '/%(2e|2f|5c|00)/i', $path ) || preg_match( '/%(?![0-9A-Fa-f]{2})/', $path ) ) {
				return null;
			}
			// WordPress resolves slugs case-insensitively; refuse mixed-case URLs so one
			// post cannot be stored under unbounded case permutations. Percent-encoded
			// hex digits (%C3) are legitimately upper-case and are ignored here.
			if ( preg_match( '/[A-Z]/', preg_replace( '/%[0-9A-Fa-f]{2}/', '', $path ) ) ) {
				return null;
			}

			$segments = array();
			foreach ( explode( '/', trim( $path, '/' ) ) as $segment ) {
				if ( '' === $segment ) {
					continue;
				}
				if ( strlen( $segment ) > 200 || '.' === $segment[0] || ! preg_match( '/^[A-Za-z0-9_.~%+-]+$/', $segment ) ) {
					return null;
				}
				// One canonical form per URL. WordPress emits lower-case hex, browsers upper-case, and
				// "/h%65llo/" is the same address as "/hello/": percent-encoded unreserved characters
				// (letters, digits, - . _ ~) are decoded so aliases cannot create extra copies.
				$segment = preg_replace_callback(
					'/%([0-9A-Fa-f]{2})/',
					static function ( $m ) {
						$char = chr( hexdec( $m[1] ) );
						return preg_match( '/^[A-Za-z0-9._~-]$/D', $char ) ? $char : strtolower( $m[0] );
					},
					$segment
				);
				// Decoding may have exposed what the raw path check could not see.
				if ( '.' === $segment[0] || preg_match( '/[A-Z]/', preg_replace( '/%[0-9a-f]{2}/', '', $segment ) ) ) {
					return null;
				}
				$segments[] = $segment;
			}
			return count( $segments ) > 12 ? null : $segments;
		}

		/**
		 * Whether the query string only carries parameters that never change the page.
		 *
		 * @param string $query Raw query string.
		 * @return bool
		 */
		public static function query_is_ignorable( $query ) {
			if ( '' === $query ) {
				return true;
			}
			foreach ( explode( '&', $query ) as $pair ) {
				if ( '' === $pair ) {
					continue;
				}
				$name = strtolower( urldecode( explode( '=', $pair, 2 )[0] ) );
				if ( 0 === strpos( $name, 'utm_' ) || in_array( $name, self::IGNORED_PARAMS, true ) ) {
					continue;
				}
				return false;
			}
			return true;
		}

		/**
		 * Whether the request comes from a device wp_is_mobile() would call mobile.
		 *
		 * @param array $server $_SERVER.
		 * @return bool
		 */
		public static function is_mobile_request( array $server ) {
			if ( isset( $server['HTTP_SEC_CH_UA_MOBILE'] ) ) {
				return '?1' === $server['HTTP_SEC_CH_UA_MOBILE'];
			}
			$agent = (string) ( $server['HTTP_USER_AGENT'] ?? '' );
			if ( '' === $agent ) {
				return false;
			}
			foreach ( self::MOBILE_AGENTS as $needle ) {
				if ( false !== strpos( $agent, $needle ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * File-name variant for the request: scheme, device, language/currency
		 * cookies and Accept-driven image formats each get their own copy.
		 *
		 * @param array       $cfg     Loaded config.
		 * @param array       $server  $_SERVER.
		 * @param array       $cookies $_COOKIE.
		 * @param string|null $device  Device token: null = follow the config, '' = none, 'd'/'m' = force.
		 * @return string|null e.g. "index-s-m-1a2b3c4d-avif.html", or null when a
		 *                     variant cookie has an unusable value (do not cache).
		 */
		public static function variant_file( array $cfg, array $server, array $cookies = array(), $device = null ) {
			$parts = array();
			if ( self::is_https( $server ) ) {
				$parts[] = 's';
			}
			if ( null === $device ) {
				$device = ( 'separate' === $cfg['mobile'] && self::is_mobile_request( $server ) ) ? 'm' : '';
			}
			if ( '' !== $device ) {
				$parts[] = $device; // 'm' mobile, 'd' desktop (device-aware pages in auto mode).
			}
			$pairs = array();
			foreach ( $cfg['vary_cookies'] as $name ) {
				if ( ! isset( $cookies[ $name ] ) || '' === $cookies[ $name ] ) {
					continue;
				}
				// The value is chosen by the visitor and becomes part of a file name: only a short
				// language/currency-style code may do so; anything else is simply not cached.
				if ( ! is_string( $cookies[ $name ] ) || strlen( $cookies[ $name ] ) > 16 || ! preg_match( self::VARY_VALUE_REGEX, $cookies[ $name ] ) ) {
					return null;
				}
				$pairs[] = $name . '=' . strtolower( $cookies[ $name ] );
			}
			if ( $pairs ) {
				sort( $pairs );
				$parts[] = substr( md5( implode( '&', $pairs ) ), 0, 8 );
			}
			if ( ! empty( $cfg['accept_variants'] ) ) {
				$accept = isset( $server['HTTP_ACCEPT'] ) ? strtolower( (string) $server['HTTP_ACCEPT'] ) : '';
				if ( false !== strpos( $accept, 'image/avif' ) ) {
					$parts[] = 'avif';
				} elseif ( false !== strpos( $accept, 'image/webp' ) ) {
					$parts[] = 'webp';
				}
			}
			return 'index' . ( $parts ? '-' . implode( '-', $parts ) : '' ) . '.html';
		}

		/**
		 * Whether any cookie marks this visitor as personalised.
		 *
		 * @param array $cfg     Loaded config.
		 * @param array $cookies $_COOKIE.
		 * @return bool
		 */
		public static function has_bypass_cookie( array $cfg, array $cookies ) {
			$prefixes = array_merge( self::BYPASS_COOKIES, $cfg['exclude_cookies'] );
			foreach ( array_keys( $cookies ) as $name ) {
				$name = (string) $name;
				foreach ( $prefixes as $prefix ) {
					if ( '' !== $prefix && 0 === strpos( $name, $prefix ) ) {
						return true;
					}
				}
			}
			return false;
		}

		/**
		 * Whether the path matches a built-in or configured exclusion.
		 *
		 * @param array  $cfg   Loaded config.
		 * @param string $path  Request path.
		 * @param string $query Raw query string.
		 * @return bool
		 */
		public static function is_excluded_path( array $cfg, $path, $query ) {
			$lower = strtolower( $path );
			if ( preg_match( '/\.(php|xml|txt|json|xsl)$/', $lower ) ) {
				return true;
			}
			foreach ( self::BYPASS_PATHS as $fragment ) {
				if ( false !== strpos( $lower . '/', $fragment ) ) {
					return true;
				}
			}
			$full = $path . ( '' !== $query ? '?' . $query : '' );
			foreach ( $cfg['exclude_paths'] as $pattern ) {
				// Patterns may be pasted as full URLs; only the path part matters here.
				$pattern = preg_replace( '#^https?://[^/]+#i', '', trim( $pattern ) );
				if ( '' !== $pattern && false !== strpos( $full, $pattern ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Decide whether this request may use the page cache and where its file lives.
		 *
		 * @param array|null $server  $_SERVER (defaults to the real one).
		 * @param array|null $cookies $_COOKIE (defaults to the real one).
		 * @return array|null {dir, file, path} or null when the request must bypass.
		 */
		public static function request_context( ?array $server = null, ?array $cookies = null ) {
			$server  = $server ?? $_SERVER;
			$cookies = $cookies ?? $_COOKIE;
			$cfg     = self::load_config();
			if ( ! $cfg ) {
				return null;
			}

			if ( 'GET' !== ( $server['REQUEST_METHOD'] ?? '' ) ) {
				return null;
			}
			if ( isset( $server['HTTP_AUTHORIZATION'] ) || isset( $server['PHP_AUTH_USER'] ) || isset( $server['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
				return null;
			}
			if ( 'xmlhttprequest' === strtolower( (string) ( $server['HTTP_X_REQUESTED_WITH'] ?? '' ) ) ) {
				return null;
			}
			if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_INSTALLING' ) && WP_INSTALLING ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
				return null;
			}

			$host = strtolower( (string) ( $server['HTTP_HOST'] ?? '' ) );
			if ( ! preg_match( '/^[a-z0-9.-]+(:[0-9]{1,5})?$/', $host ) || ! in_array( $host, $cfg['hosts'], true ) ) {
				return null;
			}

			$uri = (string) ( $server['REQUEST_URI'] ?? '' );
			if ( '' === $uri || '/' !== $uri[0] ) {
				return null;
			}
			$parts = explode( '?', $uri, 2 );
			$path  = $parts[0];
			$query = $parts[1] ?? '';
			if ( false !== strpos( $query, '#' ) || ! self::query_is_ignorable( $query ) ) {
				return null;
			}

			$segments = self::path_segments( $path );
			if ( null === $segments || self::is_excluded_path( $cfg, $path, $query ) || self::has_bypass_cookie( $cfg, $cookies ) ) {
				return null;
			}

			if ( 'bypass' === $cfg['mobile'] && self::is_mobile_request( $server ) ) {
				return null;
			}
			$dir          = self::cache_root() . '/' . str_replace( ':', '_', $host ) . ( $segments ? '/' . implode( '/', $segments ) : '' );
			$device_file  = null;
			$device_files = array();
			if ( 'auto' === $cfg['mobile'] ) {
				// One shared copy, unless the page itself asked WordPress whether the visitor is on mobile:
				// only then are separate desktop/mobile copies (index-d / index-m) stored.
				$variant = self::variant_file( $cfg, $server, $cookies, '' );
				$desktop = self::variant_file( $cfg, $server, $cookies, 'd' );
				$mobile  = self::variant_file( $cfg, $server, $cookies, 'm' );
				if ( null === $variant || null === $desktop || null === $mobile ) {
					return null;
				}
				$device_files = array( $dir . '/' . $desktop, $dir . '/' . $mobile );
				$device_file  = self::is_mobile_request( $server ) ? $device_files[1] : $device_files[0];
			} else {
				$variant = self::variant_file( $cfg, $server, $cookies );
				if ( null === $variant ) {
					return null;
				}
			}

			return array(
				'dir'          => $dir,
				'file'         => $dir . '/' . $variant,
				'device_file'  => $device_file,
				'device_files' => $device_files,
				'path'         => $path,
			);
		}

		/**
		 * Serve a fresh cached copy and stop, or return so WordPress renders normally.
		 */
		public static function serve() {
			if ( headers_sent() ) {
				return;
			}
			$ctx = self::request_context();
			if ( ! $ctx ) {
				return;
			}
			$cfg = self::load_config();

			// A device-specific copy (page that depends on wp_is_mobile()) wins over the shared one.
			$file  = null;
			$mtime = false;
			foreach ( array_filter( array( $ctx['device_file'], $ctx['file'] ) ) as $candidate ) {
				$time = is_file( $candidate ) && ! is_link( $candidate ) ? @filemtime( $candidate ) : false;
				if ( false !== $time && ( time() - $time ) <= $cfg['ttl'] ) {
					$file  = $candidate;
					$mtime = $time;
					break;
				}
			}
			if ( null === $file ) {
				return;
			}
			$body = @file_get_contents( $file );
			if ( false === $body || '' === $body ) {
				return;
			}
			$meta = self::read_meta( $file );

			// CSP nonces are only a defence if they are unpredictable per response: give this
			// response fresh ones, in the body and in the headers, instead of sharing the stored one.
			$headers = $meta['h'];
			if ( $meta['n'] ) {
				try {
					foreach ( $meta['n'] as $old ) {
						$new     = bin2hex( random_bytes( 16 ) );
						$body    = str_replace( $old, $new, $body );
						$headers = str_replace( $old, $new, $headers );
					}
				} catch ( \Throwable $e ) {
					return; // No randomness available: render the page normally.
				}
			}

			if ( $cfg['accept_variants'] ) {
				header( 'Vary: Accept', false );
			}
			if ( 'separate' === $cfg['mobile'] || ( null !== $ctx['device_file'] && $file === $ctx['device_file'] ) ) {
				header( 'Vary: User-Agent', false );
			}
			// The theme and plugins never ran for this response: replay what they set when the page was built.
			// The first line of each name REPLACES anything already sent (fallback mode runs after
			// other plugins loaded; two different X-Frame-Options values would be invalid); further
			// lines of the same name (Link, CSP) are appended.
			$sent = array();
			foreach ( $headers as $line ) {
				$name = strtolower( strstr( $line, ':', true ) );
				header( $line, ! isset( $sent[ $name ] ) );
				$sent[ $name ] = true;
			}
			header( 'Cache-Control: max-age=0, must-revalidate' );
			header( 'X-Beplus-Page-Cache: HIT' );

			if ( ! $meta['n'] ) {
				// With rotating nonces the body differs on every response, so it must never be revalidated as unchanged.
				header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $mtime ) . ' GMT' );
				$since = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( (string) $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) : false;
				if ( false !== $since && $since >= $mtime ) {
					header( 'HTTP/1.1 304 Not Modified', true, 304 );
					exit;
				}
			}

			header( 'Content-Type: text/html; charset=UTF-8' );
			echo $body;
			exit;
		}

		/**
		 * Path of the header sidecar belonging to a cached page.
		 *
		 * @param string $file Path of the index*.html file.
		 * @return string
		 */
		public static function header_file( $file ) {
			return substr( $file, 0, -5 ) . '.hdr';
		}

		/**
		 * Keep only allowlisted, single-line, printable headers.
		 *
		 * Applied when storing AND when replaying, so a tampered sidecar can never
		 * inject a header (no CR/LF, no Set-Cookie, no Location).
		 *
		 * @param array $lines Header lines such as "X-Frame-Options: SAMEORIGIN".
		 * @return string[]
		 */
		public static function sanitize_headers( array $lines ) {
			$out = array();
			foreach ( $lines as $line ) {
				if ( ! is_string( $line ) || ! preg_match( '/^([A-Za-z][A-Za-z0-9-]{0,60}):[ \t]*([\x20-\x7e]{1,2000})$/', $line, $m ) ) {
					continue;
				}
				if ( in_array( strtolower( $m[1] ), self::REPLAY_HEADERS, true ) ) {
					$out[] = $m[1] . ': ' . trim( $m[2] );
				}
				if ( count( $out ) >= 20 ) {
					break;
				}
			}
			return $out;
		}

		/**
		 * Metadata recorded next to a cached page.
		 *
		 * @param string $file Path of the index*.html file.
		 * @return array{h:string[],n:string[]} Replay headers and CSP nonces to rotate.
		 */
		public static function read_meta( $file ) {
			$meta = array(
				'h' => array(),
				'n' => array(),
			);
			$path = self::header_file( $file );
			if ( ! is_file( $path ) || is_link( $path ) ) {
				return $meta;
			}
			$raw  = @file_get_contents( $path );
			$data = false === $raw ? null : json_decode( $raw, true );
			if ( ! is_array( $data ) ) {
				return $meta;
			}
			// Accepts an object with "h" (headers) and "n" (nonces) lists, or a bare list of header lines.
			$lines     = isset( $data['h'] ) && is_array( $data['h'] ) ? $data['h'] : ( isset( $data['n'] ) ? array() : $data );
			$meta['h'] = self::sanitize_headers( $lines );
			if ( isset( $data['n'] ) && is_array( $data['n'] ) ) {
				foreach ( $data['n'] as $nonce ) {
					if ( is_string( $nonce ) && preg_match( '/^[A-Za-z0-9+\/=_-]{8,128}$/D', $nonce ) ) {
						$meta['n'][] = $nonce;
					}
				}
				$meta['n'] = array_slice( array_values( array_unique( $meta['n'] ) ), 0, 4 );
			}
			return $meta;
		}

		/**
		 * Headers recorded for a cached page.
		 *
		 * @param string $file Path of the index*.html file.
		 * @return string[]
		 */
		public static function read_headers( $file ) {
			return self::read_meta( $file )['h'];
		}

		/**
		 * CSP nonces used by a page: in its Content-Security-Policy headers or its CSP meta tag.
		 *
		 * @param string[] $headers Sanitised replay headers.
		 * @param string   $html    Final HTML.
		 * @return string[]
		 */
		public static function extract_nonces( array $headers, $html ) {
			$sources = array();
			foreach ( $headers as $line ) {
				if ( 0 === stripos( $line, 'content-security-policy' ) ) {
					$sources[] = $line;
				}
			}
			if ( preg_match_all( '/<meta\b[^>]*http-equiv\s*=\s*["\']?content-security-policy[^>]*>/i', $html, $tags ) ) {
				$sources = array_merge( $sources, $tags[0] );
			}
			$nonces = array();
			foreach ( $sources as $source ) {
				if ( preg_match_all( self::NONCE_SOURCE_REGEX, $source, $m ) ) {
					$nonces = array_merge( $nonces, $m[1] );
				}
			}
			return array_slice( array_values( array_unique( $nonces ) ), 0, 4 );
		}

		/**
		 * Delete a cached page together with its sidecars.
		 *
		 * @param string $file Path of the index*.html file.
		 * @return bool Whether the page file was removed.
		 */
		private static function remove_page( $file ) {
			$removed = is_file( $file ) && @unlink( $file );
			foreach ( array( '.hdr', '.lst' ) as $ext ) {
				$sidecar = substr( $file, 0, -5 ) . $ext;
				if ( is_file( $sidecar ) ) {
					@unlink( $sidecar );
				}
			}
			return $removed;
		}

		/**
		 * Atomically store a rendered page.
		 *
		 * @param array  $ctx     Result of request_context().
		 * @param string $html    Final HTML.
		 * @param array  $headers Response headers to replay on a HIT (filtered here).
		 * @param array  $flags   device: page depends on wp_is_mobile() (auto mode stores per-device copies);
		 *                        lists_others: page shows posts/comments other than its own.
		 * @return bool
		 */
		public static function store( array $ctx, $html, array $headers = array(), array $flags = array() ) {
			if ( ! is_string( $html ) || '' === $html || strlen( $html ) > self::MAX_BYTES ) {
				return false;
			}
			$root = self::cache_root();
			if ( ! self::ensure_root( $root ) ) {
				return false;
			}
			$dir = $ctx['dir'];
			// The context was built from validated segments, but re-assert confinement.
			if ( 0 !== strpos( $dir . '/', $root . '/' ) || false !== strpos( $dir, '..' ) ) {
				return false;
			}
			if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) {
				return false;
			}

			$device = ! empty( $flags['device'] ) && ! empty( $ctx['device_file'] );
			$target = $device ? $ctx['device_file'] : $ctx['file'];

			// A NEW variant is refused once the URL already has plenty; refreshing an existing one is always allowed.
			if ( ! is_file( $target ) && self::count_variants( $dir ) >= self::MAX_VARIANTS ) {
				return false;
			}

			// Sidecars first: a HIT may then miss a header only if this write fails, never see stale ones.
			$replay = self::sanitize_headers( $headers );
			$nonces = self::extract_nonces( $replay, $html );
			$hdr    = self::header_file( $target );
			if ( $replay || $nonces ) {
				$meta = array( 'h' => $replay );
				if ( $nonces ) {
					$meta['n'] = $nonces;
				}
				if ( ! self::write_atomic( $dir, $hdr, (string) json_encode( $meta ) ) ) {
					return false;
				}
			} elseif ( is_file( $hdr ) ) {
				@unlink( $hdr );
			}
			$lst = substr( $target, 0, -5 ) . '.lst';
			if ( ! empty( $flags['lists_others'] ) ) {
				if ( ! self::write_atomic( $dir, $lst, '' ) ) {
					return false;
				}
			} elseif ( is_file( $lst ) ) {
				@unlink( $lst );
			}
			if ( ! self::write_atomic( $dir, $target, $html ) ) {
				return false;
			}

			self::maybe_gc( $root );

			// Keep the copies consistent: a page that depends on the device must not also leave a
			// shared copy for the other device to pick up, and a device-independent page needs no per-device copies.
			if ( ! empty( $ctx['device_files'] ) ) {
				foreach ( $device ? array( $ctx['file'] ) : $ctx['device_files'] as $stale ) {
					self::remove_page( $stale );
				}
			}
			return true;
		}

		/**
		 * Remove expired pages about once a day, from the request that stores a page.
		 *
		 * The daily WP-Cron event does this too, but cron may be disabled (DISABLE_WP_CRON with
		 * no system cron) and expired files would then pile up on disk forever.
		 *
		 * @param string $root Cache root.
		 */
		private static function maybe_gc( $root ) {
			if ( ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ) {
				return; // The daily WP-Cron event handles it.
			}
			$marker = $root . '/.gc';
			$mtime  = is_file( $marker ) ? @filemtime( $marker ) : 0;
			if ( $mtime && ( time() - $mtime ) < 86400 ) {
				return;
			}
			@touch( $marker ); // Claim the slot first so concurrent requests do not all walk the tree.
			self::gc( 20000 );
		}

		/**
		 * Entries of one directory whose name starts/ends with the given strings.
		 *
		 * Replaces glob(): the install path may contain glob metacharacters ("[", "]", "*", "?",
		 * "{"), in which case glob() quietly matches nothing and purges silently fail.
		 *
		 * @param string $dir       Directory.
		 * @param string $prefix    Required file-name prefix ('' for any).
		 * @param string $suffix    Required file-name suffix ('' for any).
		 * @param bool   $only_dirs True for sub-directories only, false for files only.
		 * @return string[] Full paths. Symbolic links are never returned.
		 */
		private static function list_dir( $dir, $prefix = '', $suffix = '', $only_dirs = false ) {
			$out = array();
			if ( ! is_dir( $dir ) || is_link( $dir ) ) {
				return $out;
			}
			foreach ( new DirectoryIterator( $dir ) as $entry ) {
				if ( $entry->isDot() || $entry->isLink() || ( $only_dirs ? ! $entry->isDir() : ! $entry->isFile() ) ) {
					continue;
				}
				$name = $entry->getFilename();
				if ( ( '' === $prefix || 0 === strpos( $name, $prefix ) ) && ( '' === $suffix || substr( $name, -strlen( $suffix ) ) === $suffix ) ) {
					$out[] = $entry->getPathname();
				}
			}
			return $out;
		}

		/**
		 * Number of cached page variants in one URL directory.
		 *
		 * Uses a directory iterator rather than glob(): the path may contain glob metacharacters.
		 *
		 * @param string $dir URL directory.
		 * @return int
		 */
		private static function count_variants( $dir ) {
			$count = 0;
			if ( ! is_dir( $dir ) ) {
				return 0;
			}
			foreach ( new DirectoryIterator( $dir ) as $entry ) {
				$name = $entry->getFilename();
				if ( $entry->isFile() && 0 === strpos( $name, 'index' ) && '.html' === substr( $name, -5 ) ) {
					++$count;
				}
			}
			return $count;
		}

		/**
		 * Write a file via temp file + rename.
		 *
		 * @param string $dir  Directory (already confined).
		 * @param string $dest Destination path inside $dir.
		 * @param string $data Bytes.
		 * @return bool
		 */
		private static function write_atomic( $dir, $dest, $data ) {
			$tmp = @tempnam( $dir, '.tmp-' );
			if ( false === $tmp ) {
				return false;
			}
			if ( false === @file_put_contents( $tmp, $data ) || ! @chmod( $tmp, 0644 ) || ! @rename( $tmp, $dest ) ) {
				@unlink( $tmp );
				return false;
			}
			return true;
		}

		/**
		 * Create the cache root and its web-protection files.
		 *
		 * @param string $root Cache root.
		 * @return bool
		 */
		public static function ensure_root( $root ) {
			if ( ! is_dir( $root ) ) {
				if ( ! @mkdir( $root, 0755, true ) && ! is_dir( $root ) ) {
					return false;
				}
			}
			if ( ! is_file( $root . '/index.php' ) ) {
				@file_put_contents( $root . '/index.php', "<?php // Silence is golden.\n" );
			}
			if ( ! is_file( $root . '/.htaccess' ) ) {
				// Cached pages are public HTML, but never list or execute anything here.
				@file_put_contents( $root . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|cgi|sh)$\">\n  Deny from all\n</FilesMatch>\n" );
			}
			return is_dir( $root ) && is_writable( $root );
		}

		/**
		 * Delete the cached variants of one URL path, optionally with /page/N/ below it.
		 *
		 * @param string $path       URL path, e.g. "/blog/post/".
		 * @param array  $hosts      Hosts to purge (defaults to the configured ones).
		 * @param bool   $pagination Also remove the "page" sub-directory (archives, home).
		 * @return int Number of files removed.
		 */
		public static function purge_path( $path, ?array $hosts = null, $pagination = false ) {
			$cfg = self::load_config();
			if ( null === $hosts ) {
				$hosts = $cfg ? $cfg['hosts'] : array();
			}
			$segments = self::path_segments( $path );
			if ( null === $segments ) {
				return 0;
			}
			$root    = self::cache_root();
			$removed = 0;
			foreach ( $hosts as $host ) {
				$dir = $root . '/' . str_replace( ':', '_', strtolower( $host ) ) . ( $segments ? '/' . implode( '/', $segments ) : '' );
				if ( ! is_dir( $dir ) || is_link( $dir ) ) {
					continue;
				}
				foreach ( self::list_dir( $dir, 'index', '.html' ) as $file ) {
					if ( @unlink( $file ) ) {
						++$removed;
					}
				}
				foreach ( array_merge( self::list_dir( $dir, 'index', '.hdr' ), self::list_dir( $dir, 'index', '.lst' ) ) as $file ) {
					@unlink( $file );
				}
				if ( $pagination ) {
					// Archive pagination (page/N) and comment pagination (comment-page-N).
					$subdirs = array_merge( array( $dir . '/page' ), self::list_dir( $dir, 'comment-page-', '', true ) );
					foreach ( $subdirs as $subdir ) {
						if ( is_dir( $subdir ) && ! is_link( $subdir ) ) {
							$removed += self::remove_tree( $subdir, $root, true );
						}
					}
				}
			}
			return $removed;
		}

		/**
		 * Remove every cached page. Keeps the root and its protection files.
		 *
		 * @return array{status:string,matched:int,deleted:int,failed:int}
		 */
		public static function purge_all() {
			$result = array(
				'status'  => 'skipped',
				'matched' => 0,
				'deleted' => 0,
				'failed'  => 0,
			);
			$root   = self::cache_root();
			if ( ! is_dir( $root ) || is_link( $root ) ) {
				return $result;
			}
			$before = self::count_files( $root );
			foreach ( self::list_dir( $root, '', '', true ) as $host_dir ) {
				self::remove_tree( $host_dir, $root, true );
			}
			// A symbolic link planted in the root is removed, never followed (list_dir() skips links).
			foreach ( new DirectoryIterator( $root ) as $entry ) {
				if ( ! $entry->isDot() && $entry->isLink() ) {
					@unlink( $entry->getPathname() );
				}
			}
			$after             = self::count_files( $root );
			$result['matched'] = $before['files'];
			$result['failed']  = $after['files'];
			$result['deleted'] = max( 0, $before['files'] - $after['files'] );
			if ( 0 === $result['failed'] ) {
				$result['status'] = 'success';
			} else {
				$result['status'] = 0 === $result['deleted'] ? 'failed' : 'partial';
			}
			return $result;
		}

		/**
		 * Remove the cached pages of every site of a network (plugin, theme or shared user changes).
		 */
		public static function purge_network() {
			foreach ( self::list_dir( self::base_root(), 'site-', '', true ) as $root ) {
				foreach ( self::list_dir( $root, '', '', true ) as $host_dir ) {
					self::remove_tree( $host_dir, $root, true );
				}
			}
		}

		/**
		 * Multisite: drop what older versions shared between all sites (one config, one page tree).
		 */
		public static function remove_shared_leftovers() {
			$shared = self::content_dir() . '/' . self::CONFIG_FILE;
			if ( ! self::is_multisite() || ! is_file( $shared ) ) {
				return;
			}
			@unlink( $shared );
			$base = self::base_root();
			foreach ( self::list_dir( $base, '', '', true ) as $dir ) {
				if ( ! preg_match( '/^site-[0-9]+$/D', basename( $dir ) ) ) {
					self::remove_tree( $dir, $base, true );
				}
			}
		}

		/**
		 * Remove the current cache root once it is empty of pages (site deleted, plugin uninstalled).
		 *
		 * @param string|null $root Root to remove (defaults to the current one).
		 */
		public static function remove_root( $root = null ) {
			$root = $root ?? self::cache_root();
			foreach ( array( 'index.php', '.htaccess', '.gc' ) as $support ) {
				if ( is_file( $root . '/' . $support ) ) {
					@unlink( $root . '/' . $support );
				}
			}
			if ( is_dir( $root ) ) {
				@rmdir( $root ); // Only succeeds when empty.
			}
		}

		/**
		 * Remove every page that listed content other than its own (recent/related
		 * posts, recent comments…) when it was built, wherever it lives.
		 *
		 * @return int|false Pages removed, or false when the tree was too large to
		 *                   walk (the caller should purge everything instead).
		 */
		public static function purge_flagged() {
			$root = self::cache_root();
			if ( ! is_dir( $root ) || is_link( $root ) ) {
				return 0;
			}
			$found    = array();
			$seen     = 0;
			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $entry ) {
				if ( ++$seen > 200000 ) {
					return false;
				}
				$name = $entry->getFilename();
				if ( $entry->isFile() && ! $entry->isLink() && 0 === strpos( $name, 'index' ) && '.lst' === substr( $name, -4 ) ) {
					$found[] = substr( $entry->getPathname(), 0, -4 ) . '.html';
				}
			}
			$removed = 0;
			foreach ( $found as $page ) {
				if ( self::remove_page( $page ) ) {
					++$removed;
				} else {
					@unlink( substr( $page, 0, -5 ) . '.lst' );
				}
			}
			return $removed;
		}

		/**
		 * Delete files older than the TTL (and orphaned temp files); prune empty dirs.
		 *
		 * @param int $max_entries Stop after looking at this many entries (0 = no limit). A request that
		 *                         runs this opportunistically must not walk a huge tree.
		 * @return int Files removed.
		 */
		public static function gc( $max_entries = 0 ) {
			$cfg  = self::load_config();
			$ttl  = $cfg ? $cfg['ttl'] : 36000;
			$root = self::cache_root();
			if ( ! is_dir( $root ) || is_link( $root ) ) {
				return 0;
			}
			$removed  = 0;
			$cutoff   = time() - $ttl;
			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
			$looked   = 0;
			$kept     = array(); // Pages that survived the TTL pass: array( mtime, size, path ), for the size limit.
			$cut_off  = false;   // The walk stopped early, so the totals below would be incomplete.
			foreach ( $iterator as $entry ) {
				if ( $max_entries > 0 && ++$looked > $max_entries ) {
					$cut_off = true;
					break;
				}
				$path = $entry->getPathname();
				if ( $entry->isLink() ) {
					continue;
				}
				if ( $entry->isFile() ) {
					$name = $entry->getFilename();
					if ( 0 === strpos( $name, 'index' ) && in_array( substr( $name, -4 ), array( '.hdr', '.lst' ), true ) ) {
						// Orphaned sidecar (its page was purged or expired).
						if ( ! is_file( substr( $path, 0, -4 ) . '.html' ) ) {
							@unlink( $path );
						}
					} elseif ( ( 0 === strpos( $name, 'index' ) && '.html' === substr( $name, -5 ) && $entry->getMTime() < $cutoff ) || ( 0 === strpos( $name, '.tmp-' ) && $entry->getMTime() < time() - 3600 ) ) {
						if ( self::remove_page( $path ) ) {
							++$removed;
						}
					} elseif ( 0 === strpos( $name, 'index' ) && '.html' === substr( $name, -5 ) && count( $kept ) < 50000 ) {
						$kept[] = array( $entry->getMTime(), $entry->getSize(), $path );
					}
				} elseif ( $entry->isDir() && dirname( $path ) !== $root ) {
					@rmdir( $path ); // Only succeeds when empty.
				}
			}
			// Optional size limit: drop the oldest pages until the cache is at 90% of it. Only from a complete
			// walk (a partial one would under-count and evict too little or the wrong files).
			$max_bytes = $cfg ? (int) $cfg['max_bytes'] : 0;
			if ( $max_bytes > 0 && ! $cut_off && count( $kept ) < 50000 ) {
				$total = 0;
				foreach ( $kept as $page ) {
					$total += $page[1];
				}
				if ( $total > $max_bytes ) {
					usort(
						$kept,
						static function ( $a, $b ) {
							return $a[0] <=> $b[0];
						}
					);
					$target = (int) ( $max_bytes * 0.9 );
					foreach ( $kept as $page ) {
						if ( $total <= $target ) {
							break;
						}
						if ( self::remove_page( $page[2] ) ) {
							$total -= $page[1];
							++$removed;
						}
					}
				}
			}
			return $removed;
		}

		/**
		 * Count cached pages and bytes (bounded so a huge cache cannot stall the admin).
		 *
		 * @param string|null $root Cache root.
		 * @return array{files:int,bytes:int,truncated:bool}
		 */
		public static function count_files( $root = null ) {
			$root  = $root ?? self::cache_root();
			$stats = array(
				'files'     => 0,
				'bytes'     => 0,
				'truncated' => false,
			);
			if ( ! is_dir( $root ) ) {
				return $stats;
			}
			$seen     = 0;
			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $entry ) {
				if ( ++$seen > 50000 ) {
					$stats['truncated'] = true;
					break;
				}
				if ( $entry->isFile() && ! $entry->isLink() && 0 === strpos( $entry->getFilename(), 'index' ) && '.html' === substr( $entry->getFilename(), -5 ) ) {
					++$stats['files'];
					$stats['bytes'] += $entry->getSize();
				}
			}
			return $stats;
		}

		/**
		 * Recursively delete a directory tree confined to the cache root. Symlinks
		 * are unlinked, never followed.
		 *
		 * @param string $dir         Directory to delete.
		 * @param string $root        Cache root the directory must live in.
		 * @param bool   $remove_self Remove $dir itself as well.
		 * @return int Files removed.
		 */
		private static function remove_tree( $dir, $root, $remove_self ) {
			$real_root = realpath( $root );
			$real_dir  = realpath( $dir );
			if ( false === $real_root || false === $real_dir || 0 !== strpos( $real_dir . '/', $real_root . '/' ) || $real_dir === $real_root ) {
				return 0;
			}
			$removed  = 0;
			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $real_dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
			foreach ( $iterator as $entry ) {
				if ( $entry->isLink() || $entry->isFile() ) {
					if ( @unlink( $entry->getPathname() ) ) {
						++$removed;
					}
				} elseif ( $entry->isDir() ) {
					@rmdir( $entry->getPathname() );
				}
			}
			if ( $remove_self ) {
				@rmdir( $real_dir );
			}
			return $removed;
		}
	}
}
