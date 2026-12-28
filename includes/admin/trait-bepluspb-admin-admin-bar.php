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
	 * Add the "Beplus Performance Booster" menu to the WordPress admin bar: the state of the optimizations, the tools
	 * for the page being viewed (front end only) and the stored files with the buttons to clear them.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar object.
	 */
	public static function add_admin_bar_menu( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts = bepluspb_get_options();
		if ( empty( $opts['cache_enabled'] ) ) {
			$state      = 'off';
			$state_text = __( 'All optimizations are off', 'beplus-performance-booster' );
		} elseif ( ! empty( $opts['safe_mode_admins_only'] ) ) {
			$state      = 'safe';
			$state_text = __( 'Safe testing: visitors see the original site', 'beplus-performance-booster' );
		} else {
			$state      = 'on';
			$state_text = __( 'Optimizations are on', 'beplus-performance-booster' );
		}
		$dot = '<span class="bepluspb-ab-dot is-' . $state . '" aria-hidden="true"></span>';

		$wp_admin_bar->add_node(
			array(
				'id'    => 'bepluspb-cache',
				'title' => $dot . esc_html__( 'Beplus Performance Booster', 'beplus-performance-booster' )
					. ( ! empty( $opts['safe_mode_admins_only'] ) ? ' <span class="bepluspb-ab-preview">(' . esc_html__( 'Safe testing', 'beplus-performance-booster' ) . ')</span>' : '' ),
				'href'  => admin_url( 'options-general.php?page=beplus-performance-booster' ),
				'meta'  => array( 'class' => 'bepluspb-adminbar-root' ),
			)
		);
		$wp_admin_bar->add_node(
			array(
				'id'     => 'bepluspb-state',
				'parent' => 'bepluspb-cache',
				'title'  => $dot . esc_html( $state_text ),
				'href'   => false,
			)
		);

		// Compare the page with and without the optimizations (front end only).
		if ( ! is_admin() ) {
			$off_url = bepluspb_is_bypass_request() ? remove_query_arg( 'bepluspb_off' ) : add_query_arg( 'bepluspb_off', '1' );
			$wp_admin_bar->add_node(
				array(
					'id'     => 'bepluspb-off',
					'parent' => 'bepluspb-cache',
					'title'  => bepluspb_is_bypass_request() ? esc_html__( 'Back to the optimized page', 'beplus-performance-booster' ) : esc_html__( 'View without optimizations', 'beplus-performance-booster' ),
					'href'   => esc_url( $off_url ),
					'meta'   => array( 'title' => esc_attr__( 'Load this page once without the front-end optimizations, to compare or to find out which one breaks something', 'beplus-performance-booster' ) ),
				)
			);
		}

		// LCP Analyzer: only meaningful on a front-end page (it measures the page being viewed).
		if ( ! is_admin() ) {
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
		}

		if ( ! is_admin() ) {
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
	}

	/**
	 * The lower part of the menu: what is stored, and the buttons to clear it.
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
		$pages = ! empty( $opts['cache_enabled'] ) && ! empty( $opts['page_cache_enabled'] ) && empty( $opts['safe_mode_admins_only'] );

		$html = '<div class="bepluspb-ab-panel">';
		foreach (
			array(
				array( __( 'CSS and JavaScript', 'beplus-performance-booster' ), $files ),
				array( __( 'Page cache', 'beplus-performance-booster' ), $pages ? __( 'On', 'beplus-performance-booster' ) : __( 'Off', 'beplus-performance-booster' ) ),
			) as $row
		) {
			$html .= '<p class="bepluspb-ab-row"><span>' . esc_html( $row[0] ) . '</span><strong>' . esc_html( $row[1] ) . '</strong></p>';
		}

		$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bepluspb-ab-purge-form bepluspb-purge-form" data-confirm="' . esc_attr__( 'Clear all cache (CSS/JS files, Page cache and Cloudflare where enabled)? Pages will be rebuilt on the next visits.', 'beplus-performance-booster' ) . '">'
			. '<input type="hidden" name="action" value="bepluspb_purge_all_cache">'
			. wp_nonce_field( 'bepluspb_purge_all_cache', 'bepluspb_purge_nonce', true, false )
			. self::return_url_field()
			. '<button type="submit">' . esc_html__( 'Clear all cache', 'beplus-performance-booster' ) . '</button>'
			. '</form>';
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
