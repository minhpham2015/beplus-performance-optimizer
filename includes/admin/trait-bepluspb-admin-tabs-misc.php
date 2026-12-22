<?php
/**
 * MCP (Pro) information tab, Predictive Navigation and Exclusions tab renderers.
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

trait BEPLUSPB_Admin_Tabs_Misc {

	/**
	 * Render the "MCP (Pro)" tab: an information card only.
	 *
	 * The free plugin contains no MCP code and no Pro setting; the separate Pro plugin replaces this card through the
	 * `bepluspb_render_tab_mcp` action. The card can be dismissed (stored per administrator).
	 */
	private static function render_section_mcp_pro() {
		?>
		<div class="bepluspb-card bepluspb-ai-card">
			<div class="bepluspb-card-body bepluspb-ai-body">

				<div class="bepluspb-ai-icon" aria-hidden="true">🤖</div>

				<h2 class="bepluspb-ai-title"><?php esc_html_e( 'MCP (Pro)', 'beplus-performance-booster' ); ?></h2>
				<p class="bepluspb-ai-subtitle"><?php esc_html_e( 'Let your AI assistant check and tune this site, with the permissions you choose.', 'beplus-performance-booster' ); ?></p>

				<hr class="bepluspb-ai-divider">

				<ul class="bepluspb-ai-features" aria-label="<?php esc_attr_e( 'Planned Pro features', 'beplus-performance-booster' ); ?>">
					<li><span><?php esc_html_e( 'Works with MCP clients such as Claude Desktop, Claude Code, Cursor and VS Code, through WordPress\'s official MCP Adapter.', 'beplus-performance-booster' ); ?></span></li>
					<li><span><?php esc_html_e( 'Read-only by default: status, cache statistics and recommendations. Actions such as purging the cache are switched on one by one.', 'beplus-performance-booster' ); ?></span></li>
					<li><span><?php esc_html_e( 'Revocable access, and a log of everything an assistant asked for.', 'beplus-performance-booster' ); ?></span></li>
				</ul>

				<hr class="bepluspb-ai-divider">

				<div class="notice notice-info inline bepluspb-ai-notice">
					<p><?php esc_html_e( 'This is part of the Pro add-on, which is still in development. Nothing on this page changes your site, and this free plugin does not include any Pro code.', 'beplus-performance-booster' ); ?></p>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bepluspb_dismiss_pro_tab">
					<?php wp_nonce_field( 'bepluspb_dismiss_pro_tab', 'bepluspb_dismiss_nonce' ); ?>
					<?php submit_button( __( 'Hide this tab', 'beplus-performance-booster' ), 'secondary', 'submit', false ); ?>
				</form>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the "Cache Exclusions" tab — page exclusions, user exclusions, browser cache.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_predictive_navigation( $opts ) {
		$supported = version_compare( get_bloginfo( 'version' ), '6.8', '>=' );
		$enabled   = $supported && ! empty( $opts['predictive_navigation_enabled'] );
		$mode      = isset( $opts['predictive_navigation_mode'] ) ? $opts['predictive_navigation_mode'] : 'safe';
		$modes     = array(
			'safe'     => array(
				'label'     => __( 'Safe', 'beplus-performance-booster' ),
				'behavior'  => __( 'Prefetches only after a visitor shows clear intent to follow a link.', 'beplus-performance-booster' ),
				'speed'     => __( 'Measured', 'beplus-performance-booster' ),
				'resources' => __( 'Low', 'beplus-performance-booster' ),
			),
			'balanced' => array(
				'label'     => __( 'Balanced', 'beplus-performance-booster' ),
				'behavior'  => __( 'Prefetches likely destinations earlier for a more responsive feel.', 'beplus-performance-booster' ),
				'speed'     => __( 'Faster', 'beplus-performance-booster' ),
				'resources' => __( 'Moderate', 'beplus-performance-booster' ),
			),
			'fast'     => array(
				'label'     => __( 'Fast', 'beplus-performance-booster' ),
				'behavior'  => __( 'Prerenders likely destinations, including page execution before navigation.', 'beplus-performance-booster' ),
				'speed'     => __( 'Fastest', 'beplus-performance-booster' ),
				'resources' => __( 'High', 'beplus-performance-booster' ),
			),
		);
		?>
		<div class="bepluspb-predictive-hero <?php echo $enabled ? 'is-enabled' : 'is-disabled'; ?>">
			<div class="bepluspb-predictive-hero-icon" aria-hidden="true"><span class="dashicons dashicons-controls-forward"></span></div>
			<div class="bepluspb-predictive-hero-copy">
				<div class="bepluspb-predictive-title-row">
					<h2><?php esc_html_e( 'Predictive Navigation', 'beplus-performance-booster' ); ?></h2>
					<span id="bepluspb-predictive-status" class="bepluspb-predictive-status" role="status">
						<?php echo $enabled ? esc_html__( 'Enabled', 'beplus-performance-booster' ) : esc_html__( 'Disabled', 'beplus-performance-booster' ); ?>
					</span>
				</div>
				<p><?php esc_html_e( 'Make likely next pages feel instant with WordPress Core speculation rules. Your site stays in control: no external service, telemetry, polyfill, or duplicate script.', 'beplus-performance-booster' ); ?></p>
			</div>
		</div>

		<div class="bepluspb-card bepluspb-predictive-enable-card">
			<div class="bepluspb-card-body">
				<div class="bepluspb-predictive-enable-row">
					<div>
						<label for="bepluspb-predictive-enabled" class="bepluspb-predictive-enable-label"><?php esc_html_e( 'Enable Predictive Navigation', 'beplus-performance-booster' ); ?></label>
						<p id="bepluspb-predictive-toggle-help"><?php esc_html_e( 'Improves perceived navigation speed for eligible public visitors. Disabled by default.', 'beplus-performance-booster' ); ?></p>
					</div>
					<label class="bepluspb-predictive-switch">
						<input type="checkbox" id="bepluspb-predictive-enabled" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_enabled]" value="1" aria-describedby="bepluspb-predictive-toggle-help bepluspb-predictive-status" <?php checked( $enabled ); ?> <?php disabled( ! $supported ); ?>>
						<span class="bepluspb-predictive-switch-track" aria-hidden="true"></span>
					</label>
				</div>
			</div>
		</div>

		<?php if ( ! $supported ) : ?>
			<div class="notice notice-warning inline bepluspb-predictive-version-notice"><p><?php esc_html_e( 'Predictive Navigation requires WordPress 6.8 or newer. It remains inactive on this site.', 'beplus-performance-booster' ); ?></p></div>
		<?php endif; ?>

		<div class="bepluspb-predictive-controls" data-predictive-controls aria-disabled="<?php echo $enabled ? 'false' : 'true'; ?>">
			<div class="bepluspb-card">
				<div class="bepluspb-card-header">
					<h2><?php esc_html_e( 'Choose a navigation mode', 'beplus-performance-booster' ); ?></h2>
					<p><?php esc_html_e( 'Start with Safe. Move up only after checking analytics, server load, and important visitor flows.', 'beplus-performance-booster' ); ?></p>
				</div>
				<div class="bepluspb-card-body">
					<fieldset class="bepluspb-predictive-mode-fieldset">
						<legend><?php esc_html_e( 'Navigation mode', 'beplus-performance-booster' ); ?></legend>
						<div class="bepluspb-predictive-mode-grid">
							<?php foreach ( $modes as $value => $details ) : ?>
							<label class="bepluspb-predictive-mode-option">
								<input class="bepluspb-predictive-mode-input" type="radio" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?>>
								<span class="bepluspb-predictive-mode-card">
									<span class="bepluspb-predictive-mode-heading">
										<strong><?php echo esc_html( $details['label'] ); ?></strong>
										<?php if ( 'safe' === $value ) : ?>
											<span class="bepluspb-predictive-badge"><?php esc_html_e( 'Recommended', 'beplus-performance-booster' ); ?></span>
										<?php endif; ?>
									</span>
									<span class="bepluspb-predictive-mode-behavior"><?php echo esc_html( $details['behavior'] ); ?></span>
									<span class="bepluspb-predictive-mode-meta"><span><b><?php esc_html_e( 'Speed', 'beplus-performance-booster' ); ?></b> <?php echo esc_html( $details['speed'] ); ?></span><span><b><?php esc_html_e( 'Resources', 'beplus-performance-booster' ); ?></b> <?php echo esc_html( $details['resources'] ); ?></span></span>
								</span>
							</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</div>
			</div>

			<div class="bepluspb-card bepluspb-predictive-exclusions">
				<div class="bepluspb-card-header"><h2><?php esc_html_e( 'Additional exclusions', 'beplus-performance-booster' ); ?></h2><p><?php esc_html_e( 'Keep private, personalized, or action-oriented destinations out of speculative loading.', 'beplus-performance-booster' ); ?></p></div>
				<div class="bepluspb-card-body">
					<label for="bepluspb-predictive-excludes" class="bepluspb-predictive-field-label"><?php esc_html_e( 'Excluded path patterns', 'beplus-performance-booster' ); ?></label>
					<textarea id="bepluspb-predictive-excludes" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_excludes]" rows="6" class="large-text code" aria-describedby="bepluspb-predictive-excludes-help" placeholder="/members/*"><?php echo esc_textarea( $opts['predictive_navigation_excludes'] ); ?></textarea>
					<p id="bepluspb-predictive-excludes-help" class="description"><?php esc_html_e( 'Enter one same-origin path pattern per line. Wildcards are supported.', 'beplus-performance-booster' ); ?> <?php esc_html_e( 'Examples:', 'beplus-performance-booster' ); ?> <code>/members/*</code> <code>/downloads/private/*</code></p>
					<p class="bepluspb-predictive-protected"><span class="dashicons dashicons-shield" aria-hidden="true"></span><?php esc_html_e( 'Always protected: cart, checkout, account, search, preview, action, login, admin, REST, and detected WooCommerce URLs.', 'beplus-performance-booster' ); ?></p>
				</div>
			</div>
		</div>

		<div class="bepluspb-predictive-callouts">
			<div class="bepluspb-predictive-callout"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span><div><strong><?php esc_html_e( 'Core compatibility', 'beplus-performance-booster' ); ?></strong><p><?php esc_html_e( 'Uses the native WordPress 6.8+ API. Core skips logged-in visitors and sites without pretty permalinks.', 'beplus-performance-booster' ); ?></p></div></div>
			<div class="bepluspb-predictive-callout"><span class="dashicons dashicons-lock" aria-hidden="true"></span><div><strong><?php esc_html_e( 'Privacy and safety', 'beplus-performance-booster' ); ?></strong><p><?php esc_html_e( 'No visitor data leaves your site. Fast mode can execute destination pages early, so test forms, checkout, and custom actions before using it.', 'beplus-performance-booster' ); ?></p></div></div>
		</div>
		<p class="bepluspb-predictive-save-note"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Use Save Settings below to apply these changes.', 'beplus-performance-booster' ); ?></p>
		<?php
	}

	/**
	 * Render cache exclusions.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_exclusions( $opts ) {
		$htaccess_writable = BEPLUSPB_Htaccess::is_writable();

		// ---- Page Exclusions card -------------------------------------------
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Page Exclusions', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Fine-tune which pages bypass caching and optimization. Use URL patterns here for global rules, or the per-post meta box for individual pages.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cache_exclude_pages"><?php esc_html_e( 'Exclude Pages from Cache', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL or path per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_cache_exclude_pages"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_exclude_pages]"
							rows="6" class="large-text code"><?php echo esc_textarea( $opts['cache_exclude_pages'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Pages whose URL contains any of these strings are served original (un-cached) CSS/JS files and are never stored by the Page Cache.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Examples:', 'beplus-performance-booster' ); ?>
							<code>/checkout/</code> &nbsp; <code>/my-account/</code> &nbsp; <code>/cart/</code>
						</p>
					</div>
				</div>

			</div>
		</div>

		<?php
		// ---- Browser Cache card ---------------------------------------------
		// IMP-3: Detect Nginx and show copy-paste config instead of the
		// .htaccess toggle, which has no effect on Nginx servers.
		$server_software = isset( $_SERVER['SERVER_SOFTWARE'] )
			? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) )
			: '';
		$is_nginx        = ( false !== stripos( $server_software, 'nginx' ) );
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Browser Cache', 'beplus-performance-booster' ); ?></h2>
				<p>
					<?php if ( $is_nginx ) : ?>
						<?php esc_html_e( 'Nginx detected. Copy the configuration block below into your server\'s nginx.conf or site virtual host to add long-lived browser cache headers.', 'beplus-performance-booster' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Add long-lived browser cache headers and gzip/brotli compression to your .htaccess file, so returning visitors load your site faster from their local cache.', 'beplus-performance-booster' ); ?>
					<?php endif; ?>
				</p>
			</div>
			<div class="bepluspb-card-body">

				<?php if ( $is_nginx ) : ?>
				<div class="notice notice-info bepluspb-notice-warning inline">
					<p><strong><?php esc_html_e( 'Nginx server detected.', 'beplus-performance-booster' ); ?></strong> <?php esc_html_e( 'The .htaccess option below has no effect on Nginx. Ask your hosting provider or server administrator to add the following block to your nginx.conf or site configuration:', 'beplus-performance-booster' ); ?></p>
				</div>
				<pre style="background:#f6f7f7;border:1px solid #dcdcde;padding:12px 16px;overflow-x:auto;font-size:12px;margin:12px 0;border-radius:4px;">
					<?php
					echo esc_html(
						'# Browser cache — static assets (1 year)
location ~* \.(ico|jpg|jpeg|png|gif|webp|avif|svg|woff|woff2|ttf|otf|eot)$ {
    expires 1y;
    add_header Cache-Control "public, immutable";
}

# CSS/JS — 30 days (long-term immutable only if every URL is versioned)
location ~* \.(css|js)$ {
    expires 30d;
    add_header Cache-Control "public";
}

# HTML — always revalidate
location ~* \.(html|htm)$ {
    add_header Cache-Control "no-cache, must-revalidate";
}

# Gzip compression
gzip on;
gzip_types text/plain text/css text/javascript application/javascript
           application/json image/svg+xml font/woff2;
gzip_min_length 1024;'
					);
					?>
				</pre>
				<?php else : ?>

					<?php if ( ! $htaccess_writable ) : ?>
				<div class="notice notice-warning bepluspb-notice-warning inline">
					<p><?php esc_html_e( 'Your .htaccess file is not writable. Browser caching rules cannot be injected automatically. Set the file to 644 permissions (or ask your host) and try again, or add the rules manually.', 'beplus-performance-booster' ); ?></p>
				</div>
				<?php endif; ?>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cache_headers"><?php esc_html_e( 'Enable Browser Caching', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cache_headers"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_headers]" value="1"
								<?php checked( $opts['cache_headers'], 1 ); ?>
								<?php disabled( ! $htaccess_writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Inject browser caching rules and gzip/brotli compression directives into .htaccess. Rules are wrapped in a clearly labelled block and are never duplicated.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Requires Apache with mod_expires, mod_headers, mod_deflate. Disabling this option removes the injected rules automatically.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<?php endif; ?>

			</div>
		</div>
		<?php
		self::render_card_auto_exclude( $opts );
	}

	/**
	 * Render the "Automatic Exclusions" card: the built-in rules for popular plugins, themes and scripts.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_auto_exclude( $opts ) {
		$overview = BEPLUSPB_Compat::overview( $opts );
		?>
		<div class="bepluspb-card" id="bepluspb-auto-exclude-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Automatic Exclusions', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Some popular plugins and themes break when their scripts are minified, deferred or delayed. When one of them is active, the plugin keeps its files out of those optimizations for you, as if you had typed them into the Exclude boxes.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_auto_exclude"><?php esc_html_e( 'Exclude automatically', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_auto_exclude"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[auto_exclude]" value="1"
								<?php checked( $opts['auto_exclude'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Apply the rules below for the plugins and themes found on this site.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'The list ships with the plugin: nothing is downloaded and your own Exclude boxes are never changed. A rule only switches optimizations off for its files, so those files load a little slower than they could; tick "Skip" if a rule is not needed on your site.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<table class="widefat striped" aria-label="<?php esc_attr_e( 'Automatic exclusion rules', 'beplus-performance-booster' ); ?>">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Rule', 'beplus-performance-booster' ); ?></th>
							<th><?php esc_html_e( 'On this site', 'beplus-performance-booster' ); ?></th>
							<th><?php esc_html_e( 'Keeps out', 'beplus-performance-booster' ); ?></th>
							<th><?php esc_html_e( 'Skip', 'beplus-performance-booster' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $overview as $row ) : ?>
						<?php
						$parts = array();
						if ( $row['counts']['js'] ) {
							$parts[] = __( 'scripts (minify, defer, delay)', 'beplus-performance-booster' );
						}
						if ( $row['counts']['css'] ) {
							$parts[] = __( 'stylesheets (minify, deferral)', 'beplus-performance-booster' );
						}
						if ( $row['counts']['pages'] ) {
							$parts[] = __( 'pages (page cache)', 'beplus-performance-booster' );
						}
						if ( ! $row['detected'] ) {
							$state = __( 'Not found', 'beplus-performance-booster' );
						} elseif ( $row['skipped'] || empty( $opts['auto_exclude'] ) ) {
							$state = __( 'Found, not applied', 'beplus-performance-booster' );
						} else {
							$state = __( 'Found, applied', 'beplus-performance-booster' );
						}
						?>
						<tr>
							<th scope="row">
								<?php echo esc_html( $row['label'] ); ?>
								<?php if ( '' !== $row['note'] ) : ?>
									<br><span class="description"><?php echo esc_html( $row['note'] ); ?></span>
								<?php endif; ?>
							</th>
							<td><?php echo esc_html( $state ); ?></td>
							<td><?php echo esc_html( implode( ', ', $parts ) ); ?></td>
							<td>
								<input type="checkbox" id="bepluspb_auto_exclude_off_<?php echo esc_attr( $row['id'] ); ?>"
									name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[auto_exclude_off][<?php echo esc_attr( $row['id'] ); ?>]" value="1"
									<?php checked( $row['skipped'], true ); ?>>
								<label class="screen-reader-text" for="bepluspb_auto_exclude_off_<?php echo esc_attr( $row['id'] ); ?>"><?php echo esc_html( sprintf( /* translators: %s: rule name. */ __( 'Skip the rule for %s', 'beplus-performance-booster' ), $row['label'] ) ); ?></label>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

			</div>
		</div>
		<?php
	}
}
