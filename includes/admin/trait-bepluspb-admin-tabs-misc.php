<?php
/**
 * MCP (Pro), Predictive Navigation, Exclusions and Export & import tab renderers.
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
	 * Render the Preloading page (Predictive Navigation).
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
				'behavior'  => __( 'Downloads a page when the visitor starts to click its link.', 'beplus-performance-booster' ),
				'resources' => __( 'Low', 'beplus-performance-booster' ),
			),
			'balanced' => array(
				'label'     => __( 'Balanced', 'beplus-performance-booster' ),
				'behavior'  => __( 'Downloads a page earlier, when the visitor points at its link.', 'beplus-performance-booster' ),
				'resources' => __( 'Moderate', 'beplus-performance-booster' ),
			),
			'fast'     => array(
				'label'     => __( 'Fast', 'beplus-performance-booster' ),
				'behavior'  => __( 'Also builds that page in the background, scripts included.', 'beplus-performance-booster' ),
				'resources' => __( 'High', 'beplus-performance-booster' ),
			),
		);
		$needs     = __( 'Has no effect until “Enable predictive navigation” is on.', 'beplus-performance-booster' );
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'The next page', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Get the page a visitor is likely to open next ready before they click.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb-predictive-enabled"><?php esc_html_e( 'Enable predictive navigation', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb-predictive-enabled" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_enabled]" value="1" aria-describedby="bepluspb-predictive-toggle-help" <?php checked( $enabled ); ?> <?php disabled( ! $supported ); ?>>
							<span class="bepluspb-check-text" id="bepluspb-predictive-toggle-help"><?php esc_html_e( 'Pages open faster for visitors who are not logged in.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php if ( ! $supported ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'Needs WordPress 6.8 or newer. It stays off on this site.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
						<?php
						self::more(
							__( 'Uses the speculative loading built into WordPress 6.8 and newer. WordPress leaves it out for logged-in visitors and on sites without pretty permalinks.', 'beplus-performance-booster' ),
							__( 'No visitor data leaves your site.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row" data-bpb-requires="bepluspb-predictive-enabled" data-bpb-hint="<?php echo esc_attr( $needs ); ?>">
					<div class="bepluspb-form-row-label">
						<label><?php esc_html_e( 'Navigation mode', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'How early the next page is prepared. Earlier costs your server more.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<fieldset class="bepluspb-predictive-mode-fieldset">
							<legend class="screen-reader-text"><?php esc_html_e( 'Navigation mode', 'beplus-performance-booster' ); ?></legend>
							<div class="bepluspb-choices">
								<?php foreach ( $modes as $value => $details ) : ?>
								<label class="bepluspb-choice">
									<input type="radio" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?>>
									<span>
										<strong><?php echo esc_html( $details['label'] ); ?>
											<?php if ( 'safe' === $value ) : ?>
												<span class="bepluspb-badge"><?php esc_html_e( 'Recommended', 'beplus-performance-booster' ); ?></span>
											<?php endif; ?>
										</strong>
										<span><?php echo esc_html( $details['behavior'] ); ?></span>
										<span><?php esc_html_e( 'Server load:', 'beplus-performance-booster' ); ?> <?php echo esc_html( $details['resources'] ); ?></span>
									</span>
								</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<p class="description"><?php esc_html_e( 'Fast runs the scripts of a page before it is opened: test forms, checkout and analytics first.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<?php self::fold_open( __( 'Exclusions', 'beplus-performance-booster' ), __( 'pages never prepared early', 'beplus-performance-booster' ) ); ?>
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb-predictive-enabled" data-bpb-hint="<?php echo esc_attr( $needs ); ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb-predictive-excludes" data-keywords="Excluded path patterns"><?php esc_html_e( 'Pages to leave out', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One path per line. * stands for anything.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb-predictive-excludes" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[predictive_navigation_excludes]" rows="4" class="large-text code" aria-describedby="bepluspb-predictive-excludes-help" placeholder="/members/*"><?php echo esc_textarea( $opts['predictive_navigation_excludes'] ); ?></textarea>
						<p id="bepluspb-predictive-excludes-help" class="description">
							<?php esc_html_e( 'Add pages that are personal or that do something when opened. Cart, checkout, account, search, login and admin pages are always left out.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Examples:', 'beplus-performance-booster' ); ?> <code>/members/*</code> <code>/downloads/private/*</code>
						</p>
					</div>
				</div>
				<?php self::fold_close(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render cache exclusions.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_exclusions( $opts ) {
		// ---- Page Exclusions card -------------------------------------------
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Pages', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Pages that must always be built fresh. For a single page, use the box in its editor.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cache_exclude_pages"><?php esc_html_e( 'Exclude pages from cache and minify', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL or path per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_cache_exclude_pages"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_exclude_pages]"
							rows="6" class="large-text code"><?php echo esc_textarea( $opts['cache_exclude_pages'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Pages whose URL contains one of these strings are never stored, and their CSS and JavaScript files are not minified. The other optimizations (Delay JS, Remove unused CSS, lazy loading) still run there.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Examples:', 'beplus-performance-booster' ); ?>
							<code>/checkout/</code> &nbsp; <code>/my-account/</code> &nbsp; <code>/cart/</code>
						</p>
					</div>
				</div>

			</div>
		</div>
		<?php
		self::render_card_auto_exclude( $opts );
	}

	/**
	 * Render the "Export & import" page.
	 *
	 * Both work in the browser (assets/js/admin.js): the file is made from the settings form, and an imported file only
	 * fills that form in. Saving goes through sanitize_options() like any other change, so nothing here accepts a file.
	 */
	private static function render_section_transfer() {
		?>
		<div class="bepluspb-card" id="bepluspb-transfer">
			<div class="bepluspb-card-header">
				<h2 data-keywords="backup download copy move transfer"><?php esc_html_e( 'Export settings', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Download the saved settings as a file. Keep it as a backup, or import it on another site.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">
				<dl class="bepluspb-transfer">
					<div>
						<dt><?php esc_html_e( 'In the file', 'beplus-performance-booster' ); ?></dt>
						<dd><?php esc_html_e( 'Page cache, JavaScript, CSS, images, fonts, preloading, clean-up and exclusions.', 'beplus-performance-booster' ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Never in the file', 'beplus-performance-booster' ); ?></dt>
						<dd><?php esc_html_e( 'Passwords and tokens, Object cache, Cloudflare, and the CDN address.', 'beplus-performance-booster' ); ?></dd>
					</div>
				</dl>
				<button type="button" class="button button-primary" id="bepluspb-export"><?php esc_html_e( 'Export settings', 'beplus-performance-booster' ); ?></button>
				<?php
				self::more(
					__( 'Also left out, because it belongs to one site: priority images, fonts to preload, saved Critical CSS, the settings of a single page or post, and the settings of add-ons.', 'beplus-performance-booster' ),
					__( '"All optimizations" and Safe testing stay as they are on each site.', 'beplus-performance-booster' ),
					__( 'Changes that you have not saved yet are not in the file.', 'beplus-performance-booster' )
				);
				?>
			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2 data-keywords="restore upload copy move transfer backup"><?php esc_html_e( 'Import settings', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Fills in the settings pages from a file. Nothing changes on your site until you save.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">
				<div class="bepluspb-drop" id="bepluspb-drop">
					<label for="bepluspb-import"><?php esc_html_e( 'Choose a settings file, or drop it here', 'beplus-performance-booster' ); ?></label>
					<input type="file" id="bepluspb-import" accept=".json,application/json">
				</div>
				<div class="bepluspb-import-result" id="bepluspb-import-result">
					<div id="bepluspb-transfer-status" role="status"></div>
					<ul id="bepluspb-import-list"></ul>
				</div>
				<?php self::more( __( 'The file is read in your browser and is not uploaded. What this site cannot use, for example a WooCommerce setting without WooCommerce, is left out and named here.', 'beplus-performance-booster' ) ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the "Browser Cache" card (Page cache page).
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_browser_cache( $opts ) {
		$htaccess_writable = BEPLUSPB_Htaccess::is_writable();
		// IMP-3: Detect Nginx and show copy-paste config instead of the
		// .htaccess toggle, which has no effect on Nginx servers.
		$server_software = isset( $_SERVER['SERVER_SOFTWARE'] )
			? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) )
			: '';
		$is_nginx        = ( false !== stripos( $server_software, 'nginx' ) );
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Browser cache', 'beplus-performance-booster' ); ?></h2>
				<p>
					<?php if ( $is_nginx ) : ?>
						<?php esc_html_e( 'Nginx detected. Copy the configuration block below into your server\'s nginx.conf or site virtual host to add long-lived browser cache headers.', 'beplus-performance-booster' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Let browsers keep your files, so returning visitors load the site faster.', 'beplus-performance-booster' ); ?>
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
						<label for="bepluspb_cache_headers"><?php esc_html_e( 'Enable browser caching', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cache_headers"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cache_headers]" value="1"
								<?php checked( $opts['cache_headers'], 1 ); ?>
								<?php disabled( ! $htaccess_writable, true ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Write browser cache and compression rules into .htaccess.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php if ( is_multisite() ) : ?>
						<p class="bepluspb-warn"><?php esc_html_e( 'All sites of this network share one .htaccess file: change this switch on the main site only.', 'beplus-performance-booster' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Needs Apache. Switching this off removes the rules again.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Uses mod_expires, mod_headers and mod_deflate (gzip/brotli). The rules are wrapped in a clearly labelled block and are never duplicated.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php endif; ?>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the "Automatic Exclusions" card: the built-in rules for popular plugins, themes and scripts.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_auto_exclude( $opts ) {
		$overview = BEPLUSPB_Compat::overview( $opts );
		$found    = array_filter( $overview, static fn( $row ) => ! empty( $row['detected'] ) );
		$others   = array_diff_key( $overview, $found );
		?>
		<div class="bepluspb-card" id="bepluspb-auto-exclude-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Automatic exclusions', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Keeps the files of known plugins and themes out of optimizations that break them.', 'beplus-performance-booster' ); ?></p>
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
						<p class="description"><?php esc_html_e( 'Tick "Skip" if a rule is not needed on your site.', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'It works as if you had typed the files into the Exclude boxes, but your own boxes are never changed. The list ships with the plugin: nothing is downloaded. A rule only switches optimizations off for its files, so those files load a little slower than they could.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php if ( $found ) : ?>
					<?php self::render_auto_exclude_table( $found, $opts ); ?>
				<?php else : ?>
				<p class="description"><?php esc_html_e( 'None of the plugins and themes with a rule is active on this site.', 'beplus-performance-booster' ); ?></p>
				<?php endif; ?>

				<?php if ( $others ) : ?>
					<?php
					/* translators: %d: number of rules. */
					self::fold_open( __( 'Rules for plugins you do not use', 'beplus-performance-booster' ), sprintf( _n( '%d rule', '%d rules', count( $others ), 'beplus-performance-booster' ), count( $others ) ) );
					self::render_auto_exclude_table( $others, $opts );
					self::fold_close();
					?>
				<?php endif; ?>

			</div>
		</div>
		<?php
	}

	/**
	 * Render a table of automatic exclusion rules.
	 *
	 * @param array $rows Rows of BEPLUSPB_Compat::overview().
	 * @param array $opts Current option values.
	 */
	private static function render_auto_exclude_table( $rows, $opts ) {
		?>
		<table class="widefat striped bepluspb-rules-table" aria-label="<?php esc_attr_e( 'Automatic exclusion rules', 'beplus-performance-booster' ); ?>">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Rule', 'beplus-performance-booster' ); ?></th>
					<th><?php esc_html_e( 'On this site', 'beplus-performance-booster' ); ?></th>
					<th><?php esc_html_e( 'Keeps out', 'beplus-performance-booster' ); ?></th>
					<th><?php esc_html_e( 'Skip', 'beplus-performance-booster' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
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
					<td data-label="<?php esc_attr_e( 'On this site', 'beplus-performance-booster' ); ?>"><?php echo esc_html( $state ); ?></td>
					<td data-label="<?php esc_attr_e( 'Keeps out', 'beplus-performance-booster' ); ?>"><?php echo esc_html( implode( ', ', $parts ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Skip', 'beplus-performance-booster' ); ?>">
						<input type="checkbox" id="bepluspb_auto_exclude_off_<?php echo esc_attr( $row['id'] ); ?>"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[auto_exclude_off][<?php echo esc_attr( $row['id'] ); ?>]" value="1"
							<?php checked( $row['skipped'], true ); ?>>
						<label class="screen-reader-text" for="bepluspb_auto_exclude_off_<?php echo esc_attr( $row['id'] ); ?>"><?php echo esc_html( sprintf( /* translators: %s: rule name. */ __( 'Skip the rule for %s', 'beplus-performance-booster' ), $row['label'] ) ); ?></label>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
