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
	var menu    = document.querySelector('.bepluspb-tabs-nav');
	var menuToggle  = menu && menu.querySelector('.bepluspb-menu-toggle');
	var menuCurrent = menu && menu.querySelector('.bepluspb-menu-current');

	/** Small screens only: the menu is a list behind one button that names the open page. */
	function openMenu(open) {
		if (!menuToggle) { return; }
		menu.classList.toggle('is-open', open);
		menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	if (menuToggle) {
		menuToggle.addEventListener('click', function () { openMenu(!menu.classList.contains('is-open')); });
		menu.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && menu.classList.contains('is-open')) { openMenu(false); menuToggle.focus(); }
		});
	}

	// -------------------------------------------------------------------------
	// Notices of WordPress and other plugins: one line, opened on demand
	// -------------------------------------------------------------------------

	// WordPress moves every notice behind .wp-header-end, so that marker goes into the box. Our own notices
	// (class bepluspb-notice, add-ons too) and "Settings saved" come out again. Nothing is removed.
	(function () {
		var marker = document.querySelector('.bepluspb-main > .wp-header-end');
		var text   = window.bepluspbAdmin || {};
		if (!marker || !text.otherNotice || !window.MutationObserver) { return; }

		var box   = document.createElement('details');
		var line  = document.createElement('summary');
		var count = document.createElement('span');
		var error = document.createElement('span');
		box.className     = 'bepluspb-others';
		box.hidden        = true;
		error.className   = 'bepluspb-others-error';
		error.textContent = text.otherError;
		line.appendChild(count);
		line.appendChild(document.createTextNode(' '));
		line.appendChild(error);
		box.appendChild(line);
		marker.parentNode.insertBefore(box, marker);
		box.appendChild(marker);

		function refresh() {
			var shown = 0;
			var bad   = false;
			Array.prototype.slice.call(box.children).forEach(function (el) {
				if (el === line || el === marker) { return; }
				if (el.matches('.bepluspb-notice, .settings-error')) {
					box.parentNode.insertBefore(el, box);
				} else if (el.matches('.notice, .updated, .error') && getComputedStyle(el).display !== 'none') {
					shown++;
					bad = bad || el.matches('.notice-error, .error');
				}
			});
			var label = shown === 1 ? text.otherNotice : text.otherNotices.replace('%d', shown);
			if (count.textContent !== label) { count.textContent = label; }
			error.hidden = !bad;
			box.hidden   = !shown;
		}

		// Notices arrive when WordPress moves them, and go when they are dismissed.
		new MutationObserver(refresh).observe(box, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
	}());

	// Links, bookmarks and stored values made for older versions: the "Cache Files" and "Advanced" tabs were split
	// into one page per topic.
	var tabIdAliases = { cache_files: 'page_cache', advanced: 'exclusions' };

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
		// A panel attached to another page (data-attach) is shown below it.
		var target = document.getElementById('bepluspb-tab-' + id);
		var host   = target && target.getAttribute('data-attach');
		if (host && document.getElementById('bepluspb-tab-' + host)) { id = host; }
		btns.forEach(function (b) {
			var active = b.dataset.tab === id;
			b.classList.toggle('active', active);
			if (active) { b.setAttribute('aria-current', 'page'); } else { b.removeAttribute('aria-current'); }
			if (active && menuCurrent) { menuCurrent.textContent = b.querySelector('.bepluspb-tab-name').textContent; }
		});
		panels.forEach(function (p) {
			p.classList.toggle('active', p.id === 'bepluspb-tab-' + id || p.getAttribute('data-attach') === id);
		});

		try {
			sessionStorage.setItem('bepluspb_active_tab', id);
		} catch (e) { /* storage may be unavailable (private browsing) */ }

		if (target && host) { target.scrollIntoView(); }
	}

	// Bind click handlers.
	btns.forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			if (e.ctrlKey || e.metaKey || e.shiftKey) { return; } // Open in a new tab or window, as with any link.
			e.preventDefault();
			activate(btn.dataset.tab);
			openMenu(false);
			if (!btn.getClientRects().length && menuToggle) { menuToggle.focus({ preventScroll: true }); } // The list just closed.
			window.scrollTo(0, 0);
			// Keep the address in step, so reload and bookmarks open this page.
			if (window.history && history.replaceState) { history.replaceState(null, '', '#bepluspb-tab-' + btn.dataset.tab); }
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
			if (!a.getClientRects().length) { // The link was on the page that just closed: keep the keyboard focus.
				var btn = document.getElementById('bepluspb-tab-btn-' + tabId);
				if (btn && !btn.getClientRects().length) { btn = menuToggle; }
				if (btn) { btn.focus({ preventScroll: true }); }
			}
			window.scrollTo({ top: 0, behavior: 'smooth' });
		}
	});

	// Switch tabs on direct #bepluspb-tab-foo deep-links / bookmarks,
	// including the ids of older versions.
	var hashOpened = false;
	function openHash() {
		if (window.location.hash.indexOf('#bepluspb-tab-') !== 0) { return; }
		var hashTabId = resolveTabId(window.location.hash.substring('#bepluspb-tab-'.length));
		if (document.getElementById('bepluspb-tab-' + hashTabId)) {
			hashOpened = true;
			activate(hashTabId);
		}
	}
	openHash();
	window.addEventListener('hashchange', openHash);

	// Restore the last-active tab from sessionStorage, defaulting to the
	// first tab (Dashboard) when nothing is stored or the stored value no
	// longer refers to an existing panel.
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

	if (hashOpened) {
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
	// Settings search: finds pages, cards and settings by the text printed on this screen, add-on pages included.
	// Nothing is sent to the server.
	// -------------------------------------------------------------------------

	(function () {
		var box    = document.getElementById('bepluspb-search');
		var input  = document.getElementById('bepluspb-search-input');
		var list   = document.getElementById('bepluspb-search-results');
		var status = document.getElementById('bepluspb-search-status');
		if (!box || !input || !list || !status) { return; }
		var i18n    = window.bepluspbAdmin || {};
		var MAX     = 12;
		var index   = null;
		var results = [];
		var current = -1;
		box.hidden = false;

		function clean(text) {
			text = String(text || '').toLowerCase();
			if (text.normalize) { text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
			return text.replace(/[\s\-_\/]+/g, ' ').trim();
		}

		// Text of an element without what the administrator typed into it.
		function textOf(el) {
			var copy = el.cloneNode(true);
			copy.querySelectorAll('textarea, script, style, .bepluspb-badge, .bepluspb-rec-count, .bepluspb-fold-used, .bepluspb-dep-hint').forEach(function (n) { n.remove(); });
			return copy.textContent.replace(/\s+/g, ' ').trim();
		}

		function buildIndex() {
			var pages = {};
			index = [];
			function add(el, panel, title, parts, weight) {
				if (title) { index.push({ el: el, panel: panel, title: title, where: parts[0], name: clean(title), text: clean(parts.join(' ') + ' ' + parts.body), weight: weight }); }
			}
			btns.forEach(function (b) {
				var id    = b.dataset.tab;
				var panel = document.getElementById('bepluspb-tab-' + id);
				var name  = b.querySelector('.bepluspb-tab-name');
				if (!panel || !name) { return; }
				pages[id] = name.textContent.trim();
				var intro = panel.querySelector('.bepluspb-page-title');
				var parts = [''];
				// A page of tables only (Database, System status) has no rows to find, so its whole text counts.
				parts.body = panel.querySelector('.bepluspb-form-row') ? (intro ? textOf(intro) : '') : textOf(panel);
				if (panel.querySelector('.bepluspb-reset-page')) { parts.body += ' reset'; }
				add(null, id, pages[id], parts, panel.querySelector('.bepluspb-form-row') ? 0 : 5);
			});
			panels.forEach(function (panel) {
				var id   = panel.id.substring('bepluspb-tab-'.length);
				var page = pages[id] || pages[panel.getAttribute('data-attach')];
				if (!page) { return; }
				panel.querySelectorAll('.bepluspb-card-header h2').forEach(function (h) {
					var parts = [page];
					parts.body = textOf(h.closest('.bepluspb-card-header')) + ' ' + (h.getAttribute('data-keywords') || '');
					add(h.closest('.bepluspb-card') || h, id, textOf(h), parts, 2);
				});
				panel.querySelectorAll('.bepluspb-form-row').forEach(function (row) {
					var label = row.querySelector('label');
					if (!label) { return; }
					var card  = row.closest('.bepluspb-card');
					var head  = card && card.querySelector('.bepluspb-card-header h2');
					var fold  = row.closest('.bepluspb-fold');
					var parts = [page];
					if (head && clean(textOf(head)) !== clean(page)) { parts.push(textOf(head)); }
					if (fold) { parts.push(textOf(fold.querySelector('summary'))); }
					parts.body = textOf(row) + ' ' + (label.getAttribute('data-keywords') || ''); // Names of older versions.
					add(row, id, textOf(label), parts, 1);
					index[index.length - 1].where = parts.slice(0, 2).join(' › ');
				});
			});
		}

		// Every word must be found; a match in the name comes before one in the description.
		function search(query) {
			var words = clean(query).split(' ').filter(Boolean);
			if (!words.length) { return []; }
			var phrase = words.join(' ');
			return index.map(function (item, order) {
				var inName = 0;
				var all = words.every(function (w) {
					if (item.name.indexOf(w) !== -1) { inName++; return true; }
					return item.text.indexOf(w) !== -1;
				});
				if (!all) { return null; }
				var score = item.name === phrase ? 0 : item.name.indexOf(phrase) === 0 ? 10 : inName === words.length ? 20 : inName ? 30 : 40;
				return { item: item, score: score + item.weight, order: order };
			}).filter(Boolean).sort(function (a, b) { return a.score - b.score || a.order - b.order; }).slice(0, MAX).map(function (r) { return r.item; });
		}

		function mark(n) {
			current = n;
			Array.prototype.forEach.call(list.children, function (li, i) {
				li.setAttribute('aria-selected', i === n ? 'true' : 'false');
				if (i === n) { li.scrollIntoView({ block: 'nearest' }); }
			});
			if (n >= 0) { input.setAttribute('aria-activedescendant', 'bepluspb-search-' + n); } else { input.removeAttribute('aria-activedescendant'); }
		}

		function close() {
			list.hidden = true;
			status.textContent = '';
			status.classList.remove('is-empty');
			input.setAttribute('aria-expanded', 'false');
			mark(-1);
		}

		function show() {
			if (!index) { buildIndex(); }
			results = search(input.value);
			list.textContent = '';
			results.forEach(function (item, i) {
				var li = document.createElement('li');
				var name = document.createElement('span');
				li.id = 'bepluspb-search-' + i;
				li.setAttribute('role', 'option');
				name.className = 'bepluspb-search-name';
				name.textContent = item.title;
				li.appendChild(name);
				if (item.where) {
					var where = document.createElement('span');
					where.className = 'bepluspb-search-where';
					where.textContent = item.where;
					li.appendChild(where);
				}
				li.addEventListener('mousedown', function (e) { e.preventDefault(); }); // Keep the focus until the click.
				li.addEventListener('click', function () { open(item); });
				list.appendChild(li);
			});
			if (!clean(input.value)) { close(); return; }
			list.hidden = !results.length;
			input.setAttribute('aria-expanded', results.length ? 'true' : 'false');
			status.classList.toggle('is-empty', !results.length);
			status.textContent = !results.length ? (i18n.searchNone || 'No setting found.') : results.length === 1 ? (i18n.searchOne || '1 result') : (i18n.searchMany || '%d results').replace('%d', results.length);
			mark(results.length ? 0 : -1);
		}

		function open(item) {
			input.value = '';
			close();
			activate(item.panel);
			if (window.history && history.replaceState) { history.replaceState(null, '', '#bepluspb-tab-' + item.panel); }
			var el = item.el;
			if (!el) {
				window.scrollTo(0, 0);
				var btn = document.getElementById('bepluspb-tab-btn-' + item.panel);
				if (btn && !btn.getClientRects().length) { btn = menuToggle; }
				if (btn) { btn.focus({ preventScroll: true }); }
				return;
			}
			for (var d = el.closest('details'); d; d = d.parentNode.closest('details')) { d.open = true; }
			// A setting can be hidden until another one is on: show the nearest visible thing above it.
			while (el && !el.getClientRects().length) { el = el.previousElementSibling || el.parentElement; }
			if (!el) { return; }
			el.scrollIntoView({ block: el.offsetHeight > window.innerHeight * 0.7 ? 'start' : 'center' });
			var field = el.classList.contains('bepluspb-form-row') && el.querySelector('input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), button:not(:disabled)');
			if (field) { field.focus({ preventScroll: true }); } else { el.setAttribute('tabindex', '-1'); el.focus({ preventScroll: true }); }
			document.querySelectorAll('.bepluspb-found').forEach(function (n) { n.classList.remove('bepluspb-found'); });
			el.classList.add('bepluspb-found');
			window.setTimeout(function () { el.classList.remove('bepluspb-found'); }, 2500);
		}

		input.addEventListener('focus', function () { index = null; if (input.value) { show(); } });
		input.addEventListener('input', show);
		input.addEventListener('blur', close);
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { input.value = ''; close(); return; }
			if (e.key === 'Enter') {
				e.preventDefault();
				if (!e.isComposing && results[current]) { open(results[current]); }
				return;
			}
			if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !list.hidden) {
				e.preventDefault();
				mark((current + (e.key === 'ArrowDown' ? 1 : -1) + results.length) % results.length);
			}
		});
	}());

	// -------------------------------------------------------------------------
	// Unsaved changes: the save bar, Discard, and the "In use" mark on collapsed sections
	// -------------------------------------------------------------------------

	var form      = document.getElementById('bepluspb-settings-form');
	var saveBar   = document.getElementById('bepluspb-save-bar');
	var saveCount = document.getElementById('bepluspb-save-count');
	var safeBox   = document.getElementById('bepluspb_safe_mode_admins_only');
	var optionKey = (window.bepluspbAdmin && window.bepluspbAdmin.optionsKey) || 'bepluspb_settings';
	var leaving   = false;

	// Compared with the values the page was loaded with, so a value typed back is no change.
	function fieldChanged(el) {
		if (el.disabled || el === safeBox || !el.name || el.name.indexOf(optionKey + '[') !== 0 || el.type === 'hidden') { return false; }
		if (el.type === 'checkbox' || el.type === 'radio') { return el.checked !== el.defaultChecked; }
		if (el.options) {
			var stored = 0;
			for (var i = 0; i < el.options.length; i++) { if (el.options[i].defaultSelected) { stored = i; } }
			return el.selectedIndex !== stored;
		}
		return el.value !== el.defaultValue;
	}

	function countChanges() {
		var names = {};
		if (form) {
			Array.prototype.forEach.call(form.elements, function (el) { if (fieldChanged(el)) { names[el.name] = 1; } });
		}
		return Object.keys(names).length;
	}

	function refreshSaveBar() {
		if (!saveBar) { return; }
		var count = countChanges();
		var i18n  = window.bepluspbAdmin || {};
		saveBar.hidden = !count;
		if (count && saveCount) {
			saveCount.textContent = count === 1 ? (i18n.oneChange || '1 change not saved') : (i18n.manyChanges || '%d changes not saved').replace('%d', count);
		}
	}

	function markUsedSections() {
		// The object cache groups are never empty, so the mark would say nothing there.
		document.querySelectorAll('.bepluspb-settings-form .bepluspb-fold:not(#bepluspb-oc-advanced)').forEach(function (fold) {
			var used = Array.prototype.some.call(fold.querySelectorAll('textarea, input[type="checkbox"]'), function (el) {
				return el.type === 'checkbox' ? el.checked : el.value.trim() !== '';
			});
			var mark = fold.querySelector('.bepluspb-fold-used');
			if (mark) { mark.hidden = !used; }
		});
	}

	window.bepluspbUnsaved = function () { return countChanges() > 0; };

	if (form) {
		var refreshSoon = function () { window.setTimeout(function () { refreshSaveBar(); markUsedSections(); }, 0); };
		form.addEventListener('input', refreshSoon);
		form.addEventListener('change', refreshSoon);
		form.addEventListener('click', refreshSoon); // Buttons that tick several boxes at once.
		form.addEventListener('submit', function () { leaving = true; });
		window.addEventListener('beforeunload', function (event) {
			if (!leaving && countChanges()) { event.preventDefault(); event.returnValue = ''; }
		});
		// A field the browser refuses may be on another page or in a collapsed section: open it, or the message is lost.
		form.addEventListener('invalid', function (event) {
			var panel = event.target.closest('.bepluspb-tab-panel');
			for (var box = event.target.closest('details'); box; box = box.parentNode.closest('details')) { box.open = true; }
			if (panel) { activate(panel.id.substring('bepluspb-tab-'.length)); }
		}, true);
		refreshSoon();
	}

	var discard = document.getElementById('bepluspb-discard');
	if (discard && form) {
		discard.addEventListener('click', function () {
			form.reset();
			// Let every dependent row follow, then undo what those handlers filled in themselves.
			Array.prototype.forEach.call(form.elements, function (el) {
				if (el !== safeBox && (el.type === 'checkbox' || el.options)) { el.dispatchEvent(new Event('change')); }
			});
			form.reset();
			refreshSaveBar();
			markUsedSections();
		});
	}

	/** A setting was just saved by its own request: the settings form must not send the old value later. */
	function storeInForm(option, on) {
		var el = form && form.elements[optionKey + '[' + option + ']'];
		if (el && el.type === 'checkbox') {
			el.checked = el.defaultChecked = on;
			el.dispatchEvent(new Event('change', { bubbles: true }));
		}
	}

	// Safe testing: saved at once.
	var safeBanner = document.getElementById('bepluspb-safe-banner');
	if (safeBox && typeof bepluspbAdmin !== 'undefined') {
		safeBox.addEventListener('change', function () {
			var on   = safeBox.checked;
			var data = new FormData();
			data.append('action',  'bepluspb_toggle_safe_mode');
			data.append('nonce',   bepluspbAdmin.safeNonce);
			data.append('enabled', on ? 1 : 0);
			if (safeBanner) { safeBanner.hidden = !on; }
			var undo = function () {
				safeBox.checked = !on;
				if (safeBanner) { safeBanner.hidden = on; }
				window.alert(bepluspbAdmin.recError || 'Could not save this change.');
			};
			fetch(bepluspbAdmin.ajaxUrl, { method: 'POST', body: data })
				.then(function (r) { return r.json(); })
				.then(function (json) { if (json.success) { safeBox.defaultChecked = on; refreshScore(false); } else { undo(); } })
				.catch(undo);
		});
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
		// The release timing only exists in Advanced mode.
		var advanced = document.querySelector('#bepluspb-delay-mode-row input[value="advanced"]');
		if (rdelayRow) { rdelayRow.style.display = show && advanced && advanced.checked ? '' : 'none'; }
	}

	if (jsDelayCheckbox) {
		jsDelayCheckbox.addEventListener('change', toggleDelaySubRows);
		if (delayModeRow) { delayModeRow.addEventListener('change', toggleDelaySubRows); }
	}

	// "Never delay": how many are ticked in each list.
	document.querySelectorAll('.bepluspb-pick').forEach(function (box) {
		var count = box.querySelector('.bepluspb-pick-count');
		function show() {
			var ticked = box.querySelectorAll('input:checked').length;
			count.textContent = ticked ? '(' + ticked + ')' : '';
		}
		box.addEventListener('change', show);
		show();
	});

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

	// -------------------------------------------------------------------------
	// Defaults per page, export and import. All of them only read or fill in the settings form: the administrator
	// looks at the result and saves (or discards) it, and the server sanitizes it like any other change.
	// -------------------------------------------------------------------------

	(function () {
		var i18n = window.bepluspbAdmin;
		if (!form || !i18n || !i18n.defaults) { return; }
		var MARK   = 'beplus-performance-booster';
		var FORMAT = 1;
		// Belongs to one site: secrets, servers and addresses. Neither exported nor imported.
		var ONE_SITE = /^(safe_mode_admins_only|cloudflare_.*|object_cache_.*|cdn_enabled|cdn_url|priority_images|font_preload)$/;
		// Never emptied by "defaults": the administrator would have to look the secret up again.
		var SECRETS = /^(cloudflare_api_token|object_cache_password)$/;

		// "bepluspb_settings[a][b]" => "a.b"
		function nameOf(el) {
			if (!el.name || el.type === 'hidden' || el.name.indexOf(optionKey + '[') !== 0) { return ''; }
			return el.name.slice(optionKey.length + 1, -1).split('][').join('.');
		}
		function fields(root) {
			return Array.prototype.filter.call(form.elements, function (el) { return nameOf(el) && root.contains(el); });
		}
		function isTick(el) { return el.type === 'checkbox'; }

		/** Put a value into a field. Returns null when the field cannot take it, else whether something changed. */
		function put(el, value) {
			if (el.disabled || value === null || typeof value === 'object') { return null; }
			value = value === true ? '1' : value === false ? '0' : String(value);
			var old;
			if (isTick(el)) {
				if (value !== '1' && value !== '0' && value !== '') { return null; }
				old = el.checked;
				el.checked = value === '1';
				return old !== el.checked;
			}
			if (el.type === 'radio') {
				if (el.value !== value) { return false; }
				old = el.checked;
				el.checked = true;
				return !old;
			}
			if (el.options && !Array.prototype.some.call(el.options, function (o) { return o.value === value; })) { return null; }
			old = el.value;
			el.value = value;
			if (el.type === 'number' && (el.value === '' || !el.checkValidity())) { el.value = old; return null; }
			return old !== el.value;
		}

		/** Let the rows that depend on a changed field follow, and the save bar count. */
		function follow(changed) {
			changed.forEach(function (el) { el.dispatchEvent(new Event('change', { bubbles: true })); });
			if (rdelayPreset && rdelayInput) {
				var known = Array.prototype.some.call(rdelayPreset.options, function (o) { return o.value === rdelayInput.value; });
				rdelayPreset.value = known ? rdelayInput.value : 'custom';
				rdelayInput.style.display = known ? 'none' : '';
			}
			refreshSaveBar();
			markUsedSections();
		}

		// --- Defaults of one page ---
		panels.forEach(function (panel) {
			if (!form.contains(panel) || !fields(panel).length) { return; }
			var row  = document.createElement('div');
			var btn  = document.createElement('button');
			var said = document.createElement('span');
			row.className   = 'bepluspb-reset-page';
			btn.type        = 'button';
			btn.className   = 'bepluspb-link-button';
			btn.textContent = i18n.resetPage;
			said.setAttribute('role', 'status');
			row.appendChild(btn);
			row.appendChild(said);
			panel.appendChild(row);
			btn.addEventListener('click', function () {
				var changed = fields(panel).filter(function (el) {
					var name = nameOf(el);
					var key  = name.split('.')[0];
					if (SECRETS.test(key) || !Object.prototype.hasOwnProperty.call(i18n.defaults, key)) { return false; }
					// Lists (rules per page type, skipped rules) are empty by default.
					return put(el, name === key ? i18n.defaults[key] : isTick(el) ? '0' : '') === true;
				});
				follow(changed);
				said.textContent = changed.length ? i18n.resetDone.replace('%d', changed.length) : i18n.resetNone;
			});
		});

		// --- Export: the saved values, not what was typed and not saved yet ---
		function savedValue(el) {
			if (isTick(el)) { return el.defaultChecked ? 1 : 0; }
			if (el.options) {
				var stored = Array.prototype.filter.call(el.options, function (o) { return o.defaultSelected; }).pop() || el.options[0];
				return stored ? stored.value : '';
			}
			return el.defaultValue;
		}
		var exportBtn = document.getElementById('bepluspb-export');
		var importBox = document.getElementById('bepluspb-import');
		var said      = document.getElementById('bepluspb-transfer-status');
		if (!exportBtn || !importBox || !said) { return; }

		exportBtn.addEventListener('click', function () {
			var settings = {};
			fields(form).forEach(function (el) {
				var name = nameOf(el);
				if (ONE_SITE.test(name.split('.')[0]) || el.type === 'password') { return; }
				if (el.type === 'radio') { if (el.defaultChecked) { settings[name] = el.value; } return; }
				settings[name] = savedValue(el);
			});
			var text = JSON.stringify({ plugin: MARK, format: FORMAT, version: i18n.version, settings: settings }, null, 2);
			var link = document.createElement('a');
			link.href     = URL.createObjectURL(new Blob([text], { type: 'application/json' }));
			link.download = 'beplus-performance-settings.json';
			document.body.appendChild(link);
			link.click();
			link.remove();
			window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
		});

		// --- Import: fill the form in ---
		var result = document.getElementById('bepluspb-import-result');
		var list   = document.getElementById('bepluspb-import-list');

		/** The name a field has on its page. */
		function labelOf(el, name) {
			var row    = el && el.type === 'radio' && el.closest('.bepluspb-form-row'); // A radio's own label names the choice.
			var labels = el ? (row && row.querySelectorAll('.bepluspb-form-row-label label')) || el.labels || [] : [];
			var text   = Array.prototype.map.call(labels, function (l) { return l.textContent.replace(/\s+/g, ' ').trim(); }).filter(Boolean)[0];
			return text || (el && el.getAttribute('aria-label')) || name.split('.')[0].slice(0, 40);
		}

		/** Show the result next to the file field: is-ok, is-warn (not saved yet) or is-bad. No type clears it. */
		function say(type, fileName, lines) {
			result.className = 'bepluspb-import-result' + (type ? ' is-' + type : '');
			list.textContent = '';
			said.textContent = '';
			(lines || []).filter(Boolean).forEach(function (line, i) {
				var p = document.createElement('p');
				if (!i) {
					var name = document.createElement('bdi');
					name.textContent = fileName;
					p.appendChild(name);
				}
				p.appendChild(document.createTextNode(line));
				said.appendChild(p);
			});
			if (type) { result.scrollIntoView({ block: 'nearest' }); }
		}

		/** What the file changed, page by page. */
		function listChanges(changes) {
			var pages = {};
			changes.forEach(function (el) {
				var id = el.closest('.bepluspb-tab-panel').id;
				if (!pages[id]) {
					var li   = document.createElement('li');
					var link = document.createElement('a');
					link.className   = 'bepluspb-rec-link';
					link.href        = '#' + id;
					link.textContent = document.querySelector('#bepluspb-tab-btn-' + id.substring('bepluspb-tab-'.length) + ' .bepluspb-tab-name').textContent;
					li.appendChild(link);
					list.appendChild(li);
					pages[id] = { li: li, names: [] };
				}
				var text = labelOf(el, nameOf(el));
				if (pages[id].names.indexOf(text) < 0) { pages[id].names.push(text); }
			});
			Object.keys(pages).forEach(function (id) {
				var span = document.createElement('span');
				span.textContent = pages[id].names.join(', ');
				pages[id].li.appendChild(span);
			});
		}

		function fill(text, fileName) {
			var file = null;
			try { file = JSON.parse(text); } catch (e) { file = null; }
			if (!file || file.plugin !== MARK || !file.settings || typeof file.settings !== 'object' || Array.isArray(file.settings)) { say('bad', fileName, [i18n.importBad]); return; }
			if (!(file.format <= FORMAT)) { say('bad', fileName, [i18n.importNewer]); return; }
			var changed = [];
			var done    = {};
			fields(form).forEach(function (el) {
				var name = nameOf(el);
				if (ONE_SITE.test(name.split('.')[0]) || el.type === 'password' || !Object.prototype.hasOwnProperty.call(file.settings, name)) { return; }
				var result = put(el, file.settings[name]);
				if (el.type === 'radio' ? el.checked && el.value === String(file.settings[name]) : result !== null) { done[name] = 1; }
				if (result === true) { changed.push(el); }
			});
			follow(changed);
			// Name what this site could not take (no .htaccess, no WooCommerce...); an empty value is no loss.
			var left = [];
			Object.keys(file.settings).forEach(function (name) {
				var value = file.settings[name];
				if (done[name] || !value || value === '0') { return; }
				var el   = fields(form).filter(function (f) { return nameOf(f) === name; })[0];
				if (el && isTick(el) && el.checked) { return; } // Locked, but already on.
				var text = labelOf(el, name);
				if (left.indexOf(text) < 0) { left.push(text); }
			});
			// Compared with what is saved, not with the form: a file chosen twice is still not saved.
			var seen    = {};
			var pending = fields(form).filter(function (el) {
				var name = nameOf(el);
				if (!done[name] || seen[name] || !fieldChanged(el)) { return false; }
				seen[name] = 1;
				return true;
			});
			var master = document.getElementById('bepluspb-cache-enabled-toggle');
			say(pending.length ? 'warn' : 'ok', fileName, [
				pending.length ? i18n.importDone.replace('%d', pending.length) : i18n.importNone,
				pending.length ? i18n.importNext : '',
				left.length ? i18n.importSkipped.replace('%s', function () { return left.slice(0, 8).join(', ') + (left.length > 8 ? '…' : ''); }) : '',
				master && !master.checked ? i18n.importOff : ''
			]);
			listChanges(pending);
			result.scrollIntoView({ block: 'nearest' });
		}

		function read(file) {
			if (!file) { return; }
			if (file.size > 1048576) { say('bad', file.name, [i18n.importBig]); return; }
			var reader = new FileReader();
			reader.onload  = function () { fill(String(reader.result), file.name); };
			reader.onerror = function () { say('bad', file.name, [i18n.importBad]); };
			reader.readAsText(file);
		}
		importBox.addEventListener('change', function () {
			read(importBox.files && importBox.files[0]);
			importBox.value = ''; // The same file can be chosen again.
		});

		// Anywhere on this page, or a file dropped next to the box would replace the page.
		var drop      = document.getElementById('bepluspb-drop');
		var dropPanel = document.getElementById('bepluspb-tab-transfer');
		function hasFile(e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') >= 0; }
		dropPanel.addEventListener('dragover', function (e) {
			if (!hasFile(e)) { return; }
			e.preventDefault();
			e.dataTransfer.dropEffect = 'copy';
			drop.classList.add('is-over');
		});
		dropPanel.addEventListener('dragleave', function (e) {
			if (!dropPanel.contains(e.relatedTarget)) { drop.classList.remove('is-over'); }
		});
		dropPanel.addEventListener('drop', function (e) {
			if (!hasFile(e)) { return; }
			e.preventDefault();
			drop.classList.remove('is-over');
			read(e.dataTransfer.files[0]);
		});

		if (discard) {
			discard.addEventListener('click', function () {
				document.querySelectorAll('.bepluspb-reset-page [role="status"]').forEach(function (el) { el.textContent = ''; });
				say('');
			});
		}
	}());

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
	var score   = document.getElementById('bepluspb-health-score');
	// Markup from this plugin's own server code, read by an inert parser: nothing in it can run.
	function show(box, markup) {
		var doc = new DOMParser().parseFromString(markup, 'text/html');
		box.replaceChildren.apply(box, Array.prototype.slice.call(doc.body.childNodes));
	}
	var checkNo = 0; // Only the answer to the newest question is shown.

	/** The state in the admin bar follows a switch at once: class suffix, short word, whole sentence. */
	function showInBar(state) {
		var item  = document.getElementById('wp-admin-bar-bepluspb-cache');
		var short = item && item.querySelector('.bepluspb-ab-short');
		if (!short || !state) { return; }
		var full = short.parentNode.querySelector('.screen-reader-text');
		var line = item.querySelector('.bepluspb-ab-state');
		short.className = 'bepluspb-ab-short is-' + state[0];
		short.querySelector('.bepluspb-ab-pill').textContent = state[1];
		if (full) { full.textContent = full.textContent.split(': ')[0] + ': ' + state[2]; }
		if (line) { line.className = 'bepluspb-ab-state is-' + state[0]; line.textContent = state[2]; }
	}

	/**
	 * Draw the score again; with a new check of the site when asked for.
	 *
	 * @param {boolean} check Open the home page as a visitor first.
	 */
	function refreshScore(check) {
		if (!score || typeof bepluspbAdmin === 'undefined') { return; }
		var mine   = ++checkNo;
		var button = document.getElementById('bepluspb-health-check');
		var focus  = !!button && document.activeElement === button;
		var line   = score.querySelector('.bepluspb-check-line');
		var data   = new FormData();
		data.append('action', 'bepluspb_health');
		data.append('nonce', bepluspbAdmin.healthNonce);
		data.append('check', check ? 1 : 0);
		if (check) {
			score.setAttribute('aria-busy', 'true');
			if (line) { line.textContent = bepluspbAdmin.checking; }
			if (button) { button.setAttribute('aria-disabled', 'true'); }
		}
		fetch(bepluspbAdmin.ajaxUrl, { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(function (json) {
				if (mine !== checkNo) { return; }
				if (!json || !json.success) { throw new Error('health'); }
				score.removeAttribute('aria-busy');
				show(score, json.data.score);
				showInBar(json.data.bar);
				show(document.getElementById('bepluspb-health-list'), json.data.list);
				button = document.getElementById('bepluspb-health-check');
				if (focus && button) { button.focus(); }
				if (!check && json.data.due) { refreshScore(true); }
			})
			.catch(function () {
				if (mine !== checkNo) { return; }
				score.removeAttribute('aria-busy');
				if (button) { button.removeAttribute('aria-disabled'); }
				if (line) { line.textContent = bepluspbAdmin.checkFailed; }
			});
	}

	if (score) {
		score.addEventListener('click', function (e) {
			if (toggle && e.target.closest('#bepluspb-turn-on')) { toggle.focus(); if (!toggle.checked) { toggle.click(); } return; }
			var button = e.target.closest('#bepluspb-health-check');
			if (button && button.getAttribute('aria-disabled') !== 'true') { refreshScore(true); }
		});
		// Settings changed or the last check is old: check by itself, once the Overview is on screen.
		if (score.getAttribute('data-due') === '1' && 'IntersectionObserver' in window) {
			var seen = new IntersectionObserver(function (entries) {
				if (entries.some(function (entry) { return entry.isIntersecting; })) { seen.disconnect(); refreshScore(true); }
			});
			seen.observe(score);
		}
	}

	// -------------------------------------------------------------------------
	// Browser cache: what the server really sends with CSS, JavaScript, images and fonts
	// -------------------------------------------------------------------------

	var fileBox    = document.getElementById('bepluspb-browser-cache');
	var fileButton = document.getElementById('bepluspb-browser-cache-check');
	var fileLine   = document.getElementById('bepluspb-browser-cache-line');
	var fileWhen   = document.getElementById('bepluspb-browser-cache-when');

	/** Open the files the server named, on this address only and without cookies, and collect their headers. */
	function lookAtFiles(files) {
		var data  = new FormData();
		var found = false;
		return Promise.all(Object.keys(files).map(function (kind) {
			var url = new URL(files[kind], document.baseURI);
			if (url.host !== location.host) { return null; }
			var get = function (credentials) { return fetch(url.pathname, { cache: 'no-store', credentials: credentials, redirect: 'error' }); };
			return get('omit')
				.then(function (r) { return r.status === 401 ? get('same-origin') : r; }) // A site behind a password.
				.then(function (r) {
					if (r.status !== 200) { return; }
					found = true;
					data.append('seen[' + kind + '][code]', r.status);
					[['control', 'cache-control'], ['expires', 'expires'], ['encoding', 'content-encoding'], ['server', 'server']].forEach(function (h) {
						data.append('seen[' + kind + '][' + h[0] + ']', r.headers.get(h[1]) || '');
					});
				})
				.catch(function () { /* This file stays unknown. */ });
		})).then(function () { return found ? data : null; });
	}

	function askBrowserCache(data) {
		data.append('action', 'bepluspb_browser_cache');
		data.append('nonce', bepluspbAdmin.browserNonce);
		return fetch(bepluspbAdmin.ajaxUrl, { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(function (json) {
				if (!json || !json.success) { throw new Error('browser cache'); }
				return json.data;
			});
	}

	function checkBrowserCache() {
		if (fileButton.getAttribute('aria-disabled') === 'true') { return; }
		fileButton.setAttribute('aria-disabled', 'true');
		fileLine.textContent = bepluspbAdmin.checking;
		fileWhen.textContent = '';
		askBrowserCache(new FormData())
			.then(function (first) {
				// The server could not see everything visitors get: this browser looks too.
				return first.ask ? lookAtFiles(first.ask).then(function (data) { return data ? askBrowserCache(data) : first; }) : first;
			})
			.then(function (result) {
				show(document.getElementById('bepluspb-browser-cache-result'), result.html);
				fileLine.textContent   = result.line;
				fileWhen.textContent   = result.when;
				fileButton.textContent = result.button;
				refreshScore(false);
			})
			.catch(function () { fileLine.textContent = bepluspbAdmin.checkFailed; })
			.then(function () { fileButton.removeAttribute('aria-disabled'); });
	}

	if (fileBox && fileButton && typeof bepluspbAdmin !== 'undefined') {
		fileButton.addEventListener('click', checkBrowserCache);
		fileBox.addEventListener('click', function (e) {
			var button = e.target.closest('[data-bpb-copy]');
			if (!button) { return; }
			var code = document.getElementById(button.getAttribute('data-bpb-copy'));
			var say  = button.parentNode.querySelector('[role="status"]');
			var done = function () { say.textContent = button.getAttribute('data-done'); };
			// navigator.clipboard only exists on HTTPS; without it the text is selected.
			var byHand = function () {
				var copied = false;
				window.getSelection().selectAllChildren(code);
				try { copied = document.execCommand('copy'); } catch (err) { copied = false; }
				if (copied) { done(); } else { say.textContent = button.getAttribute('data-failed'); }
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(code.textContent).then(done, byHand);
			} else {
				byHand();
			}
		});
		// No result yet, or an old one: check by itself, once the card is on screen.
		if (fileBox.getAttribute('data-due') === '1' && 'IntersectionObserver' in window) {
			var fileSeen = new IntersectionObserver(function (entries) {
				if (entries.some(function (entry) { return entry.isIntersecting; })) { fileSeen.disconnect(); checkBrowserCache(); }
			});
			fileSeen.observe(fileBox);
		}
	}

	if (toggle && typeof bepluspbAdmin !== 'undefined') {
		toggle.addEventListener('change', function () {
			var enabled = toggle.checked ? 1 : 0;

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
						toggle.checked = !toggle.checked;
						return;
					}
					refreshScore(false);
				})
				.catch(function () {
					// Revert on network error.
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
						storeInForm(option, !!enabled);
						refreshScore(false);
					} else {
						revert(json && json.data && json.data.message ? String(json.data.message) : '');
					}
				})
				.catch(function () { revert(''); });
		});
	});

	// -------------------------------------------------------------------------
	// Images: only the settings of the chosen lazy load method
	// -------------------------------------------------------------------------

	var lazyEngine = document.getElementById('bepluspb_lazy_engine');

	function toggleLazyRows() {
		// Hidden, not disabled: the values of the other method are still submitted and kept.
		document.querySelectorAll('[data-bpb-lazy-engine]').forEach(function (row) {
			row.style.display = row.getAttribute('data-bpb-lazy-engine') === lazyEngine.value ? '' : 'none';
		});
	}

	if (lazyEngine) { lazyEngine.addEventListener('change', toggleLazyRows); }

	// -------------------------------------------------------------------------
	// System status: copy the page as plain text (stays in the browser)
	// -------------------------------------------------------------------------

	var copyReport = document.getElementById('bepluspb-copy-report');

	function reportText() {
		var lines = [];
		function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
		document.querySelectorAll('#bepluspb-tab-status .bepluspb-card').forEach(function (card) {
			var title = text(card.querySelector('.bepluspb-card-header h2'));
			card.querySelectorAll('.bepluspb-status-row, .bepluspb-ext-name, .bepluspb-plugin-row').forEach(function (row) {
				var fold    = row.closest('.bepluspb-fold');
				var heading = '== ' + (fold ? text(fold.querySelector('.bepluspb-fold-title')) : title) + ' ==';
				if (lines.indexOf(heading) === -1) { lines.push('', heading); }
				var label = row.querySelector('.bepluspb-status-label');
				lines.push(label ? text(label) + ': ' + text(row.querySelector('.bepluspb-status-value')) : text(row));
			});
		});
		return lines.join('\n').trim();
	}

	if (copyReport) {
		copyReport.addEventListener('click', function () {
			var say  = document.getElementById('bepluspb-copy-report-status');
			var text = reportText();
			var old  = document.getElementById('bepluspb-report-text');
			if (old) { old.remove(); }
			// navigator.clipboard only exists on HTTPS; without it the text is shown to copy by hand.
			function byHand() {
				var box = document.createElement('textarea');
				box.id        = 'bepluspb-report-text';
				box.className = 'large-text code';
				box.rows      = 12;
				box.readOnly  = true;
				box.value     = text;
				box.setAttribute('aria-label', copyReport.getAttribute('data-label'));
				copyReport.parentNode.appendChild(box);
				box.focus();
				box.select();
				var done = false;
				try { done = document.execCommand('copy'); } catch (e) { done = false; }
				if (done) { box.remove(); copyReport.focus(); }
				say.textContent = copyReport.getAttribute(done ? 'data-done' : 'data-failed');
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function () { say.textContent = copyReport.getAttribute('data-done'); }, byHand);
			} else {
				byHand();
			}
		});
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
					ocTestBtn.textContent = 'Test connection';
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
					(row.querySelector('.bepluspb-form-row-label') || row).appendChild(hint);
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
