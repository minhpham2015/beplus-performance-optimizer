<?php
/**
 * BEPLUSPB_Admin trait: the frame of the settings page (header, grouped menu, page titles, collapsed sections)
 * and the "Beplus Pro" page.
 *
 * Kept as a trait so self::, visibility and __CLASS__ callbacks stay identical.
 *
 * @package Beplus_Performance_Booster
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trait BEPLUSPB_Admin_Shell.
 */
trait BEPLUSPB_Admin_Shell {

	/**
	 * Menu group and icon of every page, built-in and added.
	 *
	 * @param array $tabs Page id => label.
	 * @return array Page id => array( group, icon, badge, attach, intro ).
	 */
	private static function menu_meta( $tabs ) {
		$builtin = array(
			'dashboard'    => array( 'start', 'gauge' ),
			'page_cache'   => array( 'speed', 'page' ),
			'javascript'   => array( 'speed', 'code' ),
			'css'          => array( 'speed', 'lines' ),
			'images'       => array( 'speed', 'image' ),
			'fonts'        => array( 'speed', 'letter' ),
			'predictive'   => array( 'speed', 'arrow' ),
			'cdn'          => array( 'delivery', 'globe' ),
			'cloudflare'   => array( 'delivery', 'cloud' ),
			'object_cache' => array( 'delivery', 'database' ),
			'cleanup'      => array( 'care', 'trash' ),
			'exclusions'   => array( 'care', 'ban' ),
			'transfer'     => array( 'care', 'transfer' ),
			'status'       => array( 'insight', 'check' ),
			'ai_optimizer' => array( 'end', 'bolt' ),
		);

		/**
		 * Where an added page sits in the menu: id => array( 'group' => …, 'icon' => …, 'badge' => …, 'attach' => …, 'intro' => … ).
		 * Groups: start, speed, delivery, care, insight. `attach` draws the page below a built-in page instead of
		 * giving it a menu item of its own; `intro` is the line below the page title. Built-in pages cannot be moved.
		 * Everything is optional.
		 *
		 * @since 1.4.0
		 * @param array $meta Page id => menu details.
		 */
		$added = apply_filters( 'bepluspb_admin_tab_meta', array() );
		$added = is_array( $added ) ? $added : array();
		$out   = array();
		foreach ( array_keys( $tabs ) as $id ) {
			if ( isset( $builtin[ $id ] ) ) {
				$out[ $id ] = array(
					'group'  => $builtin[ $id ][0],
					'icon'   => $builtin[ $id ][1],
					'badge'  => '',
					'attach' => '',
					'intro'  => '',
				);
				continue;
			}
			$own        = isset( $added[ $id ] ) && is_array( $added[ $id ] ) ? array_filter( $added[ $id ], 'is_string' ) : array();
			$group      = isset( $own['group'] ) ? $own['group'] : '';
			$attach     = isset( $own['attach'] ) ? $own['attach'] : '';
			$out[ $id ] = array(
				'group'  => in_array( $group, array( 'start', 'speed', 'delivery', 'care', 'insight' ), true ) ? $group : 'insight',
				'icon'   => isset( $own['icon'] ) ? $own['icon'] : 'bolt',
				'badge'  => isset( $own['badge'] ) ? $own['badge'] : '',
				'attach' => isset( $builtin[ $attach ], $tabs[ $attach ] ) ? $attach : '',
				'intro'  => isset( $own['intro'] ) ? $own['intro'] : '',
			);
		}
		return $out;
	}

