/**
 * LCP Analyzer (administrators only).
 *
 * Admin bar → "Analyze LCP (this page)" measures the Largest Contentful Paint element of the
 * page in the administrator's own browser, for the current screen size and — through a small
 * same-origin pop-up window showing this very page — for the other one (mobile/desktop), then
 * offers to add the image to "Priority Images". (A pop-up, not an iframe: browsers only report
 * LCP for top-level windows.)
 *
 * Nothing is sent anywhere except the admin-ajax.php of this site, and only after the
 * administrator presses "Add to Priority Images". Page data is only ever written with
 * textContent, never as HTML.
 */
(function () {
	'use strict';

	var cfg = window.bepluspbLcp;
	if (!cfg || !document.body) { return; }

	var PROBE_PREFIX = 'bepluspb-lcp-probe:';
	var BREAKPOINT = 768;
	var WINDOWS = { mobile: { w: 390, h: 844 }, desktop: { w: 1366, h: 768 } };
	var PROBE_SETTLE_MS = 1500;
	var PROBE_TIMEOUT_MS = 15000;
	/** Google's limits for the LCP: good up to the first, poor above the second. */
	var GOOD_MS = 2500;
	var POOR_MS = 4000;

	function t(key) { return (cfg.i18n && cfg.i18n[key]) || key; }

	// ---------------------------------------------------------------------------------
	// Measuring
	// ---------------------------------------------------------------------------------

	function lcpSupported() {
		return 'PerformanceObserver' in window &&
			Array.isArray(PerformanceObserver.supportedEntryTypes) &&
			PerformanceObserver.supportedEntryTypes.indexOf('largest-contentful-paint') !== -1;
	}

	/** URL as it should be stored: root-relative on this site, absolute elsewhere, '' for data:/blob:. */
	function storableUrl(raw) {
		if (!raw) { return ''; }
		try {
			var u = new URL(raw, window.location.href);
			if (u.protocol !== 'http:' && u.protocol !== 'https:') { return ''; }
			return u.origin === window.location.origin ? u.pathname + u.search : u.href;
		} catch (e) { return ''; }
	}

	/** Same key the plugin matches images by: lower-case path without -123x456 / -scaled. */
	function matchKey(url) {
		try {
			var path = new URL(url, window.location.href).pathname.toLowerCase();
			path = decodeURIComponent(path);
			return path.replace(/(?:-\d{1,5}x\d{1,5}|-scaled)(\.[a-z0-9]+)$/, '$1');
		} catch (e) { return ''; }
	}

	function label(el) {
		if (!el || !el.tagName) { return ''; }
		var s = el.tagName.toLowerCase();
		if (el.id) { s += '#' + el.id; }
		var cls = typeof el.className === 'string' ? el.className.trim().split(/\s+/)[0] : '';
		if (cls) { s += '.' + cls; }
		return s.length > 80 ? s.slice(0, 77) + '…' : s;
	}

	function prioritizedKeys() {
		var keys = {};
		document.querySelectorAll('link[rel="preload"][data-bepluspb-priority-image]').forEach(function (link) {
			var key = matchKey(link.getAttribute('href') || '');
			if (key) { keys[key] = true; }
		});
		return keys;
	}

	/** Turn an LCP performance entry into the plain object the panel and the AJAX call use. */
	function describe(entry) {
		var el = entry.element;
		var tag = el && el.tagName ? el.tagName.toLowerCase() : '';
		var out = {
			kind: 'text',
			tag: tag,
			label: label(el),
			time: Math.round(entry.renderTime || entry.loadTime || entry.startTime || 0),
			url: '',
			srcset: '',
			sizes: '',
			lazy: false,
			fetchpriority: '',
			picture: false,
			prioritized: false
		};

		if (entry.url || tag === 'img') {
			if (tag === 'img') {
				out.kind = 'img';
				out.url = storableUrl(el.currentSrc || el.src || entry.url);
				out.lazy = el.getAttribute('loading') === 'lazy';
				out.fetchpriority = el.getAttribute('fetchpriority') || '';
				out.picture = !!(el.parentElement && el.parentElement.tagName === 'PICTURE');
				// A <picture> may pick a <source> the img's own srcset does not list.
				if (!out.picture) {
					out.srcset = el.getAttribute('srcset') || '';
					out.sizes = el.getAttribute('sizes') || '';
				}
			} else {
				out.kind = tag === 'video' ? 'video' : (tag === 'image' ? 'other' : 'bg');
				out.url = storableUrl(entry.url);
			}
		}

		if (out.url) {
			out.prioritized = !!prioritizedKeys()[matchKey(out.url)];
		}
		return out;
	}

	/** Latest LCP candidate of this window (entries before now are replayed by `buffered`). */
	function readLcp(callback) {
		if (!lcpSupported()) { callback({ unsupported: true }); return; }
		var last = null;
		var po;
		try {
			po = new PerformanceObserver(function (list) {
				var entries = list.getEntries();
				if (entries.length) { last = entries[entries.length - 1]; }
			});
			po.observe({ type: 'largest-contentful-paint', buffered: true });
		} catch (e) { callback({ unsupported: true }); return; }

		window.setTimeout(function () {
			var rest = po.takeRecords();
			if (rest.length) { last = rest[rest.length - 1]; }
			po.disconnect();
			var result = last ? describe(last) : { none: true };
			result.width = window.innerWidth;
			callback(result);
		}, 150);
	}

	function whenLoaded(fn) {
		if (document.readyState === 'complete') { fn(); } else { window.addEventListener('load', fn, { once: true }); }
	}

	// ---------------------------------------------------------------------------------
	// Measuring window: this same script, running inside the pop-up copy of the page
	// ---------------------------------------------------------------------------------

	function deviceOfWidth(width) { return width >= BREAKPOINT ? 'desktop' : 'mobile'; }

	if (window.name && window.name.indexOf(PROBE_PREFIX) === 0) {
		var token = window.name.slice(PROBE_PREFIX.length);
		whenLoaded(function () {
			window.setTimeout(function () {
				readLcp(function (result) {
					try {
						if (window.opener) { window.opener.postMessage({ bepluspbLcp: token, result: result }, window.location.origin); }
					} catch (e) { /* opener gone */ }
					window.close();
				});
			}, PROBE_SETTLE_MS);
		});
		return;
	}

	/**
	 * Open the measuring pop-up. Must run synchronously inside the click handler, or the
	 * browser blocks it. Returns null when it was blocked.
	 */
	function openProbe(device) {
		var size = WINDOWS[device];
		var probeToken = String(Date.now()) + Math.random().toString(36).slice(2);
		var features = 'popup=yes,width=' + size.w + ',height=' + size.h + ',left=0,top=0';
		var win = null;
		try { win = window.open(window.location.href.split('#')[0], PROBE_PREFIX + probeToken, features); } catch (e) { win = null; }
		return win ? { win: win, token: probeToken, device: device } : null;
	}

	/** Wait for the pop-up's result (or its closing / a timeout) and close it. */
	function waitProbe(probe, callback) {
		if (!probe) { callback({ blocked: true }); return; }
		var finished = false;
		var timer;
		var poll;

		function finish(result) {
			if (finished) { return; }
			finished = true;
			window.removeEventListener('message', onMessage);
			window.clearTimeout(timer);
			window.clearInterval(poll);
			try { if (!probe.win.closed) { probe.win.close(); } } catch (e) { /* already gone */ }
			callback(result);
		}
		function onMessage(event) {
			var data = event.data;
			if (event.origin !== window.location.origin || event.source !== probe.win ||
				!data || data.bepluspbLcp !== probe.token || !data.result) { return; }
			var result = data.result;
			// Some browsers will not open a window of the requested size (or open a tab): then it
			// is not the screen size we wanted and must not be saved as such.
			finish(typeof result.width === 'number' && deviceOfWidth(result.width) !== probe.device ? { failed: true } : result);
		}
		window.addEventListener('message', onMessage);
		timer = window.setTimeout(function () { finish({ failed: true }); }, PROBE_TIMEOUT_MS);
		// Closed by the administrator before it reported.
		poll = window.setInterval(function () { try { if (probe.win.closed) { window.setTimeout(function () { finish({ failed: true }); }, 400); } } catch (e) { finish({ failed: true }); } }, 500);
	}

	// ---------------------------------------------------------------------------------
	// Panel (assets/js/panel.js draws the frame)
	// ---------------------------------------------------------------------------------

	var PANEL_CSS = [
		'.view{display:grid;gap:10px;padding:12px 14px;border:1px solid var(--line);border-radius:8px}',
		'.top{display:flex;align-items:center;gap:10px}.top svg{color:var(--muted)}.top h3{flex:1}',
		'.time{display:flex;align-items:baseline;gap:8px}.time strong{font-size:22px;font-weight:700;line-height:1.3}',
		'.rate{padding:2px 8px;border-radius:4px;font-size:12px;font-weight:600}',
		'dl{display:grid;grid-template-columns:auto minmax(0,1fr);gap:4px 12px;font-size:13px}dt{color:var(--muted)}dd{overflow-wrap:anywhere}',
		'.tips{display:grid;gap:8px}'
	].join('');

	var ui = window.bepluspbPanel;
	var panel = null;
	var state = { results: {} };

	function el(tag, props, children) { return ui.el(tag, props, children); }

	function kindLabel(kind) {
		return { img: t('kindImg'), bg: t('kindBg'), video: t('kindVideo'), text: t('kindText'), other: t('kindOther') }[kind] || kind;
	}

	function usable(r) { return !!(r && r.url && r.kind !== 'text'); }

	function advice(r) {
		var lines = [];
		if (r.kind === 'text') { lines.push({ cls: r.time > GOOD_MS ? 'warn' : '', text: t('textLcp') }); return lines; }
		if (r.prioritized) { lines.push({ cls: 'ok', text: t('prioritized') }); }
		if (r.kind === 'img') {
			if (r.lazy) { lines.push({ cls: 'warn', text: t('lazy') }); }
			if (r.fetchpriority !== 'high' && !r.prioritized) { lines.push({ cls: 'warn', text: t('noPriority') }); }
		}
		if (r.kind === 'bg' || r.kind === 'video') { lines.push({ cls: 'warn', text: t('lateBg') }); }
		return lines;
	}

	function rating(ms) {
		var level = ms <= GOOD_MS ? ['ok', 'good'] : (ms <= POOR_MS ? ['warn', 'medium'] : ['err', 'poor']);
		return el('span', { class: 'rate ' + level[0], text: t(level[1]) });
	}

	function viewportSection(device, r) {
		var pending = r === 'pending';
		var children = [el('div', { class: 'top' }, [ui.icon(device), el('h3', { text: t(device) }), pending ? el('span', { class: 'spin' }) : null])];
		if (pending) {
			children.push(el('p', { class: 'note', text: t('measuring') }));
		} else if (r && r.blocked) {
			children.push(ui.message('warn', t('popupBlocked')));
		} else if (r && r.unsupported) {
			children.push(ui.message('err', t('unsupported')));
		} else if (!r || r.failed || r.none) {
			children.push(el('p', { class: 'note', text: t('notMeasured') }));
		} else {
			children.push(el('p', { class: 'time' }, [el('strong', { text: (r.time / 1000).toFixed(2) + ' s' }), rating(r.time)]));
			children.push(el('dl', null, [
				el('dt', { text: t('element') }), el('dd', { text: kindLabel(r.kind) + (r.label ? ' — ' + r.label : '') }),
				r.url ? el('dt', { text: t('image') }) : null, r.url ? el('dd', { text: r.url }) : null
			]));
			var tips = advice(r);
			if (tips.length) { children.push(el('div', { class: 'tips' }, tips.map(function (a) { return a.cls ? ui.message(a.cls, a.text) : el('p', { class: 'note', text: a.text }); }))); }
		}
		return el('section', { class: 'view' }, children);
	}

	function sameImage(a, b) { return a.url === b.url && a.srcset === b.srcset && a.sizes === b.sizes; }

	function entryFor(r, device, scope) {
		return { url: r.url, scope: scope, device: device, srcset: r.srcset, sizes: r.sizes };
	}

	/** Lines to save: one for both screens when they use the same image, else one per screen. */
	function buildEntries(scope) {
		var m = state.results.mobile;
		var d = state.results.desktop;
		var list = [];
		if (usable(m) && usable(d) && sameImage(m, d)) {
			list.push(entryFor(d, 'all', scope));
		} else {
			if (usable(d)) { list.push(entryFor(d, 'desktop', scope)); }
			if (usable(m)) { list.push(entryFor(m, 'mobile', scope)); }
		}
		return list;
	}

	/** Show how saving went. */
	function say(status, type, text) {
		status.hidden = false;
		status.replaceChildren(type ? ui.message(type, text) : el('p', { class: 'note', text: text }));
	}

	function save(entries, status, button) {
		button.disabled = true;
		say(status, '', t('applying'));
		var body = new FormData();
		body.append('action', 'bepluspb_lcp_apply');
		body.append('nonce', cfg.nonce);
		body.append('entries', JSON.stringify(entries));
		fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (response) { return response.json().catch(function () { return { success: false, data: { message: String(response.status) } }; }); })
			.then(function (json) {
				if (json && json.success) {
					say(status, 'ok', (json.data && json.data.message ? json.data.message + ' ' : '') + t('applied'));
				} else {
					say(status, 'err', t('error') + ' ' + (json && json.data && json.data.message ? json.data.message : ''));
					button.disabled = false;
				}
			})
			.catch(function (e) {
				say(status, 'err', t('error') + ' ' + (e && e.message ? e.message : ''));
				button.disabled = false;
			});
	}

	/** Footer: add the image to Priority images (when there is one), measure again, settings. */
	function actions() {
		var again = el('button', { type: 'button', class: 'link', text: t('again') });
		again.addEventListener('click', start);
		var settings = el('a', { class: 'link', href: cfg.settingsUrl, target: '_blank', rel: 'noopener', text: t('settings') });
		var links = el('div', { class: 'links' }, [again, settings]);
		if (!usable(state.results.mobile) && !usable(state.results.desktop)) { return [el('p', { class: 'note', text: t('noImage') }), links]; }

		var scopes = cfg.isHome
			? [['home', t('scopeHome')], ['all', t('scopeAll')]]
			: [[cfg.path, t('scopeThis')], ['all', t('scopeAll')]];
		// Pages of one type that share the LCP image (a banner in the template): offered when the type is known.
		if (!cfg.isHome && cfg.pageType) { scopes.splice(1, 0, [cfg.pageType, t('scopeType') + ' (' + cfg.pageType + ')']); }
		var select = el('select', { 'aria-label': t('scopeThis') });
		scopes.forEach(function (s) { select.appendChild(el('option', { value: s[0], text: s[1] })); });
		var status = el('div', { role: 'status', hidden: 'hidden' });
		var apply = el('button', { type: 'button', class: 'btn main', text: t('apply') });
		apply.addEventListener('click', function () {
			var entries = buildEntries(select.value);
			if (!entries.length) { say(status, 'warn', t('noImage')); return; }
			save(entries, status, apply);
		});
		return [el('p', { class: 'note', text: t('replaceNote') }), status, el('div', { class: 'row' }, [select, apply]), links];
	}

	function render() {
		if (!panel || !panel.isOpen()) { return; }
		var current = state.current;
		var other = current === 'desktop' ? 'mobile' : 'desktop';
		var results = [state.results[current], state.results[other]];
		var done = results.indexOf('pending') === -1;
		panel.show([
			el('p', { class: 'note', text: cfg.optimized ? t('measuredOptimized') : t('measuredOriginal') }),
			viewportSection(current, results[0]),
			viewportSection(other, results[1])
		], done ? actions() : []);
	}

	// ---------------------------------------------------------------------------------
	// Flow
	// ---------------------------------------------------------------------------------

	function start() {
		if (!panel || !panel.isOpen()) { panel = ui.open({ id: 'bepluspb-lcp-panel', title: t('title'), close: t('close'), css: PANEL_CSS }); }
		var run = { results: {}, current: deviceOfWidth(window.innerWidth) };
		var other = run.current === 'desktop' ? 'mobile' : 'desktop';
		state = run;
		run.results[run.current] = 'pending';
		run.results[other] = 'pending';

		// Opened right here, inside the click, so the browser lets it through; it measures
		// while this window does.
		var probe = openProbe(other);
		render();

		whenLoaded(function () {
			window.setTimeout(function () {
				readLcp(function (result) {
					run.results[run.current] = result;
					render();
					if (result.unsupported) {
						if (probe) { try { probe.win.close(); } catch (e) { /* ignore */ } }
						run.results[other] = result;
						render();
						return;
					}
					waitProbe(probe, function (otherResult) {
						run.results[other] = otherResult;
						if (state === run) { render(); }
					});
				});
			}, 300);
		});
	}

	function bind() {
		var link = document.querySelector('#wp-admin-bar-bepluspb-lcp > a');
		if (!link || !ui) { return; }
		link.addEventListener('click', function (event) {
			event.preventDefault();
			start();
		});
	}

	bind();
})();
