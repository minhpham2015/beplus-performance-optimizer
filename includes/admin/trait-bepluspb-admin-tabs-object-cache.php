<?php
/**
 * Object Cache tab renderer.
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

trait BEPLUSPB_Admin_Tabs_Object_Cache {

	/**
	 * Render the "Object Cache" tab — Redis / Memcached persistent cache settings.
	 *
	 * The settings fields (driver, host, port, etc.) are inside the main
	 * settings form so they are saved with the global Save Settings button.
	 * The Install/Remove Drop-in buttons use nonce-signed admin-post.php URLs
	 * (GET-based, like WP core's activate/deactivate plugin links) so they
	 * work without nested <form> tags.
	 *
	 * @param array $opts Current option values.
	 */
	private static function render_section_object_cache( $opts ) {
		if ( ! BEPLUSPB_Object_Cache::is_managed_here() ) {
			?>
			<div class="bepluspb-card">
				<div class="bepluspb-card-header">
					<h2><?php esc_html_e( 'Object cache', 'beplus-performance-booster' ); ?></h2>
					<p><?php esc_html_e( 'All sites of this network share one object cache. A network administrator manages it in the settings of the main site.', 'beplus-performance-booster' ); ?></p>
				</div>
			</div>
			<?php
			return;
		}

		$status        = BEPLUSPB_Object_Cache::get_status();
		$dropin_active = $status['dropin_installed'];
		$driver        = isset( $opts['object_cache_driver'] ) ? $opts['object_cache_driver'] : 'redis';

		// Whether a different (non-Beplus) drop-in already exists.
		$alien_dropin = file_exists( WP_CONTENT_DIR . '/object-cache.php' ) && ! $dropin_active;
		?>

		<!-- Settings card -->
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Connection', 'beplus-performance-booster' ); ?></h2>
				<p><?php esc_html_e( 'WordPress asks the database less often, so pages that cannot be cached and wp-admin get faster.', 'beplus-performance-booster' ); ?></p>
			</div>
			<div class="bepluspb-card-body">

				<!-- Enable Object Cache -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_enabled"><?php esc_html_e( 'Enable object cache', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_object_cache_enabled"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_enabled]" value="1"
								<?php checked( $opts['object_cache_enabled'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Keep database results in Redis or Memcached between visits.', 'beplus-performance-booster' ); ?></span>
						</label>
						<p class="description"><?php esc_html_e( 'Save, then press "Install drop-in" below. It does nothing until then.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Driver -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_driver" data-keywords="Driver"><?php esc_html_e( 'Server type', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<select id="bepluspb_object_cache_driver"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_driver]">
							<option value="redis" <?php selected( $driver, 'redis' ); ?>><?php esc_html_e( 'Redis', 'beplus-performance-booster' ); ?></option>
							<option value="memcached" <?php selected( $driver, 'memcached' ); ?>><?php esc_html_e( 'Memcached', 'beplus-performance-booster' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Needs the PHP extension of the same name. Ask your host which one you have.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Host -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_host"><?php esc_html_e( 'Host', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="text" id="bepluspb_object_cache_host"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_host]"
							value="<?php echo esc_attr( $opts['object_cache_host'] ); ?>"
							class="regular-text code"
							placeholder="127.0.0.1">
					</div>
				</div>

				<!-- Port -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_port"><?php esc_html_e( 'Port', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_object_cache_port"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_port]"
							value="<?php echo esc_attr( $opts['object_cache_port'] ); ?>"
							class="small-text"
							min="1" max="65535">
						<p class="description"><?php esc_html_e( 'Default: 6379 (Redis), 11211 (Memcached).', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Password — Redis only -->
				<div class="bepluspb-form-row" id="bepluspb-oc-password-row"<?php echo ( 'memcached' === $driver ) ? ' style="display:none;"' : ''; ?>>
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_password"><?php esc_html_e( 'Password', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'Redis only.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="password" id="bepluspb_object_cache_password"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_password]"
							value="<?php echo esc_attr( $opts['object_cache_password'] ); ?>"
							class="regular-text"
							autocomplete="new-password">
						<p class="description"><?php esc_html_e( 'Leave empty if your Redis server has none.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- DB Index — Redis only -->
				<div class="bepluspb-form-row" id="bepluspb-oc-db-row"<?php echo ( 'memcached' === $driver ) ? ' style="display:none;"' : ''; ?>>
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_db" data-keywords="DB Index"><?php esc_html_e( 'Database number', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'Redis only.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<input type="number" id="bepluspb_object_cache_db"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_db]"
							value="<?php echo esc_attr( $opts['object_cache_db'] ); ?>"
							class="small-text"
							min="0" max="15">
						<p class="description"><?php esc_html_e( '0 to 15. Default: 0. Give each site on the same server its own number.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<?php self::fold_open( __( 'Connection and groups', 'beplus-performance-booster' ), __( 'rarely needs a change', 'beplus-performance-booster' ), 'bepluspb-oc-advanced' ); ?>
				<!-- Persistent Connection -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_persistent"><?php esc_html_e( 'Persistent connection', 'beplus-performance-booster' ); ?></label>
					</div>
					<div class="bepluspb-form-row-field">
						<label class="bepluspb-check-label">
							<input type="checkbox" id="bepluspb_object_cache_persistent"
								name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_persistent]" value="1"
								<?php checked( $opts['object_cache_persistent'], 1 ); ?>>
							<span class="bepluspb-check-text"><?php esc_html_e( 'Keep the connection open between requests, which saves a little time on each.', 'beplus-performance-booster' ); ?></span>
						</label>
					</div>
				</div>

				<!-- Global Groups -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_global_groups" data-keywords="Global Groups"><?php esc_html_e( 'Shared groups', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One group per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_object_cache_global_groups"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_global_groups]"
							rows="5" class="large-text code"><?php echo esc_textarea( $opts['object_cache_global_groups'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Only matters on multisite: data in these groups is shared by all sites.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Non-Persistent Groups -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<label for="bepluspb_object_cache_non_persistent_groups" data-keywords="Non-Persistent Groups"><?php esc_html_e( 'Groups not stored', 'beplus-performance-booster' ); ?></label>
						<p class="bepluspb-row-desc"><?php esc_html_e( 'One group per line.', 'beplus-performance-booster' ); ?></p>
					</div>
					<div class="bepluspb-form-row-field">
						<textarea id="bepluspb_object_cache_non_persistent_groups"
							name="<?php echo esc_attr( BEPLUSPB_OPTIONS_KEY ); ?>[object_cache_non_persistent_groups]"
							rows="8" class="large-text code"><?php echo esc_textarea( $opts['object_cache_non_persistent_groups'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Data in these groups is kept for one request only and never sent to Redis or Memcached.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>
				<?php self::fold_close(); ?>

			</div>
		</div>

		<!-- Connection Status & Drop-in card -->
		<div class="bepluspb-card">
			<div class="bepluspb-card-header">
				<h2><?php esc_html_e( 'Drop-in', 'beplus-performance-booster' ); ?></h2>
			</div>
			<div class="bepluspb-card-body">

				<!-- Drop-in status row -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<?php esc_html_e( 'Status', 'beplus-performance-booster' ); ?>
					</div>
					<div class="bepluspb-form-row-field">
						<?php if ( $dropin_active ) : ?>
							<?php if ( ! empty( $status['dropin_outdated'] ) ) : ?>
								<span class="bepluspb-status-badge bepluspb-status-warn" id="bepluspb-oc-state" data-done="<?php esc_attr_e( 'Installed', 'beplus-performance-booster' ); ?>"><?php esc_html_e( 'Installed, needs an update', 'beplus-performance-booster' ); ?></span>
							<?php else : ?>
								<span class="bepluspb-status-badge bepluspb-status-ok"><?php esc_html_e( 'Installed', 'beplus-performance-booster' ); ?></span>
							<?php endif; ?>
							<p class="description"><code><?php echo esc_html( WP_CONTENT_DIR . '/object-cache.php' ); ?></code></p>
						<?php elseif ( $alien_dropin ) : ?>
							<span class="bepluspb-status-badge bepluspb-status-warn"><?php esc_html_e( 'Different drop-in present', 'beplus-performance-booster' ); ?></span>
						<?php else : ?>
							<span class="bepluspb-status-badge bepluspb-status-error"><?php esc_html_e( 'Not installed', 'beplus-performance-booster' ); ?></span>
						<?php endif; ?>
					</div>
				</div>

				<!-- PHP extension status row -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<?php esc_html_e( 'PHP extension', 'beplus-performance-booster' ); ?>
					</div>
					<div class="bepluspb-form-row-field">
						<?php if ( $status['extension_available'] ) : ?>
							<span class="bepluspb-status-badge bepluspb-status-ok">
								<?php
								printf(
									/* translators: %s: driver name */
									esc_html__( '%s available', 'beplus-performance-booster' ),
									esc_html( ucfirst( $status['driver'] ) )
								);
								?>
							</span>
						<?php else : ?>
							<span class="bepluspb-status-badge bepluspb-status-error">
								<?php
								printf(
									/* translators: %s: driver name */
									esc_html__( 'PHP %s extension not found', 'beplus-performance-booster' ),
									esc_html( ucfirst( $status['driver'] ) )
								);
								?>
							</span>
						<?php endif; ?>
					</div>
				</div>

				<!-- Test Connection row -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<?php esc_html_e( 'Try the connection', 'beplus-performance-booster' ); ?>
					</div>
					<div class="bepluspb-form-row-field">
						<button type="button" class="button button-secondary" id="bepluspb-oc-test-btn">
							<?php esc_html_e( 'Test connection', 'beplus-performance-booster' ); ?>
						</button>
						<div id="bepluspb-oc-test-result" class="bepluspb-oc-result" role="status" style="display:none;"></div>
						<p class="description"><?php esc_html_e( 'Uses the values above, saved or not.', 'beplus-performance-booster' ); ?></p>
					</div>
				</div>

				<!-- Drop-in Install / Remove row -->
				<div class="bepluspb-form-row">
					<div class="bepluspb-form-row-label">
						<?php esc_html_e( 'Install or remove', 'beplus-performance-booster' ); ?>
					</div>
					<div class="bepluspb-form-row-field">
						<?php $outdated = ! empty( $status['dropin_outdated'] ); ?>
						<?php if ( $alien_dropin ) : ?>
							<div class="notice notice-warning bepluspb-notice-warning inline">
								<p><?php esc_html_e( 'A different object-cache drop-in is installed. Safety checks must pass before replacement; replacing a host-managed cache may break the site.', 'beplus-performance-booster' ); ?></p>
							</div>
							<label class="bepluspb-check-label"><input type="checkbox" id="bepluspb-oc-replace-ack"> <?php esc_html_e( 'I understand this may cause downtime and require manual recovery.', 'beplus-performance-booster' ); ?></label>
							<div class="bepluspb-buttons">
								<button type="button" class="button" id="bepluspb-oc-replace-btn"><?php esc_html_e( 'Back up and replace…', 'beplus-performance-booster' ); ?></button>
							</div>
						<?php else : ?>
							<?php if ( $outdated ) : ?>
							<div class="notice notice-warning bepluspb-notice-warning inline" id="bepluspb-oc-outdated">
								<p><?php esc_html_e( 'The installed object-cache.php is an older Beplus build. It stops the whole site if its configuration is ever disabled or missing. Click "Update drop-in"; your settings are kept.', 'beplus-performance-booster' ); ?></p>
							</div>
							<?php endif; ?>
							<div class="bepluspb-buttons">
								<button type="button" class="button button-primary" id="bepluspb-oc-install-btn">
									<?php echo esc_html( $outdated ? __( 'Update drop-in', 'beplus-performance-booster' ) : __( 'Install drop-in', 'beplus-performance-booster' ) ); ?>
								</button>
								<button type="button" class="button" id="bepluspb-oc-remove-btn">
									<?php esc_html_e( 'Remove drop-in', 'beplus-performance-booster' ); ?>
								</button>
							</div>
						<?php endif; ?>
						<div id="bepluspb-oc-dropin-result" class="bepluspb-oc-result" role="status"></div>
						<?php if ( ! $alien_dropin ) : ?>
							<p class="description">
								<?php
								esc_html_e( 'The drop-in is one file that WordPress loads first.', 'beplus-performance-booster' );
								if ( ! $dropin_active ) { // Otherwise the Status row above names it.
									echo ' <code>' . esc_html( WP_CONTENT_DIR . '/object-cache.php' ) . '</code>';
								}
								?>
							</p>
						<?php endif; ?>
						<?php if ( is_file( WP_CONTENT_DIR . '/bepluspb-backups/restore-manifest.json' ) ) : ?>
							<label class="bepluspb-check-label bepluspb-oc-restore"><input type="checkbox" id="bepluspb-oc-restore-ack"> <?php esc_html_e( 'I understand restore may require manual recovery.', 'beplus-performance-booster' ); ?></label>
							<div class="bepluspb-buttons">
								<button type="button" class="button" id="bepluspb-oc-restore-btn"><?php esc_html_e( 'Restore previous drop-in…', 'beplus-performance-booster' ); ?></button>
							</div>
						<?php endif; ?>
					</div>
				</div>

			</div>
		</div>

		<script>
		(function(){
			// Values rendered directly by PHP so they are available immediately
			// (the external admin-js loads in the footer, after this inline script runs).
			var ajaxUrl      = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
			var testNonce    = '<?php echo esc_js( wp_create_nonce( 'bepluspb_test_oc' ) ); ?>';
			var installNonce = '<?php echo esc_js( wp_create_nonce( 'bepluspb_install_oc_dropin' ) ); ?>';
			var removeNonce  = '<?php echo esc_js( wp_create_nonce( 'bepluspb_remove_oc_dropin' ) ); ?>';
			var preflightNonce = '<?php echo esc_js( wp_create_nonce( 'bepluspb_preflight_oc_replace' ) ); ?>';
			var replaceNonce = '<?php echo esc_js( wp_create_nonce( 'bepluspb_backup_replace_oc' ) ); ?>';
			var restoreNonce = '<?php echo esc_js( wp_create_nonce( 'bepluspb_restore_oc' ) ); ?>';
			var confirmMsg   = '<?php echo esc_js( __( 'Remove the object-cache drop-in?', 'beplus-performance-booster' ) ); ?>';

			// Show/hide Redis-only rows when driver changes.
			var driverSel = document.getElementById('bepluspb_object_cache_driver');
			if ( driverSel ) {
				driverSel.addEventListener('change', function(){
					var isRedis = ('redis' === this.value);
					['bepluspb-oc-password-row', 'bepluspb-oc-db-row'].forEach(function(id){
						var el = document.getElementById(id);
						if ( el ) { el.style.display = isRedis ? '' : 'none'; }
					});
					var portField = document.getElementById('bepluspb_object_cache_port');
					if ( portField ) { portField.value = isRedis ? '6379' : '11211'; }
				});
			}

			// Test connection via AJAX.
			var testBtn    = document.getElementById('bepluspb-oc-test-btn');
			var testResult = document.getElementById('bepluspb-oc-test-result');
			if ( testBtn && testResult ) {
				testBtn.addEventListener('click', function(){
					testResult.style.display = '';
					testResult.style.color   = '';
					testResult.textContent   = 'Testing…';
					var data = new FormData();
					data.append('action',   'bepluspb_test_oc_connection');
					data.append('nonce',    testNonce);
					data.append('driver',   document.getElementById('bepluspb_object_cache_driver').value);
					data.append('host',     document.getElementById('bepluspb_object_cache_host').value);
					data.append('port',     document.getElementById('bepluspb_object_cache_port').value);
					var pwdEl = document.getElementById('bepluspb_object_cache_password');
					data.append('password', pwdEl ? pwdEl.value : '');
					var dbEl  = document.getElementById('bepluspb_object_cache_db');
					data.append('db',       dbEl ? dbEl.value : '0');
					fetch(ajaxUrl, { method: 'POST', body: data })
						.then(function(r){ return r.json(); })
						.then(function(res){
							testResult.style.color = res.success ? '#0a6e38' : '#b3261e';
							testResult.textContent = (res.data && res.data.message) ? res.data.message : '—';
						})
						.catch(function(){ testResult.textContent = 'Request failed.'; });
				});
			}

			// Helper: send a drop-in AJAX request.
			function dropinAction(action, nonce, label, resultEl, onSuccess, acknowledge) {
				resultEl.style.color  = '';
				resultEl.textContent  = label;
				var data = new FormData();
				data.append('action', action);
				data.append('nonce',  nonce);
				if ( acknowledge ) { data.append('acknowledge', '1'); }
				fetch(ajaxUrl, { method: 'POST', body: data })
					.then(function(r){ return r.json(); })
					.then(function(res){
						resultEl.style.color = res.success ? '#0a6e38' : '#b3261e';
						resultEl.textContent = (res.data && res.data.message) ? res.data.message : '—';
						if ( res.success && onSuccess ) { onSuccess(res); }
					})
					.catch(function(){ resultEl.textContent = 'Request failed.'; });
			}

			var dropinResult = document.getElementById('bepluspb-oc-dropin-result');
			var installBtn   = document.getElementById('bepluspb-oc-install-btn');
			var removeBtn    = document.getElementById('bepluspb-oc-remove-btn');

			if ( installBtn && dropinResult ) {
				installBtn.addEventListener('click', function(){
					// The drop-in is written with the saved settings, not with what is typed here.
					if ( window.bepluspbUnsaved && window.bepluspbUnsaved() ) { dropinResult.textContent = '<?php echo esc_js( __( 'Save your changes first, then try again.', 'beplus-performance-booster' ) ); ?>'; return; }
					dropinAction('bepluspb_install_oc_dropin', installNonce, 'Installing…', dropinResult, function(){
						// The file is current now: the warning no longer holds.
						var old = document.getElementById('bepluspb-oc-outdated'), state = document.getElementById('bepluspb-oc-state');
						if ( old ) { old.remove(); }
						if ( state ) { state.textContent = state.getAttribute('data-done'); state.classList.replace('bepluspb-status-warn', 'bepluspb-status-ok'); }
					});
				});
			}
			if ( removeBtn && dropinResult ) {
				removeBtn.addEventListener('click', function(){
					if ( ! confirm( confirmMsg ) ) { return; }
					dropinAction('bepluspb_remove_oc_dropin', removeNonce, 'Removing…', dropinResult);
				});
			}

			var replaceBtn = document.getElementById('bepluspb-oc-replace-btn');
			if ( replaceBtn && dropinResult ) { replaceBtn.addEventListener('click', function(){
				if ( ! document.getElementById('bepluspb-oc-replace-ack').checked ) { dropinResult.textContent='Explicit acknowledgement is required.'; return; }
				dropinAction('bepluspb_preflight_oc_replace', preflightNonce, 'Checking safety…', dropinResult, function(){
					if ( confirm('The existing drop-in will be backed up, then atomically replaced. A host-managed cache may break and manual recovery may be required. Continue?') ) { dropinAction('bepluspb_backup_replace_oc', replaceNonce, 'Backing up and replacing…', dropinResult, null, true); }
				});
			}); }
			var restoreBtn = document.getElementById('bepluspb-oc-restore-btn');
			if ( restoreBtn && dropinResult ) { restoreBtn.addEventListener('click', function(){
				if ( ! document.getElementById('bepluspb-oc-restore-ack').checked ) { dropinResult.textContent='Explicit acknowledgement is required.'; return; }
				if ( confirm('The current Beplus drop-in will be backed up before the verified previous file is restored. Manual recovery may still be required. Continue?') ) { dropinAction('bepluspb_restore_oc', restoreNonce, 'Restoring…', dropinResult, null, true); }
			}); }

		}());
		</script>
		<?php
	}

	// =========================================================================
	// Admin bar
	// =========================================================================
}
