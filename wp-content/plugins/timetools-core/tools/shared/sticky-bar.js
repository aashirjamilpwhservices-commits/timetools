/**
 * Shared rule for the tools' sticky result bars (paycheck, time card, hours calculator).
 * bin/build-assets.mjs inlines this file into each tool bundle that imports it.
 *
 * The bar is a visual copy of the result (aria-hidden; screen readers get the live summary).
 * It is shown only when all of these hold:
 *   - there is a real result (never an empty, stale or example amount);
 *   - the tool says it may show (for example, the full result panel is off screen);
 *   - it would not sit over any "keep clear" element that is on screen: the tool's first
 *     field rows and the Clear / Copy / Print / Share buttons;
 *   - it would not sit over the field that has focus. When the visitor has just moved to a
 *     field (focusin), the bar shows and the page scrolls the field clear of it instead.
 * It is fully opaque and appears without a fade (CSS), so nothing ever shows through it.
 *
 * @param {object}   o
 * @param {Element}  o.bar        The bar element (hidden with the class "is-shown" removed).
 * @param {Function} o.wanted     () => boolean: the tool's own reasons to show the bar.
 * @param {Function} o.keepClear  () => Element[]: elements the bar must never cover.
 * @param {Function} [o.onToggle] (on) => void: called when the bar shows or hides.
 * @return {Function} update(): re-check now (call after every render).
 */
export function stickyBar({ bar, wanted, keepClear, onToggle }) {
	let on = bar.classList.contains('is-shown');
	let frame = 0;
	const GAP = 8;

	// Where the bar is (or would be) on screen. It keeps its layout while hidden
	// (visibility, not display), so this is right in both states.
	const zone = () => bar.getBoundingClientRect();
	const covers = (b, el) => {
		if (!el || !el.getClientRects().length) return false;
		const r = el.getBoundingClientRect();
		if (!r.width || r.bottom <= 0 || r.top >= window.innerHeight) return false;
		return r.bottom > b.top - GAP && r.top < b.bottom;
	};

	const set = (next) => {
		if (next === on) return;
		on = next;
		bar.classList.toggle('is-shown', on);
		if (onToggle) onToggle(on);
	};

	// Set on focusin: the visitor just moved to a field, so the bar may show and the field
	// is scrolled clear of it. While they scroll themselves, a covered field hides the bar
	// instead, so the page never fights their scrolling.
	let justFocused = null;

	const update = () => {
		frame = 0;
		const target = justFocused;
		justFocused = null;
		if (!wanted()) return set(false);
		const b = zone();
		if (keepClear().some((el) => covers(b, el))) return set(false);
		const focused = document.activeElement && document.activeElement.matches && document.activeElement.matches('input, select, textarea, button') ? document.activeElement : null;
		if (!focused || !covers(b, focused)) return set(true);
		if (focused !== target || !focused.matches('input, select, textarea')) return set(false);
		set(true);
		window.scrollBy(0, focused.getBoundingClientRect().bottom - b.top + 12);
	};
	const schedule = () => {
		if (!frame) frame = requestAnimationFrame(update);
	};

	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule, { passive: true });
	document.addEventListener('focusin', (e) => {
		// Measured a frame later, after the browser's own scroll to the focused field.
		requestAnimationFrame(() => {
			justFocused = e.target;
			schedule();
		});
	});
	document.addEventListener('focusout', schedule);
	return update;
}