	/**
	 * Print one of the built-in line icons. An unknown name prints the default one.
	 *
	 * @param string $name Icon name.
	 */
	private static function render_icon( $name ) {
		$paths = array(
			'gauge'    => 'M4 13a8 8 0 0 1 16 0M12 13l4-4M4 18h16',
			'bolt'     => 'M13 3L5 14h6l-1 7 8-11h-6z',
			'page'     => 'M6 3h8l4 4v14H6zM14 3v4h4',
			'code'     => 'M8 6l-5 6 5 6M16 6l5 6-5 6',
			'lines'    => 'M4 7h16M4 12h10M4 17h13',
			'image'    => 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM4 17l5-5 4 4 3-3 4 4',
			'letter'   => 'M5 19l6-14h2l6 14M8 14h8',
			'arrow'    => 'M5 12h13M13 6l6 6-6 6',
			'globe'    => 'M3 12a9 9 0 1 0 18 0a9 9 0 1 0-18 0M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
			'cloud'    => 'M7 18a4 4 0 0 1 0-8 5.5 5.5 0 0 1 10.5 1.5A3.3 3.3 0 0 1 17 18z',
			'database' => 'M5 6a7 3 0 1 0 14 0a7 3 0 1 0-14 0M5 6v12c0 1.7 3.1 3 7 3s7-1.3 7-3V6M5 12c0 1.7 3.1 3 7 3s7-1.3 7-3',
			'trash'    => 'M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13',
			'ban'      => 'M3 12a9 9 0 1 0 18 0a9 9 0 1 0-18 0M6 6l12 12',
			'check'    => 'M4 12l5 5L20 6',
			'transfer' => 'M8 20V5M4 9l4-4 4 4M16 4v15M12 15l4 4 4-4',
			'plus'     => 'M12 5v14M5 12h14',
			'alert'    => 'M12 4l9 16H3zM12 10v4M12 17v.01',
			'chart'    => 'M4 19V9M10 19V5M16 19v-7M21 19H3',
			'mail'     => 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM4 7l8 6 8-6',
			'nodes'    => 'M3 12a3 3 0 1 0 6 0a3 3 0 1 0-6 0M15 6a3 3 0 1 0 6 0a3 3 0 1 0-6 0M15 18a3 3 0 1 0 6 0a3 3 0 1 0-6 0M9 11l6-4M9 13l6 4',
		);
		$path  = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['bolt'];
		echo '<svg class="bepluspb-icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( $path ) . '"/></svg>';
	}

	/**
	 * Print the dark header: name, settings search, Safe Testing switch and "Clear all cache".
	 *
	 * The search is built by admin.js from the rows on the page (add-on pages included), so it stays hidden without
	 * JavaScript and needs no list of settings.
	 *
	 * The Safe Testing checkbox belongs to the settings form (form attribute), so saving the form always sends its
	 * current state; admin.js also saves it at once.
	 *
	 * @param array  $opts  Current option values.
	 * @param string $badge Text next to the name, or an empty string.
	 */
	private static function render_header( $opts, $badge ) {
		$safe = ! empty( $opts['safe_mode_admins_only'] );
		?>
		<div class="bepluspb-header">
			<h1 class="bepluspb-brand">
				<?php self::render_icon( 'bolt' ); ?>
				<span><?php esc_html_e( 'Beplus Performance', 'beplus-performance-booster' ); ?></span>
				<?php if ( '' !== $badge ) : ?>
				<span class="bepluspb-badge"><?php echo esc_html( $badge ); ?></span>
				<?php endif; ?>
			</h1>
			<div class="bepluspb-search" id="bepluspb-search" hidden>
				<label class="screen-reader-text" for="bepluspb-search-input"><?php esc_html_e( 'Search settings', 'beplus-performance-booster' ); ?></label>
				<input type="text" id="bepluspb-search-input" role="combobox" autocomplete="off" spellcheck="false"
					aria-expanded="false" aria-autocomplete="list" aria-controls="bepluspb-search-results"
					placeholder="<?php esc_attr_e( 'Search settings', 'beplus-performance-booster' ); ?>">
				<ul id="bepluspb-search-results" role="listbox" aria-label="<?php esc_attr_e( 'Search results', 'beplus-performance-booster' ); ?>" hidden></ul>
				<span id="bepluspb-search-status" class="bepluspb-search-status" role="status"></span>
			</div>
			<div class="bepluspb-header-safe">
				<label for="bepluspb_safe_mode_admins_only"><?php esc_html_e( 'Safe testing', 'beplus-performance-booster' ); ?></label>
				<input type="checkbox" role="switch" class="bepluspb-switch" id="bepluspb_safe_mode_admins_only"
					form="bepluspb-settings-form" aria-describedby="bepluspb-safe-help"
					name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[safe_mode_admins_only]" value="1"
					<?php checked( $safe ); ?>>
				<span id="bepluspb-safe-help" class="screen-reader-text"><?php esc_html_e( 'Only administrators get the optimizations.', 'beplus-performance-booster' ); ?></span>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bepluspb-purge-form">
				<input type="hidden" name="action" value="bepluspb_purge_all_cache">
				<?php wp_nonce_field( 'bepluspb_purge_all_cache', 'bepluspb_purge_nonce' ); ?>
				<button type="submit" id="bepluspb-clear-cache-btn" class="bepluspb-header-btn"><?php esc_html_e( 'Clear all cache', 'beplus-performance-booster' ); ?></button>
			</form>
		</div>
		<div class="bepluspb-safe-banner" id="bepluspb-safe-banner" role="status"<?php echo $safe ? '' : ' hidden'; ?>>
			<strong><?php esc_html_e( 'Safe testing is on.', 'beplus-performance-booster' ); ?></strong>
			<?php esc_html_e( 'Only administrators get the optimizations, and Page cache is paused for visitors.', 'beplus-performance-booster' ); ?>
			<details>
				<summary><?php esc_html_e( 'What it covers', 'beplus-performance-booster' ); ?></summary>
				<p><?php esc_html_e( 'Covers minify, CSS/JS handling, Delay/Defer, lazy load, fonts, resource hints, CDN rewriting, HTML minify, asset cleanup and the Page cache. It does not cover browser-cache rules in .htaccess, the object cache, Cloudflare, Predictive navigation or Heartbeat control.', 'beplus-performance-booster' ); ?></p>
				<p><?php esc_html_e( 'On any single page: add ?bepluspb_off=1 to the address (or use "View without optimizations" in the admin bar) to load that one request without the optimizations. Nothing is saved and the page is never cached.', 'beplus-performance-booster' ); ?></p>
			</details>
		</div>
		<?php
	}

