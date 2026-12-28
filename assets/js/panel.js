/**
 * The floating panel shared by the LCP Analyzer and the Critical CSS Generator (administrators only).
 *
 * It lives in a closed shadow root, so the theme's CSS cannot touch it and ours cannot leak. Text is only ever
 * written with textContent. One panel is open at a time; Escape or the close button closes it.
 */
(function () {
	'use strict';

	var ICONS = {
		bolt: 'M13 3L5 14h6l-1 7 8-11h-6z',
		close: 'M6 6l12 12M18 6L6 18',
		check: 'M5 12.5l4.5 4.5L19 7.5',
		alert: 'M12 4l9 16H3zM12 10v4M12 17v.01',
		mobile: 'M8 3h8a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM11 18h2',
		tablet: 'M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM11 18h2',
		desktop: 'M4 5h16v11H4zM9 20h6M12 16v4',
		large: 'M2 5h20v12H2zM7 20h10'
	};

	var CSS = [
		':host{all:initial;--ink:#1b2545;--muted:#4a5774;--dark:#121a33;--line:#e5e9f2;--page:#f5f8fa;--accent:#d93a00;--accent-down:#b83200;--control:#7384a3;--ok:#0a6e38;--ok-tint:#e5f4eb;--warn:#6b4000;--warn-tint:#fff1d6;--bad:#b3261e;--bad-tint:#fdecea}',
		'*{box-sizing:border-box}[hidden]{display:none!important}',
		'p,h2,h3,dt,dd,li,button,a,span,label{unicode-bidi:plaintext}',
		'p,h2,h3,ul,dl,dd{margin:0;padding:0}ul{list-style:none}',
		'svg{flex:none;width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}',
		'.card{position:fixed;inset-block-end:16px;inset-inline-end:16px;z-index:2147483000;display:flex;flex-direction:column;width:min(420px,calc(100vw - 32px));max-height:calc(100vh - 64px);overflow:hidden;background:#fff;color:var(--ink);border-radius:12px;box-shadow:0 0 0 1px rgba(18,26,51,.1),0 16px 48px rgba(18,26,51,.28);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;outline:0;animation:in .18s ease-out}',
		'@keyframes in{from{opacity:0;transform:translateY(8px)}}@keyframes spin{to{transform:rotate(360deg)}}',
		'.head{display:flex;flex:none;align-items:center;gap:10px;padding-block:10px;padding-inline:16px 10px;background:var(--dark);color:#fff}',
		'.head svg{color:#ff4903}.head h2{flex:1;font-size:15px;font-weight:600;line-height:1.4}',
		'.close{display:grid;place-items:center;width:36px;height:36px;padding:0;border:0;border-radius:6px;background:transparent;color:#fff;cursor:pointer}',
		'.close svg{color:inherit}.close:hover{background:rgba(255,255,255,.14)}',
		'.body{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;padding:16px;overflow:auto;overscroll-behavior:contain}',
		'.foot{display:grid;flex:none;gap:10px;padding:14px 16px;border-top:1px solid var(--line)}.foot:empty{display:none}',
		'.note{color:var(--muted);font-size:13px}',
		'h3{font-size:14px;font-weight:600}',
		'.msg{display:flex;gap:8px;padding:10px 12px;border-radius:8px;font-size:13px;overflow-wrap:anywhere}.msg svg{margin-top:1px}.msg p{flex:1;min-width:0}',
		'.warn{background:var(--warn-tint);color:var(--warn)}.ok{background:var(--ok-tint);color:var(--ok)}.err{background:var(--bad-tint);color:var(--bad)}',
		'button,a,select,textarea,input{font:inherit}',
		'.btn{min-height:40px;padding:8px 14px;border:1px solid var(--control);border-radius:6px;background:#fff;color:var(--ink);font-weight:600;line-height:1.4;cursor:pointer}',
		'.btn:hover{background:var(--page)}.btn.main{border-color:var(--accent);background:var(--accent);color:#fff}.btn.main:hover{border-color:var(--accent-down);background:var(--accent-down)}',
		'.btn[disabled]{opacity:.55;cursor:default}',
		'.row{display:flex;flex-wrap:wrap;gap:8px}.row>.btn,.row>select{flex:1 1 auto}',
		'.links{display:flex;flex-wrap:wrap;gap:4px 16px;font-size:13px}',
		'.link{padding:4px 0;border:0;background:none;color:var(--accent-down);text-decoration:underline;text-underline-offset:3px;cursor:pointer}.link:hover{text-decoration-thickness:2px}',
		':is(button,a,select,textarea,input):focus-visible{outline:2px solid var(--accent);outline-offset:2px}.close:focus-visible{outline-color:#fff;outline-offset:-2px}',
		'select{min-height:40px;min-width:0;max-width:100%;padding:6px 10px;border:1px solid var(--control);border-radius:6px;background:#fff;color:var(--ink)}',
		'textarea{display:block;width:100%;height:140px;padding:10px;border:1px solid var(--line);border-radius:6px;background:var(--page);color:var(--ink);font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;resize:vertical}',
		'.check{display:flex;gap:8px;color:var(--muted);font-size:13px;cursor:pointer}.check input{flex:none;width:16px;height:16px;margin:2px 0 0;accent-color:var(--accent)}',
		'.bar{height:6px;overflow:hidden;border-radius:3px;background:var(--line)}.bar span{display:block;height:100%;border-radius:3px;background:var(--accent);transition:width .3s}',
		'.progress{display:grid;gap:6px}',
		'.spin{width:16px;height:16px;border:2px solid var(--line);border-top-color:var(--accent);border-radius:50%;animation:spin .8s linear infinite}',
		'@media (prefers-reduced-motion:reduce){.card{animation:none}.spin{animation-duration:3s}.bar span{transition:none}}'
	].join('');

	function el(tag, props, children) {
		var node = document.createElement(tag);
		Object.keys(props || {}).forEach(function (k) {
			if (k === 'text') { node.textContent = props[k]; } else if (k === 'class') { node.className = props[k]; } else if (k === 'value') { node.value = props[k]; } else { node.setAttribute(k, props[k]); }
		});
		(children || []).forEach(function (c) { if (c) { node.appendChild(c); } });
		return node;
	}

	function icon(name) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(ns, 'svg');
		var path = document.createElementNS(ns, 'path');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('aria-hidden', 'true');
		path.setAttribute('d', ICONS[name] || ICONS.bolt);
		svg.appendChild(path);
		return svg;
	}

	/** A tinted message: type is ok, warn or err. */
	function message(type, text) {
		return el('div', { class: 'msg ' + type }, [icon(type === 'ok' ? 'check' : 'alert'), el('p', { text: text })]);
	}

	var current = null;

	/**
	 * Open a panel (closing the one that is open).
	 *
	 * @param {{id: string, title: string, close: string, css: string}} options Host id, heading, label of the close button, extra CSS.
	 * @return {{show: function(Array, Array), isOpen: function(): boolean, close: function()}} show() replaces the content and the footer.
	 */
	function open(options) {
		if (current) { current.close(); }
		var host = el('div', { id: options.id });
		var root = host.attachShadow({ mode: 'closed' });
		var closeButton = el('button', { type: 'button', class: 'close', 'aria-label': options.close }, [icon('close')]);
		var body = el('div', { class: 'body' });
		var foot = el('div', { class: 'foot' });
		var card = el('div', { class: 'card', role: 'dialog', tabindex: '-1', 'aria-label': options.title }, [
			el('div', { class: 'head' }, [icon('bolt'), el('h2', { text: options.title }), closeButton]), body, foot
		]);
		var panel = {
			show: function (content, footer) {
				var hadFocus = root.activeElement && root.activeElement !== closeButton;
				body.replaceChildren.apply(body, content.filter(Boolean));
				foot.replaceChildren.apply(foot, (footer || []).filter(Boolean));
				if (hadFocus) { card.focus({ preventScroll: true }); }
			},
			isOpen: function () { return current === panel; },
			close: function () {
				if (current !== panel) { return; }
				current = null;
				var hadFocus = !!root.activeElement;
				host.remove();
				var menu = document.querySelector('#wp-admin-bar-bepluspb-cache > a');
				if (hadFocus && menu) { menu.focus({ preventScroll: true }); }
			}
		};
		closeButton.addEventListener('click', panel.close);
		root.appendChild(el('style', { text: CSS + (options.css || '') }));
		root.appendChild(card);
		document.body.appendChild(host);
		current = panel;
		card.focus({ preventScroll: true });
		return panel;
	}

	document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && current) { current.close(); } });

	window.bepluspbPanel = { el: el, icon: icon, message: message, open: open };
})();
