<?php
/**
 * Dashboard and CSS/JS cache-files tab renderers.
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

trait BEPLUSPB_Admin_Tabs_Basic {

	/**
	 * Render the Overview: state of the site, stored files, open points and the recommended settings.
	 *
	 * @param array $opts      Current option values.
	 * @param array $pc_status Result of BEPLUSPB_Page_Cache::get_status().
	 */
	private static function render_section_dashboard( $opts, $pc_status = array() ) {
		$stats     = BEPLUSPB_Minify::get_cache_stats();
		$on        = ! empty( $opts['cache_enabled'] );
		$pages_on  = ! empty( $pc_status['enabled'] );
		$object_on = (bool) wp_using_ext_object_cache();
		$cdn_on    = $on && ! empty( $opts['cdn_enabled'] ) && ! empty( $opts['cdn_url'] );

		$detected = BEPLUSPB_Recommendations::infer_profile( BEPLUSPB_Recommendations::local_signals() );
		$report   = self::health_report( $opts, $pc_status, $detected );

		// Not every site needs these, so they do not count: page id, icon, name, on, text when on, text when off.
		$extras = array(
			array( 'object_cache', 'database', __( 'Object cache', 'beplus-performance-booster' ), $object_on, __( 'Database answers are kept in memory', 'beplus-performance-booster' ), __( 'For shops and busy sites. Needs Redis or Memcached', 'beplus-performance-booster' ) ),
			array( 'cdn', 'globe', __( 'CDN', 'beplus-performance-booster' ), $cdn_on, __( 'Files come from the CDN', 'beplus-performance-booster' ), __( 'For visitors far away from your server', 'beplus-performance-booster' ) ),
			array( 'cloudflare', 'cloud', __( 'Cloudflare', 'beplus-performance-booster' ), $on && ! empty( $opts['cloudflare_enabled'] ), __( 'Its cache is cleared together with yours', 'beplus-performance-booster' ), __( 'Only when your domain uses Cloudflare', 'beplus-performance-booster' ) ),
		);

		$attention = array();
		if ( ! $stats['writable'] ) {
			$attention[] = array( __( 'The cache folder is not writable, so files cannot be minified:', 'beplus-performance-booster' ), $stats['dir'], 'status' );
		}
		if ( $pages_on && 'foreign' === $pc_status['dropin'] ) {
			$attention[] = array( __( 'Another plugin owns this file, so Page cache is served a little slower:', 'beplus-performance-booster' ), 'wp-content/advanced-cache.php', 'page_cache' );
		} elseif ( $pages_on && ! $pc_status['wp_cache'] ) {
			$attention[] = array( __( 'Page cache works, but would be faster with one line in:', 'beplus-performance-booster' ), 'wp-config.php', 'page_cache' );
		}
		if ( $pages_on && $pc_status['errors'] ) {
			$attention[] = array( implode( ' ', $pc_status['errors'] ), '', 'page_cache' );
		}
		if ( BEPLUSPB_Object_Cache::is_managed_here() && BEPLUSPB_Object_Cache::is_outdated_dropin_installed() ) {
			$attention[] = array( __( 'An older object cache file is installed. Install it again to update it:', 'beplus-performance-booster' ), 'wp-content/object-cache.php', 'object_cache' );
		}
		?>

		<div class="bepluspb-card bepluspb-hero">
			<div class="bepluspb-hero-score" id="bepluspb-health-score" data-due="<?php echo $report['due'] ? 1 : 0; ?>"><?php self::render_health_score( $report ); ?></div>
			<div class="bepluspb-hero-switch">
				<div>
					<label for="bepluspb-cache-enabled-toggle"><?php esc_html_e( 'Optimize this site', 'beplus-performance-booster' ); ?></label>
					<?php // Both texts are here; the stylesheet shows the one that fits the switch. ?>
					<p id="bepluspb-master-text">
						<span class="if-on"><?php esc_html_e( 'On: the settings you chose are at work. Switch off to see your site without them. Nothing is deleted.', 'beplus-performance-booster' ); ?></span>
						<span class="if-off"><?php esc_html_e( 'Off: nothing is optimized. Your settings are kept and work again when you switch on.', 'beplus-performance-booster' ); ?></span>
					</p>
				</div>
				<input type="checkbox" role="switch" class="bepluspb-switch" id="bepluspb-cache-enabled-toggle" aria-describedby="bepluspb-master-text" <?php checked( $on ); ?>>
			</div>
		</div>

		<?php if ( $attention ) : ?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header"><h2><?php esc_html_e( 'Needs attention', 'beplus-performance-booster' ); ?></h2></div>
			<div class="bepluspb-card-body">
				<?php foreach ( $attention as $item ) : ?>
				<p class="bepluspb-attention"><?php echo esc_html( $item[0] ); ?>
					<?php if ( '' !== $item[1] ) : ?>
					<code><?php echo esc_html( $item[1] ); ?></code>
					<?php endif; ?>
					<a class="bepluspb-rec-link" href="#bepluspb-tab-<?php echo esc_attr( $item[2] ); ?>"><?php esc_html_e( 'Show me', 'beplus-performance-booster' ); ?></a></p>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<div class="bepluspb-card bepluspb-health" id="bepluspb-health-list"><?php self::render_health_list( $report ); ?></div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Extras', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Not every site needs these, so they do not count in the score.', 'beplus-performance-booster' ); ?></p>
			</div>
			<ul class="bepluspb-steps">
				<?php foreach ( $extras as $extra ) : ?>
				<li><a class="bepluspb-rec-link bepluspb-step<?php echo $extra[3] ? ' is-on' : ''; ?>" href="#bepluspb-tab-<?php echo esc_attr( $extra[0] ); ?>">
					<span class="bepluspb-step-head"><?php self::render_icon( $extra[1] ); ?><strong><?php echo esc_html( $extra[2] ); ?></strong><span class="bepluspb-step-state"><?php $extra[3] ? esc_html_e( 'On', 'beplus-performance-booster' ) : esc_html_e( 'Off', 'beplus-performance-booster' ); ?></span></span>
					<span><?php echo esc_html( $extra[3] ? $extra[4] : $extra[5] ); ?></span>
				</a></li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="bepluspb-card" id="bepluspb-cache-actions">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Stored on this server', 'beplus-performance-booster' ); ?></h2>
			</div>
			<div class="bepluspb-card-body">
				<section class="bepluspb-cache-action-section" aria-label="<?php esc_attr_e( 'Generated cache statistics', 'beplus-performance-booster' ); ?>">
					<dl class="bepluspb-cache-metrics">
						<?php if ( $pages_on ) : ?>
						<div class="bepluspb-cache-metric"><dt><?php esc_html_e( 'Cached pages', 'beplus-performance-booster' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $pc_status['stats']['files'] ) . ( $pc_status['stats']['truncated'] ? '+' : '' ) . ' (' . BEPLUSPB_Minify::human_filesize( $pc_status['stats']['bytes'] ) . ')' ); ?></dd></div>
						<?php endif; ?>
						<div class="bepluspb-cache-metric"><dt><?php esc_html_e( 'CSS and JavaScript files', 'beplus-performance-booster' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $stats['count'] ) . ' (' . ( $stats['size'] > 0 ? BEPLUSPB_Minify::human_filesize( $stats['size'] ) : '0 B' ) . ')' ); ?></dd></div>
						<?php if ( $stats['newest'] ) : ?>
						<div class="bepluspb-cache-metric"><dt><?php esc_html_e( 'Last cached', 'beplus-performance-booster' ); ?></dt><dd><?php echo esc_html( date_i18n( get_option( 'date_format' ), $stats['newest'] ) ); ?></dd></div>
						<?php endif; ?>
					</dl>
					<p class="description"><?php esc_html_e( '"Clear all cache" removes these and, when connected, the Cloudflare cache.', 'beplus-performance-booster' ); ?></p>
					<?php
					self::more(
						__( 'It does not touch the object cache, WordPress transients or caches of your host.', 'beplus-performance-booster' )
					);
					?>
				</section>
				<section class="bepluspb-cache-action-section" aria-labelledby="bepluspb-object-cache-title">
					<h3 id="bepluspb-object-cache-title"><?php esc_html_e( 'Object cache', 'beplus-performance-booster' ); ?></h3>
					<?php if ( $object_on || ! empty( $opts['object_cache_enabled'] ) ) : ?>
						<?php echo self::render_object_cache_purge_control( 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes all dynamic output. ?>
					<?php else : ?>
					<p class="description"><?php esc_html_e( 'Not in use.', 'beplus-performance-booster' ); ?> <a class="bepluspb-rec-link" href="#bepluspb-tab-object_cache"><?php esc_html_e( 'Connect Redis or Memcached', 'beplus-performance-booster' ); ?></a></p>
					<?php endif; ?>
				</section>
			</div>
		</div>

			<!-- Recommended settings -->
			<?php
			/**
			 * Whether the Overview shows Recommended settings. An add-on that chooses the settings itself hides them, so
			 * the screen never gives two different answers.
			 *
			 * @since 2.0.0
			 * @param bool $show Default true.
			 */
			if ( apply_filters( 'bepluspb_show_recommendations', true ) ) :
				// The plan is always the one that fits this site; there is nothing to choose.
				$saved_row      = (array) get_option( BEPLUSPB_OPTIONS_KEY, array() );
				$diff           = BEPLUSPB_Recommendations::diff( $saved_row, BEPLUSPB_Recommendations::keep_own_choices( $saved_row, $detected['plan'] ) );
				$profile_labels = array(
					'blog_business'  => __( 'Blog / Business', 'beplus-performance-booster' ),
					'woocommerce'    => __( 'WooCommerce', 'beplus-performance-booster' ),
					'membership_lms' => __( 'Membership / LMS', 'beplus-performance-booster' ),
					'high_traffic'   => __( 'High-traffic / Advanced', 'beplus-performance-booster' ),
				);
				$snapshot       = get_option( BEPLUSPB_Recommendations::SNAPSHOT_OPTION, array() );
				?>
			<section class="bepluspb-card bepluspb-recommendations" aria-labelledby="bepluspb-rec-title">
				<div class="bepluspb-card-header"><h2 id="bepluspb-rec-title"><?php esc_html_e( 'Recommended settings', 'beplus-performance-booster' ); ?></h2><p><?php esc_html_e( 'Chosen for this site from what is installed on it. Nothing is sent anywhere.', 'beplus-performance-booster' ); ?></p></div>
				<div class="bepluspb-card-body">
						<div class="bepluspb-recommendation-summary"><span class="bepluspb-status-badge active"><?php echo esc_html( $profile_labels[ $detected['profile'] ] ); ?></span><h3><?php esc_html_e( 'What was found', 'beplus-performance-booster' ); ?></h3><p><strong><?php esc_html_e( 'Confidence:', 'beplus-performance-booster' ); ?></strong> <?php echo esc_html( ucfirst( $detected['confidence'] ) ); ?></p><ul>
						<?php
						foreach ( $detected['reasons'] as $reason ) :
							?>
							<li><?php echo esc_html( $reason ); ?></li><?php endforeach; ?></ul>
						<?php
						$builder_overlays = BEPLUSPB_Recommendations::builder_overlays();
						foreach ( $detected['builders'] as $builder ) :
							?>
							<p class="description"><strong><?php echo esc_html( $builder_overlays[ $builder ]['label'] ); ?>:</strong> <?php echo esc_html( $builder_overlays[ $builder ]['reason'] ); ?></p>
						<?php endforeach; ?>
						</div>
					<div class="bepluspb-recommendation-preview"><h3><?php esc_html_e( 'What would change', 'beplus-performance-booster' ); ?></h3>
					<?php if ( ! empty( $saved_row['js_delay'] ) && empty( $detected['plan']['js_delay'] ) ) : ?>
					<p class="bepluspb-warn"><?php esc_html_e( 'Delay JS is on. It is not part of the recommendation because it can break forms, carts and sliders. Check those pages, or switch it off on the JavaScript page.', 'beplus-performance-booster' ); ?></p>
					<?php endif; ?>
					<?php
					if ( $diff ) :
						?>
						<?php if ( empty( $opts['cache_enabled'] ) ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'The "Optimize this site" switch is off, so none of these changes has an effect yet.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Use a switch to apply one change, or "Apply recommended" for all of them.', 'beplus-performance-booster' ); ?> <span class="bepluspb-rec-js-note"><?php esc_html_e( 'The switches stay greyed out until the page script has loaded; if they never become usable, hard-reload the page (Ctrl+F5) or clear your cache plugin/CDN.', 'beplus-performance-booster' ); ?></span></p>
						<table class="widefat striped bepluspb-rec-table"><thead><tr><th><?php esc_html_e( 'Setting', 'beplus-performance-booster' ); ?></th><th><?php esc_html_e( 'Current', 'beplus-performance-booster' ); ?></th><th><?php esc_html_e( 'Recommended', 'beplus-performance-booster' ); ?></th><th><?php esc_html_e( 'Switch', 'beplus-performance-booster' ); ?></th></tr></thead><tbody>
						<?php
						$toggle_keys  = BEPLUSPB_Recommendations::toggleable();
						$toggle_notes = BEPLUSPB_Recommendations::toggle_notes();
						foreach ( $diff as $key => $change ) :
							$has_switch = in_array( $key, $toggle_keys, true ) && ( 0 === $change['to'] || 1 === $change['to'] );
							$is_on      = ! empty( $opts[ $key ] );
							?>
						<tr class="bepluspb-rec-row<?php echo $has_switch && (int) $is_on === (int) $change['to'] ? ' bepluspb-rec-row--done' : ''; ?>"<?php echo $has_switch ? ' data-option="' . esc_attr( $key ) . '" data-recommended="' . (int) $change['to'] . '"' : ''; ?>>
							<th scope="row">
								<?php echo esc_html( BEPLUSPB_Recommendations::label( $key ) ); ?>
								<?php if ( isset( $toggle_notes[ $key ] ) ) : ?>
									<br><span class="description"><?php echo esc_html( $toggle_notes[ $key ] ); ?></span>
								<?php endif; ?>
							</th>
							<td data-label="<?php esc_attr_e( 'Current', 'beplus-performance-booster' ); ?>"><span data-current-for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( null === $change['from'] ? 'Not saved' : ( BEPLUSPB_Recommendations::value_label( $key, $change['from'] ) ?? self::format_recommendation_value( $change['from'] ) ) ); ?></span></td>
							<td data-label="<?php esc_attr_e( 'Recommended', 'beplus-performance-booster' ); ?>"><?php echo esc_html( BEPLUSPB_Recommendations::value_label( $key, $change['to'] ) ?? self::format_recommendation_value( $change['to'] ) ); ?></td>
							<td class="bepluspb-rec-switch-cell" data-label="<?php esc_attr_e( 'Switch', 'beplus-performance-booster' ); ?>">
								<?php if ( $has_switch ) : ?>
									<input type="checkbox" role="switch" id="bepluspb-rec-toggle-<?php echo esc_attr( $key ); ?>" class="bepluspb-rec-switch bepluspb-switch"
										data-option="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( BEPLUSPB_Recommendations::label( $key ) ); ?>" <?php checked( $is_on ); ?> disabled>
									<span class="bepluspb-rec-toggle-msg description" data-msg-for="<?php echo esc_attr( $key ); ?>" role="status"></span>
								<?php else : ?>
									<span class="description"><?php esc_html_e( 'Applied with "Apply recommended"', 'beplus-performance-booster' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
						<?php endforeach; ?></tbody></table>
						<?php
else :
	?>
	<p><?php esc_html_e( 'This site already uses the recommended settings.', 'beplus-performance-booster' ); ?></p><?php endif; ?></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bepluspb-recommendation-actions"><input type="hidden" name="action" value="bepluspb_recommendation_action"><?php wp_nonce_field( 'bepluspb_recommendation_action' ); ?>
					<?php
					if ( $diff ) :
						?>
						<button class="button button-primary" name="operation" value="apply" data-recommendation-confirm="<?php esc_attr_e( 'Apply the changes in the table?', 'beplus-performance-booster' ); ?>"><?php esc_html_e( 'Apply recommended', 'beplus-performance-booster' ); ?></button><?php endif; ?><button class="button" name="operation" value="disable" data-recommendation-confirm="<?php esc_attr_e( 'Turn off the recommended features?', 'beplus-performance-booster' ); ?>"><?php esc_html_e( 'Turn recommended features off', 'beplus-performance-booster' ); ?></button>
					<?php
					if ( is_array( $snapshot ) && empty( $snapshot['used'] ) ) :
						?>
						<button class="button" name="operation" value="restore" data-recommendation-confirm="<?php esc_attr_e( 'Put back the settings from before the last change made here?', 'beplus-performance-booster' ); ?>"><?php esc_html_e( 'Restore previous settings', 'beplus-performance-booster' ); ?></button><?php endif; ?><p class="description"><?php esc_html_e( 'Turning them off does not deactivate the plugin, and Delay JS stays as you set it.', 'beplus-performance-booster' ); ?></p></form>
				</div>
			</section>
			<?php endif; ?>

		<!-- ── Plugin Info strip ───────────────────────────────────── -->
		<div class="bepluspb-info-strip">
			<div class="bepluspb-info-strip-left">
				<strong><?php esc_html_e( 'Beplus Performance Booster', 'beplus-performance-booster' ); ?></strong>
				<span class="bepluspb-info-version">v<?php echo esc_html( BEPLUSPB_VERSION ); ?></span>
				<span class="bepluspb-info-sep">·</span>
				<span><?php esc_html_e( 'A complete performance toolkit for WordPress — cache, minify, lazy load, and clean up your site with ease.', 'beplus-performance-booster' ); ?></span>
			</div>
			<div class="bepluspb-info-strip-links">
				<a href="https://beplusthemes.com/plugins/beplus-performance-booster/" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Documentation', 'beplus-performance-booster' ); ?>
				</a>
				<span class="bepluspb-info-sep">·</span>
				<a href="https://beplusthemes.com/contact/" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Support', 'beplus-performance-booster' ); ?>
				</a>
				<span class="bepluspb-info-sep">·</span>
				<a href="https://wordpress.org/plugins/beplus-performance-booster/#reviews" target="_blank" rel="noopener noreferrer">
					★★★★★ <?php esc_html_e( 'Rate this plugin', 'beplus-performance-booster' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Delay JS exclusions that apply to Delay JS only: the global box (keywords and `re:` regular expressions),
	 * the presets and keywords per page type, and the debug switch. Product and shop rows only appear when
	 * WooCommerce is active.
	 *
	 * @param array $opts Options.
	 */
	private static function render_delay_rules_rows( $opts ) {
		$name    = BEPLUSPB_OPTIONS_KEY;
		$types   = BEPLUSPB_Delay_Rules::available_page_types();
		$presets = BEPLUSPB_Delay_Rules::presets();
		$rules   = isset( $opts['js_delay_rules'] ) && is_array( $opts['js_delay_rules'] ) ? $opts['js_delay_rules'] : array();
		self::render_delay_skip_row( $opts );
		?>
		<!-- Exclude from Delay JS only -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_js_delay" data-bpb-hint="Has no effect until “Delay JS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_delay_exclude"><?php esc_html_e( 'Exclude from the delay only', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One keyword per line. Does not affect Defer or Minify.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>[js_delay_form]" value="1">
						<textarea id="bepluspb_js_delay_exclude"
							name="<?php echo esc_attr( $name ); ?>[js_delay_exclude]"
							rows="4" class="large-text code"><?php echo esc_textarea( isset( $opts['js_delay_exclude'] ) ? $opts['js_delay_exclude'] : '' ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'A script whose URL, handle or code contains a keyword runs at once (its libraries and inline data too). Start a line with re: for a regular expression (case-insensitive, no slashes needed).', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: ppom-', 'beplus-performance-booster' ); ?> &middot; <code>re:swiper(-bundle)?\.min\.js</code><br>
							<?php esc_html_e( 'Every script you let run at once can slow phones down, so limit it to the pages that need it.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Invalid or too long regular expressions are not saved. Use the page rules below to limit a script to some pages, and measure again.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Delay JS rules per page type -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_js_delay" data-bpb-hint="Has no effect until “Delay JS” is on.">
					<div class="bepluspb-form-row-label">
						<label><?php esc_html_e( 'Exclude from the delay by page type', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'All off by default.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<?php foreach ( $types as $type => $label ) : ?>
							<?php
							$page_rules = isset( $rules[ $type ] ) && is_array( $rules[ $type ] ) ? $rules[ $type ] : array();
							$ticked     = isset( $page_rules['presets'] ) ? (array) $page_rules['presets'] : array();
							?>
						<details class="bepluspb-delay-type" style="margin:0 0 10px;border:1px solid #dcdcde;border-radius:4px;padding:8px 12px;" <?php echo ( $ticked || ! empty( $page_rules['keywords'] ) ) ? 'open' : ''; ?>>
							<summary style="cursor:pointer;font-weight:600;"><?php echo esc_html( $label ); ?></summary>
							<p class="description"><?php esc_html_e( 'Scripts of the ticked groups run at once on these pages only. Only groups whose plugin or theme is active are listed.', 'beplus-performance-booster' ); ?></p>
							<?php
							$recommended_here = false;
							foreach ( $presets as $rec_preset ) {
								if ( in_array( $type, isset( $rec_preset['rec'] ) ? (array) $rec_preset['rec'] : array(), true ) && BEPLUSPB_Delay_Rules::preset_detected( $rec_preset ) ) {
									$recommended_here = true;
									break;
								}
							}
							if ( $recommended_here ) :
								?>
							<p><button type="button" class="button bepluspb-delay-recommend"><?php esc_html_e( 'Tick the recommended groups for this page', 'beplus-performance-booster' ); ?></button>
								<span class="description"><?php esc_html_e( 'Nothing is saved until you click Save Changes. Review the list: every group you tick can raise INP on mobile.', 'beplus-performance-booster' ); ?></span></p>
							<?php endif; ?>
							<?php foreach ( $presets as $id => $preset ) : ?>
								<?php
								if ( isset( $preset['types'] ) && ! in_array( $type, (array) $preset['types'], true ) ) {
									continue;
								}
								// Only groups for plugins/themes that exist on this site; a ticked one stays visible so it can be unticked.
								if ( ! BEPLUSPB_Delay_Rules::preset_detected( $preset ) && ! in_array( $id, $ticked, true ) ) {
									continue;
								}
								?>
							<label class="bepluspb-check-label" style="display:block;margin:4px 0;">
								<input type="checkbox"
									name="<?php echo esc_attr( $name ); ?>[js_delay_rules][<?php echo esc_attr( $type ); ?>][presets][<?php echo esc_attr( $id ); ?>]" value="1"
									<?php echo in_array( $type, isset( $preset['rec'] ) ? (array) $preset['rec'] : array(), true ) && BEPLUSPB_Delay_Rules::preset_detected( $preset ) ? 'data-bpb-recommended="1"' : ''; ?>
									<?php checked( in_array( $id, $ticked, true ) ); ?>>
								<span class="bepluspb-check-text">
									<strong><?php echo esc_html( isset( $preset['label'] ) ? $preset['label'] : $id ); ?></strong>
									<?php if ( ! empty( $preset['note'] ) ) : ?>
										<span class="description"> &mdash; <?php echo esc_html( $preset['note'] ); ?></span>
									<?php endif; ?>
									<span class="description" style="opacity:.8;">
										<?php
										printf(
											/* translators: 1: number of script handles, 2: number of URL keywords. */
											esc_html__( '[%1$d handles, %2$d URL keywords]', 'beplus-performance-booster' ),
											count( isset( $preset['handles'] ) ? (array) $preset['handles'] : array() ),
											count( isset( $preset['paths'] ) ? (array) $preset['paths'] : array() )
										);
										?>
									</span>
								</span>
							</label>
							<?php endforeach; ?>
							<?php
							$seen      = BEPLUSPB_Delay_Rules::seen( $type );
							$files_on  = isset( $page_rules['files'] ) ? array_map( 'strval', (array) $page_rules['files'] ) : array();
							$file_rows = $seen['items'];
							foreach ( $files_on as $file_on ) {
								if ( ! isset( $file_rows[ $file_on ] ) ) {
									$file_rows[ $file_on ] = array(
										'u' => '',
										's' => '?',
									);
								}
							}
							// Delayed scripts first: those are the candidates.
							uasort(
								$file_rows,
								static function ( $a, $b ) {
									return strcmp( $a['s'], $b['s'] );
								}
							);
							?>
							<details style="margin:10px 0;" <?php echo $files_on ? 'open' : ''; ?>>
								<summary style="cursor:pointer;font-weight:600;">
									<?php
									printf(
										/* translators: %d: number of scripts. */
										esc_html__( 'Scripts seen on these pages (%d)', 'beplus-performance-booster' ),
										count( $file_rows )
									);
									?>
								</summary>
								<?php if ( ! $file_rows ) : ?>
								<p class="description">
									<?php
									printf(
										/* translators: %s: URL parameter. */
										esc_html__( 'Nothing seen yet. Turn on "Delay JS debug", then open one of these pages while logged in as an administrator with %s added to its address. The scripts of that visit are listed here.', 'beplus-performance-booster' ),
										'<code>?' . esc_html( BEPLUSPB_Delay_Rules::DEBUG_PARAM ) . '=1</code>'
									);
									?>
								</p>
								<?php else : ?>
								<p class="description">
									<?php
									if ( $seen['time'] > 0 ) {
										echo esc_html(
											sprintf(
												/* translators: %s: date and time of the last visit that added scripts. */
												__( 'Last updated %s. Tick a script to let it run at once on these pages.', 'beplus-performance-booster' ),
												wp_date( 'Y-m-d H:i', $seen['time'] )
											)
										);
									} else {
										esc_html_e( 'Tick a script to let it run at once on these pages.', 'beplus-performance-booster' );
									}
									?>
								</p>
								<div style="max-height:260px;overflow:auto;border:1px solid #dcdcde;padding:6px 10px;background:#fff;">
									<?php foreach ( $file_rows as $file_handle => $file_row ) : ?>
									<label class="bepluspb-check-label" style="display:block;margin:2px 0;">
										<input type="checkbox"
											name="<?php echo esc_attr( $name ); ?>[js_delay_rules][<?php echo esc_attr( $type ); ?>][files][<?php echo esc_attr( $file_handle ); ?>]" value="1"
											<?php checked( in_array( (string) $file_handle, $files_on, true ) ); ?>>
										<code><?php echo esc_html( $file_handle ); ?></code>
										<span class="description">
											<?php
											if ( 'k' === $file_row['s'] ) {
												esc_html_e( '(runs at once)', 'beplus-performance-booster' );
											} elseif ( 'd' === $file_row['s'] ) {
												esc_html_e( '(delayed)', 'beplus-performance-booster' );
											}
											echo ' ' . esc_html( $file_row['u'] );
											?>
										</span>
									</label>
									<?php endforeach; ?>
								</div>
								<label class="bepluspb-check-label" style="display:block;margin-top:6px;">
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[js_delay_seen_clear][<?php echo esc_attr( $type ); ?>]" value="1">
									<span class="bepluspb-check-text"><?php esc_html_e( 'Clear this list when saving', 'beplus-performance-booster' ); ?></span>
								</label>
								<?php endif; ?>
							</details>
							<p style="margin:8px 0 2px;"><label for="bepluspb_delay_kw_<?php echo esc_attr( $type ); ?>"><?php esc_html_e( 'Extra keywords for these pages (one per line, re: allowed)', 'beplus-performance-booster' ); ?></label></p>
							<textarea id="bepluspb_delay_kw_<?php echo esc_attr( $type ); ?>"
								name="<?php echo esc_attr( $name ); ?>[js_delay_rules][<?php echo esc_attr( $type ); ?>][keywords]"
								rows="3" class="large-text code"><?php echo esc_textarea( isset( $page_rules['keywords'] ) ? $page_rules['keywords'] : '' ); ?></textarea>
						</details>
						<?php endforeach; ?>
						<p class="description">
							<?php esc_html_e( 'Groups keep working after Minify JS has renamed a file.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'They are matched on the script handle as well as the URL. How many scripts a group really frees on a given page is shown by the Delay JS debug report ("Kept by preset ...").', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<script>
				(function () {
					document.querySelectorAll('.bepluspb-delay-recommend').forEach(function (btn) {
						btn.addEventListener('click', function () {
							var box = btn.closest('details');
							if (!box) { return; }
							box.querySelectorAll('input[data-bpb-recommended]').forEach(function (cb) { cb.checked = true; });
						});
					});
				})();
				</script>

		<?php
	}

	/**
	 * Third-party services and plugins that Delay JS leaves alone on every page.
	 *
	 * @param array $opts Options.
	 */
	private static function render_delay_skip_row( $opts ) {
		$name     = BEPLUSPB_OPTIONS_KEY . '[js_delay_skip]';
		$skip     = BEPLUSPB_Delay_Rules::sanitize_skip( isset( $opts['js_delay_skip'] ) ? $opts['js_delay_skip'] : array() );
		$services = BEPLUSPB_Delay_Rules::services();
		$plugins  = BEPLUSPB_Delay_Rules::site_plugins();
		foreach ( $skip['plugins'] as $slug ) {
			if ( ! isset( $plugins[ $slug ] ) ) {
				/* translators: %s: plugin folder. */
				$plugins[ $slug ] = sprintf( __( '%s (not active)', 'beplus-performance-booster' ), $slug ); // Stays visible, so it can be unticked.
			}
		}
		$keywords = implode( ' ', array_merge( array_column( $services, 1 ), array_values( $plugins ) ) );
		?>
				<!-- Services and plugins that are never delayed -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_js_delay" data-bpb-hint="Has no effect until “Delay JS” is on.">
					<div class="bepluspb-form-row-label" data-keywords="<?php echo esc_attr( $keywords ); ?>">
						<label><?php esc_html_e( 'Never delay these services and plugins', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'Ticked ones run at once on every page. Tick only what stops working: each one makes the page a little slower.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<details class="bepluspb-pick" <?php echo $skip['services'] ? 'open' : ''; ?>>
							<summary><?php esc_html_e( 'Third-party services', 'beplus-performance-booster' ); ?> <span class="bepluspb-pick-count"></span></summary>
							<?php foreach ( BEPLUSPB_Delay_Rules::service_groups() as $group => $label ) : ?>
							<fieldset>
								<legend><?php echo esc_html( $label ); ?></legend>
								<?php foreach ( $services as $id => $service ) : ?>
									<?php if ( $group === $service[0] ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name . '[services][' . $id . ']' ); ?>" value="1" <?php checked( in_array( $id, $skip['services'], true ) ); ?>> <span><?php echo esc_html( $service[1] ); ?></span></label>
									<?php endif; ?>
								<?php endforeach; ?>
							</fieldset>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Payment and CAPTCHA scripts (Automatic exclusions) and cookie banners are not listed: they already run at once.', 'beplus-performance-booster' ); ?></p>
						</details>
						<details class="bepluspb-pick" <?php echo $skip['plugins'] ? 'open' : ''; ?>>
							<summary><?php esc_html_e( 'Plugins on this site', 'beplus-performance-booster' ); ?> <span class="bepluspb-pick-count"></span></summary>
							<?php if ( $plugins ) : ?>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Plugins on this site', 'beplus-performance-booster' ); ?></legend>
								<?php foreach ( $plugins as $slug => $label ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name . '[plugins][' . $slug . ']' ); ?>" value="1" <?php checked( in_array( (string) $slug, $skip['plugins'], true ) ); ?>> <span><?php echo esc_html( $label ); ?>
									<?php if ( BEPLUSPB_Delay_Rules::plugin_is_automatic( (string) $slug, $opts ) ) : ?>
									<em><?php esc_html_e( 'already runs at once', 'beplus-performance-booster' ); ?></em>
									<?php endif; ?>
								</span></label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'Covers the script files in the plugin folder, the libraries they need and their settings.', 'beplus-performance-booster' ); ?></p>
							<?php else : ?>
							<p class="description"><?php esc_html_e( 'No other plugin is active.', 'beplus-performance-booster' ); ?></p>
							<?php endif; ?>
						</details>
					</div>
				</div>
		<?php
	}

	/**
	 * The switch of the Delay JS debug report.
	 *
	 * @param array $opts Options.
	 */
	private static function render_delay_debug_row( $opts ) {
		$name = BEPLUSPB_OPTIONS_KEY;
		?>
				<!-- Delay JS debug -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_js_delay" data-bpb-hint="Has no effect until “Delay JS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_delay_debug"><?php esc_html_e( 'Delay JS debug', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_js_delay_debug"
								name="<?php echo esc_attr( $name ); ?>[js_delay_debug]" value="1"
								<?php checked( ! empty( $opts['js_delay_debug'] ) ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Let administrators list the delayed and kept scripts of a page.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php
							printf(
								/* translators: %s: URL parameter. */
								esc_html__( 'Add %s to a page address and view the page source: a comment at the end lists every script as DELAYED or KEPT, and why.', 'beplus-performance-booster' ),
								'<code>?' . esc_html( BEPLUSPB_Delay_Rules::DEBUG_PARAM ) . '=1</code>'
							);
							?>
						</p>
						<?php
						self::more(
							__( 'Only administrators see the comment. That request is optimised like a visitor\'s page, and the page cache never stores it.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>
		<?php
	}

	/**
	 * Render the Page Cache card (Page cache page).
	 *
	 * @param array      $opts   Current option values.
	 * @param array|null $status BEPLUSPB_Page_Cache::get_status(), when the caller already has it.
	 */
	private static function render_section_page_cache( $opts, $status = null ) {
		$status = null !== $status ? $status : BEPLUSPB_Page_Cache::get_status( BEPLUSPB_Page_Cache::is_enabled( $opts ) ); // The page count walks the cache directory: only when it is in use.
		$name   = esc_attr( BEPLUSPB_OPTIONS_KEY );
		?>
		<div class="bepluspb-card" id="bepluspb-page-cache-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Stored pages', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Serve public pages as ready HTML files, without loading the theme or the database.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_enabled"><?php esc_html_e( 'Enable page cache', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_page_cache_enabled"
								name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_enabled]" value="1"
								<?php checked( $opts['page_cache_enabled'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Cache pages for visitors who are not logged in.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Skips logged-in users, carts, checkouts and other personal pages.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Never cached: logged-in users, carts and checkouts, password-protected posts, commenters, search, 404s, feeds, previews, and any URL with a query string (tracking parameters such as utm_* are ignored).', 'beplus-performance-booster' ),
							__( 'Also requires the "Optimize this site" switch on the Overview.', 'beplus-performance-booster' )
						);
						?>
						<?php
						$mode_labels = array(
							'dropin' => __( 'Active — served by the advanced-cache.php drop-in (fastest).', 'beplus-performance-booster' ),
							'plugin' => __( 'Active — served from the plugin (works, but a little slower than the drop-in).', 'beplus-performance-booster' ),
						);
						?>
						<?php if ( $status['enabled'] ) : ?>
						<p class="bepluspb-page-cache-status">
							<strong><?php echo esc_html( $mode_labels[ $status['mode'] ] ); ?></strong>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: number of cached pages, 2: human-readable size. */
									__( '%1$s cached pages (%2$s).', 'beplus-performance-booster' ),
									number_format_i18n( $status['stats']['files'] ) . ( $status['stats']['truncated'] ? '+' : '' ),
									BEPLUSPB_Minify::human_filesize( $status['stats']['bytes'] )
								)
							);
							?>
						</p>
							<?php if ( ! $status['wp_cache'] || 'foreign' === $status['dropin'] ) : ?>
						<p class="description">
								<?php if ( 'foreign' === $status['dropin'] ) : ?>
									<?php esc_html_e( 'Another plugin already owns wp-content/advanced-cache.php, so Beplus serves cached pages from the plugin instead. Remove the other page-cache plugin to use the faster drop-in.', 'beplus-performance-booster' ); ?>
									<?php
									$bepluspb_owner = BEPLUSPB_Page_Cache::foreign_dropin_owner();
									if ( '' !== $bepluspb_owner ) {
										echo '<br><strong>' . esc_html(
											sprintf(
												/* translators: %s: name of the plugin that owns advanced-cache.php. */
												__( 'Detected owner: %s.', 'beplus-performance-booster' ),
												$bepluspb_owner
											)
										) . '</strong>';
									}
									?>
								<?php else : ?>
									<?php esc_html_e( 'For the fastest delivery, add this line to wp-config.php above the "That\'s all, stop editing!" comment. Beplus never edits wp-config.php for you:', 'beplus-performance-booster' ); ?>
									<br><code>define( 'WP_CACHE', true );</code>
								<?php endif; ?>
						</p>
							<?php endif; ?>
							<?php if ( ! $status['observers'] ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Compatibility check: this site does not report device checks or secondary queries to the cache (very old WordPress, or a plugin overrides them). Automatic mode is therefore running as "Always keep a separate mobile copy", and editing a post clears every page. This is slower but always correct.', 'beplus-performance-booster' ); ?></p>
							<?php endif; ?>
							<?php if ( $status['bypassed'] ) : ?>
						<p class="description">
								<strong><?php esc_html_e( 'Not run for pages served from the cache:', 'beplus-performance-booster' ); ?></strong>
								<?php echo esc_html( implode( '; ', $status['bypassed'] ) ); ?>.
								<?php esc_html_e( 'Their code only runs when WordPress builds a page. Exclude the affected URLs on the Exclusions page, or use their JavaScript/REST mode where they have one. Maintenance and redirect plugins: purge the cache after changing them.', 'beplus-performance-booster' ); ?>
						</p>
							<?php endif; ?>
							<?php foreach ( $status['errors'] as $error ) : ?>
						<p class="bepluspb-warn"><?php echo esc_html( $error ); ?></p>
							<?php endforeach; ?>
							<?php if ( $status['config_ok'] && ! $status['hosts_ok'] ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'The site address changed since these settings were saved, so no page is being cached. It is repaired automatically on the next visit; you can also save these settings again.', 'beplus-performance-booster' ); ?></p>
							<?php endif; ?>
							<?php if ( ! $status['config_ok'] ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'The page cache configuration is missing or unreadable. Save these settings again to rebuild it.', 'beplus-performance-booster' ); ?></p>
							<?php endif; ?>
						<?php elseif ( ! empty( $opts['page_cache_enabled'] ) && ! empty( $opts['safe_mode_admins_only'] ) ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Page cache is paused while Safe testing is on (the switch at the top of this page): only administrators get the optimisations, so no page is stored or served.', 'beplus-performance-booster' ); ?></p>
						<?php elseif ( ! empty( $opts['page_cache_enabled'] ) && empty( $opts['cache_enabled'] ) ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Page cache is switched on, but the "Optimize this site" switch on the Overview is off, so nothing is cached yet.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_ttl"><?php esc_html_e( 'Cache lifespan (hours)', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_page_cache_ttl" min="1" max="24" step="1" class="small-text"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_ttl]"
							value="<?php echo esc_attr( (string) BEPLUSPB_Page_Cache::sanitize_ttl_hours( $opts['page_cache_ttl'] ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Edited pages are refreshed by themselves. 12 hours or less is safest.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Pages are also removed when you change menus, widgets or the theme, or save these settings.', 'beplus-performance-booster' ),
							__( 'The maximum is 24 hours: forms on cached pages must not outlive their WordPress security tokens.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_preload" data-keywords="Page Cache Preload"><?php esc_html_e( 'Rebuild the cache automatically', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_page_cache_preload"
								name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_preload]" value="1"
								<?php checked( ! empty( $opts['page_cache_preload'] ), true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'After the cache is cleared, make the copies again in the background.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Visits your home page and up to 500 recently updated pages, a few at a time.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'It runs through WP-Cron as an anonymous visitor, and only contacts your own site. Mobile copies (when kept separately) are still created by real mobile visits.', 'beplus-performance-booster' )
						);
						?>
						<?php if ( ! empty( $status['preload'] ) ) : ?>
							<?php
							$preload_labels = array(
								/* translators: 1: number of pages warmed so far, 2: number of pages in the queue. */
								'running' => __( 'Rebuild running: %1$s of %2$s pages done.', 'beplus-performance-booster' ),
								/* translators: 1: number of pages warmed so far, 2: number of pages in the queue. */
								'done'    => __( 'Rebuild finished: %1$s of %2$s pages done.', 'beplus-performance-booster' ),
								/* translators: 1: number of pages warmed so far, 2: number of pages in the queue. */
								'failed'  => __( 'Rebuild stopped after repeated failed requests (the server may block requests to itself): %1$s of %2$s pages done.', 'beplus-performance-booster' ),
							);
							$preload_state  = isset( $preload_labels[ $status['preload']['state'] ] ) ? $status['preload']['state'] : 'done';
							?>
						<p class="<?php echo 'failed' === $preload_state ? 'bepluspb-warn' : 'description'; ?>">
							<?php echo esc_html( sprintf( $preload_labels[ $preload_state ], number_format_i18n( $status['preload']['done'] ), number_format_i18n( $status['preload']['total'] ) ) ); ?>
						</p>
						<?php endif; ?>
					</div>
				</div>

				<?php self::fold_open( __( 'More options', 'beplus-performance-booster' ), __( 'phones, languages, cookies, edits, size', 'beplus-performance-booster' ) ); ?>
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_mobile" data-keywords="Mobile Devices"><?php esc_html_e( 'Phones and tablets', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<?php $mobile_mode = BEPLUSPB_Page_Cache::sanitize_choice( $opts['page_cache_mobile'], BEPLUSPB_Page_Cache::MOBILE_MODES, 'auto' ); ?>
						<select id="bepluspb_page_cache_mobile"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_mobile]">
							<option value="auto" <?php selected( $mobile_mode, 'auto' ); ?>><?php esc_html_e( 'Automatic (recommended)', 'beplus-performance-booster' ); ?></option>
							<option value="separate" <?php selected( $mobile_mode, 'separate' ); ?>><?php esc_html_e( 'Always keep a separate mobile copy', 'beplus-performance-booster' ); ?></option>
							<option value="same" <?php selected( $mobile_mode, 'same' ); ?>><?php esc_html_e( 'Same cache for all devices', 'beplus-performance-booster' ); ?></option>
							<option value="bypass" <?php selected( $mobile_mode, 'bypass' ); ?>><?php esc_html_e( 'Do not cache mobile devices', 'beplus-performance-booster' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Automatic suits most sites. Choose "Always keep a separate mobile copy" if your theme or a plugin detects phones with its own code.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Automatic shares one copy between phones and desktops, and keeps separate copies only for pages that ask WordPress whether the visitor is on mobile (wp_is_mobile()). Only those pages send "Vary: User-Agent", so server caches in front of WordPress keep working for everything else.', 'beplus-performance-booster' ),
							__( '"Always keep a separate mobile copy" sends Vary: User-Agent on every page, which lowers the hit rate of Varnish / nginx page caches.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_vary_cookies"><?php esc_html_e( 'Language and currency cookies', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One cookie name per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_page_cache_vary_cookies" rows="3" class="large-text code"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_vary_cookies]"><?php echo esc_textarea( $opts['page_cache_vary_cookies'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Each value of these cookies gets its own stored copy, so visitors keep the right language or currency.', 'beplus-performance-booster' ); ?>
							<?php
							$detected = BEPLUSPB_Page_Cache::detected_vary_cookies();
							if ( $detected ) :
								?>
								<br><strong><?php esc_html_e( 'Detected automatically:', 'beplus-performance-booster' ); ?></strong> <code><?php echo esc_html( implode( ', ', $detected ) ); ?></code>
							<?php endif; ?>
						</p>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_exclude_cookies" data-keywords="Bypass Cookies"><?php esc_html_e( 'Cookies that skip the cache', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One cookie name (or prefix) per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_page_cache_exclude_cookies" rows="3" class="large-text code"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_exclude_cookies]"><?php echo esc_textarea( $opts['page_cache_exclude_cookies'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Visitors with one of these cookies always get a fresh page.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'WordPress login, WooCommerce cart/session and comment-author cookies are always bypassed. Pages to exclude by URL are set on the Exclusions page.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_purge_scope"><?php esc_html_e( 'When a post is edited', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<?php $purge_scope = BEPLUSPB_Page_Cache::sanitize_choice( $opts['page_cache_purge_scope'], array( 'auto', 'related', 'all' ), 'auto' ); ?>
						<select id="bepluspb_page_cache_purge_scope"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_purge_scope]">
							<option value="auto" <?php selected( $purge_scope, 'auto' ); ?>><?php esc_html_e( 'Automatic (recommended)', 'beplus-performance-booster' ); ?></option>
							<option value="related" <?php selected( $purge_scope, 'related' ); ?>><?php esc_html_e( 'Only the post and its related pages', 'beplus-performance-booster' ); ?></option>
							<option value="all" <?php selected( $purge_scope, 'all' ); ?>><?php esc_html_e( 'Every cached page', 'beplus-performance-booster' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Automatic also clears the pages that list the edited post.', 'beplus-performance-booster' ); ?>
							<?php if ( 'auto' === $purge_scope ) : ?>
								<br><strong><?php echo esc_html( BEPLUSPB_Page_Cache::purges_everything_on_post_change( $opts ) ? __( 'Currently detected: site-wide post lists — an edit clears every page.', 'beplus-performance-booster' ) : __( 'Currently detected: no site-wide post lists — an edit clears related pages only.', 'beplus-performance-booster' ) ); ?></strong>
							<?php endif; ?>
						</p>
						<?php
						self::more(
							__( 'Related pages: the post, home, posts page, its archives, author and date pages.', 'beplus-performance-booster' ),
							__( 'Automatic also clears every page that showed other posts or comments when it was built (recent or related posts, recent comments — from any theme or plugin that uses WordPress queries), and everything when Archives, Calendar, Tag Cloud, Categories or a Query Loop is used in a widget or template part.', 'beplus-performance-booster' ),
							__( 'Plugins that read posts with raw SQL are not seen: choose "Every cached page" for those.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_purge_options"><?php esc_html_e( 'Extra settings that clear the cache', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One option name per line. A trailing * means "starts with".', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_page_cache_purge_options" rows="3" class="large-text code" placeholder="my_theme_options&#10;options_*"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_purge_options]"><?php echo esc_textarea( $opts['page_cache_purge_options'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Add option names of your theme or page builder if they print something on every page.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Core settings (site title, logo and icon, menus, widgets, reading and comment settings), WooCommerce display settings and WP Maintenance Mode already clear the cache when they change.', 'beplus-performance-booster' ),
							__( 'ACF options pages use options_*.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_page_cache_max_mb"><?php esc_html_e( 'Size limit (MB)', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_page_cache_max_mb" min="0" max="10240" step="1" class="small-text"
							name="<?php echo $name; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>[page_cache_max_mb]"
							value="<?php echo esc_attr( (string) BEPLUSPB_Page_Cache::sanitize_max_mb( $opts['page_cache_max_mb'] ?? 0 ) ); ?>">
						<p class="description">
							<?php esc_html_e( '0 means no limit. Above the limit, the oldest pages are removed once a day.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The daily cleanup removes the oldest pages until the cache is at 90% of the limit. It does not run on every page, so the folder can briefly exceed the limit.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>
				<?php self::fold_close(); ?>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the JavaScript page.
	 *
	 * @param array $opts               Current option values.
	 * @param bool  $cache_dir_writable Whether the cache directory is writable.
	 */
	private static function render_section_javascript( $opts, $cache_dir_writable = true ) {

		// ---- JavaScript card ------------------------------------------------
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Size and order of scripts', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Fewer bytes to download, and no script holds up the page.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Minify JS Files -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_minify_js_files"><?php esc_html_e( 'Minify JS files', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_minify_js_files"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[minify_js_files]" value="1"
								<?php checked( $opts['minify_js_files'], 1 ); ?>
								<?php disabled( ! $cache_dir_writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Make JavaScript files smaller by removing comments and spaces.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Already-minified *.min.js files and scripts on other servers are skipped.', 'beplus-performance-booster' )
						);
						?>
						<?php if ( ! $cache_dir_writable ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Cache directory is not writable — minification disabled.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Defer Non-Critical JS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_defer" data-keywords="Defer Non-Critical JS"><?php esc_html_e( 'Defer JS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_js_defer"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_defer]" value="1"
								<?php checked( $opts['js_defer'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Download scripts while the page is read, and run them afterwards. jQuery is always protected.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Safe to use together with Delay JS. Scripts that are delayed ignore defer (they wait for the first interaction instead), so Defer only affects scripts that Delay does not handle, such as excluded scripts.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Delay JS Execution -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_delay" data-keywords="Delay JS Execution"><?php esc_html_e( 'Delay JS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_js_delay"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_delay]" value="1"
								<?php checked( $opts['js_delay'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Hold scripts back until the visitor first moves, scrolls, taps or types.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'The biggest gain for PageSpeed. Test menus, sliders, forms and checkout after switching it on.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Scripts start at the first mousemove, click, scroll, key press or touch, or after the time chosen below (Advanced mode). Can be combined with Defer and Minify JS. Start with Simple mode, and add any script that breaks to the exclude list.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Delay Mode -->
				<div class="bepluspb-form-row" id="bepluspb-delay-mode-row" style="<?php echo $opts['js_delay'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label><?php esc_html_e( 'Delay mode', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'How much is delayed.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<?php
						$delay_mode  = isset( $opts['js_delay_mode'] ) ? $opts['js_delay_mode'] : 'simple';
						$delay_modes = array(
							'simple'   => array( __( 'Simple', 'beplus-performance-booster' ), __( 'Lowest risk. Delays the scripts that WordPress loads itself.', 'beplus-performance-booster' ), __( 'Converts WordPress-enqueued external scripts to text/plain placeholders. Replays them on first user interaction via a lightweight loader. Low risk, no event-queue replay.', 'beplus-performance-booster' ) ),
							'advanced' => array( __( 'Advanced', 'beplus-performance-booster' ), __( 'Delays every script on the page, including those written into the theme.', 'beplus-performance-booster' ), __( 'Output-buffer approach: intercepts ALL scripts (including hardcoded theme scripts and dynamically injected ones) via MutationObserver. Replays DOMContentLoaded and window.load event queues in correct order. Spoofs document.readyState, intercepts document.createElement, and adds preconnect hints for external domains.', 'beplus-performance-booster' ) ),
						);
						?>
						<div class="bepluspb-choices">
							<?php foreach ( $delay_modes as $value => $texts ) : ?>
							<label class="bepluspb-choice">
								<input type="radio" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_delay_mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $delay_mode, $value ); ?>>
								<span><strong><?php echo esc_html( $texts[0] ); ?></strong><span title="<?php echo esc_attr( $texts[2] ); ?>"><?php echo esc_html( $texts[1] ); ?></span></span>
							</label>
							<?php endforeach; ?>
						</div>
						<div class="notice notice-warning bepluspb-notice-warning inline" style="margin:4px 0 0 20px;">
							<p><?php esc_html_e( 'Advanced mode rewrites every script tag on the page. Test carousels, forms and checkout before using it on a live site.', 'beplus-performance-booster' ); ?></p>
						</div>
					</div>
				</div>

				<!-- JS Release Delay (rdelay) — Advanced mode only -->
				<div class="bepluspb-form-row" id="bepluspb-rdelay-row" style="<?php echo $opts['js_delay'] && 'advanced' === $delay_mode ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_delay_rdelay_preset" data-keywords="JS Release Delay"><?php esc_html_e( 'When to release the scripts', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<?php $rdelay_now = isset( $opts['js_delay_rdelay'] ) ? (int) $opts['js_delay_rdelay'] : 0; ?>
						<select id="bepluspb_js_delay_rdelay_preset" class="bepluspb-select">
							<option value="0" <?php selected( 0 === $rdelay_now ); ?>><?php esc_html_e( 'Only after the first visitor interaction (fastest scores)', 'beplus-performance-booster' ); ?></option>
							<option value="100" <?php selected( 100 === $rdelay_now ); ?>><?php esc_html_e( 'Soon after the page has loaded (0.1 s)', 'beplus-performance-booster' ); ?></option>
							<option value="2000" <?php selected( 2000 === $rdelay_now ); ?>><?php esc_html_e( '2 seconds after the page has loaded', 'beplus-performance-booster' ); ?></option>
							<option value="5000" <?php selected( 5000 === $rdelay_now ); ?>><?php esc_html_e( '5 seconds after the page has loaded', 'beplus-performance-booster' ); ?></option>
							<option value="custom" <?php selected( ! in_array( $rdelay_now, array( 0, 100, 2000, 5000 ), true ) ); ?>><?php esc_html_e( 'Custom (ms)', 'beplus-performance-booster' ); ?></option>
						</select>
						<input type="number" id="bepluspb_js_delay_rdelay" aria-label="<?php esc_attr_e( 'Release delay in milliseconds', 'beplus-performance-booster' ); ?>"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_delay_rdelay]"
							value="<?php echo esc_attr( $rdelay_now ); ?>"
							min="0" max="10000" step="100" class="small-text">
						<p class="description">
							<?php esc_html_e( '"Only after the first interaction" scores best, but analytics, chat and ads miss visitors who never touch the page.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'A timed release starts the scripts this long after the images at the top of the page and the fonts have finished loading. Pick one if you rely on something that must run for a visitor who only reads: analytics, tag manager, chat widgets, ads, consent tools you did not exclude.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::fold_open( __( 'Exclusions', 'beplus-performance-booster' ), __( 'scripts to leave alone, everywhere or by page type', 'beplus-performance-booster' ) ); ?>
				<!-- Exclude JS Files -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_exclude" data-keywords="Exclude JS Files"><?php esc_html_e( 'Exclude scripts', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL keyword per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_js_exclude"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_exclude]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['js_exclude'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Scripts whose src contains any of these strings are excluded from delay, defer, and minify.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: jquery, woocommerce, my-critical-script', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Cookie banners and other scripts that must run at once are never delayed.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Never delayed, whatever you list here: cookie/consent banners, Elementor\'s lazy-background script, scripts that switch the "no-js" class, other lazy-load scripts, and any script marked data-no-optimize, data-no-defer, data-no-delay or data-cfasync="false".', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::render_delay_rules_rows( $opts ); ?>

				<!-- Ignore opt-out attributes -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_js_delay" data-bpb-hint="Has no effect until “Delay JS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_js_ignore_optout"><?php esc_html_e( 'Delay even if the script opts out', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One keyword per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_js_ignore_optout"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[js_ignore_optout]"
							rows="3" class="large-text code"><?php echo esc_textarea( $opts['js_ignore_optout'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Scripts with one of these keywords are delayed even when their plugin marks them as "do not optimize".', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: gtm.start, dataLayer, pysOptions', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Warning: delaying tracking scripts loses visits that end quickly.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Some plugins (Google Tag Manager for WordPress, PixelYourSite…) mark their scripts data-cfasync="false" or data-no-optimize, which makes Delay JS leave them alone. A script whose tag or code contains one of these keywords is delayed anyway.', 'beplus-performance-booster' ),
							__( 'Analytics and ad-pixel hits from short visits are delayed or lost.', 'beplus-performance-booster' ),
							__( 'The built-in never-delay list (consent banners…) and "Exclude scripts" still win.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>
				<?php self::fold_close(); ?>

				<?php self::fold_open( __( 'Advanced', 'beplus-performance-booster' ), __( 'remove scripts, debug', 'beplus-performance-booster' ) ); ?>
				<!-- Remove JS Handles -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_remove_js_handles" data-keywords="Remove JS Handles"><?php esc_html_e( 'Remove scripts', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One WordPress script handle per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_remove_js_handles"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[remove_js_handles]"
							rows="5" class="large-text code"
							placeholder="jquery-migrate"><?php echo esc_textarea( $opts['remove_js_handles'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Stop loading these scripts everywhere. Use it for scripts your site does not need.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: jquery-migrate, wp-embed, my-plugin-script', 'beplus-performance-booster' ); ?>
						</p>
					</div>
				</div>

				<?php self::render_delay_debug_row( $opts ); ?>
				<?php self::fold_close(); ?>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the CSS page.
	 *
	 * @param array $opts               Current option values.
	 * @param bool  $cache_dir_writable Whether the cache directory is writable.
	 */
	private static function render_section_css( $opts, $cache_dir_writable = true ) {
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Size and loading of stylesheets', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Fewer bytes to download, and no stylesheet holds up the page.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Minify CSS Files -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_minify_css_files"><?php esc_html_e( 'Minify CSS files', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_minify_css_files"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[minify_css_files]" value="1"
								<?php checked( $opts['minify_css_files'], 1 ); ?>
								<?php disabled( ! $cache_dir_writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Make stylesheets smaller by removing comments and spaces.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Already-minified *.min.css files and stylesheets on other servers are skipped.', 'beplus-performance-booster' )
						);
						?>
						<?php if ( ! $cache_dir_writable ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Cache directory is not writable — minification disabled.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Minify Inline CSS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_minify"><?php esc_html_e( 'Minify inline CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_css_minify"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_minify]" value="1"
								<?php checked( $opts['css_minify'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Make the styles written inside the page smaller.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Works on inline <style> blocks in the <head>. License comments (/*! … */) are preserved. Your saved Critical CSS is never changed by this.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Remove Unused CSS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_remove_unused"><?php esc_html_e( 'Remove unused CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_css_remove_unused"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_remove_unused]" value="1"
								<?php checked( $opts['css_remove_unused'], 1 ); ?>
								<?php disabled( ! $cache_dir_writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the CSS rules a page does not use.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php if ( ! $cache_dir_writable ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Cache directory is not writable — unused CSS removal disabled.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Classes that scripts add later are not seen. If something loses its style, add it under "Exclusions" below.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'The CSS is compared with the HTML of each page, and the result is kept per URL. This is a static text match, not a real browser render.', 'beplus-performance-booster' ),
							__( 'The first visit to each URL generates the trimmed stylesheet in the background; that page continues to load the original CSS while it does. Subsequent visits to the same URL serve the trimmed version.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Non-Render-Blocking CSS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_non_blocking" data-keywords="Non-Render-Blocking CSS"><?php esc_html_e( 'Non-blocking CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_css_non_blocking"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_non_blocking]" value="1"
								<?php checked( $opts['css_non_blocking'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Show the page without waiting for the stylesheets.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Best together with Critical CSS (below). Without it, the page can flash unstyled.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Stylesheet links become preload links that are switched on when they arrive, with a <noscript> fallback. This switches itself off when a Content-Security-Policy blocks inline event handlers.', 'beplus-performance-booster' ),
							__( 'Kept as normal (blocking) links automatically: the active theme\'s main stylesheet, page-builder and WooCommerce stylesheets (see "Automatic exclusions" on the Exclusions page), print/conditional-media stylesheets and links that already load asynchronously.', 'beplus-performance-booster' ),
							__( 'If you still see a flash of unstyled content (FOUC), add that stylesheet to "Exclude stylesheets".', 'beplus-performance-booster' ),
							__( 'Pages that have saved Critical CSS are handled by the Critical CSS feature even when this switch is off, and there the theme\'s and Elementor\'s stylesheets are deferred too.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Inline All CSS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_inline_all"><?php esc_html_e( 'Inline all CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_css_inline_all"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_inline_all]" value="1"
								<?php checked( $opts['css_inline_all'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Put the CSS into the page itself, so there are no stylesheet files to wait for.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Makes every page larger. Critical CSS is not printed while this is on.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Every local stylesheet is read and printed (minified) in a <style> block. Stylesheets on other servers are kept as links.', 'beplus-performance-booster' ),
							__( 'Use "Exclude stylesheets" to keep large stylesheets as external links.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Inline All CSS: leave Elementor alone -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_css_inline_all" data-bpb-hint="Has no effect until “Inline all CSS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_inline_skip_elementor"><?php esc_html_e( 'Skip Elementor CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_css_inline_skip_elementor"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_inline_skip_elementor]" value="1"
								<?php checked( $opts['css_inline_skip_elementor'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Leave the stylesheets of Elementor as files.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Elementor already optimizes its own CSS; inlining it would repeat large files in every page.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Elementor has its own switches (Settings → Performance in Elementor). Other features (Minify, Remove unused CSS, Non-blocking CSS) are not affected.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::fold_open( __( 'Exclusions', 'beplus-performance-booster' ), __( 'stylesheets, classes and pages to leave alone', 'beplus-performance-booster' ) ); ?>
				<!-- Exclude CSS Files -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_exclude" data-keywords="Exclude CSS Files"><?php esc_html_e( 'Exclude stylesheets', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL keyword per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_css_exclude"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_exclude]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['css_exclude'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Stylesheets whose address contains one of these strings are left as they are.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The list applies to Non-blocking CSS, Critical CSS deferral, Inline all CSS, Minify CSS files and Remove unused CSS. It always wins: it also applies to stylesheets that Automatic exclusions would otherwise release (Elementor on pages with Critical CSS).', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Unused CSS Selector Safelist -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_css_remove_unused" data-bpb-hint="Has no effect until “Remove unused CSS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_unused_safelist" data-keywords="Unused CSS Selector Safelist"><?php esc_html_e( 'Unused CSS: classes to keep', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One selector or keyword per line. Trailing * wildcard supported.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_css_unused_safelist"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_unused_safelist]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['css_unused_safelist'] ); ?></textarea>
						<?php
						self::more(
							__( 'Common JavaScript-toggled classes (.is-open, .active, .show, .slick-*, .swiper-*, cookie banners, WooCommerce notices, ...) are already kept automatically; add only what is specific to your theme or plugins.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Unused CSS URL Excludes -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_css_remove_unused" data-bpb-hint="Has no effect until “Remove unused CSS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_unused_exclude" data-keywords="Unused CSS URL Excludes"><?php esc_html_e( 'Unused CSS: pages to skip', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL keyword per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_css_unused_exclude"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_unused_exclude]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['css_unused_exclude'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Unused CSS is never removed on pages whose URL contains one of these strings.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Recommended for checkout/cart pages and any page with heavy dynamic/JS-driven markup.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::fold_close(); ?>
				<?php self::fold_open( __( 'Advanced', 'beplus-performance-booster' ), __( 'remove stylesheets', 'beplus-performance-booster' ) ); ?>
				<!-- Remove CSS Handles -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_css_remove_handles" data-keywords="Remove CSS Handles"><?php esc_html_e( 'Remove stylesheets', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One WordPress style handle per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_css_remove_handles"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[css_remove_handles]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['css_remove_handles'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Stop loading these stylesheets everywhere. Use it for stylesheets your site does not need.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: wp-block-library, dashicons, woocommerce-layout', 'beplus-performance-booster' ); ?>
						</p>
					</div>
				</div>
				<?php self::fold_close(); ?>

			</div>
		</div>

		<?php
		self::render_critical_css_card( $opts );
	}

	/**
	 * Render the Images page.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_images( $opts ) {
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Lazy loading', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Show the first screen sooner by loading the other images later.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Enable Lazy Loading -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_load"><?php esc_html_e( 'Enable lazy loading', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_lazy_load"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_load]" value="1"
								<?php checked( $opts['lazy_load'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Load images only when they are about to be seen.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'With the "WordPress Core" method, WordPress manages image loading: on WordPress 6.4 or newer the settings below can adjust the loading attributes it generates, and WordPress 5.5 through 6.3 retains its native behavior. Existing attributes from themes and page builders are preserved; no HTML rewriting or JavaScript fallback is used.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Lazy load method -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_engine"><?php esc_html_e( 'Lazy load method', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<select id="bepluspb_lazy_engine" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_engine]">
							<option value="core" <?php selected( $opts['lazy_engine'], 'core' ); ?>><?php esc_html_e( 'WordPress Core (loading="lazy")', 'beplus-performance-booster' ); ?></option>
							<option value="html" <?php selected( $opts['lazy_engine'], 'html' ); ?>><?php esc_html_e( 'Rewrite the page HTML (works with Elementor and other page builders)', 'beplus-performance-booster' ); ?></option>
						</select>
						<?php
						$other_lazy = ! empty( $opts['lazy_load'] ) ? BEPLUSPB_Lazy_HTML::conflicting_plugins() : array(); // Both methods: another loader also rewrites what Core printed.
						if ( $other_lazy ) :
							?>
							<div class="notice notice-warning bepluspb-notice-warning inline" style="margin:0 0 8px;">
								<p>
								<?php
								/* translators: %s: comma-separated plugin names. */
								echo esc_html( sprintf( __( 'Another plugin also lazy loads images: %s. Turn its image lazy load off, so only one loader handles each image.', 'beplus-performance-booster' ), implode( ', ', $other_lazy ) ) );
								?>
								</p>
							</div>
						<?php endif; ?>
						<p class="description">
							<?php esc_html_e( 'WordPress Core only covers images WordPress prints itself. "Rewrite the page HTML" covers every image, also those of page builders and themes.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Browsers load natively lazy images long before they are visible. "Rewrite the page HTML" uses a small script that loads each image about 300 px before it is seen, <picture> included.', 'beplus-performance-booster' ),
							__( 'Turn off other lazy-load plugins (such as Lazy Load by WP Rocket), whichever method you use.', 'beplus-performance-booster' ),
							__( 'It falls back to Core\'s native loading when a Content-Security-Policy blocks inline scripts.', 'beplus-performance-booster' ),
							__( 'For developers: each loaded image gets the class lazyloaded and fires a lazyloaded event (masonry or gallery scripts can re-measure then). A script that reads an image\'s src as soon as the page starts (some lightboxes) sees the placeholder: give those images the class skip-lazy.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- HTML engine: keep the first images eager -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="html" style="<?php echo 'html' === $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_html_skip_first"><?php esc_html_e( 'Skip the first images', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_lazy_html_skip_first"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_html_skip_first]"
							value="<?php echo esc_attr( $opts['lazy_html_skip_first'] ); ?>"
							min="0" max="10" step="1" class="small-text">
						<p class="description">
							<?php esc_html_e( 'The first images (logo, banner) load at once. Default: 2.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Images marked loading="eager", fetchpriority="high" (Priority images) or with the class skip-lazy / no-lazy are always skipped.', 'beplus-performance-booster' ),
							__( 'An image with fetchpriority="high" counts as one of the first images.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- HTML engine: iframes -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="html" style="<?php echo 'html' === $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_html_iframes"><?php esc_html_e( 'Lazy load iframes', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_lazy_html_iframes"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_html_iframes]" value="1"
								<?php checked( $opts['lazy_html_iframes'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Also load embeds (YouTube, Google Maps, forms) only when they are needed.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Uses the browser\'s native loading="lazy". Iframes that already set loading, hidden or tracking frames, and iframes with the class skip-lazy / no-lazy are left alone.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- HTML engine: YouTube preview -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="html" style="<?php echo 'html' === $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_html_youtube"><?php esc_html_e( 'YouTube preview image', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_lazy_html_youtube"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_html_youtube]" value="1"
								<?php checked( ! empty( $opts['lazy_html_youtube'] ), true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Show the preview image of YouTube videos and load the player only when a visitor clicks it.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'On some phones the video needs a second tap to start.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The preview image comes from YouTube\'s image server (i.ytimg.com).', 'beplus-performance-booster' ),
							__( 'Left alone: playlists and live channels, videos that start by themselves, players controlled by a script, and iframes with the class skip-lazy / no-lazy. Also every video on a page with a Content-Security-Policy.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- HTML engine: inline background images -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="html" style="<?php echo 'html' === $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_html_bg"><?php esc_html_e( 'Lazy load background images', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_lazy_html_bg"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_html_bg]" value="1"
								<?php checked( ! empty( $opts['lazy_html_bg'] ), true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Also load background images only when they come near the screen.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Check that a banner at the top does not appear late.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Handles a plain background-image written in the style attribute of any element (not the background shorthand, gradients or CSS-file backgrounds; Elementor already lazy loads its own). The first images set in "Skip the first images" count here too.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- HTML engine: margin -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="html" style="<?php echo 'html' === $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_html_threshold"><?php esc_html_e( 'Load images early (px)', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_lazy_html_threshold"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_html_threshold]"
							value="<?php echo esc_attr( $opts['lazy_html_threshold'] ); ?>"
							min="0" max="2000" step="50" class="small-text">
						<p class="description">
							<?php esc_html_e( 'How far below the screen an image starts loading. Default: 300.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The distance is doubled on slow 2G/3G connections. Images inside a slider load when the slider comes into view.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::fold_open( __( 'Exclusions', 'beplus-performance-booster' ), __( 'images to load normally', 'beplus-performance-booster' ) ); ?>
				<!-- Exclude by CSS Class -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_exclude_class"><?php esc_html_e( 'Exclude by CSS class', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="text" id="bepluspb_lazy_exclude_class"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_exclude_class]"
							value="<?php echo esc_attr( $opts['lazy_exclude_class'] ); ?>"
							class="large-text"
							placeholder="<?php esc_attr_e( 'e.g. hero-image, no-lazy, skip-lazy', 'beplus-performance-booster' ); ?>">
						<p class="description"><?php esc_html_e( 'Comma-separated CSS class names. Images with any of these classes are loaded normally.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Exclude by Element ID -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_exclude_id"><?php esc_html_e( 'Exclude by element ID', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="text" id="bepluspb_lazy_exclude_id"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_exclude_id]"
							value="<?php echo esc_attr( $opts['lazy_exclude_id'] ); ?>"
							class="large-text"
							placeholder="<?php esc_attr_e( 'e.g. hero-banner, site-logo', 'beplus-performance-booster' ); ?>">
						<p class="description"><?php esc_html_e( 'Comma-separated element IDs. Images with these IDs are loaded normally.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Exclude by Filename -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_exclude_filename"><?php esc_html_e( 'Exclude by file name', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="text" id="bepluspb_lazy_exclude_filename"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_exclude_filename]"
							value="<?php echo esc_attr( $opts['lazy_exclude_filename'] ); ?>"
							class="large-text"
							placeholder="<?php esc_attr_e( 'e.g. logo, hero, banner', 'beplus-performance-booster' ); ?>">
						<p class="description"><?php esc_html_e( 'Comma-separated partial filename strings. Images whose src URL contains any of these strings are loaded normally.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- WordPress Core threshold -->
				<div class="bepluspb-form-row" data-bpb-lazy-engine="core" style="<?php echo 'html' !== $opts['lazy_engine'] ? '' : 'display:none;'; ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_lazy_core_threshold" data-keywords="Core Media Omission Threshold"><?php esc_html_e( 'First images WordPress loads normally', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_lazy_core_threshold"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[lazy_core_threshold]"
							value="<?php echo esc_attr( $opts['lazy_core_threshold'] ); ?>"
							min="0" max="20" step="1" class="small-text">
						<p class="description">
							<?php esc_html_e( 'Default: 3. Needs WordPress 6.4 or newer.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The default is aligned with WordPress Core. Core decides which initial media omit loading="lazy"; this plugin does not identify or promise an LCP image. Attachment dimensions remain the responsibility of WordPress, the theme, or the page builder.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>
				<?php self::fold_close(); ?>

			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'The main image', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'The opposite of lazy loading: the biggest image of the first screen is downloaded first.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Priority Images (LCP) -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_priority_images"><?php esc_html_e( 'Priority images (LCP)', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_priority_images"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[priority_images]"
							rows="4" class="large-text code"
							placeholder="<?php echo esc_attr( "/wp-content/uploads/hero.jpg | home\n/wp-content/uploads/hero-mobile.jpg | home | mobile\n/wp-content/uploads/hero-wide.jpg | home | desktop" ); ?>"><?php echo esc_textarea( $opts['priority_images'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'The main image at the top of a page (usually the banner), one per line: image URL | where | device. The browser downloads it first.', 'beplus-performance-booster' ); ?>
						</p>
						<p class="description">
							<strong><?php esc_html_e( 'Easiest way:', 'beplus-performance-booster' ); ?></strong>
							<?php esc_html_e( 'open the page as an administrator and choose Beplus → "Analyze LCP (this page)" in the admin bar.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The analyzer finds the Largest Contentful Paint element for mobile and desktop, tells you what is wrong with it and adds the image to this list for you (with the srcset the browser used, so the preload matches on every screen density).', 'beplus-performance-booster' ),
							__( 'Where: home, all, a page type (single, single-post, single-page, archive, blog, search), or a page path such as /about/ (end with * to include everything below it). A page type only makes sense when all those pages show the same image (a banner in the template). Device is optional: mobile, desktop or all.', 'beplus-performance-booster' ),
							__( 'The image is preloaded with high priority and WordPress stops lazy-loading it. The list can be long (one line per page or page type), but a single page preloads at most its first 4 matching lines.', 'beplus-performance-booster' ),
							__( 'Use the exact URL the browser downloads for that page (DevTools → Network → Img, or the PageSpeed Insights "LCP element" row): a different size or format is downloaded twice. Prefer a specific page over "all"; preloading an image a page does not show wastes bandwidth. Find the LCP element first (PageSpeed Insights → Diagnostics).', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * What to do about a saved Critical CSS entry that does not (or may not) fit the theme.
	 *
	 * @param array $entry Entry of BEPLUSPB_Critical_CSS::all().
	 */
	private static function ccss_theme_note( $entry ) {
		$state     = BEPLUSPB_Critical_CSS::theme_state( $entry );
		$generated = 'generated' === $entry['source'];
		if ( 'other' === $state ) {
			$text = $generated ? __( 'Not used: made for another theme. Generate it again.', 'beplus-performance-booster' ) : __( 'Not used: saved for another theme. Save it again for this one.', 'beplus-performance-booster' );
		} elseif ( 'unknown' === $state ) {
			$text = $generated ? __( 'Theme unknown. Generate it again if you have changed the theme since.', 'beplus-performance-booster' ) : __( 'Theme unknown. Save it again if you have changed the theme since.', 'beplus-performance-booster' );
		} else {
			return;
		}
		echo '<span class="' . ( 'other' === $state ? 'bepluspb-warn' : 'description' ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Render the "Critical CSS" card: switch, saved entries (with delete) and the manual form.
	 *
	 * The entries are managed through AJAX (they live in their own option, not in the settings form).
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_critical_css_card( $opts ) {
		$entries = BEPLUSPB_Critical_CSS::all();
		$config  = array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonceSave'   => wp_create_nonce( 'bepluspb_ccss_save' ),
			'nonceDelete' => wp_create_nonce( 'bepluspb_ccss_delete' ),
			'maxBytes'    => BEPLUSPB_Critical_CSS::MAX_BYTES,
			'i18n'        => array(
				'saving'  => __( 'Saving…', 'beplus-performance-booster' ),
				'error'   => __( 'Error:', 'beplus-performance-booster' ),
				'empty'   => __( 'Paste the CSS first.', 'beplus-performance-booster' ),
				'confirm' => __( 'Delete this Critical CSS?', 'beplus-performance-booster' ),
				'manual'  => __( 'manual', 'beplus-performance-booster' ),
				'gen'     => __( 'generated', 'beplus-performance-booster' ),
				'now'     => __( 'just now', 'beplus-performance-booster' ),
				'delete'  => __( 'Delete', 'beplus-performance-booster' ),
				'none'    => __( 'Nothing saved yet.', 'beplus-performance-booster' ),
			),
		);
		?>
		<div class="bepluspb-card" id="bepluspb-ccss-card" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Critical CSS', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'The CSS of the first screen, printed in the page so it appears at once while the full stylesheets load.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_critical_css_enabled"><?php esc_html_e( 'Use Critical CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_critical_css_enabled"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[critical_css_enabled]" value="1"
								<?php checked( $opts['critical_css_enabled'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Use the saved CSS below on the pages that have it.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'The saved CSS is printed in the head, and the full stylesheets load without blocking the first paint (the theme\'s and Elementor\'s included).', 'beplus-performance-booster' ),
							__( 'Works on its own, without "Non-blocking CSS". Pages of a type without an entry (and no Default entry) are untouched. Stylesheets listed in "Exclude stylesheets", print/conditional-media stylesheets and ones that already load asynchronously stay as they are.', 'beplus-performance-booster' ),
							__( 'It is not used with "Inline all CSS", nor when a Content-Security-Policy forbids inline styles. Right-to-left pages use their own entries.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<p class="bepluspb-warn" data-bpb-conflict="bepluspb_critical_css_enabled,bepluspb_css_inline_all"<?php echo ( ! empty( $opts['critical_css_enabled'] ) && ! empty( $opts['css_inline_all'] ) ) ? '' : ' hidden'; ?>><?php esc_html_e( 'Critical CSS is switched on but is not being printed, because "Inline all CSS" is also on. Turn off "Inline all CSS" to use Critical CSS.', 'beplus-performance-booster' ); ?></p>

				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_critical_css_enabled" data-bpb-hint="Has no effect until “Use Critical CSS” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_critical_css_after_load"><?php esc_html_e( 'Load the rest after the page has loaded', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_critical_css_after_load"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[critical_css_after_load]" value="1"
								<?php checked( ! empty( $opts['critical_css_after_load'] ), true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Load the full stylesheets last, so the first image gets the bandwidth.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Content further down can look unstyled for a moment on slow connections.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The stylesheets are applied at the load event (or at the first scroll, click or key press, if that comes sooner), and always by a no-JavaScript fallback. Compare LCP and layout shift before and after. Only applies to pages that print Critical CSS.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label><?php esc_html_e( 'Saved Critical CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<div class="bepluspb-table-scroll">
						<table class="widefat striped" id="bepluspb-ccss-table" style="max-width:720px">
							<thead><tr>
								<th><?php esc_html_e( 'Page type', 'beplus-performance-booster' ); ?></th>
								<th><?php esc_html_e( 'Size', 'beplus-performance-booster' ); ?></th>
								<th><?php esc_html_e( 'Source', 'beplus-performance-booster' ); ?></th>
								<th><?php esc_html_e( 'Updated', 'beplus-performance-booster' ); ?></th>
								<th></th>
							</tr></thead>
							<tbody>
							<?php foreach ( $entries as $key => $entry ) : ?>
								<tr data-key="<?php echo esc_attr( $key ); ?>">
									<td><?php echo esc_html( BEPLUSPB_Critical_CSS::key_label( $key ) ); ?>
										<?php self::ccss_theme_note( $entry ); ?></td>
									<td><?php echo esc_html( size_format( $entry['bytes'] ) ); ?></td>
									<td><?php echo esc_html( 'generated' === $entry['source'] ? __( 'generated', 'beplus-performance-booster' ) : __( 'manual', 'beplus-performance-booster' ) ); ?></td>
									<td><?php echo $entry['updated'] ? esc_html( sprintf( /* translators: %s: time span. */ __( '%s ago', 'beplus-performance-booster' ), human_time_diff( $entry['updated'] ) ) ) : ''; ?></td>
									<td><button type="button" class="button-link-delete bepluspb-ccss-delete"><?php esc_html_e( 'Delete', 'beplus-performance-booster' ); ?></button></td>
								</tr>
							<?php endforeach; ?>
							<?php if ( ! $entries ) : ?>
								<tr class="bepluspb-ccss-none"><td colspan="5"><?php esc_html_e( 'Nothing saved yet.', 'beplus-performance-booster' ); ?></td></tr>
							<?php endif; ?>
							</tbody>
						</table>
						</div>
						<p class="description">
							<strong><?php esc_html_e( 'Easiest way:', 'beplus-performance-booster' ); ?></strong>
							<?php esc_html_e( 'open a page of that type as an administrator and choose Beplus → "Generate Critical CSS (this page type)" in the admin bar.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'The page is analysed in phone, tablet, desktop and large-screen sized copies, and the result is saved for the page type (front page, posts, pages, archives…).', 'beplus-performance-booster' ),
							__( 'Each entry belongs to the theme it was made with. With another theme it is kept but not used, and the stylesheets load normally.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_ccss_key"><?php esc_html_e( 'Add or replace manually', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<select id="bepluspb_ccss_key">
							<?php foreach ( self::ccss_page_type_options() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<textarea id="bepluspb_ccss_css" aria-label="<?php esc_attr_e( 'Critical CSS code', 'beplus-performance-booster' ); ?>" rows="6" class="large-text code" style="margin-top:6px" placeholder="body{margin:0}.site-header{display:flex}"></textarea>
						<p>
							<button type="button" class="button" id="bepluspb-ccss-save"><?php esc_html_e( 'Save Critical CSS', 'beplus-performance-booster' ); ?></button>
							<span id="bepluspb-ccss-status" aria-live="polite" style="margin-inline-start:8px"></span>
						</p>
						<p class="description"><?php esc_html_e( 'Saved at once, separately from the other settings.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Cleaned on save: @import, script-like constructs and any "<" are removed and the CSS is minified.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>
		<script>
		(function () {
			var card = document.getElementById('bepluspb-ccss-card');
			if (!card) { return; }
			var cfg = JSON.parse(card.getAttribute('data-config'));
			var table = card.querySelector('#bepluspb-ccss-table tbody');
			var status = card.querySelector('#bepluspb-ccss-status');
			function say(text, bad) { status.textContent = text; status.style.color = bad ? '#b32d2e' : '#007017'; }
			function post(action, nonce, fields) {
				var body = new FormData();
				body.append('action', action); body.append('nonce', nonce);
				Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); });
				return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
					.then(function (r) { return r.json().catch(function () { return { success: false, data: { message: String(r.status) } }; }); });
			}
			function size(bytes) { return bytes >= 1024 ? (bytes / 1024).toFixed(1) + ' KB' : bytes + ' B'; }
			function cell(text) { var td = document.createElement('td'); td.textContent = text; return td; }
			function bindDelete(row) {
				row.querySelector('.bepluspb-ccss-delete').addEventListener('click', function () {
					if (!window.confirm(cfg.i18n.confirm)) { return; }
					post('bepluspb_ccss_delete', cfg.nonceDelete, { key: row.getAttribute('data-key') }).then(function (json) {
						if (json && json.success) {
							row.parentNode.removeChild(row);
							if (!table.querySelector('tr[data-key]')) {
								var none = document.createElement('tr'); none.className = 'bepluspb-ccss-none';
								var td = cell(cfg.i18n.none); td.colSpan = 5; none.appendChild(td); table.appendChild(none);
							}
							say(json.data.message, false);
						} else { say(cfg.i18n.error + ' ' + (json && json.data && json.data.message || ''), true); }
					});
				});
			}
			table.querySelectorAll('tr[data-key]').forEach(bindDelete);
			card.querySelector('#bepluspb-ccss-save').addEventListener('click', function () {
				var key = card.querySelector('#bepluspb_ccss_key').value;
				var css = card.querySelector('#bepluspb_ccss_css').value;
				if (!css.trim()) { say(cfg.i18n.empty, true); return; }
				say(cfg.i18n.saving, false);
				post('bepluspb_ccss_save', cfg.nonceSave, { key: key, css: css, source: 'manual' }).then(function (json) {
					if (!json || !json.success) { say(cfg.i18n.error + ' ' + (json && json.data && json.data.message || ''), true); return; }
					var d = json.data;
					var old = table.querySelector('tr[data-key="' + d.key + '"]'); if (old) { old.parentNode.removeChild(old); }
					var none = table.querySelector('.bepluspb-ccss-none'); if (none) { none.parentNode.removeChild(none); }
					var row = document.createElement('tr'); row.setAttribute('data-key', d.key);
					row.appendChild(cell(d.label)); row.appendChild(cell(size(d.bytes))); row.appendChild(cell(cfg.i18n.manual)); row.appendChild(cell(cfg.i18n.now));
					var td = document.createElement('td'); var b = document.createElement('button'); b.type = 'button'; b.className = 'button-link-delete bepluspb-ccss-delete'; b.textContent = cfg.i18n['delete']; td.appendChild(b); row.appendChild(td);
					table.appendChild(row); bindDelete(row);
					card.querySelector('#bepluspb_ccss_css').value = '';
					say(d.message, false);
				});
			});
		})();
		</script>
		<?php
	}
}
