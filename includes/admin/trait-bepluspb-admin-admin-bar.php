<?php
/**
 * Admin bar menu and Object Cache purge control.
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

trait BEPLUSPB_Admin_Admin_Bar {

	/**
	 * What the menu says about the optimizations.
	 *
	 * @param array $opts Current option values.
	 * @return array Class suffix, one or two words for the bar, the whole sentence.
	 */
	private static function admin_bar_state( $opts ) {
		if ( empty( $opts['cache_enabled'] ) ) {
			return array( 'off', __( 'Off', 'beplus-performance-booster' ), __( 'All optimizations are off', 'beplus-performance-booster' ) );
		}
		if ( ! empty( $opts['safe_mode_admins_only'] ) ) {
			return array( 'safe', __( 'Testing', 'beplus-performance-booster' ), __( 'Safe testing: visitors see the original site', 'beplus-performance-booster' ) );
		}
		return array( 'on', __( 'On', 'beplus-performance-booster' ), __( 'Optimizations are on', 'beplus-performance-booster' ) );
	}

	/**
	 * Add the plugin's menu to the WordPress admin bar: the state of the optimizations, the stored files with the
	 * buttons to clear them, the tools for the page being viewed (front end only) and the settings.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar object.
	 */
	public static function add_admin_bar_menu( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts     = bepluspb_get_options();
		$state    = self::admin_bar_state( $opts );
		$name     = __( 'Beplus Performance Booster', 'beplus-performance-booster' );
		$settings = admin_url( 'options-general.php?page=beplus-performance-booster' );
		$bypass   = ! is_admin() && bepluspb_is_bypass_request();

		// The bar has room for a short name only: screen readers get the whole one with the state in words.
		$wp_admin_bar->add_node(
			array(
				'id'    => 'bepluspb-cache',
				'title' => '<span class="bepluspb-ab-short is-' . $state[0] . '" aria-hidden="true"><span class="bepluspb-ab-bolt"></span><span class="bepluspb-ab-text">Beplus</span><span class="bepluspb-ab-pill">' . esc_html( $state[1] ) . '</span></span>'
					. '<span class="screen-reader-text">' . esc_html( $name . ': ' . $state[2] ) . '</span>',
				'href'  => $settings,
				'meta'  => array( 'class' => 'bepluspb-adminbar-root' ),
			)
		);
		$wp_admin_bar->add_node(
			array(
				'id'     => 'bepluspb-state',
				'parent' => 'bepluspb-cache',
				'title'  => '<span class="bepluspb-ab-bolt" aria-hidden="true"></span><span class="bepluspb-ab-about"><strong>' . esc_html( $name ) . '</strong><span class="bepluspb-ab-state is-' . $state[0] . '">' . esc_html( $state[2] ) . '</span>'
					. ( $bypass ? '<span>' . esc_html__( 'This page is shown without optimizations', 'beplus-performance-booster' ) . '</span>' : '' ) . '</span>',
				'href'   => false,
			)
		);

		// Stored files and the buttons to clear them.
		$wp_admin_bar->add_node(
			array(
				'id'     => 'bepluspb-cache-panel',
				'parent' => 'bepluspb-cache',
				'title'  => self::build_adminbar_panel( $opts ),
				'href'   => false,
				'meta'   => array( 'class' => 'bepluspb-adminbar-panel-node' ),
			)
		);

		// Tools for the page being viewed: only on the front end.
		if ( ! is_admin() ) {
			// With everything off there is nothing to compare with.
			if ( $bypass || 'off' !== $state[0] ) {
				$wp_admin_bar->add_node(
					array(
						'id'     => 'bepluspb-off',
						'parent' => 'bepluspb-cache',
						'title'  => $bypass ? esc_html__( 'Back to the optimized page', 'beplus-performance-booster' ) : esc_html__( 'View without optimizations', 'beplus-performance-booster' ),
						'href'   => esc_url( $bypass ? remove_query_arg( 'bepluspb_off' ) : add_query_arg( 'bepluspb_off', '1' ) ),
						'meta'   => array( 'title' => esc_attr__( 'Load this page once without the front-end optimizations, to compare or to find out which one breaks something', 'beplus-performance-booster' ) ),
					)
				);
			}
			$wp_admin_bar->add_node(
				array(
					'id'     => 'bepluspb-lcp',
					'parent' => 'bepluspb-cache',
					'title'  => esc_html__( 'Analyze LCP (this page)', 'beplus-performance-booster' ),
					'href'   => '#bepluspb-lcp',
					'meta'   => array(
						'class' => 'bepluspb-lcp-node',
						'title' => esc_attr__( 'Find the Largest Contentful Paint element of this page and prioritize its image', 'beplus-performance-booster' ),
					),
				)
			);
			$wp_admin_bar->add_node(
				array(
					'id'     => 'bepluspb-ccss',
					'parent' => 'bepluspb-cache',
					'title'  => esc_html__( 'Generate Critical CSS (this page type)', 'beplus-performance-booster' ),
					'href'   => '#bepluspb-ccss',
					'meta'   => array(
						'class' => 'bepluspb-ccss-node',
						'title' => esc_attr__( 'Work out the CSS the first screen needs and save it for this type of page', 'beplus-performance-booster' ),
					),
				)
			);
		}

		// On a touch screen and with the keyboard the item in the bar only opens the menu, so the settings need their own link.
		$wp_admin_bar->add_node(
			array(
				'id'     => 'bepluspb-settings',
				'parent' => 'bepluspb-cache',
				'title'  => esc_html__( 'Settings', 'beplus-performance-booster' ),
				'href'   => $settings,
			)
		);
	}

	/**
	 * The buttons that clear the cache, and what is stored.
	 *
	 * Core resets the size and padding of everything in the bar (#wpadminbar *), so every rule for this in admin.css
	 * starts with #wpadminbar.
	 *
	 * @param array $opts Current option values.
	 * @return string HTML markup (output raw as WP_Admin_Bar node title).
	 */
	private static function build_adminbar_panel( $opts ) {
		$stats = BEPLUSPB_Minify::get_cache_stats();
		$count = (int) $stats['count'];
		$files = __( 'Empty', 'beplus-performance-booster' );
		if ( $count ) {
			/* translators: %s: number of files. */
			$files = BEPLUSPB_Minify::human_filesize( $stats['size'] ) . ' · ' . sprintf( _n( '%s file', '%s files', $count, 'beplus-performance-booster' ), number_format_i18n( $count ) );
		}
		// On or off only: counting the stored pages would walk the whole cache folder on every page.
		$pages = __( 'Off', 'beplus-performance-booster' );
		if ( ! empty( $opts['cache_enabled'] ) && ! empty( $opts['page_cache_enabled'] ) ) {
			$pages = empty( $opts['safe_mode_admins_only'] ) ? __( 'On', 'beplus-performance-booster' ) : __( 'Paused', 'beplus-performance-booster' );
		}
		$rows = array(
			array( __( 'CSS and JavaScript', 'beplus-performance-booster' ), $files ),
			array( __( 'Page cache', 'beplus-performance-booster' ), $pages ),
		);
		if ( ! empty( $opts['cloudflare_enabled'] ) ) {
			$rows[] = array( 'Cloudflare', __( 'On', 'beplus-performance-booster' ) );
		}

		$html = '<div class="bepluspb-ab-panel">';

		$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bepluspb-ab-purge-form bepluspb-purge-form" data-confirm="' . esc_attr__( 'Clear all cache (CSS/JS files, Page cache and Cloudflare where enabled)? Pages will be rebuilt on the next visits.', 'beplus-performance-booster' ) . '">'
			. '<input type="hidden" name="action" value="bepluspb_purge_all_cache">'
			. wp_nonce_field( 'bepluspb_purge_all_cache', 'bepluspb_purge_nonce', true, false )
			. self::return_url_field()
			. '<button type="submit">' . esc_html__( 'Clear all cache', 'beplus-performance-booster' ) . '</button>'
			. '</form>';
		foreach ( $rows as $row ) {
			$html .= '<p class="bepluspb-ab-row"><span>' . esc_html( $row[0] ) . '</span><strong>' . esc_html( $row[1] ) . '</strong></p>';
		}
		$html .= self::render_object_cache_purge_control( 'admin-bar' );

		$html .= '</div>'; // .bepluspb-ab-panel

		return $html;
	}

	/** The panel the front-end tools open (LCP Analyzer, Critical CSS Generator): their scripts depend on it. */
	private static function enqueue_panel_script() {
		wp_enqueue_script( 'bepluspb-panel', BEPLUSPB_PLUGIN_URL . 'assets/js/panel.js', array(), bepluspb_asset_version( 'assets/js/panel.js' ), true );
	}

	/**
	 * Hidden field carrying the page the admin bar was clicked on, so the purge handler can send the
	 * user back to it. Validated again on receipt by redirect_after_purge().
	 *
	 * @return string Safe HTML markup.
	 */
	private static function return_url_field() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below by esc_url_raw().
		$url = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . $uri;
		return '<input type="hidden" name="bepluspb_return" value="' . esc_attr( esc_url_raw( $url ) ) . '">';
	}

	/**
	 * Render the shared, POST-only Object Cache purge control.
	 *
	 * @param string $context Dashboard or admin-bar presentation context.
	 * @return string Safe HTML markup.
	 */
	private static function render_object_cache_purge_control( $context = 'dashboard' ) {
		if ( ! BEPLUSPB_Object_Cache::is_managed_here() ) {
			return 'dashboard' === $context ? '<p class="description">' . esc_html__( 'Managed by a network administrator in the settings of the main site.', 'beplus-performance-booster' ) . '</p>' : '';
		}
		$purge     = BEPLUSPB_Object_Cache::get_purge_availability();
		$available = ! empty( $purge['available'] );

		$reason = isset( $purge['reason'] ) ? (string) $purge['reason'] : __( 'The object cache cannot be cleared now.', 'beplus-performance-booster' );

		if ( 'admin-bar' === $context && ! $available ) {
			return '';
		}

		$html = '<div class="bepluspb-object-purge-control bepluspb-object-purge-control--' . esc_attr( $context ) . '">';
		if ( 'dashboard' === $context ) {
			$html .= '<div class="bepluspb-cache-action-row"><div>';
			$html .= '<span class="bepluspb-status-badge ' . ( $available ? 'active' : 'inactive' ) . ' bepluspb-object-cache-status" role="status">' . ( $available ? esc_html__( 'Available', 'beplus-performance-booster' ) : esc_html__( 'Unavailable', 'beplus-performance-booster' ) ) . '</span>';
			$html .= '<p class="description">' . esc_html__( 'Clears only the object cache. You are asked to confirm.', 'beplus-performance-booster' ) . '</p>';
			if ( ! $available ) {
				$html .= '<p class="description">' . esc_html( $reason ) . ' <a class="bepluspb-object-cache-settings-link" href="' . esc_url( admin_url( 'options-general.php?page=beplus-performance-booster#bepluspb-tab-object_cache' ) ) . '">' . esc_html__( 'Review Object cache settings', 'beplus-performance-booster' ) . '</a></p>';
			}
			$html .= '</div>';
		}
		$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bepluspb-purge-form" data-confirm="' . esc_attr__( 'Clear the object cache? This can affect other sites or applications sharing its backend.', 'beplus-performance-booster' ) . '">';
		$html .= '<input type="hidden" name="action" value="bepluspb_purge_object_cache">';
		$html .= wp_nonce_field( 'bepluspb_purge_object_cache', 'bepluspb_object_purge_nonce', true, false );
		$html .= '<input type="hidden" name="bepluspb_confirm_object_purge" value="1">';
		if ( 'admin-bar' === $context ) {
			$html .= self::return_url_field();
		}
		$html .= '<button type="submit" class="button" aria-label="' . esc_attr__( 'Clear object cache', 'beplus-performance-booster' ) . '"' . disabled( $available, false, false ) . '>' . esc_html__( 'Clear object cache', 'beplus-performance-booster' ) . '</button>';
		$html .= '</form>';
		if ( 'dashboard' === $context ) {
			$html .= '</div>';
		}
		$html .= '</div>';
		return $html;
	}

	// =========================================================================
	// Quick-enable action handler
	// =========================================================================
}
