/**
 * Military time converter: browser controller. Nothing is stored or sent anywhere.
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { parseMilitary, parseStandard, describe } from './engine.js';

function initMilitary(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const live = root.querySelector('[data-live]');
	let liveTimer = 0;
	// One announcement for both boxes, once typing pauses.
	const announce = (text) => {
		clearTimeout(liveTimer);
		liveTimer = setTimeout(() => {
			if (live.textContent !== text) live.textContent = text;
		}, 600);
	};
	const sayTime = (d) => announce(t.live.replace('%1$s', d.standard).replace('%2$s', d.military).replace('%3$s', `“${d.spoken}”`));
	const show = (form, value, said, error) => {
		const out = form.querySelector('output');
		out.classList.toggle('is-error', !!error);
		out.querySelector('[data-value]').textContent = error || value;
		out.querySelector('[data-said]').textContent = said ? `${t.said}: “${said}”` : '';
		form.querySelector('input').setAttribute('aria-invalid', error ? 'true' : 'false');
	};

	const std = root.querySelector('[data-mt="standard"]');
	const mil = root.querySelector('[data-mt="military"]');
	const stdInput = std.querySelector('input');
	const stdMer = std.querySelector('select');
	const milInput = mil.querySelector('input');

	// A valid entry in either box fills the other box too, so both always show the same time.
	const fillStandard = (minutes) => {
		const m = minutes % 1440;
		const h = Math.floor(m / 60) % 12 || 12;
		stdInput.value = `${h}:${String(m % 60).padStart(2, '0')}`;
		stdMer.value = m < 720 ? 'am' : 'pm';
	};
	const fromStandard = () => {
		const r = parseStandard(stdInput.value, stdMer.value);
		if (!r) return show(std, '—');
		if (r.error) {
			announce(r.error === 'ambiguous' ? t.ambiguous : t.invalidStd);
			return show(std, '', '', r.error === 'ambiguous' ? t.ambiguous : t.invalidStd);
		}
		const d = describe(r.minutes);
		show(std, d.military, d.spoken);
		milInput.value = d.military;
		show(mil, d.standard, d.spoken);
		sayTime(d);
	};
	const fromMilitary = () => {
		const r = parseMilitary(milInput.value);
		if (!r) return show(mil, '—');
		if (r.error) {
			announce(t.invalidMil);
			return show(mil, '', '', t.invalidMil);
		}
		const d = describe(r.minutes);
		show(mil, d.standard, d.spoken);
		fillStandard(r.minutes);
		show(std, d.military, d.spoken);
		sayTime(d);
	};

	[std, mil].forEach((f) => f.addEventListener('submit', (e) => e.preventDefault()));
	stdInput.addEventListener('input', fromStandard);
	stdMer.addEventListener('change', fromStandard);
	// Typing "pm" or "am" also sets the select, so the two never disagree.
	stdInput.addEventListener('change', () => {
		const m = /([ap])\.?m?\.?\s*$/i.exec(stdInput.value.trim());
		if (m) stdMer.value = m[1].toLowerCase() === 'a' ? 'am' : 'pm';
		fromStandard();
	});
	milInput.addEventListener('input', fromMilitary);
}

document.querySelectorAll('[data-tt-military]').forEach(initMilitary);
