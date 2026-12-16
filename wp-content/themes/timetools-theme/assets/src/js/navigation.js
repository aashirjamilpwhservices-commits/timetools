/* Mobile navigation toggle. Vanilla JS, no dependencies.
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
