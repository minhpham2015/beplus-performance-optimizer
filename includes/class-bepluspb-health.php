<?php
/**
 * Optimization score of the Overview: what fits this site, what is switched on, and whether it works.
 *
 * Judging, evaluate(), is pure (no WordPress calls besides translation). A check, measure(), opens the home page of this site twice,
 * as a visitor, and up to MAX_FILES of the plugin's own files found in it (or one file of WordPress when there is none). It never opens another address.
 *
 * check_files() is the same look at the headers for the "Browser cache" card: four files of WordPress, one per kind.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Optimization score.
 */
class BEPLUSPB_Health {

	const OPTION    = 'bepluspb_health'; // Last check, not autoloaded.
	const MAX_AGE   = DAY_IN_SECONDS;
	const MAX_FILES = 4;

	const FILES_OPTION = 'bepluspb_browser_cache'; // Last look at TEST_FILES, not autoloaded.
	const TEST_FILES   = array( // Kind => file every WordPress has.
		'css'   => 'css/dashicons.min.css',
		'js'    => 'js/jquery/jquery.min.js',
		'image' => 'images/w-logo-blue.png',
		'font'  => 'fonts/dashicons.woff2',
	);

	/**
	 * Judge the site.
	 *
	 * @param array      $opts  Current option values.
	 * @param array      $plan  Recommended values for this site (BEPLUSPB_Recommendations). What it leaves off is not asked for.
	 * @param array      $env   'pages_on' bool, 'pages_error' bool, 'writable' bool (folder of the minified files), 'nginx' bool,
	 *                          'kept' bool|null (answer of a newer check_files(), null = none).
	 * @param array|null $live  Result of measure(), or null when there is none for these settings.
	 * @return array 'percent' int, 'status' off|testing|broken|good|fair|low, 'done' int, 'total' int, 'items' array of
	 *               array( id, label, text, state ok|part|off|bad, tab, points, missing ).
	 */
	public static function evaluate( $opts, $plan, $env, $live = null ) {
		$on      = ! empty( $opts['cache_enabled'] );
		$testing = $on && ! empty( $opts['safe_mode_admins_only'] );
		$has     = static function ( $key ) use ( $opts ) {
			return ! empty( $opts[ $key ] );
		};
		$wanted  = static function ( $key ) use ( $plan ) {
			return ! empty( $plan[ $key ] );
		};
		// Safe testing shows visitors the original pages, so what a visitor gets says nothing about the settings.
		$seen     = ( $on && ! $testing && is_array( $live ) && 200 === $live['code'] ) ? $live : null;
		$pages_on = $testing || ! $on ? $has( 'page_cache_enabled' ) : ! empty( $env['pages_on'] ); // It rests during Safe testing and while all is off.
		$writable = ! empty( $env['writable'] );
		$items    = array();
		$add      = static function ( $id, $label, $points, $state, $text, $tab ) use ( &$items ) {
			$items[] = array(
				'id'     => $id,
				'label'  => $label,
				'points' => $points,
				'state'  => $state,
				'text'   => $text,
				'tab'    => $tab,
			);
		};

		// Page cache.
		$state = 'ok';
		$text  = __( 'Visitors get a stored copy at once', 'beplus-performance-booster' );
		if ( ! $pages_on ) {
			$state = 'off';
			$text  = __( 'Every page is built again for every visit', 'beplus-performance-booster' );
		} elseif ( ! empty( $env['pages_error'] ) ) {
			$state = 'bad';
			$text  = __( 'On, but pages cannot be stored', 'beplus-performance-booster' );
		} elseif ( $seen && ! $seen['hit'] ) {
			$state = 'part';
			$text  = __( 'On, but the home page did not come from the cache', 'beplus-performance-booster' );
		}
		$add( 'page_cache', __( 'Page cache', 'beplus-performance-booster' ), 35, $state, $text, 'page_cache' );

		// JavaScript.
		if ( $wanted( 'js_defer' ) || $has( 'js_defer' ) || $has( 'js_delay' ) ) {
			$ok = $has( 'js_defer' ) || $has( 'js_delay' );
			$add( 'js_defer', __( 'Scripts wait for the page', 'beplus-performance-booster' ), 15, $ok ? 'ok' : 'off', $ok ? __( 'The page shows before scripts run', 'beplus-performance-booster' ) : __( 'Scripts hold up the page', 'beplus-performance-booster' ), 'javascript' );
		}

		// Images.
		if ( $wanted( 'lazy_load' ) || $has( 'lazy_load' ) ) {
			$ok = $has( 'lazy_load' );
			$add( 'lazy_load', __( 'Lazy load images', 'beplus-performance-booster' ), 15, $ok ? 'ok' : 'off', $ok ? __( 'Images load when they come into view', 'beplus-performance-booster' ) : __( 'All images load at once', 'beplus-performance-booster' ), 'images' );
		}

		// Smaller files.
		foreach (
			array(
				'minify_css_files' => array( __( 'Smaller CSS files', 'beplus-performance-booster' ), 10, 'css', $has( 'minify_css_files' ) || $has( 'css_inline_all' ) ),
				'minify_js_files'  => array( __( 'Smaller JavaScript files', 'beplus-performance-booster' ), 5, 'javascript', $has( 'minify_js_files' ) ),
			) as $key => $row
		) {
			if ( ! $row[3] && ! $wanted( $key ) ) {
				continue;
			}
			$state = $row[3] ? 'ok' : 'off';
			$text  = $row[3] ? __( 'Spaces and comments are removed', 'beplus-performance-booster' ) : __( 'Files are sent as they are', 'beplus-performance-booster' );
			if ( $row[3] && ! $writable ) {
				$state = 'bad';
				$text  = __( 'On, but the cache folder is not writable', 'beplus-performance-booster' );
			}
			$add( $key, $row[0], $row[1], $state, $text, $row[2] );
		}
		if ( $wanted( 'html_minify' ) || $has( 'html_minify' ) ) {
			$ok = $has( 'html_minify' );
			$add( 'html_minify', __( 'Smaller HTML', 'beplus-performance-booster' ), 5, $ok ? 'ok' : 'off', $ok ? __( 'Spaces and comments are removed', 'beplus-performance-booster' ) : __( 'Pages are sent as they are', 'beplus-performance-booster' ), 'cleanup' );
		}

		// Browser cache: the answer of the server counts, not the setting (nginx ignores .htaccess).
		$kept = isset( $env['kept'] ) ? $env['kept'] : ( $seen && null !== $seen['max_age'] ? $seen['max_age'] >= DAY_IN_SECONDS : ( $has( 'cache_headers' ) && empty( $env['nginx'] ) ) );
		$add( 'browser_cache', __( 'Browser cache', 'beplus-performance-booster' ), 10, $kept ? 'ok' : 'off', $kept ? __( 'Returning visitors keep your files', 'beplus-performance-booster' ) : __( 'Browsers are not told to keep your files', 'beplus-performance-booster' ), 'page_cache' );

		// Only known after a check, and only then part of the score.
		if ( $seen ) {
			$add( 'compression', __( 'Compression', 'beplus-performance-booster' ), 5, $seen['compressed'] ? 'ok' : 'off', $seen['compressed'] ? __( 'The server sends pages compressed', 'beplus-performance-booster' ) : __( 'The server sends pages uncompressed', 'beplus-performance-booster' ), 'page_cache' );
		}

		// Small things.
		$ok = $has( 'remove_emoji' ) && $has( 'remove_embed' );
		if ( $ok || $wanted( 'remove_emoji' ) ) {
			$add( 'cleanup', __( 'No unused WordPress scripts', 'beplus-performance-booster' ), 3, $ok ? 'ok' : 'off', $ok ? __( 'Emoji and embed scripts are gone', 'beplus-performance-booster' ) : __( 'Emoji or embed scripts still load', 'beplus-performance-booster' ), 'cleanup' );
		}
		$ok = $has( 'predictive_navigation_enabled' );
		if ( $ok || $wanted( 'predictive_navigation_enabled' ) ) {
			$add( 'predictive', __( 'Next page is ready', 'beplus-performance-booster' ), 2, $ok ? 'ok' : 'off', $ok ? __( 'Links load before the click', 'beplus-performance-booster' ) : __( 'Links load after the click', 'beplus-performance-booster' ), 'predictive' );
		}

		$total  = array_sum( array_column( $items, 'points' ) );
		$earned = 0;
		$done   = 0;
		foreach ( $items as $i => $item ) {
			$got     = 'ok' === $item['state'] ? $item['points'] : ( 'part' === $item['state'] ? $item['points'] / 2 : 0 );
			$earned += $got;
			$done   += 'ok' === $item['state'] ? 1 : 0;

			$items[ $i ]['missing'] = (int) round( ( $item['points'] - $got ) / $total * 100 );
		}
		// Rounded down: 100 % means nothing is left.
		$percent = $on ? (int) floor( $earned / $total * 100 ) : 0;
		$broken  = $on && ! $testing && is_array( $live ) && ( $live['code'] >= 500 || $live['broken'] );

		if ( ! $on ) {
			$status = 'off';
		} elseif ( $testing ) {
			$status = 'testing';
		} elseif ( $broken ) {
			$status = 'broken';
		} else {
			$status = $percent >= 90 ? 'good' : ( $percent >= 60 ? 'fair' : 'low' );
		}
		return array(
			'percent' => $percent,
			'status'  => $status,
			'done'    => $on ? $done : 0,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Fingerprint of the settings a check belongs to.
	 *
	 * @param array $opts Current option values.
	 * @return string
	 */
	private static function fingerprint( $opts ) {
		return md5( BEPLUSPB_VERSION . wp_json_encode( $opts ) );
	}

	/**
	 * The stored check, when it was made with these settings.
	 *
	 * @param array $opts Current option values.
	 * @return array|null
	 */
	public static function last( $opts ) {
		$row = get_option( self::OPTION );
		return is_array( $row ) && isset( $row['for'], $row['time'], $row['code'] ) && self::fingerprint( $opts ) === $row['for'] ? $row : null;
	}

	/**
	 * Whether the Overview should check again by itself.
	 *
	 * @param array      $opts Current option values.
	 * @param array|null $live Result of last().
	 * @return bool
	 */
	public static function is_due( $opts, $live ) {
		return ! empty( $opts['cache_enabled'] ) && empty( $opts['safe_mode_admins_only'] ) && ( ! $live || time() - $live['time'] > self::MAX_AGE );
	}

	/**
	 * Open the home page as a visitor and store what came back.
	 *
	 * @param array $opts Current option values.
	 * @return array
	 */
	public static function check( $opts ) {
		$live = self::measure();

		$live['for'] = self::fingerprint( $opts );
		update_option( self::OPTION, $live, false );
		return $live;
	}

	/**
	 * Two visits to the home page (the first one fills the page cache) and a look at a few files of this plugin.
	 *
	 * @return array 'time', 'code' (0 = no answer), 'hit', 'ms', 'compressed', 'max_age' (null = unknown), 'broken' (file names).
	 */
	private static function measure() {
		$out = array(
			'time'       => time(),
			'code'       => 0,
			'hit'        => false,
			'ms'         => 0,
			'compressed' => false,
			'max_age'    => null,
			'broken'     => array(),
		);
		$url = home_url( '/' );
		for ( $visit = 0; $visit < 2; $visit++ ) {
			$start       = microtime( true );
			$answer      = self::get( $url, 8 );
			$out['ms']   = (int) round( ( microtime( true ) - $start ) * 1000 );
			$out['code'] = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
			if ( 200 !== $out['code'] ) {
				return $out;
			}
		}
		$out['hit']        = 'HIT' === self::header( $answer, 'x-beplus-page-cache' );
		$out['compressed'] = '' !== self::header( $answer, 'content-encoding' );

		foreach ( self::own_files( wp_remote_retrieve_body( $answer ) ) as $file ) {
			$answer = self::get( $file, 4 );
			$code   = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
			if ( 404 === $code || $code >= 500 ) {
				$out['broken'][] = sanitize_file_name( basename( $file ) );
			} elseif ( 200 === $code ) {
				$age            = self::max_age( self::header( $answer, 'cache-control' ), self::header( $answer, 'expires' ), time() );
				$out['max_age'] = null === $out['max_age'] ? $age : min( $age, $out['max_age'] );
			}
		}
		// Every file was small already, so the page has none of the plugin's: ask for one that WordPress always has.
		$core = includes_url( 'css/dashicons.min.css' );
		if ( null === $out['max_age'] && BEPLUSPB_Page_Cache_Preload::is_own_url( $core ) ) {
			$answer = self::get( $core, 4 );
			if ( ! is_wp_error( $answer ) && 200 === (int) wp_remote_retrieve_response_code( $answer ) ) {
				$out['max_age'] = self::max_age( self::header( $answer, 'cache-control' ), self::header( $answer, 'expires' ), time() );
			}
		}
		return $out;
	}

	/**
	 * Files of this plugin named in a page of this site: same host, in the plugin's own cache folder.
	 *
	 * @param string $html Page.
	 * @return string[]
	 */
	public static function own_files( $html ) {
		$base = preg_quote( preg_replace( '#^https?:#i', '', BEPLUSPB_Minify::cache_url() ), '#' );
		if ( ! preg_match_all( '#(?:https?:)?' . $base . '[A-Za-z0-9_-][A-Za-z0-9._-]*\.(?:css|js)(?=["\'?\s>])#', (string) $html, $found ) ) {
			return array();
		}
		$scheme = (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME );
		$files  = array();
		foreach ( array_unique( $found[0] ) as $file ) {
			$file = $scheme . ':' . preg_replace( '#^https?:#i', '', $file );
			if ( BEPLUSPB_Page_Cache_Preload::is_own_url( $file ) ) {
				$files[ $file ] = true;
			}
		}
		return array_slice( array_keys( $files ), 0, self::MAX_FILES );
	}

	/**
	 * Addresses of TEST_FILES. Built here from the address of the site, never taken from a request or a setting.
	 *
	 * @return array Kind => address. A file that is missing or served from another host is left out.
	 */
	public static function test_files() {
		$out = array();
		foreach ( self::TEST_FILES as $kind => $path ) {
			$url = includes_url( $path );
			if ( is_readable( ABSPATH . 'wp-includes/' . $path ) && BEPLUSPB_Page_Cache_Preload::is_own_url( $url ) ) {
				$out[ $kind ] = $url;
			}
		}
		return $out;
	}

	/**
	 * Look at the headers of the test files and store the result.
	 *
	 * @param array      $opts Current option values.
	 * @param array|null $seen Null: this server asks for the files. Otherwise what the browser of the administrator got: kind =>
	 *                         array( code, control, expires, encoding, server ). A file it could not open keeps the answer of the server.
	 * @return array Same as last_files().
	 */
	public static function check_files( $opts, $seen = null ) {
		$urls = self::test_files();
		$last = is_array( $seen ) ? self::last_files( $opts ) : null;
		$out  = array(
			'time'  => time(),
			'rules' => empty( $opts['cache_headers'] ) ? 0 : 1,
			'by'    => $last ? $last['by'] : 'server',
			'nginx' => $last ? $last['nginx'] : false,
			'files' => array_merge( array_fill_keys( array_keys( self::TEST_FILES ), null ), $last ? $last['files'] : array() ),
		);
		foreach ( $urls as $kind => $url ) {
			if ( is_array( $seen ) ) {
				$row = isset( $seen[ $kind ] ) && is_array( $seen[ $kind ] ) ? $seen[ $kind ] : array();
			} else {
				$answer = self::get( $url, 4 );
				if ( is_wp_error( $answer ) ) {
					break; // This server cannot reach itself: do not wait for the other files too.
				}
				$row = array( 'code' => (int) wp_remote_retrieve_response_code( $answer ) );
				foreach ( array(
					'control'  => 'cache-control',
					'expires'  => 'expires',
					'encoding' => 'content-encoding',
					'server'   => 'server',
				) as $key => $name ) {
					$row[ $key ] = self::header( $answer, $name );
				}
			}
			if ( 200 !== (int) ( $row['code'] ?? 0 ) ) {
				continue;
			}
			$encoding              = strtolower( (string) ( $row['encoding'] ?? '' ) );
			$out['files'][ $kind ] = array(
				'age'      => self::max_age( (string) ( $row['control'] ?? '' ), (string) ( $row['expires'] ?? '' ), time() ),
				'encoding' => in_array( $encoding, array( 'gzip', 'br', 'zstd', 'deflate' ), true ) ? $encoding : '',
			);
			$out['nginx']          = $out['nginx'] || self::is_nginx( (string) ( $row['server'] ?? '' ) );
			$out['by']             = is_array( $seen ) ? 'browser' : 'server';
		}
		update_option( self::FILES_OPTION, $out, false );
		return $out;
	}

	/**
	 * The stored result of check_files(), when the .htaccess switch has not changed since.
	 *
	 * @param array $opts Current option values.
	 * @return array|null 'time', 'rules', 'by' server|browser, 'nginx' (the answer came from nginx), 'files' kind => null (not
	 *                    opened) or array( 'age' seconds, 'encoding' ).
	 */
	public static function last_files( $opts ) {
		$row = get_option( self::FILES_OPTION );
		return is_array( $row ) && isset( $row['time'], $row['rules'], $row['by'], $row['nginx'], $row['files'] ) && is_array( $row['files'] )
			&& ( empty( $opts['cache_headers'] ) ? 0 : 1 ) === $row['rules'] ? $row : null;
	}

	/**
	 * Judge the result of check_files(). Pure.
	 *
	 * @param array|null $result Result of last_files().
	 * @return array 'state' none|good|open|unknown, 'cache' and 'compression' (the same states), 'rows' id => array( 'state'
	 *               on|short|off|unknown, 'age' seconds, 'encoding' ).
	 */
	public static function judge_files( $result ) {
		$files = $result ? $result['files'] : array();
		$rows  = array();
		foreach ( array(
			'text'  => array( 'css', 'js' ),
			'image' => array( 'image' ),
			'font'  => array( 'font' ),
		) as $id => $kinds ) {
			$ages = array();
			foreach ( $kinds as $kind ) {
				if ( isset( $files[ $kind ] ) ) {
					$ages[] = $files[ $kind ]['age'];
				}
			}
			$age = $ages ? min( $ages ) : 0;
			// One file without the header is enough to say no; yes needs an answer for all of them.
			$state = 'on';
			if ( $ages && $age < DAY_IN_SECONDS ) {
				$state = $age > 0 ? 'short' : 'off';
			} elseif ( count( $ages ) < count( $kinds ) ) {
				$state = 'unknown';
			}
			$rows[ $id ] = array(
				'state'    => $state,
				'age'      => $age,
				'encoding' => '',
			);
		}
		$css         = isset( $files['css'] ) ? $files['css']['encoding'] : null;
		$js          = isset( $files['js'] ) ? $files['js']['encoding'] : null;
		$rows['zip'] = array(
			'state'    => '' === $css || '' === $js ? 'off' : ( null === $css || null === $js ? 'unknown' : 'on' ),
			'age'      => 0,
			'encoding' => (string) $js,
		);

		$sum = static function ( $states ) use ( $result ) {
			if ( ! $result ) {
				return 'none';
			}
			if ( array_intersect( array( 'off', 'short' ), $states ) ) {
				return 'open';
			}
			return in_array( 'unknown', $states, true ) ? 'unknown' : 'good';
		};
		$all = array_column( $rows, 'state' );
		return array(
			'state'       => $sum( $all ),
			'cache'       => $sum( array_slice( $all, 0, 3 ) ),
			'compression' => $sum( array_slice( $all, 3 ) ),
			'rows'        => $rows,
		);
	}

	/**
	 * Whether a server name (SERVER_SOFTWARE or a Server header) is nginx or built on it.
	 *
	 * @param string $server Name.
	 * @return bool
	 */
	public static function is_nginx( $server ) {
		return 1 === preg_match( '/nginx|openresty|tengine/i', $server );
	}

	/**
	 * How long a browser may keep a file, in seconds.
	 *
	 * @param string $control Cache-Control header.
	 * @param string $expires Expires header.
	 * @param int    $now     Current time.
	 * @return int
	 */
	public static function max_age( $control, $expires, $now ) {
		if ( preg_match( '/\bno-(?:store|cache)\b/i', $control ) ) {
			return 0;
		}
		if ( preg_match( '/\bmax-age=(\d{1,10})/i', $control, $m ) ) {
			return (int) $m[1];
		}
		$until = '' !== $expires ? strtotime( $expires ) : false;
		return $until ? max( 0, $until - $now ) : 0;
	}

	/**
	 * One header as text (a repeated header arrives as an array).
	 *
	 * @param array|WP_Error $answer Response.
	 * @param string         $name   Header.
	 * @return string
	 */
	private static function header( $answer, $name ) {
		$value = wp_remote_retrieve_header( $answer, $name );
		return is_array( $value ) ? implode( ', ', $value ) : (string) $value;
	}

	/**
	 * Request an address of this site as a visitor. Redirects may leave the site, so none is followed.
	 *
	 * @param string $url     Address.
	 * @param int    $timeout Seconds.
	 * @return array|WP_Error
	 */
	private static function get( $url, $timeout ) {
		return wp_remote_get(
			$url,
			array(
				'timeout'     => $timeout,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter, same as WP's own loopback requests.
				'headers'     => array( 'User-Agent' => 'BeplusPB-Check' ),
				'cookies'     => array(),
			)
		);
	}
}