	/**
	 * Print the menu: every page in its group. Pages attached to another page have no item.
	 *
	 * @param array $tabs Page id => label.
	 * @param array $meta Result of menu_meta().
	 */
	private static function render_menu( $tabs, $meta ) {
		$groups = array(
			'start'    => '',
			'speed'    => __( 'Speed', 'beplus-performance-booster' ),
			'delivery' => __( 'Delivery', 'beplus-performance-booster' ),
			'care'     => __( 'Site care', 'beplus-performance-booster' ),
			'insight'  => __( 'Insight', 'beplus-performance-booster' ),
			'end'      => '',
		);
		?>
		<nav class="bepluspb-tabs-nav" aria-label="<?php esc_attr_e( 'Beplus Performance', 'beplus-performance-booster' ); ?>">
			<?php // The entries are links, so that they open their page without JavaScript too (:target in admin-settings.css). ?>
			<?php // On small screens this button opens the menu and shows the open page; hidden on wide ones. ?>
			<button type="button" class="bepluspb-menu-toggle" aria-expanded="false" aria-controls="bepluspb-menu-list">
				<span class="dashicons dashicons-menu-alt3" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Choose a page. Open now:', 'beplus-performance-booster' ); ?></span>
				<span class="bepluspb-menu-current"><?php echo esc_html( (string) reset( $tabs ) ); ?></span>
				<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
			</button>
			<div class="bepluspb-menu-list" id="bepluspb-menu-list">
			<?php foreach ( $groups as $group => $title ) : ?>
				<?php
				$items = array();
				foreach ( $tabs as $id => $label ) {
					if ( $group === $meta[ $id ]['group'] && '' === $meta[ $id ]['attach'] ) {
						$items[ $id ] = $label;
					}
				}
				if ( ! $items ) {
					continue;
				}
				// Last in their group, also after added pages.
				$last  = array_intersect_key( $items, array_flip( array( 'transfer', 'status' ) ) );
				$items = array_diff_key( $items, $last ) + $last;
				?>
			<div class="bepluspb-menu-group bepluspb-menu-group--<?php echo esc_attr( $group ); ?>">
				<?php if ( '' !== $title ) : ?>
				<span class="bepluspb-menu-title"><?php echo esc_html( $title ); ?></span>
				<?php endif; ?>
				<?php foreach ( $items as $id => $label ) : ?>
				<a href="#bepluspb-tab-<?php echo esc_attr( $id ); ?>"
					id="bepluspb-tab-btn-<?php echo esc_attr( $id ); ?>"
					class="bepluspb-tab-btn"
					data-tab="<?php echo esc_attr( $id ); ?>">
					<?php self::render_icon( $meta[ $id ]['icon'] ); ?>
					<span class="bepluspb-tab-name"><?php echo esc_html( $label ); ?></span>
					<?php if ( '' !== $meta[ $id ]['badge'] ) : ?>
					<span class="bepluspb-badge"><?php echo esc_html( $meta[ $id ]['badge'] ); ?></span>
					<?php endif; ?>
				</a>
				<?php endforeach; ?>
			</div>
			<?php endforeach; ?>
			</div>
		</nav>
		<?php
	}

