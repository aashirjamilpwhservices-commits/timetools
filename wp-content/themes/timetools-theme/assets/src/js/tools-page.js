/* Tools page (/tools/): group chips and the search box filter the cards in place. Vanilla JS.
   Every card stays in the HTML. The chosen group lives only in the URL hash (#group-slug),
   set with history.replaceState so the page never jumps or reloads. Without JavaScript the
   chips are ordinary links to the group sections. Searching happens in the browser only. */
(function () {
	'use strict';
	var page = document.querySelector('[data-tools-page]');
	if (!page) {
		return;
	}
	var chips = Array.prototype.slice.call(page.querySelectorAll('[data-chip]'));
	var groups = Array.prototype.slice.call(page.querySelectorAll('[data-tools-group]'));
	var cards = Array.prototype.slice.call(page.querySelectorAll('[data-tool-card]'));
	var search = page.querySelector('[data-tools-search]');
	var count = page.querySelector('[data-tools-count]');
	var empty = page.querySelector('[data-tools-empty]');
	var reset = page.querySelector('[data-tools-reset]');
	var current = 'all';
	var countTimer = 0;

	function known(slug) {
		return chips.some(function (c) {
			return c.getAttribute('data-chip') === slug;
		});
	}
	function apply(announce) {
		var words = search ? search.value.toLowerCase().trim().split(/\s+/).filter(Boolean) : [];
		var shown = 0;
		groups.forEach(function (g) {
			var inGroup = current === 'all' || g.getAttribute('data-tools-group') === current;
			var visible = 0;
			Array.prototype.forEach.call(g.querySelectorAll('[data-tool-card]'), function (card) {
				var text = card.getAttribute('data-search-text') || '';
				var match = inGroup && words.every(function (w) {
					return text.indexOf(w) > -1;
				});
				card.hidden = !match;
				visible += match ? 1 : 0;
			});
			g.hidden = visible === 0;
			shown += visible;
		});
		chips.forEach(function (c) {
			if (c.getAttribute('data-chip') === current) {
				c.setAttribute('aria-current', 'true');
			} else {
				c.removeAttribute('aria-current');
			}
		});
		if (empty) {
			empty.hidden = shown > 0;
		}
		if (count) {
			var text = shown === 1 ? count.getAttribute('data-one') : count.getAttribute('data-many').replace('%d', shown);
			window.clearTimeout(countTimer);
			// Typing: announce once the visitor pauses, not on every key.
			countTimer = window.setTimeout(function () {
				count.textContent = text;
			}, announce ? 300 : 0);
		}
	}
	function setGroup(slug) {
		current = known(slug) ? slug : 'all';
		var url = window.location.pathname + window.location.search + (current === 'all' ? '' : '#' + current);
		window.history.replaceState(null, '', url);
		apply(false);
	}
	chips.forEach(function (c) {
		c.addEventListener('click', function (e) {
			e.preventDefault();
			setGroup(c.getAttribute('data-chip'));
		});
	});
	if (search) {
		search.addEventListener('input', function () {
			apply(true);
		});
	}
	if (reset) {
		reset.addEventListener('click', function () {
			if (search) {
				search.value = '';
			}
			setGroup('all');
			(search || chips[0] || page).focus();
		});
	}
	function fromHash() {
		var slug = decodeURIComponent(window.location.hash.slice(1));
		if (known(slug) && slug !== current) {
			current = slug;
			apply(false);
			return true;
		}
		return false;
	}
	window.addEventListener('hashchange', fromHash);
	// A shared link with #group opens filtered, at the top of the page (not jumped down).
	if (fromHash()) {
		window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
	}
	if (!cards.length && empty) {
		empty.hidden = false;
	}
})();
