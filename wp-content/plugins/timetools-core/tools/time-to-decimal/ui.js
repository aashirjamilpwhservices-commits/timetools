/**
 * Time to decimal converter: browser controller. Nothing is stored or sent anywhere.
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { parseHoursMinutes, parseDecimalHours, toDecimal, toHM } from './engine.js';

function initDecimal(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const show = (form, value, sub, error) => {
		const out = form.querySelector('output');
		out.classList.toggle('is-error', !!error);
		out.querySelector('[data-value]').textContent = error || value;
		out.querySelector('[data-sub]').textContent = sub || '';
		form.querySelector('input').setAttribute('aria-invalid', error ? 'true' : 'false');
	};
	const to = root.querySelector('[data-td="to-decimal"]');
	const from = root.querySelector('[data-td="from-decimal"]');
	const hm = to.querySelector('input');
	const places = to.querySelector('select');
	const dec = from.querySelector('input');

	const toDec = () => {
		const r = parseHoursMinutes(hm.value);
		if (!r) return show(to, '', t.emptyHM);
		if (r.error) return show(to, '', '', t.invalidHM);
		show(to, toDecimal(r.minutes, Number(places.value)), fill(t.mins, String(r.minutes)));
	};
	const fromDec = () => {
		const r = parseDecimalHours(dec.value);
		if (!r) return show(from, '', t.emptyDec);
		if (r.error) return show(from, '', '', t.invalidDec);
		show(from, toHM(r.minutes), fill(t.hm, String(Math.floor(r.minutes / 60)), String(r.minutes % 60)));
	};
	[to, from].forEach((f) => f.addEventListener('submit', (e) => e.preventDefault()));
	hm.addEventListener('input', toDec);
	places.addEventListener('change', toDec);
	dec.addEventListener('input', fromDec);
}

document.querySelectorAll('[data-tt-decimal]').forEach(initDecimal);
