/**
 * Confirmation + double-submit guard for the purge forms in the admin bar, and closing the result message.
 *
 * Loaded on the front end and on admin screens other than the plugin settings page; there
 * admin.js binds every form.bepluspb-purge-form (including the admin bar ones) itself.
 */
(function () {
	'use strict';
	document.querySelectorAll('#wpadminbar form.bepluspb-purge-form').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			var message = form.getAttribute('data-confirm');
			if (message && !window.confirm(message)) { event.preventDefault(); return; }
			var button = form.querySelector('button[type="submit"]');
			if (button && button.disabled) { event.preventDefault(); return; }
			if (button) { button.disabled = true; button.setAttribute('aria-disabled', 'true'); }
		});
	});

	var toast = document.getElementById('bepluspb-purge-toast');
	if (!toast) { return; }
	var close = toast.querySelector('button');
	close.hidden = false;
	close.addEventListener('click', function () { toast.remove(); });
	// A success goes away by itself, but not while someone is on it; a problem stays until it is closed.
	if (toast.classList.contains('is-success')) {
		window.setInterval(function () { if (!toast.matches(':hover, :focus-within')) { toast.remove(); } }, 8000);
	}
})();
