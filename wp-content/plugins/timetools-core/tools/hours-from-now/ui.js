/**
 * Hours from now: browser controller. Reads the device clock; nothing is stored or sent.
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { parseAmount, shift, dayDifference, breakdown, startFromClock } from './engine.js';

function initHfn(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const locale = document.documentElement.lang || 'en-US';
	const hours = root.querySelector('#tt-hfn-hours');
	const dir = root.querySelector('#tt-hfn-dir');
	const start = root.querySelector('#tt-hfn-start');
	const out = root.querySelector('output');
	const quick = root.querySelector('[data-quick]');
	const time = (ms) => new Date(ms).toLocaleTimeString(locale, { hour: 'numeric', minute: '2-digit' });
	const date = (ms) => new Date(ms).toLocaleDateString(locale, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
	const dayWord = (n) => (n === 0 ? t.today : n === 1 ? t.tomorrow : n === -1 ? t.yesterday : fill(n > 0 ? t.daysLater : t.daysEarly, String(Math.abs(n))));
	const short = (ms, base) => {
		const d = new Date(ms);
		const n = dayDifference(base, ms);
		return n === 0 ? time(ms) : `${time(ms)} · ${d.toLocaleDateString(locale, { month: 'short', day: 'numeric' })}`;
	};

	const show = (value, sub, sub2, error) => {
		out.classList.toggle('is-error', !!error);
		out.querySelector('[data-value]').textContent = error || value;
		out.querySelector('[data-sub]').textContent = sub || '';
		out.querySelector('[data-sub2]').textContent = sub2 || '';
	};

	const base = () => {
		const now = Date.now();
		const s = startFromClock(start.value, now);
		start.setAttribute('aria-invalid', s && s.error ? 'true' : 'false');
		if (s && s.error) return { error: true, now };
		return { ms: s == null ? now : s, typed: s != null, now };
	};

	const render = () => {
		const b = base();
		const a = parseAmount(hours.value);
		hours.setAttribute('aria-invalid', a && a.error ? 'true' : 'false');
		if (b.error) show('', '', '', t.badStart);
		else if (!a) show('—');
		else if (a.error) show('', '', '', a.error === 'too-large' ? t.tooLarge : t.invalid);
		else {
			const res = shift(b.ms, a.minutes, Number(dir.value) < 0 ? -1 : 1);
			const n = dayDifference(b.now, res);
			const span = breakdown(a.minutes);
			const from = b.typed ? `${time(b.ms)} ${t.today}` : t.now;
			const spanText = span.days > 0 ? ` ${fill(t.span, String(span.days), String(span.hours), String(span.minutes))}` : '';
			show(`${time(res)}, ${dayWord(n)}`, date(res), `${fill(t.fromStart, from)}${spanText}`);
		}
		if (!b.error) renderQuick(b.ms);
	};

	const renderQuick = (ms) => {
		quick.querySelectorAll('tr[data-hours]').forEach((tr) => {
			const h = Number(tr.dataset.hours);
			const [later, ago] = tr.querySelectorAll('td');
			later.textContent = short(shift(ms, h * 60, 1), ms);
			ago.textContent = short(shift(ms, h * 60, -1), ms);
		});
	};

	root.querySelector('form').addEventListener('submit', (e) => e.preventDefault());
	hours.addEventListener('input', render);
	dir.addEventListener('change', render);
	start.addEventListener('input', render);
	render();
	// Keep "now" current: refresh at the start of each minute while no start time is typed.
	const tick = () => {
		if (!start.value.trim()) render();
		setTimeout(tick, 60000 - (Date.now() % 60000) + 50);
	};
	setTimeout(tick, 60000 - (Date.now() % 60000) + 50);
}

document.querySelectorAll('[data-tt-hfn]').forEach(initHfn);