	/**
	 * Print the title and the one-line introduction of a page.
	 *
	 * @param string $title Page title.
	 * @param string $text  Introduction.
	 */
	private static function render_page_title( $title, $text = '' ) {
		echo '<div class="bepluspb-page-title"><h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $text ) {
			echo '<p>' . esc_html( $text ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Print the details of a setting behind "Learn more": the visible text stays one or two short sentences.
	 *
	 * @param string ...$texts Translated plain-text paragraphs.
	 */
	private static function more( ...$texts ) {
		echo '<details class="bepluspb-more"><summary>' . esc_html( __( 'Learn more', 'beplus-performance-booster' ) ) . '</summary>';
		foreach ( $texts as $text ) {
			echo '<p class="description">' . esc_html( $text ) . '</p>';
		}
		echo '</details>';
	}

	/**
	 * Open a collapsed section for settings most sites never need. admin.js adds "In use" when one of them is set.
	 *
	 * @param string $title  Section title.
	 * @param string $hint   A few words about what is inside.
	 * @param string $id     Optional element id.
	 * @param bool   $hidden Whether to start hidden (the section belongs to a switch that is off).
	 */
	private static function fold_open( $title, $hint = '', $id = '', $hidden = false ) {
		echo '<details class="bepluspb-fold"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ( $hidden ? ' style="display:none;"' : '' ) . '>';
		echo '<summary><span class="bepluspb-fold-title">' . esc_html( $title ) . '</span>';
		if ( '' !== $hint ) {
			echo '<span class="bepluspb-fold-hint">' . esc_html( $hint ) . '</span>';
		}
		echo '<span class="bepluspb-fold-used" hidden>' . esc_html( __( 'In use', 'beplus-performance-booster' ) ) . '</span></summary>';
	}

	/** Close a section opened by fold_open(). */
	private static function fold_close() {
		echo '</details>';
	}

	/**
	 * Address of the Pro page, empty until there is one to link to.
	 *
	 * @return string
	 */
	private static function pro_url() {
		return defined( 'BEPLUSPB_PRO_URL' ) ? (string) constant( 'BEPLUSPB_PRO_URL' ) : '';
	}

	/**
	 * Render the "Beplus Pro" page: what the separate add-on adds. Each administrator can hide it.
	 *
	 * Information only (WordPress.org: no locked or license-gated code in the free plugin).
	 */
	private static function render_section_ai_optimizer() {
		$none     = __( 'Not included.', 'beplus-performance-booster' );
		$features = array(
			array( 'bolt', __( 'Automation', 'beplus-performance-booster' ), __( 'A recommended plan that you review and apply.', 'beplus-performance-booster' ), __( 'Pick a level. Settings are fitted to your site, your pages are checked, and changes are undone if one fails.', 'beplus-performance-booster' ) ),
			array( 'image', __( 'WebP images', 'beplus-performance-booster' ), __( 'Uses WebP or AVIF files that already exist.', 'beplus-performance-booster' ), __( 'Makes the WebP copies in the background. Originals stay as they are.', 'beplus-performance-booster' ) ),
			array( 'chart', __( 'PageSpeed scores', 'beplus-performance-booster' ), __( 'Measure on Google’s own site.', 'beplus-performance-booster' ), __( 'Measure from here, or every week by itself, and compare the scores.', 'beplus-performance-booster' ) ),
			array( 'database', __( 'Database', 'beplus-performance-booster' ), $none, __( 'Shows what is piling up and deletes what you choose.', 'beplus-performance-booster' ) ),
			array( 'page', __( 'Settings for one page', 'beplus-performance-booster' ), __( 'Leave a page out of the optimizations.', 'beplus-performance-booster' ), __( 'Turn off only what gets in the way: delay, defer, CSS, minify, lazy load, CDN or page cache.', 'beplus-performance-booster' ) ),
			array( 'mail', __( 'Weekly email', 'beplus-performance-booster' ), $none, __( 'Whether your pages load, the latest scores and what changed.', 'beplus-performance-booster' ) ),
			array( 'nodes', __( 'AI clients', 'beplus-performance-booster' ), $none, __( 'An AI assistant can read the settings, and change only what you allow.', 'beplus-performance-booster' ) ),
		);
		$url      = self::pro_url();
		?>
		<div class="bepluspb-pro-hero">
			<h2><?php esc_html_e( 'Beplus Pro does the routine work for you', 'beplus-performance-booster' ); ?></h2>
			<p><?php esc_html_e( 'A separate add-on that works next to this plugin. Everything you use here is free and stays free.', 'beplus-performance-booster' ); ?></p>
			<?php if ( '' === $url ) : ?>
			<p><?php esc_html_e( 'It is still in development and not available yet.', 'beplus-performance-booster' ); ?></p>
			<?php endif; ?>
			<form method="post" id="bepluspb-hide-pro" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bepluspb_dismiss_pro_tab">
				<?php wp_nonce_field( 'bepluspb_dismiss_pro_tab' ); ?>
				<?php if ( '' !== $url ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Beplus Pro', 'beplus-performance-booster' ); ?></a>
				<?php endif; ?>
				<button type="submit" class="bepluspb-link-button"><?php esc_html_e( 'Hide this page', 'beplus-performance-booster' ); ?></button>
			</form>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header"><h2><?php esc_html_e( 'What it adds', 'beplus-performance-booster' ); ?></h2></div>
			<div class="bepluspb-card-body">
				<?php foreach ( $features as $feature ) : ?>
				<div class="bepluspb-pro-row">
					<h3><?php self::render_icon( $feature[0] ); ?><?php echo esc_html( $feature[1] ); ?></h3>
					<p><b><?php esc_html_e( 'In this plugin', 'beplus-performance-booster' ); ?></b><?php echo esc_html( $feature[2] ); ?></p>
					<p><b class="is-pro"><?php esc_html_e( 'With Pro', 'beplus-performance-booster' ); ?></b><?php echo esc_html( $feature[3] ); ?></p>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header"><h2><?php esc_html_e( 'Good to know', 'beplus-performance-booster' ); ?></h2></div>
			<div class="bepluspb-card-body">
				<ul class="bepluspb-list">
					<li><?php esc_html_e( 'Pro is installed as a second plugin. Keep this one active.', 'beplus-performance-booster' ); ?></li>
					<li><?php esc_html_e( 'Your current settings are kept.', 'beplus-performance-booster' ); ?></li>
					<li><?php esc_html_e( 'Once Pro is active, this page goes away and its screens take their place in the menu.', 'beplus-performance-booster' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * One line about WebP on the Images page. Shown only while the "Beplus Pro" page is; hidden with one click.
	 */
	private static function render_webp_tip() {
		if ( get_user_meta( get_current_user_id(), 'bepluspb_hide_pro_tip', true ) ) {
			return;
		}
		?>
		<div class="bepluspb-tip">
			<p><?php esc_html_e( 'Beplus Pro can make WebP copies of your images.', 'beplus-performance-booster' ); ?>
				<a class="bepluspb-rec-link" href="#bepluspb-tab-ai_optimizer"><?php esc_html_e( 'See what it adds', 'beplus-performance-booster' ); ?></a></p>
			<button type="submit" form="bepluspb-hide-pro" name="what" value="tip" class="bepluspb-link-button"><?php esc_html_e( 'Do not show again', 'beplus-performance-booster' ); ?></button>
		</div>
		<?php
	}

	/** After "Hide this page": say so and offer to bring it back. */
	private static function render_pro_hidden_notice() {
		if ( ! isset( $_GET['bepluspb_pro_hidden'] ) || ! get_user_meta( get_current_user_id(), 'bepluspb_hide_pro_tab', true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks a fixed message only.
			return;
		}
		?>
		<form method="post" class="bepluspb-tip" role="status" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bepluspb_dismiss_pro_tab">
			<input type="hidden" name="what" value="undo">
			<?php wp_nonce_field( 'bepluspb_dismiss_pro_tab' ); ?>
			<p><?php esc_html_e( 'The Beplus Pro page is hidden.', 'beplus-performance-booster' ); ?></p>
			<button type="submit" class="bepluspb-link-button"><?php esc_html_e( 'Undo', 'beplus-performance-booster' ); ?></button>
		</form>
		<?php
	}
}
