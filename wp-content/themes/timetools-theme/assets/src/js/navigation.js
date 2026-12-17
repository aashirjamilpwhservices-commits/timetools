/* Header navigation. Vanilla JS, no dependencies.
   1. Scroll lock shared by the drawer and tool search (iOS Safari and Android safe: the
      page is fixed in place and the exact scroll position restored).
   2. Mobile drawer (< 64rem): slides in from the right; backdrop, close button and Escape
      close it; focus moves in, is trapped, and returns to the menu button.
   3. "Tools" menu (2–7 tools): a disclosure button. Click, tap, Enter or Space open it
      (hover too, with an intent delay, on a mouse from 64rem); it never navigates. Arrow
      keys move through the links; Escape, a click outside or the pointer leaving close it.
   4. Tool search (20+ tools): a modal dialog that filters a prebuilt list of tool links
      in the browser. Nothing is sent anywhere. */
(function () {
	'use strict';
	var header = document.querySelector('.tt-header');
	if (!header) {
		return;
	}
	var desktop = window.matchMedia('(min-width: 64rem)');
	var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

	/* 1. Scroll lock */
	var locks = 0;
	var savedY = 0;
	function lockScroll() {
		if (locks++ > 0) {
			return;
		}
		savedY = window.scrollY;
		document.body.style.top = -savedY + 'px';
		document.body.classList.add('tt-scroll-locked');
	}
	function unlockScroll() {
		if (locks === 0 || --locks > 0) {
			return;
		}
		document.body.classList.remove('tt-scroll-locked');
		document.body.style.top = '';
		window.scrollTo({ top: savedY, left: 0, behavior: 'instant' });
	}
	function focusables(root) {
		return Array.prototype.filter.call(
			root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'),
			function (el) {
				return el.offsetWidth > 0 || el.offsetHeight > 0 || el.getClientRects().length > 0;
			}
		);
	}

	/* 2. Drawer */
	var toggle = header.querySelector('.tt-nav-toggle');
	var nav = document.getElementById(toggle ? toggle.getAttribute('aria-controls') : '');
	var backdrop = document.querySelector('[data-nav-backdrop]');
	var closeBtn = nav && nav.querySelector('[data-nav-close]');
	var outside = Array.prototype.slice.call(document.querySelectorAll('.tt-skip-link, .tt-main, .tt-footer, .tt-brand'));
	function drawerOpen() {
		return header.classList.contains('is-open');
	}
	function setDrawer(open, restoreFocus) {
		if (!toggle || !nav || open === drawerOpen()) {
			return;
		}
		header.classList.toggle('is-open', open);
		if (backdrop) {
			backdrop.classList.toggle('is-open', open);
		}
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		outside.forEach(function (el) {
			el.inert = open;
		});
		if (open) {
			lockScroll();
			(closeBtn || focusables(nav)[0] || nav).focus();
		} else {
			unlockScroll();
			if (restoreFocus) {
				toggle.focus({ preventScroll: true });
			}
		}
	}
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			setDrawer(!drawerOpen(), true);
		});
		if (closeBtn) {
			closeBtn.addEventListener('click', function () {
				setDrawer(false, true);
			});
		}
		if (backdrop) {
			backdrop.addEventListener('click', function () {
				setDrawer(false, true);
			});
		}
		nav.addEventListener('keydown', function (e) {
			if (!drawerOpen()) {
				return;
			}
			if (e.key === 'Escape') {
				e.preventDefault();
				setDrawer(false, true);
			} else if (e.key === 'Tab') {
				var items = focusables(nav);
				if (!items.length) {
					return;
				}
				var first = items[0];
				var last = items[items.length - 1];
				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});
		desktop.addEventListener('change', function (mq) {
			if (mq.matches) {
				setDrawer(false, false);
			}
		});
	}

	/* 3. Tools menu */
	var item = header.querySelector('[data-nav-menu]');
	var menuBtn = item && item.querySelector('.tt-nav__menu-btn');
	var panel = item && document.getElementById(menuBtn.getAttribute('aria-controls'));
	if (item && menuBtn && panel) {
		var openTimer = 0;
		var closeTimer = 0;
		var byHover = false;
		var links = function () {
			return Array.prototype.slice.call(panel.querySelectorAll('a[href]'));
		};
		var isOpen = function () {
			return item.classList.contains('is-open');
		};
		var fitViewport = function () {
			panel.style.setProperty('--tt-menu-shift', '0px');
			if (!desktop.matches) {
				return;
			}
			var r = panel.getBoundingClientRect();
			var gap = 12;
			var vw = document.documentElement.clientWidth;
			var shift = 0;
			if (r.right > vw - gap) {
				shift = vw - gap - r.right;
			} else if (r.left < gap) {
				shift = gap - r.left;
			}
			panel.style.setProperty('--tt-menu-shift', Math.round(shift) + 'px');
		};
		var setMenu = function (open, focusButton) {
			window.clearTimeout(openTimer);
			window.clearTimeout(closeTimer);
			if (open === isOpen()) {
				return;
			}
			item.classList.toggle('is-open', open);
			menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				fitViewport();
			} else {
				byHover = false;
				if (focusButton) {
					menuBtn.focus();
				}
			}
		};
		menuBtn.addEventListener('click', function () {
			if (isOpen() && byHover) {
				byHover = false; // Opened by hover: a click keeps it open.
				return;
			}
			setMenu(!isOpen(), false);
		});
		item.addEventListener('pointerenter', function (e) {
			if (e.pointerType !== 'mouse' || !desktop.matches || !finePointer.matches) {
				return;
			}
			window.clearTimeout(closeTimer);
			if (!isOpen()) {
				openTimer = window.setTimeout(function () {
					setMenu(true, false);
					byHover = true;
				}, 120);
			}
		});
		item.addEventListener('pointerleave', function (e) {
			if (e.pointerType !== 'mouse' || !desktop.matches) {
				return;
			}
			window.clearTimeout(openTimer);
			if (isOpen()) {
				closeTimer = window.setTimeout(function () {
					setMenu(false, false);
				}, 300);
			}
		});
		item.addEventListener('keydown', function (e) {
			var list = links();
			var i = list.indexOf(document.activeElement);
			var next = null;
			if (e.key === 'Escape' && isOpen()) {
				e.preventDefault();
				e.stopPropagation();
				setMenu(false, true);
				return;
			}
			if (e.target === menuBtn && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
				setMenu(true, false);
				byHover = false;
				next = e.key === 'ArrowDown' ? list[0] : list[list.length - 1];
			} else if (i > -1) {
				if (e.key === 'ArrowDown') {
					next = list[(i + 1) % list.length];
				} else if (e.key === 'ArrowUp') {
					next = list[(i - 1 + list.length) % list.length];
				} else if (e.key === 'Home') {
					next = list[0];
				} else if (e.key === 'End') {
					next = list[list.length - 1];
				}
			}
			if (next) {
				e.preventDefault();
				next.focus();
			}
		});
		// Desktop: focus leaving the menu closes it. In the drawer it is an accordion and stays.
		item.addEventListener('focusout', function (e) {
			if (desktop.matches && isOpen() && e.relatedTarget && !item.contains(e.relatedTarget)) {
				setMenu(false, false);
			}
		});
		document.addEventListener('click', function (e) {
			if (isOpen() && desktop.matches && !item.contains(e.target)) {
				setMenu(false, false);
			}
		});
		desktop.addEventListener('change', function () {
			setMenu(false, false);
		});
		window.addEventListener('resize', function () {
			if (isOpen()) {
				fitViewport();
			}
		});
	}

	/* 4. Tool search */
	var dialog = document.getElementById('tt-tool-search');
	if (dialog && typeof dialog.showModal === 'function') {
		var input = dialog.querySelector('[data-search-input]');
		var rows = Array.prototype.slice.call(dialog.querySelectorAll('[data-search-text]'));
		var empty = dialog.querySelector('[data-search-empty]');
		var count = dialog.querySelector('[data-search-count]');
		var listEl = dialog.querySelector('[data-search-list]');
		var opener = null;
		var visibleLinks = function () {
			return rows.filter(function (r) {
				return !r.hidden;
			}).map(function (r) {
				return r.querySelector('a');
			});
		};
		var countTimer = 0;
		var filter = function () {
			var words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
			var shown = 0;
			rows.forEach(function (r) {
				var text = r.getAttribute('data-search-text');
				var match = words.every(function (w) {
					return text.indexOf(w) > -1;
				});
				r.hidden = !match;
				shown += match ? 1 : 0;
			});
			empty.hidden = shown > 0;
			listEl.hidden = shown === 0;
			window.clearTimeout(countTimer);
			countTimer = window.setTimeout(function () {
				count.textContent = words.length ? (shown === 1 ? count.getAttribute('data-one') : count.getAttribute('data-many').replace('%d', shown)) : '';
			}, 250);
		};
		var openSearch = function (from) {
			opener = from;
			if (drawerOpen()) {
				setDrawer(false, false);
				opener = toggle;
			}
			input.value = '';
			filter();
			dialog.showModal();
			lockScroll();
			input.focus();
		};
		Array.prototype.forEach.call(document.querySelectorAll('[data-search-open]'), function (b) {
			b.addEventListener('click', function () {
				openSearch(b);
			});
		});
		dialog.addEventListener('close', function () {
			unlockScroll();
			if (opener && opener.isConnected) {
				opener.focus({ preventScroll: true }); // keep the reader's place on the page
			}
		});
		dialog.querySelector('[data-search-close]').addEventListener('click', function () {
			dialog.close();
		});
		// A click on the backdrop (the dialog box itself, outside its panel) closes it.
		dialog.addEventListener('click', function (e) {
			if (e.target === dialog) {
				dialog.close();
			}
		});
		input.addEventListener('input', filter);
		dialog.addEventListener('keydown', function (e) {
			var list = visibleLinks();
			var i = list.indexOf(document.activeElement);
			// One Escape closes (in a search box with text, Chrome would only clear the text).
			if (e.key === 'Escape') {
				e.preventDefault();
				dialog.close();
				return;
			}
			if (e.key === 'ArrowDown' && list.length) {
				e.preventDefault();
				list[i < 0 ? 0 : Math.min(i + 1, list.length - 1)].focus();
			} else if (e.key === 'ArrowUp' && i > -1) {
				e.preventDefault();
				(i === 0 ? input : list[i - 1]).focus();
			} else if (e.key === 'Enter' && e.target === input && list.length) {
				e.preventDefault();
				window.location.href = list[0].href;
			}
		});
	}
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
