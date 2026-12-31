<?php
/**
 * Admin-post handlers, master cache toggle, purge actions and admin notices.
 *
 * Part of BEPLUSPB_Admin, split out of class-bepluspb-admin.php. A trait is used
 * (rather than a separate class) so every method keeps its exact `self::`/`static`
 * semantics, visibility and hook callbacks; behaviour is unchanged.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait BEPLUSPB_Admin_Actions {

	/**
	 * Handle POST to admin-post.php?action=bepluspb_quick_enable.
	 *
	 * Enables exactly one boolean option from the Dashboard recommended-settings
	 * panel — every other key in the saved option array is preserved verbatim.
	 *
	 * BUG-FIX (toggle-leak):
	 *   The previous implementation called bepluspb_get_options(), which merges the
	 *   raw DB row with bepluspb_default_options() *before* writing it back. That
	 *   merge would (1) introduce every default key into the DB row, and
	 *   (2) when defaults later changed, replay those new defaults as if the
	 *   user had explicitly opted-in. Reading the raw row via get_option() and
	 *   modifying only the targeted key guarantees no other toggle is affected.
	 */
	public static function handle_quick_enable() {
		$option = isset( $_POST['bepluspb_option'] ) ? sanitize_key( wp_unslash( $_POST['bepluspb_option'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below; the nonce action is keyed on this value.

		// Validate that this is an allowed option key (also required to derive the nonce action).
		$allowed = array( 'lazy_load', 'minify_css_files', 'minify_js_files', 'js_defer', 'remove_emoji', 'css_minify', 'cache_headers' );
		if ( ! in_array( $option, $allowed, true ) ) {
			wp_die( esc_html__( 'Invalid option key.', 'beplus-performance-booster' ) );
		}

		// Nonce BEFORE capability, per CLAUDE.md rule #5.
		check_admin_referer( 'bepluspb_quick_enable_' . $option, 'bepluspb_quick_enable_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'beplus-performance-booster' ) );
		}

		// Read RAW from DB (no defaults merged in) so we modify exactly one key
		// and leave every other previously-saved option untouched.
		$saved = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$saved[ $option ] = 1;
		bepluspb_save_options_row( $saved );
		bepluspb_flush_options_cache();

		// FC-1: When the browser-cache option is quick-enabled via the Dashboard,
		// this write goes through bepluspb_save_options_row() (not the settings form), so
		// .htaccess rule injection has to be triggered manually here.
		if ( 'cache_headers' === $option ) {
			BEPLUSPB_Htaccess::add_rules();
		}

		$redirect = add_query_arg(
			array(
				'page'                   => 'beplus-performance-booster',
				'bepluspb_quick_enabled' => $option,
			),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle POST: enable all recommended options at once.
	 */
	public static function handle_enable_all_recommended() {
		check_admin_referer( 'bepluspb_enable_all_recommended' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'beplus-performance-booster' ) );
		}

		$htaccess_writable = BEPLUSPB_Htaccess::is_writable();
		$allowed           = array( 'lazy_load', 'minify_css_files', 'minify_js_files', 'js_defer', 'remove_emoji', 'cache_headers' );

		$saved = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		foreach ( $allowed as $key ) {
			if ( 'cache_headers' === $key && ! $htaccess_writable ) {
				continue; // skip locked options.
			}
			$saved[ $key ] = 1;
		}
		bepluspb_save_options_row( $saved );
		bepluspb_flush_options_cache();

		// Trigger .htaccess rules if cache_headers was just enabled.
		if ( $htaccess_writable ) {
			BEPLUSPB_Htaccess::add_rules();
		}

		wp_safe_redirect( admin_url( 'options-general.php?page=beplus-performance-booster&bepluspb_all_enabled=1' ) );
		exit;
	}

	/**
	 * Handle POST: hide the informational "MCP (Pro)" tab for the current administrator.
	 */
	public static function handle_dismiss_pro_tab() {
		check_admin_referer( 'bepluspb_dismiss_pro_tab' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'beplus-performance-booster' ) );
		}
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : 'page';
		$back = '#bepluspb-tab-dashboard';
		if ( 'undo' === $what ) {
			delete_user_meta( get_current_user_id(), 'bepluspb_hide_pro_tab' );
			$back = '#bepluspb-tab-ai_optimizer';
		} elseif ( 'tip' === $what ) {
			update_user_meta( get_current_user_id(), 'bepluspb_hide_pro_tip', 1 );
			$back = '#bepluspb-tab-images';
		} else {
			update_user_meta( get_current_user_id(), 'bepluspb_hide_pro_tab', 1 );
			$back = '&bepluspb_pro_hidden=1' . $back;
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=beplus-performance-booster' . $back ) );
		exit;
	}

	/** Apply, disable, or one-time restore a recommendation plan atomically. */
	public static function handle_recommendation_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'beplus-performance-booster' ) ); }
		check_admin_referer( 'bepluspb_recommendation_action' );
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		if ( ! in_array( $operation, array( 'apply', 'disable', 'restore' ), true ) ) {
			wp_die( esc_html__( 'Invalid recommendation action.', 'beplus-performance-booster' ) ); }
		$saved = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();
		if ( 'restore' === $operation ) {
			$snapshot = get_option( BEPLUSPB_Recommendations::SNAPSHOT_OPTION, array() );
			if ( ! is_array( $snapshot ) || ! empty( $snapshot['used'] ) || empty( $snapshot['values'] ) ) {
				wp_die( esc_html__( 'No unused previous-settings snapshot is available.', 'beplus-performance-booster' ) ); }
			$next                    = BEPLUSPB_Recommendations::restore( $saved, $snapshot );
			$snapshot['used']        = true;
			$snapshot['restored_at'] = time();
			$snapshot['restored_by'] = get_current_user_id();
			update_option( BEPLUSPB_Recommendations::SNAPSHOT_OPTION, $snapshot, false );
		} else {
			// The plan is detected here again, never taken from the request.
			$detected = BEPLUSPB_Recommendations::infer_profile( BEPLUSPB_Recommendations::local_signals() );
			$plan     = BEPLUSPB_Recommendations::keep_own_choices( $saved, $detected['plan'] );
			update_option( BEPLUSPB_Recommendations::SNAPSHOT_OPTION, BEPLUSPB_Recommendations::snapshot( $saved, $detected['profile'], get_current_user_id(), time() ), false );
			$next = 'apply' === $operation ? BEPLUSPB_Recommendations::apply_plan( $saved, $plan ) : BEPLUSPB_Recommendations::disable_plan( $saved, $plan );
		}
		bepluspb_save_options_row( $next );
		bepluspb_flush_options_cache();
		if ( ! empty( $next['cache_headers'] ) ) {
			BEPLUSPB_Htaccess::add_rules();
		} else {
			BEPLUSPB_Htaccess::remove_rules(); }
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                         => 'beplus-performance-booster',
					'bepluspb_recommendation_done' => $operation,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	// =========================================================================
	// Master cache toggle AJAX handler
	// =========================================================================

	/**
	 * Handle wp_ajax_bepluspb_toggle_recommended: flip ONE managed on/off option from the Dashboard.
	 *
	 * Same shape as the master toggle: nonce first, then capability. Only the keys returned by
	 * BEPLUSPB_Recommendations::toggleable() are accepted (never a credential, a text field or the master switch),
	 * the raw saved row is modified (no defaults merged in) and nothing but that single key changes.
	 *
	 * Expects POST fields: nonce, option, enabled (1 or 0). Returns JSON: { option, enabled }.
	 */
	public static function handle_ajax_toggle_recommended() {
		check_ajax_referer( 'bepluspb_toggle_recommended', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$option = isset( $_POST['option'] ) ? sanitize_key( wp_unslash( $_POST['option'] ) ) : '';
		if ( ! in_array( $option, BEPLUSPB_Recommendations::toggleable(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid option key.', 'beplus-performance-booster' ) ), 400 );
		}
		$enabled = isset( $_POST['enabled'] ) && absint( wp_unslash( $_POST['enabled'] ) ) ? 1 : 0;

		// The browser-cache rules live in .htaccess: refuse to say "active" when they cannot be written.
		if ( 'cache_headers' === $option && $enabled && ! BEPLUSPB_Htaccess::is_writable() ) {
			wp_send_json_error( array( 'message' => __( 'The .htaccess file is missing or not writable, so the browser-cache rules cannot be added.', 'beplus-performance-booster' ) ), 409 );
		}

		$saved = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$saved[ $option ] = $enabled;
		bepluspb_save_options_row( $saved );
		bepluspb_flush_options_cache();

		// This path does not go through the settings form's save hooks, so keep .htaccess in step by hand.
		if ( 'cache_headers' === $option ) {
			if ( $enabled ) {
				BEPLUSPB_Htaccess::add_rules();
			} else {
				BEPLUSPB_Htaccess::remove_rules();
			}
		}

		wp_send_json_success(
			array(
				'option'  => $option,
				'enabled' => $enabled,
			)
		);
	}

	/**
	 * Handle wp_ajax_bepluspb_toggle_cache.
	 *
	 * Reads the raw saved option directly (not through bepluspb_get_options()) so
	 * that defaults are never merged back into the DB row. Only the
	 * cache_enabled key is modified; every other key remains exactly as it was
	 * last saved — toggling the master cache must never cascade-enable other
	 * features (lazy load, minify, defer, etc.).
	 *
	 * Expects POST fields: nonce, enabled (1 or 0).
	 * Returns JSON: { success: true, cache_enabled: 0|1 }.
	 */
	public static function handle_ajax_toggle_cache() {
		// Nonce check first (also verifies the user is logged in).
		check_ajax_referer( 'bepluspb_toggle_cache', 'nonce' );

		// Capability check after nonce.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		// Cast to 0 or 1: any truthy POST value → 1, anything else → 0.
		$enabled = isset( $_POST['enabled'] ) ? ( absint( wp_unslash( $_POST['enabled'] ) ) ? 1 : 0 ) : 0;

		// Read RAW saved row from DB — no defaults merged. Then mutate only the
		// single cache_enabled key. This guarantees no other toggle is touched.
		$saved = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$saved['cache_enabled'] = $enabled;
		bepluspb_save_options_row( $saved );

		// Invalidate in-memory cache so any code in this same request that calls
		// bepluspb_get_options() afterwards gets the freshly saved value.
		bepluspb_flush_options_cache();

		wp_send_json_success( array( 'cache_enabled' => $enabled ) );
	}

	/**
	 * Handle wp_ajax_bepluspb_toggle_safe_mode: the "Safe testing" switch in the header.
	 *
	 * Changes only safe_mode_admins_only in the raw saved row, like handle_ajax_toggle_cache().
	 */
	public static function handle_ajax_toggle_safe_mode() {
		check_ajax_referer( 'bepluspb_toggle_safe_mode', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$enabled = isset( $_POST['enabled'] ) && absint( wp_unslash( $_POST['enabled'] ) ) ? 1 : 0;
		$saved   = get_option( BEPLUSPB_OPTIONS_KEY, array() );
		$saved   = is_array( $saved ) ? $saved : array();

		$saved['safe_mode_admins_only'] = $enabled;
		bepluspb_save_options_row( $saved );
		bepluspb_flush_options_cache();

		wp_send_json_success( array( 'safe_mode_admins_only' => $enabled ) );
	}

	// =========================================================================
	// Clear-cache action handler
	// =========================================================================

	/**
	 * Handle POST to admin-post.php?action=bepluspb_clear_cache.
	 */
	public static function handle_purge_all_cache() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			wp_die( esc_html__( 'Clearing the cache requires POST.', 'beplus-performance-booster' ), 405 );
		}
		check_admin_referer( 'bepluspb_purge_all_cache', 'bepluspb_purge_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'beplus-performance-booster' ) );
		}
		$user = get_current_user_id();
		$lock = 'bepluspb_purge_all_lock_' . $user;
		if ( get_transient( $lock ) ) {
			self::store_purge_result(
				array(
					'scope'   => 'all',
					'overall' => 'failed',
					'message' => __( 'The cache is already being cleared. Try again shortly.', 'beplus-performance-booster' ),
					'layers'  => array(),
				)
			);
			self::redirect_after_purge();
		}
		set_transient( $lock, 1, 15 );
		$page = BEPLUSPB_Page_Cache::purge_all(); // First: clearing the assets purges the pages too, and then none is left to count.
		$disk = BEPLUSPB_Minify::clear_cache();
		$cf   = array(
			'status'  => 'skipped',
			'message' => __( 'Cloudflare is not enabled.', 'beplus-performance-booster' ),
		);
		if ( ! empty( bepluspb_get_options()['cloudflare_enabled'] ) ) {
			$raw = BEPLUSPB_Cloudflare::purge_all();
			$cf  = array(
				'status'  => ! empty( $raw['success'] ) ? 'success' : 'failed',
				'message' => ! empty( $raw['success'] ) ? __( 'Cloudflare cache cleared.', 'beplus-performance-booster' ) : __( 'Cloudflare could not be cleared; check its settings.', 'beplus-performance-booster' ),
			);
		}
		$all     = array( $disk['status'], $page['status'], $cf['status'] );
		$overall = ( 'failed' === $disk['status'] && 'failed' === $cf['status'] ) ? 'failed' : ( ( in_array( 'failed', $all, true ) || in_array( 'partial', $all, true ) ) ? 'partial' : 'success' );
		$report  = array(
			'scope'   => 'all',
			'overall' => $overall,
			'layers'  => array(
				'disk_assets'  => $disk,
				'page_cache'   => $page,
				'cloudflare'   => $cf,
				'object_cache' => array(
					'status'  => 'skipped',
					'message' => __( 'The object cache is not part of "Clear all cache".', 'beplus-performance-booster' ),
				),
			),
		);
		/** Fires after plugin-owned local disk artifacts are purged. Adapters may inspect the structured report; their caches are not claimed as purged. */
		do_action( 'bepluspb_after_local_cache_purge', $report );
		// Keep the short lock as a cooldown against rapid duplicate Cloudflare purges.
		self::store_purge_result( $report );
		self::redirect_after_purge();
	}

	/** Handle the separately confirmed Object Cache purge. */
	public static function handle_purge_object_cache() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			wp_die( esc_html__( 'Clearing the cache requires POST.', 'beplus-performance-booster' ), 405 ); }
		check_admin_referer( 'bepluspb_purge_object_cache', 'bepluspb_object_purge_nonce' );
		if ( ! current_user_can( 'manage_options' ) || ! BEPLUSPB_Object_Cache::is_managed_here() || empty( $_POST['bepluspb_confirm_object_purge'] ) ) {
			wp_die( esc_html__( 'Clearing the object cache was not authorized and confirmed.', 'beplus-performance-booster' ) ); }
		$availability = BEPLUSPB_Object_Cache::get_purge_availability();
		if ( empty( $availability['available'] ) ) {
			self::store_purge_result(
				array(
					'scope'   => 'object',
					'overall' => 'failed',
					'layers'  => array(
						'object_cache' => array(
							'status'  => 'refused',
							'backend' => $availability['backend'],
							'scope'   => $availability['scope'],
							'message' => $availability['reason'],
						),
					),
				)
			);
			self::redirect_after_purge();
		}
		$ok = wp_cache_flush();
		self::store_purge_result(
			array(
				'scope'   => 'object',
				'overall' => $ok ? 'success' : 'failed',
				'layers'  => array(
					'object_cache' => array(
						'status'  => $ok ? 'success' : 'failed',
						'backend' => $availability['backend'],
						'scope'   => $availability['scope'],
						'message' => $ok ? __( 'Object cache cleared.', 'beplus-performance-booster' ) : __( 'The object cache could not be cleared.', 'beplus-performance-booster' ),
					),
				),
			)
		);
		self::redirect_after_purge();
	}

	/** Store a bounded, per-user, one-time purge report.
	 *
	 * @param array $report Sanitized structured report.
	 */
	private static function store_purge_result( $report ) {
		set_transient( 'bepluspb_cache_cleared_' . get_current_user_id(), $report, 60 );
	}

	/** Redirect after a POST to prevent refresh from repeating it. */
	private static function redirect_after_purge() {
		$fallback = admin_url( 'options-general.php?page=beplus-performance-booster' );
		$target   = $fallback;
		// The nonce was already verified by the caller; the value is still untrusted, so only a same-site URL is followed.
		if ( ! empty( $_POST['bepluspb_return'] ) && is_string( $_POST['bepluspb_return'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by check_admin_referer() in the calling handler.
			$target = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['bepluspb_return'] ) ), $fallback ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Warn administrators when the enabled Object Cache backend is unavailable.
	 *
	 * Deliberately reports only the selected driver; connection settings and
	 * credentials are never included in admin output.
	 */
	public static function maybe_show_object_cache_warning() {
		if ( ! BEPLUSPB_Object_Cache::is_managed_here() ) {
			return;
		}
		$status = BEPLUSPB_Object_Cache::get_status();

		if ( empty( $status['enabled_in_settings'] ) || ! empty( $status['extension_available'] ) ) {
			return;
		}

		$driver = 'memcached' === $status['driver'] ? 'Memcached' : 'Redis';
		?>
		<div class="notice notice-warning bepluspb-notice">
			<p>
				<?php
				printf(
					/* translators: %s: Redis or Memcached. */
					esc_html__( 'Beplus Performance Booster: Object cache is enabled, but the PHP %s extension is unavailable. Persistent object caching is not active; install/enable the extension or disable Object cache.', 'beplus-performance-booster' ),
					esc_html( $driver )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * After an update from before 2.0.0: ask to look at the site, because much changed at once.
	 *
	 * Versions before 2.0.0 stored no version, so settings without `bepluspb_seen_version` come from one of them.
	 * Without settings this is a new installation. Shown until an administrator confirms it, on a few screens only.
	 */
	public static function maybe_show_update_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'update-core', 'settings_page_beplus-performance-booster' ), true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( version_compare( (string) get_option( 'bepluspb_seen_version', '0' ), '2.0.0', '>=' ) ) {
			return;
		}
		if ( null === get_option( BEPLUSPB_OPTIONS_KEY, null ) ) {
			update_option( 'bepluspb_seen_version', BEPLUSPB_VERSION, false );
			return;
		}
		?>
		<div class="notice notice-warning bepluspb-notice">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bepluspb_dismiss_update_notice">
				<?php wp_nonce_field( 'bepluspb_dismiss_update_notice' ); ?>
				<p><strong><?php esc_html_e( 'Beplus Performance 2.0 is a big update. Please check how your site looks.', 'beplus-performance-booster' ); ?></strong></p>
				<p><?php esc_html_e( 'Open your main pages in a private window, on a computer and a phone. Try the menu, sliders, forms and checkout. Your settings were kept.', 'beplus-performance-booster' ); ?></p>
				<p><?php esc_html_e( 'Something looks wrong? Press "Clear all cache" first. If that does not help, turn on "Safe testing": visitors get the site without optimizations while you look for the setting.', 'beplus-performance-booster' ); ?></p>
				<p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'I checked my site', 'beplus-performance-booster' ); ?></button>
					<?php if ( 'settings_page_beplus-performance-booster' !== $screen->id ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=beplus-performance-booster' ) ); ?>"><?php esc_html_e( 'Open settings', 'beplus-performance-booster' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>
		<?php
	}

	/** Handle POST: the site was checked after the update. */
	public static function handle_dismiss_update_notice() {
		check_admin_referer( 'bepluspb_dismiss_update_notice' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'beplus-performance-booster' ) );
		}
		update_option( 'bepluspb_seen_version', BEPLUSPB_VERSION, false );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'options-general.php?page=beplus-performance-booster' ) );
		exit;
	}

	/**
	 * Display a success notice after the cache has been cleared.
	 *
	 * Reads the result from a short-lived per-user transient set by
	 * handle_clear_cache() so the notice is shown exactly once regardless
	 * of browser history or URL sharing.
	 *
	 * @param bool $frontend True to print the compact front-end toast instead of the admin notice.
	 */
	public static function maybe_show_cleared_notice( $frontend = false ) {
		$key    = 'bepluspb_cache_cleared_' . get_current_user_id();
		$report = get_transient( $key );
		if ( ! is_array( $report ) ) {
			return; }
		delete_transient( $key );
		$summary = self::purge_summary( $report );
		$rows    = '';
		foreach ( $summary['rows'] as $row ) {
			$rows .= '<li><span>' . esc_html( $row[0] ) . ( $frontend ? '' : ':' ) . '</span> <span>' . esc_html( $row[1] ) . '</span></li>';
		}
		$rows = '' === $rows ? '' : '<ul class="bepluspb-purge-rows">' . $rows . '</ul>';
		if ( $frontend ) {
			// The close button and hiding a success by itself need adminbar.js; the styles are in admin.css.
			echo '<div id="bepluspb-purge-toast" class="is-' . esc_attr( $summary['type'] ) . '" role="' . ( 'success' === $summary['type'] ? 'status' : 'alert' ) . '"><p>';
			self::render_icon( 'success' === $summary['type'] ? 'check' : 'alert' );
			echo '<strong>' . esc_html( $summary['title'] ) . '</strong></p>' . $rows // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				. '<button type="button" hidden aria-label="' . esc_attr__( 'Close', 'beplus-performance-booster' ) . '"><span aria-hidden="true">&times;</span></button></div>';
			return;
		}
		echo '<div class="notice notice-' . esc_attr( $summary['type'] ) . ' is-dismissible bepluspb-notice"><p><strong>' . esc_html( $summary['title'] ) . '</strong></p>' . $rows . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * A purge report in words: only what was cleared or went wrong, not the parts that are switched off.
	 *
	 * @param array $report Report stored by store_purge_result().
	 * @return array{type: string, title: string, rows: array<int, array{0: string, 1: string}>} Notice type, heading and label/result pairs.
	 */
	private static function purge_summary( $report ) {
		$object = isset( $report['scope'] ) && 'object' === $report['scope'];
		$labels = array(
			'disk_assets'  => __( 'CSS and JavaScript files', 'beplus-performance-booster' ),
			'page_cache'   => __( 'Page cache', 'beplus-performance-booster' ),
			'cloudflare'   => 'Cloudflare',
			'object_cache' => __( 'Object cache', 'beplus-performance-booster' ),
		);
		$rows   = array();
		foreach ( $report['layers'] as $name => $layer ) {
			if ( isset( $layer['message'] ) ) {
				if ( 'skipped' === $layer['status'] || ( $object && 'success' === $layer['status'] ) ) {
					continue; // Not in use, or the heading says it already.
				}
				$text = $layer['message'];
			} else {
				$deleted = isset( $layer['deleted'] ) ? (int) $layer['deleted'] : 0;
				$failed  = isset( $layer['failed'] ) ? (int) $layer['failed'] : 0;
				/* translators: %s: number of files. */
				$text = $deleted ? sprintf( _n( '%s file removed', '%s files removed', $deleted, 'beplus-performance-booster' ), number_format_i18n( $deleted ) ) : __( 'Already empty', 'beplus-performance-booster' );
				if ( $failed ) {
					/* translators: %s: number of files. */
					$left = sprintf( _n( '%s file could not be removed', '%s files could not be removed', $failed, 'beplus-performance-booster' ), number_format_i18n( $failed ) );
					$text = $deleted ? $text . ', ' . $left : $left;
				} elseif ( ! $deleted && in_array( $layer['status'], array( 'failed', 'partial' ), true ) ) {
					$text = __( 'Could not be cleared', 'beplus-performance-booster' );
				}
			}
			$rows[] = array( isset( $labels[ $name ] ) ? $labels[ $name ] : ucfirst( str_replace( '_', ' ', $name ) ), $text );
		}

		if ( 'success' === $report['overall'] ) {
			$type  = 'success';
			$title = $object ? __( 'Object cache cleared', 'beplus-performance-booster' ) : __( 'Cache cleared', 'beplus-performance-booster' );
		} elseif ( 'partial' === $report['overall'] ) {
			$type  = 'warning';
			$title = __( 'The cache was only partly cleared', 'beplus-performance-booster' );
		} else {
			$type  = 'error';
			$title = isset( $report['message'] ) ? $report['message'] : ( $object ? __( 'The object cache could not be cleared', 'beplus-performance-booster' ) : __( 'The cache could not be cleared', 'beplus-performance-booster' ) );
		}
		return array(
			'type'  => $type,
			'title' => $title,
			'rows'  => $rows,
		);
	}

	/** Front-end variant: the same one-time report as a short-lived toast (admin bar showing only). */
	public static function maybe_show_cleared_toast() {
		if ( is_admin_bar_showing() && current_user_can( 'manage_options' ) ) {
			self::maybe_show_cleared_notice( true );
		}
	}

	// =========================================================================
	// Per-page cache-disable meta box
	// =========================================================================
}
