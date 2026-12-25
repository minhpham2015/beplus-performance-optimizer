<?php
/**
 * Fonts, Cloudflare, CDN and Cleanup tab renderers.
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

trait BEPLUSPB_Admin_Tabs_Delivery {

	/**
	 * Render the "Fonts" tab — font preload.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_fonts( $opts ) {
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Font preload', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Preload a font only when the first screen really uses it.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_font_preload"><?php esc_html_e( 'Fonts to preload', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One font URL per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_font_preload" aria-describedby="bepluspb-font-help"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[font_preload]"
							rows="6" class="large-text code"><?php echo esc_textarea( $opts['font_preload'] ); ?></textarea>
						<p id="bepluspb-font-help" class="description">
							<?php esc_html_e( 'One or two fonts at most, each with the exact file address from the @font-face rule. Example:', 'beplus-performance-booster' ); ?><br>
							<code>/wp-content/themes/my-theme/fonts/myfont.woff2</code>
						</p>
						<?php
						self::more(
							__( 'Each URL will be output as a <link rel="preload" as="font" crossorigin="anonymous"> tag near the top of <head>. Supports woff2, woff, ttf, otf, eot. A line that is not a valid font address is kept here but skipped.', 'beplus-performance-booster' ),
							__( 'Prefer WOFF2 and font-display; preload only one or two measured above-the-fold fonts. Check DevTools for unused preload warnings and configure anonymous CORS for CDN fonts. Google Fonts CSS is a stylesheet, not a font URL.', 'beplus-performance-booster' ),
							__( 'This registry can deduplicate plugin entries, but cannot detect theme output or an HTTP Link header. Developers may use the bepluspb_font_preload_entries filter for per-request scope.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Google Fonts', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Show text at once in a fallback font instead of waiting for Google.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_google_fonts_mode"><?php esc_html_e( 'Optimize Google Fonts', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<select id="bepluspb_google_fonts_mode" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[google_fonts_mode]">
							<option value="off" <?php selected( $opts['google_fonts_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'beplus-performance-booster' ); ?></option>
							<option value="optimize" <?php selected( $opts['google_fonts_mode'], 'optimize' ); ?>><?php esc_html_e( 'Optimize (font-display + preconnect)', 'beplus-performance-booster' ); ?></option>
							<option value="selfhost" <?php selected( $opts['google_fonts_mode'], 'selfhost' ); ?>><?php esc_html_e( 'Self-host (download the fonts to this site)', 'beplus-performance-booster' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( '"Optimize" shows text at once and connects to Google earlier. "Self-host" serves the fonts from your own site.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( '"Optimize" adds font-display to Google Fonts links and @import rules found in the page head that do not set one, and adds preconnect hints for fonts.googleapis.com and fonts.gstatic.com. Nothing is downloaded or stored by the plugin in this mode.', 'beplus-performance-booster' ),
							__( 'A font-display the site already sets is kept, and icon fonts (Material Icons/Symbols, Font Awesome) are skipped because a swap would flash their icon names as text.', 'beplus-performance-booster' ),
							__( 'Not covered: fonts loaded by JavaScript (WebFont Loader), added after the head (footer), or by a page builder that already has its own font-display setting (e.g. Elementor).', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_google_fonts_display"><?php esc_html_e( 'font-display value', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<select id="bepluspb_google_fonts_display" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[google_fonts_display]">
							<option value="swap" <?php selected( $opts['google_fonts_display'], 'swap' ); ?>><?php esc_html_e( 'swap (recommended)', 'beplus-performance-booster' ); ?></option>
							<option value="fallback" <?php selected( $opts['google_fonts_display'], 'fallback' ); ?>><?php esc_html_e( 'fallback', 'beplus-performance-booster' ); ?></option>
							<option value="optional" <?php selected( $opts['google_fonts_display'], 'optional' ); ?>><?php esc_html_e( 'optional', 'beplus-performance-booster' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( '"swap" suits most sites: text shows at once and changes when the font arrives.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'fallback: a very short invisible period, then swap only if the font arrives quickly. optional: use the font only if it is already available (least layout shift).', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::render_google_fonts_local_status( $opts ); ?>

			</div>
		</div>		
		<?php
	}

	/**
	 * Render the "Resource Hints" card: preconnect / dns-prefetch for third-party origins.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_resource_hints( $opts ) {
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Resource hints', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Connect early to other servers the first screen needs (analytics, fonts, video).', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_resource_hints_preconnect"><?php esc_html_e( 'Preconnect', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One server address per line, up to 4.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_resource_hints_preconnect"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[resource_hints_preconnect]"
							rows="4" class="large-text code" placeholder="https://cdn.example.com"><?php echo esc_textarea( $opts['resource_hints_preconnect'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Opens the whole connection. For fonts, add the word crossorigin, for example:', 'beplus-performance-booster' ); ?>
							<code>https://fonts.example.com crossorigin</code><br>
							<?php esc_html_e( 'One to three servers are usually enough.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Preconnect covers DNS, TCP and TLS. The word crossorigin is needed for fonts and other files fetched with CORS.', 'beplus-performance-booster' ),
							__( 'Each open connection costs the visitor battery and bandwidth: list only the one to three servers the first screen uses. Google Fonts and the CDN host are already handled by their own settings.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_resource_hints_dns_prefetch"><?php esc_html_e( 'DNS-prefetch', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One server address per line, up to 10.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_resource_hints_dns_prefetch"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[resource_hints_dns_prefetch]"
							rows="4" class="large-text code" placeholder="https://www.google-analytics.com"><?php echo esc_textarea( $opts['resource_hints_dns_prefetch'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Cheaper than preconnect. Good for servers used later in the page (analytics, ads, social widgets).', 'beplus-performance-booster' ); ?>
							<br><?php esc_html_e( 'Only http(s) addresses are accepted. The plugin never contacts these servers itself.', 'beplus-performance-booster' ); ?>
						</p>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the "Cloudflare" tab — API-triggered cache purge, zone lookup,
	 * and development mode toggle.
	 *
	 * Follows the same inline-<script>+fetch()+FormData AJAX pattern used
	 * by the Object Cache tab's "Test Connection"/drop-in buttons, rather
	 * than the external admin.js file, for consistency within this file.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_cloudflare( $opts ) {
		$has_token = ! empty( $opts['cloudflare_api_token'] );
		$has_zone  = ! empty( $opts['cloudflare_zone_id'] );
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Connection', 'beplus-performance-booster' ); ?></h2>
				<p>
					<?php
					esc_html_e( 'Clear Cloudflare together with this cache, without leaving wp-admin. Your domain must already be on Cloudflare.', 'beplus-performance-booster' );
					?>
				</p>
			</div>
			<div class="bepluspb-card-body">

				<!-- API Token -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cloudflare_api_token"><?php esc_html_e( 'API Token', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="password" id="bepluspb_cloudflare_api_token"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cloudflare_api_token]"
							value="<?php echo esc_attr( $opts['cloudflare_api_token'] ); ?>"
							class="regular-text code"
							autocomplete="off"
							placeholder="<?php esc_attr_e( 'Cloudflare API Token', 'beplus-performance-booster' ); ?>">
						<button type="button" id="bepluspb-cf-test-btn" class="button">
							<?php esc_html_e( 'Test connection', 'beplus-performance-booster' ); ?>
						</button>
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to Cloudflare's API token dashboard. */
								esc_html__( 'Create a token at %s. Legacy Global API Keys are not supported — use an API Token scoped to Zone > Cache Purge and Zone > Zone Settings.', 'beplus-performance-booster' ),
								'<a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" rel="noopener noreferrer">dash.cloudflare.com/profile/api-tokens</a>'
							);
							?>
						</p>
						<p id="bepluspb-cf-test-result" style="display:<?php echo $has_token ? '' : 'none'; ?>;"></p>
					</div>
				</div>

				<!-- Matched zone (read-only, auto-populated by Test Connection) -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label><?php esc_html_e( 'Matched zone', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<code id="bepluspb-cf-zone-display">
							<?php
							echo $has_zone
								? esc_html( $opts['cloudflare_zone_name'] . ' (' . $opts['cloudflare_zone_id'] . ')' )
								: esc_html__( 'Not configured — click "Test connection" above.', 'beplus-performance-booster' );
							?>
						</code>
					</div>
				</div>

				<!-- Enable Cloudflare -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cloudflare_enabled"><?php esc_html_e( 'Enable Cloudflare', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cloudflare_enabled"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cloudflare_enabled]" value="1"
								<?php checked( $opts['cloudflare_enabled'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( '"Clear all cache" also clears the Cloudflare cache of this site.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Purge by URL on edit -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_cloudflare_enabled" data-bpb-hint="<?php esc_attr_e( 'Has no effect until “Enable Cloudflare” is on.', 'beplus-performance-booster' ); ?>">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cloudflare_purge_on_edit" data-keywords="Purge Edited Pages"><?php esc_html_e( 'Clear edited pages', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cloudflare_purge_on_edit"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cloudflare_purge_on_edit]" value="1"
								<?php checked( $opts['cloudflare_purge_on_edit'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'When a post or page changes, clear only its addresses at Cloudflare.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php $bepluspb_cf_last = BEPLUSPB_Cloudflare::last_auto_purge(); ?>
						<?php if ( $bepluspb_cf_last ) : ?>
							<p class="description">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: date and time, 2: "succeeded" or "failed", 3: number of addresses. */
										__( 'Last automatic clearing: %1$s, %2$s (%3$d addresses).', 'beplus-performance-booster' ),
										wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $bepluspb_cf_last['time'] ),
										$bepluspb_cf_last['success'] ? __( 'succeeded', 'beplus-performance-booster' ) : __( 'failed', 'beplus-performance-booster' ),
										(int) $bepluspb_cf_last['count']
									)
								);
								?>
								<?php echo ( ! $bepluspb_cf_last['success'] && '' !== $bepluspb_cf_last['message'] ) ? esc_html( $bepluspb_cf_last['message'] ) : ''; ?>
								<?php echo 'all' === $bepluspb_cf_last['mode'] ? esc_html__( 'It was a bulk edit, so the whole zone was cleared.', 'beplus-performance-booster' ) : ''; ?>
							</p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Only useful if Cloudflare caches your HTML (a "Cache Everything" rule).', 'beplus-performance-booster' ); ?></p>
						<?php
						self::more(
							__( 'Cleared when a post or page is published, updated, unpublished or trashed: the page, the home page, the posts page or post type archive, its category/tag archives, the author archive and the main feed.', 'beplus-performance-booster' ),
							__( 'Runs when a post is saved in wp-admin, over REST, from WP-Cron or WP-CLI, never on a visitor\'s page load. More than 60 addresses at once (a bulk edit) clear the whole zone instead, at most once a minute. Page 2+ of archives and date archives are not cleared: they expire with Cloudflare\'s cache lifetime.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Cloudflare cache', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Clears everything Cloudflare stores for this site. Needs a matched zone (above).', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-field">
						<button type="button" id="bepluspb-cf-purge-btn" class="button button-secondary" <?php disabled( ! $has_zone ); ?>>
							<?php esc_html_e( 'Clear Cloudflare now', 'beplus-performance-booster' ); ?>
						</button>
						<p id="bepluspb-cf-purge-result"></p>
					</div>
				</div>
			</div>
		</div>

		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Development mode', 'beplus-performance-booster' ); ?></h2>
				<p>
					<?php esc_html_e( 'Shows changes on your site at once. Cloudflare turns it off by itself after 3 hours. Needs a matched zone (above).', 'beplus-performance-booster' ); ?>
				</p>
			</div>
			<div class="bepluspb-card-body">
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-field">
						<button type="button" id="bepluspb-cf-devmode-on-btn" class="button" <?php disabled( ! $has_zone ); ?>>
							<?php esc_html_e( 'Turn on', 'beplus-performance-booster' ); ?>
						</button>
						<button type="button" id="bepluspb-cf-devmode-off-btn" class="button" <?php disabled( ! $has_zone ); ?>>
							<?php esc_html_e( 'Turn off', 'beplus-performance-booster' ); ?>
						</button>
						<button type="button" id="bepluspb-cf-devmode-status-btn" class="button button-secondary" <?php disabled( ! $has_zone ); ?>>
							<?php esc_html_e( 'Check status', 'beplus-performance-booster' ); ?>
						</button>
						<p id="bepluspb-cf-devmode-result"></p>
					</div>
				</div>
			</div>
		</div>

		<script>
		(function(){
			var ajaxUrl        = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
			var cfTestNonce    = '<?php echo esc_js( wp_create_nonce( 'bepluspb_cf_test_connection' ) ); ?>';
			var cfPurgeNonce   = '<?php echo esc_js( wp_create_nonce( 'bepluspb_cf_purge' ) ); ?>';
			var cfDevmodeNonce = '<?php echo esc_js( wp_create_nonce( 'bepluspb_cf_devmode' ) ); ?>';

			function cfAjax(action, nonce, extra, resultEl, busyLabel, btn, cooldownMs) {
				resultEl.style.color = '';
				resultEl.style.display = '';
				resultEl.textContent = busyLabel;
				if (btn) { btn.disabled = true; }
				var data = new FormData();
				data.append('action', action);
				data.append('nonce', nonce);
				for (var key in extra) {
					if (Object.prototype.hasOwnProperty.call(extra, key)) {
						data.append(key, extra[key]);
					}
				}
				var httpStatus = 0;
				return fetch(ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
					.then(function(r){
						httpStatus = r.status;
						return r.text();
					})
					.then(function(text){
						var parsed;
						try { parsed = JSON.parse(text); } catch (e) { parsed = null; }
						if (!parsed || typeof parsed !== 'object') {
							// Not JSON: a PHP error page, a firewall/WAF block, an expired nonce ("-1") or a timeout page.
							var snippet = String(text || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 160);
							var hint = httpStatus === 403 || snippet === '-1'
								? ' Blocked or expired: reload this page and try again; if it repeats, a firewall/WAF (for example Cloudflare or a security plugin) may be blocking admin-ajax.php.'
								: '';
							throw new Error('HTTP ' + httpStatus + (snippet ? ': ' + snippet : '') + hint);
						}
						return parsed;
					})
					.then(function(res){
						resultEl.style.color = res.success ? '#46b450' : '#dc3232';
						resultEl.textContent = (res.data && res.data.message) ? res.data.message : '—';
						// Keep the button disabled for the cooldown window on success
						// (mirrors the server-side per-user rate limit) so a second
						// click can't queue up while Cloudflare is still processing.
						// On failure (including a 429 from the rate limit itself),
						// re-enable right away so the admin isn't stuck waiting on
						// top of an already-failed attempt.
						if (btn) {
							if (res.success && cooldownMs) {
								setTimeout(function(){ btn.disabled = false; }, cooldownMs);
							} else {
								btn.disabled = false;
							}
						}
						return res;
					})
					.catch(function(err){
						resultEl.style.color = '#dc3232';
						resultEl.textContent = 'Request failed' + (err && err.message ? ' (' + err.message + ')' : '.');
						if (btn) { btn.disabled = false; }
					});
			}

			var testBtn = document.getElementById('bepluspb-cf-test-btn');
			var testResult = document.getElementById('bepluspb-cf-test-result');
			if (testBtn && testResult) {
				testBtn.addEventListener('click', function(){
					var tokenEl = document.getElementById('bepluspb_cloudflare_api_token');
					cfAjax('bepluspb_cf_test_connection', cfTestNonce, { api_token: tokenEl.value }, testResult, 'Testing…')
						.then(function(res){
							if (res && res.success) {
								var zoneDisplay = document.getElementById('bepluspb-cf-zone-display');
								if (zoneDisplay) { zoneDisplay.textContent = res.data.zone_name + ' (' + res.data.zone_id + ')'; }
								['bepluspb-cf-purge-btn', 'bepluspb-cf-devmode-on-btn', 'bepluspb-cf-devmode-off-btn', 'bepluspb-cf-devmode-status-btn'].forEach(function(id){
									var el = document.getElementById(id);
									if (el) { el.disabled = false; }
								});
							}
						});
				});
			}

			var purgeBtn = document.getElementById('bepluspb-cf-purge-btn');
			var purgeResult = document.getElementById('bepluspb-cf-purge-result');
			if (purgeBtn && purgeResult) {
				purgeBtn.addEventListener('click', function(){
					cfAjax('bepluspb_cf_purge', cfPurgeNonce, {}, purgeResult, 'Purging…', purgeBtn, 10000);
				});
			}

			var devResult = document.getElementById('bepluspb-cf-devmode-result');
			var onBtn     = document.getElementById('bepluspb-cf-devmode-on-btn');
			var offBtn    = document.getElementById('bepluspb-cf-devmode-off-btn');
			var statusBtn = document.getElementById('bepluspb-cf-devmode-status-btn');
			if (onBtn && devResult) {
				onBtn.addEventListener('click', function(){
					cfAjax('bepluspb_cf_devmode', cfDevmodeNonce, { dev_action: 'on' }, devResult, 'Turning ON…', onBtn, 10000);
				});
			}
			if (offBtn && devResult) {
				offBtn.addEventListener('click', function(){
					cfAjax('bepluspb_cf_devmode', cfDevmodeNonce, { dev_action: 'off' }, devResult, 'Turning OFF…', offBtn, 10000);
				});
			}
			if (statusBtn && devResult) {
				statusBtn.addEventListener('click', function(){
					// Read-only status check — not rate-limited server-side, so no
					// button/cooldown args here either.
					cfAjax('bepluspb_cf_devmode', cfDevmodeNonce, { dev_action: 'status' }, devResult, 'Checking…');
				});
			}
		})();
		</script>
		<?php
	}

	/**
	 * Render the "CDN" tab — custom pull-zone static-asset offloading.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_cdn( $opts ) {
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Custom CDN (Pull Zone)', 'beplus-performance-booster' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: link to quic.cloud */
						esc_html__( 'Serve CSS, JS, images and fonts from a CDN. Create a zone with a provider such as %s, point it at this site, and paste its domain below.', 'beplus-performance-booster' ),
						'<a href="https://quic.cloud/" target="_blank" rel="noopener noreferrer">QUIC.cloud</a>'
					);
					?>
				</p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Enable CDN -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cdn_enabled"><?php esc_html_e( 'Enable CDN', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cdn_enabled"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cdn_enabled]" value="1"
								<?php checked( $opts['cdn_enabled'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Load the files of this site from the CDN address below.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- CDN URL -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cdn_url"><?php esc_html_e( 'CDN URL', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="url" id="bepluspb_cdn_url"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cdn_url]"
							value="<?php echo esc_attr( $opts['cdn_url'] ); ?>"
							class="large-text code"
							placeholder="https://xxxxxxxx.quic.cloud">
						<p class="description">
							<?php esc_html_e( 'Your CDN pull-zone domain (e.g. from QUIC.cloud, BunnyCDN, KeyCDN, etc.), or any custom domain CNAME\'d to one.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Works with any pull-zone CDN; it is not an official QUIC.cloud integration.', 'beplus-performance-booster' ),
							__( 'Applies to enqueued CSS/JS, media library images (including responsive srcset), matching URLs inside post content and widgets, and any other matching URL in the rendered page (including root-relative paths written directly into theme or page-builder markup). It is skipped for logged-in administrators, same as other front-end optimisations.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<?php self::fold_open( __( 'Which files', 'beplus-performance-booster' ), __( 'file types and exceptions', 'beplus-performance-booster' ) ); ?>
				<!-- File Types -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cdn_file_types"><?php esc_html_e( 'File types', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'Comma-separated file extensions.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="text" id="bepluspb_cdn_file_types"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cdn_file_types]"
							value="<?php echo esc_attr( $opts['cdn_file_types'] ); ?>"
							class="large-text code">
						<p class="description"><?php esc_html_e( 'Only URLs ending in one of these extensions are rewritten to the CDN.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Exclude from CDN -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cdn_exclude"><?php esc_html_e( 'Exclude from CDN', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One URL keyword per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_cdn_exclude"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cdn_exclude]"
							rows="4" class="large-text code"><?php echo esc_textarea( $opts['cdn_exclude'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'URLs containing any of these strings are left on your own domain instead of being rewritten.', 'beplus-performance-booster' ); ?><br>
							<?php esc_html_e( 'Example: /wp-admin/, custom-uploads-dir', 'beplus-performance-booster' ); ?>
						</p>
					</div>
				</div>
				<?php self::fold_close(); ?>

				<!-- Serve WebP/AVIF -->
				<div class="bepluspb-form-row" data-bpb-requires="bepluspb_cdn_enabled" data-bpb-hint="Has no effect until “Enable CDN” is on.">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_cdn_webp_avif"><?php esc_html_e( 'Serve WebP/AVIF images', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_cdn_webp_avif"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[cdn_webp_avif]" value="1"
								<?php checked( $opts['cdn_webp_avif'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Serve the .avif or .webp copy of an image when there is one and the browser supports it.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Needs copies next to the originals (photo.webp beside photo.jpg), made by WordPress, an image service or another plugin.', 'beplus-performance-booster' ); ?>
							<br>
							<strong><?php esc_html_e( 'Full-page cache caution:', 'beplus-performance-booster' ); ?></strong>
							<?php esc_html_e( 'another page cache or proxy can hand these images to browsers that cannot show them.', 'beplus-performance-booster' ); ?>
						</p>
						<?php
						self::more(
							__( 'Copies are .avif/.webp files with the same name next to the original, made by WordPress 6.5+, an image-optimization service, a build step or another plugin. The browser\'s Accept header decides.', 'beplus-performance-booster' ),
							__( 'The chosen image URL is baked into the page HTML at render time, based on the visitor who triggered that render. Safe with this plugin\'s own browser-cache headers (HTML is never long-cached here); check compatibility if you also run another full-page cache plugin.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the "Cleanup" tab — Remove Unused Assets + HTML Optimization merged.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_cleanup_all( $opts ) {

		// ---- Remove Unused Assets card --------------------------------------
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Unused files', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Take out WordPress files most pages never use.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Remove Emoji Scripts -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_remove_emoji"><?php esc_html_e( 'Remove emoji scripts', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_remove_emoji"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[remove_emoji]" value="1"
								<?php checked( $opts['remove_emoji'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the WordPress emoji script and style. Real Unicode emoji keep working.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Remove oEmbed -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_remove_embed"><?php esc_html_e( 'Remove oEmbed / wp-embed', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_remove_embed"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[remove_embed]" value="1"
								<?php checked( $opts['remove_embed'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the wp-embed script and oEmbed discovery links. Leave it off if you embed posts of other WordPress sites, or they embed yours.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Remove Block / Gutenberg CSS -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_remove_block_css"><?php esc_html_e( 'Remove block editor CSS', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_remove_block_css"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[remove_block_css]" value="1"
								<?php checked( $opts['remove_block_css'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the block editor styles. Leave off if your theme or content uses blocks.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Dequeues wp-block-library, wp-block-library-theme, and global-styles on the front-end. Skipped automatically on block (FSE) themes.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

				<!-- Disable WooCommerce Assets -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_remove_woo_scripts" data-keywords="Disable WooCommerce Assets on Non-Shop Pages"><?php esc_html_e( 'WooCommerce files only on shop pages', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_remove_woo_scripts"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[remove_woo_scripts]" value="1"
								<?php checked( $opts['remove_woo_scripts'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Load WooCommerce files only on shop, cart, checkout and account pages.', 'beplus-performance-booster' ); ?></span>
						</label>
						<?php
						self::more(
							__( 'Requires WooCommerce to be active.', 'beplus-performance-booster' ),
							__( 'wc-cart-fragments is always preserved: it maintains live cart counts across all pages via AJAX, and removing it breaks the mini-cart widget in most themes.', 'beplus-performance-booster' )
						);
						?>
					</div>
				</div>

			</div>
		</div>

		<?php
		// ---- HTML Optimization card -----------------------------------------
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'HTML', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Make the HTML of every page smaller.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Minify HTML Output -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_html_minify"><?php esc_html_e( 'Minify HTML', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_html_minify"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[html_minify]" value="1"
								<?php checked( $opts['html_minify'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the extra spaces between HTML tags.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Content inside &lt;pre&gt;, &lt;textarea&gt;, &lt;script&gt;, and &lt;style&gt; tags is always preserved exactly as-is.', 'beplus-performance-booster' ); ?></p>
						<div class="notice notice-warning bepluspb-notice-warning inline">
							<p><strong><?php esc_html_e( 'Compatibility note:', 'beplus-performance-booster' ); ?></strong> <?php esc_html_e( 'A space between links, texts or images can disappear and shift the layout. Test before using it on a live site.', 'beplus-performance-booster' ); ?></p>
						</div>
					</div>
				</div>

				<!-- Remove HTML Comments -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_html_remove_comments"><?php esc_html_e( 'Remove HTML comments', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_html_remove_comments"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[html_remove_comments]" value="1"
								<?php checked( $opts['html_remove_comments'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove the comments themes and plugins leave in the HTML.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Remove Inline JS Comments -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_html_remove_js_comments"><?php esc_html_e( 'Remove inline JS comments', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_html_remove_js_comments"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[html_remove_js_comments]" value="1"
								<?php checked( $opts['html_remove_js_comments'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove // single-line and /* block */ comments from inline &lt;script&gt; blocks in the HTML output.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Remove Inline CSS Comments -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_html_remove_css_comments"><?php esc_html_e( 'Remove inline CSS comments', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_html_remove_css_comments"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[html_remove_css_comments]" value="1"
								<?php checked( $opts['html_remove_css_comments'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Remove block comments from inline &lt;style&gt; blocks in the HTML output.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

			</div>
		</div>
		<?php
		self::render_card_heartbeat( $opts );
	}

	/**
	 * Render the "Heartbeat Control" card.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_card_heartbeat( $opts ) {
		$rows = array(
			'heartbeat_dashboard' => array(
				'label'   => __( 'Heartbeat in the dashboard', 'beplus-performance-booster' ),
				'desc'    => __( 'Every admin page except the editors. Disabling also stops the "your session has expired" box and some live updates.', 'beplus-performance-booster' ),
				'disable' => true,
			),
			'heartbeat_editor'    => array(
				'label'   => __( 'Heartbeat in the editors', 'beplus-performance-booster' ),
				'desc'    => __( 'Post editor, site editor, widgets and Customizer. It keeps autosave and post locking alive, so it can be slowed down but not switched off.', 'beplus-performance-booster' ),
				'disable' => false,
			),
			'heartbeat_frontend'  => array(
				'label'   => __( 'Heartbeat on the front end', 'beplus-performance-booster' ),
				'desc'    => __( 'Pages visitors see. After disabling, check live notifications, forms and cart widgets.', 'beplus-performance-booster' ),
				'disable' => true,
			),
		);
		?>
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Heartbeat', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'Every open admin tab contacts the server every 15 to 60 seconds. Slow it down to spare a small server. Works even when "All optimizations" is off.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">
				<?php
				$changed = array_filter(
					array_keys( $rows ),
					static function ( $key ) use ( $opts ) {
						return 'default' !== $opts[ $key ];
					}
				);
				self::fold_open( __( 'Where to slow it down', 'beplus-performance-booster' ), $changed ? __( 'changed', 'beplus-performance-booster' ) : __( 'WordPress default', 'beplus-performance-booster' ) );
				?>
				<?php foreach ( $rows as $key => $row ) : ?>
					<div class="bepluspb-form-row">
						<div class="bepluspb-form-row-label">
							<label for="bepluspb_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $row['label'] ); ?></label>
						</div>
						<div class="bepluspb-form-row-field">
							<select id="bepluspb_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[<?php echo esc_attr( $key ); ?>]">
								<option value="default" <?php selected( $opts[ $key ], 'default' ); ?>><?php esc_html_e( 'WordPress default', 'beplus-performance-booster' ); ?></option>
								<option value="reduce" <?php selected( $opts[ $key ], 'reduce' ); ?>><?php esc_html_e( 'Reduce frequency', 'beplus-performance-booster' ); ?></option>
								<?php if ( $row['disable'] ) : ?>
									<option value="disable" <?php selected( $opts[ $key ], 'disable' ); ?>><?php esc_html_e( 'Disable', 'beplus-performance-booster' ); ?></option>
								<?php endif; ?>
							</select>
							<p class="description"><?php echo esc_html( $row['desc'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_heartbeat_interval"><?php esc_html_e( 'Heartbeat interval when reduced', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_heartbeat_interval" min="15" max="120" step="1" class="small-text"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[heartbeat_interval]"
							value="<?php echo esc_attr( (int) $opts['heartbeat_interval'] ); ?>">
						<?php esc_html_e( 'seconds', 'beplus-performance-booster' ); ?>
						<p class="description"><?php esc_html_e( 'Between 15 and 120. Autosave in the editor then also runs less often. A longer interval set elsewhere is kept.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>
				<?php self::fold_close(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the "self-hosting" part of the Google Fonts card: what it does, what is stored, the queue
	 * and the two buttons (AJAX, independent of "Save Changes").
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_google_fonts_local_status( $opts ) {
		$status = BEPLUSPB_Google_Fonts_Local::status();
		$config = array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonceDownload' => wp_create_nonce( 'bepluspb_gf_download' ),
			'nonceClear'    => wp_create_nonce( 'bepluspb_gf_clear' ),
			'i18n'          => array(
				'working' => __( 'Working…', 'beplus-performance-booster' ),
				'error'   => __( 'Error:', 'beplus-performance-booster' ),
				'confirm' => __( 'Delete all local Google Fonts files? Pages go back to loading the fonts from Google until they are downloaded again.', 'beplus-performance-booster' ),
				'tries'   => __( 'attempts', 'beplus-performance-booster' ),
				'none'    => __( 'Nothing is waiting for download.', 'beplus-performance-booster' ),
			),
		);
		?>
		<div class="bepluspb-form-row" id="bepluspb-gf-local" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="bepluspb-form-row-label">
				<label><?php esc_html_e( 'Self-hosted fonts', 'beplus-performance-booster' ); ?></label>
			</div>
			<div class="bepluspb-form-row-field">
				<p class="description">
					<?php esc_html_e( 'The fonts are downloaded once, and your pages use the copies on this site instead of Google.', 'beplus-performance-booster' ); ?>
				</p>
				<?php
				self::more(
					__( 'The copies are in uploads/bepluspb-cache/fonts/: no request to Google for your visitors (privacy / GDPR), one origin less to connect to. Until a stylesheet is downloaded the page keeps the Google link, so nothing breaks.', 'beplus-performance-booster' ),
					__( 'What the plugin requests, from your server: only the Google Fonts stylesheets your own pages already use (fonts.googleapis.com) and the font files those stylesheets name (fonts.gstatic.com), over HTTPS, without redirects or cookies, with size limits. No address is ever typed in. Visitors are not involved: the request comes from the server.', 'beplus-performance-booster' ),
					__( 'How it starts: the first time a logged-out visitor opens a page that uses Google Fonts the stylesheet is queued, and a background (WP-Cron) job downloads it a few seconds later. Or open one page in a private window and press "Download now".', 'beplus-performance-booster' )
				);
				?>
				<?php if ( 'selfhost' !== $opts['google_fonts_mode'] ) : ?>
					<p class="description"><em><?php esc_html_e( 'Not in use now. Choose "Self-host" above and save to switch it on.', 'beplus-performance-booster' ); ?></em></p>
				<?php endif; ?>
				<p id="bepluspb-gf-status" aria-live="polite">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: number of local stylesheets, 2: number of font files, 3: size. */
							__( '%1$d stylesheets and %2$d font files stored here (%3$s).', 'beplus-performance-booster' ),
							$status['sheets'],
							$status['fonts'],
							size_format( $status['bytes'] )
						)
					);
					?>
				</p>
				<ul id="bepluspb-gf-queue" style="margin:6px 0 10px;padding-inline-start:18px;list-style:disc">
					<?php foreach ( $status['queue'] as $item ) : ?>
						<li><code><?php echo esc_html( $item['url'] ); ?></code> — <?php echo esc_html( $item['fails'] ); ?> <?php esc_html_e( 'attempts', 'beplus-performance-booster' ); ?><?php echo $item['error'] ? ' — ' . esc_html( $item['error'] ) : ''; ?></li>
					<?php endforeach; ?>
					<?php if ( ! $status['queue'] ) : ?>
						<li style="list-style:none;margin-inline-start:-18px"><?php esc_html_e( 'Nothing is waiting for download.', 'beplus-performance-booster' ); ?></li>
					<?php endif; ?>
				</ul>
				<p>
					<button type="button" class="button" id="bepluspb-gf-download"><?php esc_html_e( 'Download now', 'beplus-performance-booster' ); ?></button>
					<button type="button" class="button" id="bepluspb-gf-clear"><?php esc_html_e( 'Delete local fonts', 'beplus-performance-booster' ); ?></button>
					<span id="bepluspb-gf-message" aria-live="polite" style="margin-inline-start:8px"></span>
				</p>
			</div>
		</div>
		<script>
		(function () {
			var box = document.getElementById('bepluspb-gf-local');
			if (!box) { return; }
			var cfg = JSON.parse(box.getAttribute('data-config'));
			var message = box.querySelector('#bepluspb-gf-message');
			var statusEl = box.querySelector('#bepluspb-gf-status');
			var list = box.querySelector('#bepluspb-gf-queue');
			var buttons = box.querySelectorAll('button');
			function say(text, bad) { message.textContent = text; message.style.color = bad ? '#b32d2e' : '#007017'; }
			function render(data) {
				statusEl.textContent = data.text;
				while (list.firstChild) { list.removeChild(list.firstChild); }
				(data.queue || []).forEach(function (item) {
					var li = document.createElement('li');
					var code = document.createElement('code'); code.textContent = item.url;
					li.appendChild(code);
					li.appendChild(document.createTextNode(' — ' + item.fails + ' ' + cfg.i18n.tries + (item.error ? ' — ' + item.error : '')));
					list.appendChild(li);
				});
				if (!(data.queue || []).length) { var none = document.createElement('li'); none.style.listStyle = 'none'; none.style.marginInlineStart = '-18px'; none.textContent = cfg.i18n.none; list.appendChild(none); }
			}
			function run(action, nonce, confirmText) {
				if (confirmText && !window.confirm(confirmText)) { return; }
				buttons.forEach(function (b) { b.disabled = true; });
				say(cfg.i18n.working, false);
				var body = new FormData(); body.append('action', action); body.append('nonce', nonce);
				fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
					.then(function (r) { return r.json().catch(function () { return { success: false, data: { message: String(r.status) } }; }); })
					.then(function (json) {
						if (json && json.success) { render(json.data); say(json.data.message, false); } else { say(cfg.i18n.error + ' ' + (json && json.data && json.data.message || ''), true); }
					})
					.catch(function (e) { say(cfg.i18n.error + ' ' + (e && e.message || ''), true); })
					.then(function () { buttons.forEach(function (b) { b.disabled = false; }); });
			}
			box.querySelector('#bepluspb-gf-download').addEventListener('click', function () { run('bepluspb_gf_download', cfg.nonceDownload, ''); });
			box.querySelector('#bepluspb-gf-clear').addEventListener('click', function () { run('bepluspb_gf_clear', cfg.nonceClear, cfg.i18n.confirm); });
		})();
		</script>
		<?php
	}
}
