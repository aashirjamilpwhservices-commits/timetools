/* Header scripts: mobile navigation toggle, then the light/dark mode toggle. Vanilla JS.
   The menu panel opens below the header bar (in the page flow, not an overlay), so it never
   covers content or traps scrolling. Escape and a click outside close it; focus returns to
   the toggle button when closed with Escape. */
(function () {
	'use strict';
	var header = document.querySelector('.tt-header');
	var toggle = header && header.querySelector('.tt-nav-toggle');
	var nav = header && document.getElementById(toggle ? toggle.getAttribute('aria-controls') : '');
	if (!header || !toggle || !nav) {
		return;
	}
	function setOpen(open, restoreFocus) {
		header.classList.toggle('is-open', open);
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		toggle.querySelector('.tt-nav-toggle__label').textContent = open ? toggle.getAttribute('data-label-close') : toggle.getAttribute('data-label-open');
		if (!open && restoreFocus) {
			toggle.focus();
		}
	}
	toggle.addEventListener('click', function () {
		setOpen(toggle.getAttribute('aria-expanded') !== 'true', false);
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && header.classList.contains('is-open')) {
			setOpen(false, true);
		}
	});
	document.addEventListener('click', function (e) {
		if (header.classList.contains('is-open') && !header.contains(e.target)) {
			setOpen(false, false);
		}
	});
	window.matchMedia('(min-width: 64rem)').addEventListener('change', function (mq) {
		if (mq.matches) {
			setOpen(false, false);
		}
	});
})();

/* Light/dark mode toggle. The inline script in <head> has already set data-theme on <html>
   (saved choice, or the system setting) before first paint. A click switches mode and
   saves the choice in localStorage ("timetools-theme"); until the visitor chooses, the page
   keeps following the system setting, live. */
(function () {
	'use strict';
	var root = document.documentElement;
	var KEY = 'timetools-theme';
	var CHROME = { light: '#ffffff', dark: '#0f1722' };
	var buttons = document.querySelectorAll('[data-theme-toggle]');
	var media = window.matchMedia('(prefers-color-scheme: dark)');
	if (root.classList.contains('tt-theme-fixed')) {
		return;
	}
	function current() {
		return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
	}
	function label() {
		var dark = current() === 'dark';
		Array.prototype.forEach.call(buttons, function (b) {
			var text = b.getAttribute(dark ? 'data-label-to-light' : 'data-label-to-dark');
			b.setAttribute('aria-label', text);
			b.setAttribute('title', text);
		});
	}
	function apply(mode, saved) {
		root.setAttribute('data-theme', mode);
		if (saved) {
			root.removeAttribute('data-theme-source');
			Array.prototype.forEach.call(document.querySelectorAll('meta[name="theme-color"]'), function (m) {
				m.setAttribute('content', CHROME[mode]);
			});
		} else {
			root.setAttribute('data-theme-source', 'system');
		}
		label();
	}
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
	/* Switch with one soft cross-fade of the whole page (View Transitions), so every colour
	   changes together. Element hover fades are paused meanwhile so nothing lags behind.
	   Reduced motion, or a browser without the API: an instant switch. */
	function switchTo(mode) {
		if (reduce.matches || typeof document.startViewTransition !== 'function') {
			root.classList.add('tt-theme-switching');
			apply(mode, true);
			window.requestAnimationFrame(function () {
				window.requestAnimationFrame(function () {
					root.classList.remove('tt-theme-switching');
				});
			});
			return;
		}
		root.classList.add('tt-theme-switching');
		var t = document.startViewTransition(function () {
			apply(mode, true);
		});
		t.finished.then(done, done);
		function done() {
			root.classList.remove('tt-theme-switching');
		}
	}
	Array.prototype.forEach.call(buttons, function (b) {
		b.addEventListener('click', function () {
			var next = current() === 'dark' ? 'light' : 'dark';
			try {
				window.localStorage.setItem(KEY, next);
			} catch (e) {
				// Storage blocked: the choice lasts for this page only.
			}
			switchTo(next);
		});
	});
	media.addEventListener('change', function (e) {
		if (root.getAttribute('data-theme-source') === 'system') {
			apply(e.matches ? 'dark' : 'light', false);
		}
	});
	// Another tab changed the choice: follow it.
	window.addEventListener('storage', function (e) {
		if (e.key === KEY && (e.newValue === 'light' || e.newValue === 'dark')) {
			apply(e.newValue, true);
		}
	});
	label();
})();
