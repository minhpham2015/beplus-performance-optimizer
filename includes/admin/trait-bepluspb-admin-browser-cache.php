<?php
/**
 * "Browser cache" card of the Page cache page: what the server really sends, and how to switch it on.
 *
 * Part of BEPLUSPB_Admin. The measuring itself is BEPLUSPB_Health::check_files().
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait BEPLUSPB_Admin_Browser_Cache {

	/**
	 * Render the card. Opening the page asks nothing over the network: admin.js starts a check when the card is on screen.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_browser_cache( $opts ) {
		$result   = BEPLUSPB_Health::last_files( $opts );
		$due      = ! $result || time() - $result['time'] > BEPLUSPB_Health::MAX_AGE;
		$writable = BEPLUSPB_Htaccess::is_writable();
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2 data-keywords="nginx gzip brotli compression expires cache-control"><?php esc_html_e( 'Browser cache', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Let browsers keep your files, so returning visitors load the site faster.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div id="bepluspb-browser-cache" data-due="<?php echo $due ? '1' : '0'; ?>">
					<div class="bepluspb-bc-bar">
						<p role="status"><strong id="bepluspb-browser-cache-line"><?php echo esc_html( self::browser_cache_line( $result ) ); ?></strong> <span id="bepluspb-browser-cache-when"><?php echo esc_html( self::browser_cache_when( $result ) ); ?></span></p>
						<button type="button" class="button" id="bepluspb-browser-cache-check"><?php echo esc_html( self::browser_cache_button( $result ) ); ?></button>
					</div>
					<div id="bepluspb-browser-cache-result"><?php self::render_browser_cache_result( $opts, $result ); ?></div>
				</div>

				<?php
				if ( ! self::server_is_nginx() ) {
					self::render_browser_cache_switch( $opts, $writable );
				} elseif ( $writable ) {
					self::fold_open( __( 'Apache behind Nginx', 'beplus-performance-booster' ), __( 'rules in .htaccess', 'beplus-performance-booster' ) );
					self::render_browser_cache_switch( $opts, $writable );
					self::fold_close();
				}
				?>

			</div>
		</div>
		<?php
	}

	/**
	 * The .htaccess switch.
	 *
	 * The marker field tells sanitize_options() that the switch was offered: without it an unticked box means "keep".
	 *
	 * @param array $opts     Current option values.
	 * @param bool  $writable Whether .htaccess can be written.
	 */
	private static function render_browser_cache_switch( $opts, $writable ) {
		?>
				<?php if ( ! $writable ) : ?>
				<div class="notice notice-warning bepluspb-notice-warning inline">
					<p><?php esc_html_e( 'Your .htaccess file is missing or not writable, so the switch below is locked. Set the file to 644 permissions or ask your host.', 'beplus-performance-booster' ); ?></p>
				</div>
				<?php endif; ?>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cache_headers"><?php esc_html_e( 'Enable browser caching', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cache_headers"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_headers]" value="1"
								<?php checked( $opts['cache_headers'], 1 ); ?>
								<?php disabled( ! $writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Write browser cache and compression rules into .htaccess.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php if ( $writable ) : ?>
						<input type="hidden" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_headers_form]" value="1">
						<?php endif; ?>
						<?php if ( is_multisite() ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'All sites of this network share one .htaccess file: change this switch on the main site only.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Needs Apache or LiteSpeed; Nginx does not read .htaccess. Switching this off removes the rules again.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Uses mod_expires, mod_headers and mod_deflate (gzip/brotli). The rules are wrapped in a clearly labelled block and are never duplicated.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>
		<?php
	}

	/**
	 * Whether PHP says it runs behind nginx. Only a guess: Apache behind nginx says Apache.
	 *
	 * @return bool
	 */
	private static function server_is_nginx() {
		return BEPLUSPB_Health::is_nginx( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '' );
	}

	/**
	 * The result in one sentence.
	 *
	 * @param array|null $result Result of BEPLUSPB_Health::last_files().
	 * @return string
	 */
	private static function browser_cache_line( $result ) {
		if ( ! $result ) {
			return __( 'Not checked yet.', 'beplus-performance-booster' );
		}
		$judged = BEPLUSPB_Health::judge_files( $result );
		if ( 'good' === $judged['state'] ) {
			return __( 'It works: browsers keep your files, and the server sends them compressed.', 'beplus-performance-booster' );
		}
		if ( 'open' === $judged['cache'] ) {
			$kept = array_intersect( array( 'on', 'short' ), array_column( $judged['rows'], 'state' ) );
			return $kept ? __( 'Browsers are not told to keep all of your files long enough.', 'beplus-performance-booster' ) : __( 'Browsers are not told to keep your files.', 'beplus-performance-booster' );
		}
		if ( 'open' === $judged['compression'] && 'good' === $judged['cache'] ) {
			return __( 'Browsers keep your files, but the server does not compress all of them.', 'beplus-performance-booster' );
		}
		return __( 'The check could not open every file, so the result is not certain.', 'beplus-performance-booster' );
	}

	/**
	 * When and from where it was measured.
	 *
	 * @param array|null $result Result of BEPLUSPB_Health::last_files().
	 * @return string
	 */
	private static function browser_cache_when( $result ) {
		if ( ! $result ) {
			return '';
		}
		/* translators: %s: time span, e.g. "5 minutes". */
		$when = 'browser' === $result['by'] ? __( 'Checked by your browser %s ago.', 'beplus-performance-booster' ) : __( 'Checked by this server %s ago.', 'beplus-performance-booster' );
		return sprintf( $when, human_time_diff( $result['time'] ) );
	}

	/**
	 * Text of the button.
	 *
	 * @param array|null $result Result of BEPLUSPB_Health::last_files().
	 * @return string
	 */
	private static function browser_cache_button( $result ) {
		return $result ? __( 'Check again', 'beplus-performance-booster' ) : __( 'Check now', 'beplus-performance-booster' );
	}

	/**
	 * One row per kind of file, then what to do about it.
	 *
	 * @param array      $opts   Current option values.
	 * @param array|null $result Result of BEPLUSPB_Health::last_files().
	 */
	private static function render_browser_cache_result( $opts, $result ) {
		$judged = BEPLUSPB_Health::judge_files( $result );
		$labels = array(
			'text'  => __( 'CSS and JavaScript', 'beplus-performance-booster' ),
			'image' => __( 'Images', 'beplus-performance-booster' ),
			'font'  => __( 'Fonts', 'beplus-performance-booster' ),
			'zip'   => __( 'Compression', 'beplus-performance-booster' ),
		);
		$badges = array(
			'on'      => array( 'ok', __( 'On', 'beplus-performance-booster' ) ),
			'short'   => array( 'warn', __( 'Too short', 'beplus-performance-booster' ) ),
			'off'     => array( 'warn', __( 'Off', 'beplus-performance-booster' ) ),
			'unknown' => array( 'info', __( 'Could not check', 'beplus-performance-booster' ) ),
		);
		if ( $result ) {
			echo '<div class="bepluspb-bc-rows">';
			foreach ( $judged['rows'] as $id => $row ) {
				$text = '';
				if ( $row['age'] > 0 ) {
					/* translators: %s: time span, e.g. "1 month". */
					$text = sprintf( __( 'Kept for %s', 'beplus-performance-booster' ), human_time_diff( 0, $row['age'] ) );
				} elseif ( 'zip' === $id && 'on' === $row['state'] ) {
					$text = 'br' === $row['encoding'] ? 'brotli' : $row['encoding'];
				}
				echo '<div class="bepluspb-status-row"><span class="bepluspb-status-label">' . esc_html( $labels[ $id ] ) . '</span><span class="bepluspb-status-value">';
				if ( '' !== $text ) {
					echo '<span>' . esc_html( $text ) . '</span>';
				}
				echo '<span class="bepluspb-status-badge bepluspb-status-' . esc_attr( $badges[ $row['state'] ][0] ) . '">' . esc_html( $badges[ $row['state'] ][1] ) . '</span></span></div>';
			}
			echo '</div>';
		}

		self::more(
			__( 'The check opens four files that every WordPress has and reads their headers. Your browser looks too when the server cannot open them, or when a proxy such as Cloudflare is in front.', 'beplus-performance-booster' ),
			__( 'It cannot see everything: a CDN that serves your files from another address has its own settings, and other folders can have their own rules.', 'beplus-performance-booster' ),
			__( 'To check by hand, open your site, press F12, choose Network, load the page again and click a CSS file. Its response headers should contain Cache-Control with max-age.', 'beplus-performance-booster' )
		);

		$guess = self::server_is_nginx();
		$nginx = $guess || ( $result && $result['nginx'] ); // The answer of the server counts more than what PHP was told.
		$open  = 'open' === $judged['state'];
		$rules = ! empty( $opts['cache_headers'] );
		$steps = $open && $nginx && ( $guess || $rules );
		$text  = '';
		if ( $steps ) {
			$text = $guess
				? __( 'A plugin cannot change the configuration of Nginx. Add these lines yourself, or send them to your host.', 'beplus-performance-booster' )
				: __( 'The rules are in .htaccess, but Nginx answers for your files and does not read them. Add these lines yourself, or send them to your host.', 'beplus-performance-booster' );
		} elseif ( $open && $rules ) {
			$text = __( 'The rules are in .htaccess, but the server does not follow all of them. Ask your host to allow .htaccess and to switch on mod_expires, mod_headers and mod_deflate.', 'beplus-performance-booster' );
		} elseif ( $open ) {
			$text = __( 'Switch on "Enable browser caching" below, save, then check again.', 'beplus-performance-booster' );
		} elseif ( 'good' === $judged['state'] && ! $nginx && ! $rules ) {
			$text = __( 'Your server already does this by itself, so you do not need the switch below.', 'beplus-performance-booster' );
		}
		if ( '' !== $text ) {
			echo '<div class="bepluspb-bc-advice"><p>' . esc_html( $text ) . '</p>';
			if ( $steps ) {
				self::render_nginx_steps( 'good' !== $judged['cache'], 'good' !== $judged['compression'] );
			}
			echo '</div>';
		}
		if ( $nginx && ! $steps ) {
			self::fold_open( __( 'Nginx configuration', 'beplus-performance-booster' ), __( 'lines to copy', 'beplus-performance-booster' ) );
			self::render_nginx_steps( true, true );
			self::fold_close();
		}
	}

	/**
	 * Lines for nginx. Fixed text: nothing of the site or the request goes in.
	 *
	 * No location block on purpose: a regex location would win over the ones the site has, open files it blocks and drop
	 * its headers. "expires" with a map keeps all of them, and leaves a Cache-Control header of the application alone.
	 *
	 * @param bool $cache    Include the browser cache.
	 * @param bool $compress Include compression.
	 * @return array 'http' (above the server block, may be empty) and 'server' (inside it).
	 */
	private static function nginx_config( $cache, $compress ) {
		$server = array();
		if ( $cache ) {
			$server[] = "# Browser cache\nexpires \$bepluspb_expires;";
		}
		if ( $compress ) {
			$server[] = "# Compression\ngzip on;\ngzip_vary on;\ngzip_min_length 1024;\ngzip_types text/css text/javascript application/javascript application/json image/svg+xml;";
		}
		return array(
			'http'   => $cache ? '# How long browsers keep files. A Cache-Control header set by the site stays.
map $sent_http_cache_control$uri $bepluspb_expires {
    default off;
    "~*^/.*\.(css|js)$" 30d;
    "~*^/.*\.(ico|jpe?g|png|gif|webp|avif|svg|woff2?|ttf|otf|eot)$" 1y;
}' : '',
			'server' => implode( "\n\n", $server ),
		);
	}

	/**
	 * Steps for nginx, each block with a Copy button.
	 *
	 * @param bool $cache    Include the browser cache.
	 * @param bool $compress Include compression.
	 */
	private static function render_nginx_steps( $cache, $compress ) {
		$config = self::nginx_config( $cache, $compress );
		$blocks = array(
			'http'   => array( __( 'Open the configuration file of this site and paste this above the "server {" line:', 'beplus-performance-booster' ), $config['http'] ),
			'server' => array( __( 'Paste this inside the "server { }" block that serves your site:', 'beplus-performance-booster' ), $config['server'] ),
			'reload' => array( __( 'Test the configuration and load it:', 'beplus-performance-booster' ), 'sudo nginx -t && sudo systemctl reload nginx' ),
		);
		echo '<ol class="bepluspb-bc-steps">';
		foreach ( $blocks as $id => $block ) {
			if ( '' === $block[1] ) {
				continue;
			}
			?>
			<li>
				<div class="bepluspb-bc-step">
					<p><?php echo esc_html( $block[0] ); ?></p>
					<span role="status"></span>
					<button type="button" class="button" data-bpb-copy="bepluspb-nginx-<?php echo esc_attr( $id ); ?>" data-done="<?php esc_attr_e( 'Copied', 'beplus-performance-booster' ); ?>" data-failed="<?php esc_attr_e( 'Press Ctrl+C or Cmd+C to copy', 'beplus-performance-booster' ); ?>"><?php esc_html_e( 'Copy', 'beplus-performance-booster' ); ?><span class="screen-reader-text"> <?php echo esc_html( $block[0] ); ?></span></button>
				</div>
				<pre class="bepluspb-code" id="bepluspb-nginx-<?php echo esc_attr( $id ); ?>" tabindex="0"><?php echo esc_html( $block[1] ); ?></pre>
			</li>
			<?php
		}
		echo '<li><p>' . esc_html__( 'Press "Check again" above.', 'beplus-performance-booster' ) . '</p></li></ol>';
		self::more(
			__( 'If "nginx -t" says that a directive is duplicate, your configuration already has that line: change the value there and leave out the new one.', 'beplus-performance-booster' ),
			__( 'If your hosting panel only takes lines for inside the server block, ask your host to add the first part. The lines change no address and open no file that your configuration blocks.', 'beplus-performance-booster' )
		);
	}

	/**
	 * Handle wp_ajax_bepluspb_browser_cache: check the files again, or take over what the browser of the administrator saw.
	 *
	 * No address is accepted, only headers; the addresses come from BEPLUSPB_Health::test_files().
	 */
	public static function handle_ajax_browser_cache() {
		check_ajax_referer( 'bepluspb_browser_cache', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$seen = null;
		if ( isset( $_POST['seen'] ) && is_array( $_POST['seen'] ) ) {
			$sent = map_deep( wp_unslash( $_POST['seen'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by map_deep().
			$seen = array();
			foreach ( array_keys( BEPLUSPB_Health::TEST_FILES ) as $kind ) {
				foreach ( array( 'code', 'control', 'expires', 'encoding', 'server' ) as $field ) {
					$value = $sent[ $kind ][ $field ] ?? '';

					$seen[ $kind ][ $field ] = is_string( $value ) ? substr( $value, 0, 300 ) : '';
				}
			}
		}

		$opts   = bepluspb_get_options();
		$result = BEPLUSPB_Health::check_files( $opts, $seen );
		$ask    = null;
		// Visitors may get something else than this server does when it asks itself: let the browser look too.
		$proxy = isset( $_SERVER['HTTP_CF_RAY'] ) || isset( $_SERVER['HTTP_VIA'] ) || isset( $_SERVER['HTTP_X_FORWARDED_FOR'] );
		if ( null === $seen && ( $proxy || in_array( null, $result['files'], true ) ) ) {
			$ask = BEPLUSPB_Health::test_files();
		}

		ob_start();
		self::render_browser_cache_result( $opts, $result );
		wp_send_json_success(
			array(
				'html'   => ob_get_clean(),
				'line'   => self::browser_cache_line( $result ),
				'when'   => self::browser_cache_when( $result ),
				'button' => self::browser_cache_button( $result ),
				'ask'    => $ask ? $ask : null,
			)
		);
	}
}
