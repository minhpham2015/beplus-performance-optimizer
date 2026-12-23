/**
 * Beplus Performance Booster — Admin settings page: tab navigation + cache toggle AJAX.
 *
 * Extracted from the inline <script> block in class-bepluspb-admin.php so it can be
 * cached by the browser, linted, and tested independently.
 *
 * @package Beplus_Performance_Booster
 */
(function () {
	'use strict';

	// -------------------------------------------------------------------------
	// Tab navigation
	// -------------------------------------------------------------------------

	var btns    = document.querySelectorAll('.bepluspb-tab-btn');
	var panels  = document.querySelectorAll('.bepluspb-tab-panel');
	var saveBar = document.getElementById('bepluspb-save-bar');

	// Tabs that have their own forms and must NOT show the main Save bar.
	var noSaveBarTabs = { dashboard: true, status: true, ai_optimizer: true };

	// Backward-compat: Fonts, CDN, and Cache Exclusions were merged into a
	// single "Advanced" tab (v1.1.11). Old hash values / deep-links / saved
	// sessionStorage values still using these ids are aliased client-side to
	// 'advanced' — no server-side or unsafe location redirect is performed.
	var tabIdAliases = { fonts: 'advanced', cdn: 'advanced', exclusions: 'advanced' };

	/**
	 * Resolve a possibly-stale tab id (from a hash, deep-link, or stored
	 * session value) to the current tab id, following tabIdAliases.
	 *
	 * @param {string} id Raw tab identifier.
	 * @return {string} Resolved tab identifier.
	 */
	function resolveTabId(id) {
		return Object.prototype.hasOwnProperty.call(tabIdAliases, id) ? tabIdAliases[id] : id;
	}

	/**
	 * Activate the tab with the given id, hide all others.
	 *
	 * @param {string} id Tab identifier (matches data-tab attribute).
	 */
	function activate(id) {
		id = resolveTabId(id);
		btns.forEach(function (b) {
			var active = b.dataset.tab === id;
			b.classList.toggle('active', active);
			b.setAttribute('aria-selected', active ? 'true' : 'false');
			// On phones the tabs are one scrolling row: keep the open one in view.
			if (active && b.parentNode.scrollWidth > b.parentNode.clientWidth) {
				b.parentNode.scrollLeft = b.offsetLeft - b.parentNode.offsetLeft - (b.parentNode.clientWidth - b.offsetWidth) / 2;
			}
		});
		panels.forEach(function (p) {
			p.classList.toggle('active', p.id === 'bepluspb-tab-' + id);
		});

		// Hide Save Settings bar on tabs that manage their own state.
		if (saveBar) {
			var panel = document.getElementById('bepluspb-tab-' + id);
			var ownState = noSaveBarTabs[id] || (panel && panel.getAttribute('data-no-save-bar'));
			saveBar.style.display = ownState ? 'none' : '';
		}

		try {
			sessionStorage.setItem('bepluspb_active_tab', id);
		} catch (e) { /* storage may be unavailable (private browsing) */ }
	}

	// Long settings tabs: a row of buttons that jump to each card.
	document.querySelectorAll('.bepluspb-settings-form > .bepluspb-tab-panel').forEach(function (panel) {
		var titles = panel.querySelectorAll('.bepluspb-card-header h2');
		if (titles.length < 4) { return; }
		var nav = document.createElement('nav');
		nav.className = 'bepluspb-jump-nav';
		nav.setAttribute('aria-label', (window.bepluspbAdmin && window.bepluspbAdmin.onThisPage) || 'On this page');
		titles.forEach(function (title) {
			var jump = document.createElement('button');
			jump.type = 'button';
			jump.className = 'bepluspb-jump-btn';
			jump.textContent = title.textContent.trim();
			jump.addEventListener('click', function () {
				title.closest('.bepluspb-card').scrollIntoView();
				title.setAttribute('tabindex', '-1');
				title.focus({ preventScroll: true });
			});
			nav.appendChild(jump);
		});
		panel.insertBefore(nav, panel.firstChild);
	});

	// Bind click handlers.
	btns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			activate(btn.dataset.tab);
		});
	});

	// Switch tabs when a Status-tab recommendation link or the Object Cache
	// dashboard "Review Object Cache settings" link is clicked
	// (href="#bepluspb-tab-foo"). Both classes share this one handler and
	// the same resolveTabId + activate + preventDefault + scrollTo logic
	// — do not duplicate this logic in a second handler.
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.bepluspb-rec-link, a.bepluspb-object-cache-settings-link');
		if (!a) { return; }
		var href = a.getAttribute('href') || '';
		var hashIdx = href.indexOf('#bepluspb-tab-');
		if (hashIdx === -1) { return; }
		var tabId = resolveTabId(href.substring(hashIdx + '#bepluspb-tab-'.length));
		if (document.getElementById('bepluspb-tab-' + tabId)) {
			e.preventDefault();
			activate(tabId);
			window.scrollTo({ top: 0, behavior: 'smooth' });
		}
	});

	// Switch tabs on direct #bepluspb-tab-foo deep-links / bookmarks,
	// including legacy fonts/cdn/exclusions hashes aliased to 'advanced'.
	if (window.location.hash.indexOf('#bepluspb-tab-') === 0) {
		var hashTabId = resolveTabId(window.location.hash.substring('#bepluspb-tab-'.length));
		if (document.getElementById('bepluspb-tab-' + hashTabId)) {
			activate(hashTabId);
		}
	}

	// Restore the last-active tab from sessionStorage, defaulting to the
	// first tab (Dashboard) when nothing is stored or the stored value no
	// longer refers to an existing panel. Legacy fonts/cdn/exclusions
	// values previously stored are aliased to 'advanced'.
	var saved;
	try { saved = sessionStorage.getItem('bepluspb_active_tab'); } catch (e) {}
	saved = saved ? resolveTabId(saved) : saved;

	// Deep-link to a section inside a tab panel (e.g. the admin bar's
	// "Purge ALL Cache" link -> #bepluspb-cache-actions): open the panel that
	// contains it instead of the last-used tab, then scroll to it.
	var anchorTarget = null;
	var anchorPanelId = '';
	var rawHash = window.location.hash;
	if (rawHash && rawHash.indexOf('#bepluspb-tab-') !== 0 && /^#bepluspb-[a-z0-9_-]+$/i.test(rawHash)) {
		anchorTarget = document.getElementById(rawHash.substring(1));
		var anchorPanel = anchorTarget && anchorTarget.closest ? anchorTarget.closest('[id^="bepluspb-tab-"]') : null;
		if (anchorPanel) { anchorPanelId = anchorPanel.id.substring('bepluspb-tab-'.length); }
	}

	if (window.location.hash.indexOf('#bepluspb-tab-') === 0) {
		// Hash already handled activation above; don't override it here.
	} else if (anchorPanelId) {
		activate(anchorPanelId);
		anchorTarget.scrollIntoView();
	} else if (saved && document.getElementById('bepluspb-tab-' + saved)) {
		activate(saved);
	} else if (btns.length) {
		activate(btns[0].dataset.tab);
	}

	// -------------------------------------------------------------------------
	// Delay JS sub-options visibility
	// -------------------------------------------------------------------------

	var jsDelayCheckbox  = document.getElementById('bepluspb_js_delay');
	var delayModeRow     = document.getElementById('bepluspb-delay-mode-row');
	var rdelayRow        = document.getElementById('bepluspb-rdelay-row');

	function toggleDelaySubRows() {
		var show = jsDelayCheckbox && jsDelayCheckbox.checked;
		if (delayModeRow) { delayModeRow.style.display = show ? '' : 'none'; }
		if (rdelayRow)    { rdelayRow.style.display    = show ? '' : 'none'; }
	}

	if (jsDelayCheckbox) {
		jsDelayCheckbox.addEventListener('change', toggleDelaySubRows);
	}

	// Release-delay presets: the select fills the number field; "Custom" shows it.
	var rdelayPreset = document.getElementById('bepluspb_js_delay_rdelay_preset');
	var rdelayInput  = document.getElementById('bepluspb_js_delay_rdelay');

	function syncRdelayPreset() {
		if (!rdelayPreset || !rdelayInput) { return; }
		if (rdelayPreset.value !== 'custom') { rdelayInput.value = rdelayPreset.value; }
		rdelayInput.style.display = rdelayPreset.value === 'custom' ? '' : 'none';
	}

	if (rdelayPreset && rdelayInput) {
		rdelayPreset.addEventListener('change', syncRdelayPreset);
		rdelayInput.style.display = rdelayPreset.value === 'custom' ? '' : 'none';
	}

	// Confirm destructive purge forms and prevent accidental double submission.
	document.querySelectorAll('form.bepluspb-purge-form').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			var message = form.getAttribute('data-confirm');
			if (message && !window.confirm(message)) { event.preventDefault(); return; }
			var button = form.querySelector('button[type="submit"]');
			if (button && button.disabled) { event.preventDefault(); return; }
			if (button) { button.disabled = true; button.setAttribute('aria-disabled', 'true'); }
		});
	});

	// -------------------------------------------------------------------------
	// Master cache toggle — AJAX save
	// -------------------------------------------------------------------------

	var toggle  = document.getElementById('bepluspb-cache-enabled-toggle');
	var status  = document.getElementById('bepluspb-toggle-status');
	var notice  = document.getElementById('bepluspb-cache-disabled-notice');
	var clearBtn = document.getElementById('bepluspb-clear-cache-btn');

	if (toggle && typeof bepluspbAdmin !== 'undefined') {
		toggle.addEventListener('change', function () {
			var enabled = toggle.checked ? 1 : 0;

			// Optimistic UI update.
			updateToggleUI(enabled);

			// Send to server.
			var data = new FormData();
			data.append('action',  'bepluspb_toggle_cache');
			data.append('nonce',   bepluspbAdmin.toggleNonce);
			data.append('enabled', enabled);

			fetch(bepluspbAdmin.ajaxUrl, { method: 'POST', body: data })
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (!json.success) {
						// Revert on failure.
						updateToggleUI(enabled ? 0 : 1);
						toggle.checked = !toggle.checked;
					}
				})
				.catch(function () {
					// Revert on network error.
					updateToggleUI(enabled ? 0 : 1);
					toggle.checked = !toggle.checked;
				});
		});
	}

	// -------------------------------------------------------------------------
	// Recommended Settings: a switch on each row of "Exact changes before save", saved by AJAX
	// -------------------------------------------------------------------------

	var recSwitches = document.querySelectorAll('.bepluspb-rec-switch');

	// Hide the "greyed out until the script has loaded" hint once the script is running.
	if (recSwitches.length && typeof bepluspbAdmin !== 'undefined') {
		Array.prototype.forEach.call(document.querySelectorAll('.bepluspb-rec-js-note'), function (n) { n.style.display = 'none'; });
	}

	function recSetState(option, on) {
		var i18n  = (typeof bepluspbAdmin !== 'undefined') ? bepluspbAdmin : {};
		var cell  = document.querySelector('[data-current-for="' + option + '"]');
		var row   = document.querySelector('tr[data-option="' + option + '"]');
		if (cell) {
			cell.textContent = on ? (i18n.recActive || 'Active') : (i18n.recInactive || 'Inactive');
		}
		if (row) {
			// The row is "done" once the setting matches what the plan recommends.
			var wanted = row.getAttribute('data-recommended') === '1';
			row.classList.toggle('bepluspb-rec-row--done', on === wanted);
		}
	}

	function recSay(option, text, bad) {
		var msg = document.querySelector('[data-msg-for="' + option + '"]');
		if (msg) {
			msg.textContent = text;
			msg.style.color = bad ? '#b32d2e' : '';
		}
	}

	Array.prototype.forEach.call(recSwitches, function (input) {
		// The switches are rendered disabled: they only work once this handler is attached, so a stale or
		// missing script can never leave a switch that looks usable but saves nothing.
		if (typeof bepluspbAdmin !== 'undefined') { input.disabled = false; }
		input.addEventListener('change', function () {
			if (typeof bepluspbAdmin === 'undefined') { return; }
			var option  = input.getAttribute('data-option');
			var enabled = input.checked ? 1 : 0;
			var revert  = function (text) {
				input.checked = !input.checked;
				recSetState(option, input.checked);
				recSay(option, text || bepluspbAdmin.recError || 'Could not save this change.', true);
				input.disabled = false;
			};

			input.disabled = true;
			recSetState(option, !!enabled);
			recSay(option, bepluspbAdmin.recSaving || 'Saving…', false);

			var data = new FormData();
			data.append('action',  'bepluspb_toggle_recommended');
			data.append('nonce',   bepluspbAdmin.recToggleNonce);
			data.append('option',  option);
			data.append('enabled', enabled);

			fetch(bepluspbAdmin.ajaxUrl, { method: 'POST', body: data })
				.then(function (r) { return r.json().catch(function () { return { success: false }; }); })
				.then(function (json) {
					if (json && json.success) {
						input.disabled = false;
						recSay(option, bepluspbAdmin.recSaved || 'Saved.', false);
					} else {
						revert(json && json.data && json.data.message ? String(json.data.message) : '');
					}
				})
				.catch(function () { revert(''); });
		});
	});

	/**
	 * Update the toggle label, warning notice, and clear button to reflect state.
	 *
	 * Uses server-side translated strings from bepluspbAdmin (wp_localize_script)
	 * so the labels appear in the site's configured language.
	 *
	 * @param {number} enabled 1 = on, 0 = off.
	 */
	function updateToggleUI(enabled) {
		var i18n = (typeof bepluspbAdmin !== 'undefined') ? bepluspbAdmin : {};

		if (status) {
			if (enabled) {
				status.textContent = i18n.labelEnabled  || 'Enabled';
				status.className = 'bepluspb-toggle-status bepluspb-toggle-status--on';
			} else {
				status.textContent = i18n.labelDisabled || 'Disabled';
				status.className = 'bepluspb-toggle-status bepluspb-toggle-status--off';
			}
		}

		if (notice) {
			if (enabled) {
				notice.style.display = 'none';
				notice.innerHTML = '';
			} else {
				var msg = i18n.noticeDisabled || 'All performance optimizations are currently disabled. Your site is running without any caching, minification, lazy loading, or cleanup features.';
				notice.style.display = '';
				while ( notice.firstChild ) { notice.removeChild( notice.firstChild ); }
				var p = document.createElement( 'p' );
				p.textContent = '⚠ ' + msg;
				notice.appendChild( p );
			}
		}

		if (clearBtn) {
			if (enabled) {
				clearBtn.removeAttribute('aria-disabled');
				clearBtn.removeAttribute('tabindex');
				clearBtn.classList.remove('bepluspb-clear-btn--empty');
			} else {
				clearBtn.setAttribute('aria-disabled', 'true');
				clearBtn.setAttribute('tabindex', '-1');
				clearBtn.classList.add('bepluspb-clear-btn--empty');
			}
		}
	}


	// -------------------------------------------------------------------------
	// Predictive Navigation — progressive dependent state
	// -------------------------------------------------------------------------

	var predictiveToggle   = document.getElementById('bepluspb-predictive-enabled');
	var predictiveControls = document.querySelector('[data-predictive-controls]');
	var predictiveStatus   = document.getElementById('bepluspb-predictive-status');
	var predictiveHero     = document.querySelector('.bepluspb-predictive-hero');

	function updatePredictiveUI() {
		if (!predictiveToggle || !predictiveControls) { return; }
		var enabled = predictiveToggle.checked && !predictiveToggle.disabled;
		predictiveControls.setAttribute('aria-disabled', enabled ? 'false' : 'true');
		// Keep values submittable while visually de-emphasising dependent fields.
		// Native controls remain keyboard reachable so turning the feature off
		// never silently clears a saved mode or exclusion list.
		if (predictiveStatus) {
			predictiveStatus.textContent = enabled ? 'Enabled' : 'Disabled';
		}
		if (predictiveHero) {
			predictiveHero.classList.toggle('is-enabled', enabled);
			predictiveHero.classList.toggle('is-disabled', !enabled);
		}
	}

	if (predictiveToggle) {
		predictiveToggle.addEventListener('change', updatePredictiveUI);
		updatePredictiveUI();
	}


	// -------------------------------------------------------------------------
	// Object Cache — driver toggle (show/hide Redis-only rows)
	// -------------------------------------------------------------------------

	var ocDriverSelect   = document.getElementById('bepluspb_object_cache_driver');
	var ocPasswordRow    = document.getElementById('bepluspb-oc-password-row');
	var ocDbRow          = document.getElementById('bepluspb-oc-db-row');

	function toggleOcRedisRows() {
		var isRedis = ocDriverSelect && ocDriverSelect.value === 'redis';
		if (ocPasswordRow) { ocPasswordRow.style.display = isRedis ? '' : 'none'; }
		if (ocDbRow)       { ocDbRow.style.display       = isRedis ? '' : 'none'; }
	}

	if (ocDriverSelect) {
		ocDriverSelect.addEventListener('change', toggleOcRedisRows);
	}

	// -------------------------------------------------------------------------
	// Object Cache — Test Connection AJAX
	// -------------------------------------------------------------------------

	var ocTestBtn    = document.getElementById('bepluspb-oc-test-btn');
	var ocTestResult = document.getElementById('bepluspb-oc-test-result');

	if (ocTestBtn && typeof bepluspbAdmin !== 'undefined') {
		ocTestBtn.addEventListener('click', function () {
			var i18n = bepluspbAdmin;

			ocTestBtn.disabled    = true;
			ocTestBtn.textContent = i18n.testingOc || 'Testing…';
			if (ocTestResult) {
				ocTestResult.style.display = 'none';
				ocTestResult.textContent   = '';
			}

			var hostEl   = document.getElementById('bepluspb_object_cache_host');
			var portEl   = document.getElementById('bepluspb_object_cache_port');
			var pwEl     = document.getElementById('bepluspb_object_cache_password');
			var dbEl     = document.getElementById('bepluspb_object_cache_db');
			var driverEl = document.getElementById('bepluspb_object_cache_driver');

			var data = new FormData();
			data.append('action',   'bepluspb_test_oc_connection');
			data.append('nonce',    i18n.testOcNonce);
			data.append('driver',   driverEl  ? driverEl.value  : 'redis');
			data.append('host',     hostEl    ? hostEl.value     : '127.0.0.1');
			data.append('port',     portEl    ? portEl.value     : '6379');
			data.append('password', pwEl      ? pwEl.value       : '');
			data.append('db',       dbEl      ? dbEl.value       : '0');

			fetch(i18n.ajaxUrl, { method: 'POST', body: data })
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (ocTestResult) {
						var ok  = json.success;
						var msg = ok
							? (json.data && json.data.message ? json.data.message : 'Connected.')
							: (json.data && json.data.message ? json.data.message : 'Connection failed.');
						ocTestResult.textContent   = msg;
						ocTestResult.className     = 'bepluspb-status-badge ' + (ok ? 'bepluspb-status-ok' : 'bepluspb-status-error');
						ocTestResult.style.display = 'inline-block';
					}
				})
				.catch(function () {
					if (ocTestResult) {
						ocTestResult.textContent   = 'Request failed. Check your browser console.';
						ocTestResult.className     = 'bepluspb-status-badge bepluspb-status-error';
						ocTestResult.style.display = 'inline-block';
					}
				})
				.finally(function () {
					ocTestBtn.disabled    = false;
					ocTestBtn.textContent = 'Test Connection';
				});
		});
	}

	// Recommended Settings v2 destructive/save confirmation.
	document.querySelectorAll('[data-recommendation-confirm]').forEach(function (button) {
		button.addEventListener('click', function (event) {
			if (!window.confirm(button.getAttribute('data-recommendation-confirm'))) { event.preventDefault(); }
		});
	});

	// Dependent options: a row with data-bpb-requires="<checkbox id>" is dimmed (and explained) while that
	// checkbox is off. The inputs stay enabled on purpose: a disabled field is not submitted, so saving
	// would silently reset the stored value. data-bpb-conflict="idA,idB" shows its element while both are on.
	(function () {
		var rows      = document.querySelectorAll('[data-bpb-requires]');
		var conflicts = document.querySelectorAll('[data-bpb-conflict]');
		if (!rows.length && !conflicts.length) { return; }
		function on(id) { var el = document.getElementById(id); return !!(el && el.checked); }
		function refresh() {
			rows.forEach(function (row) {
				var off  = !on(row.getAttribute('data-bpb-requires'));
				var hint = row.querySelector('.bepluspb-dep-hint');
				row.classList.toggle('bepluspb-dep-off', off);
				if (off && !hint && row.getAttribute('data-bpb-hint')) {
					hint = document.createElement('p');
					hint.className   = 'bepluspb-dep-hint';
					hint.textContent = row.getAttribute('data-bpb-hint');
					var field = row.querySelector('.bepluspb-form-row-field') || row;
					field.insertBefore(hint, field.firstChild);
				}
				if (hint) { hint.hidden = !off; }
			});
			conflicts.forEach(function (el) {
				el.hidden = !el.getAttribute('data-bpb-conflict').split(',').every(on);
			});
		}
		var ids = {};
		rows.forEach(function (r) { ids[r.getAttribute('data-bpb-requires')] = 1; });
		conflicts.forEach(function (c) { c.getAttribute('data-bpb-conflict').split(',').forEach(function (i) { ids[i] = 1; }); });
		Object.keys(ids).forEach(function (id) {
			var el = document.getElementById(id);
			if (el) { el.addEventListener('change', refresh); }
		});
		refresh();
	})();

})();
