/**
 * Hours calculator: browser controller. Nothing is stored or sent anywhere.
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { MAX_ROWS, calculate, normalizeRow, formatHM, formatDecimal, toDaysHM } from './engine.js';
import { stickyBar } from '../shared/sticky-bar.js';
import { liveRegion } from '../shared/live.js';


function initHc(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const form = root.querySelector('form');
	const list = root.querySelector('[data-rows]');
	const tpl = root.querySelector('template[data-template="row"]');
	const errorBox = root.querySelector('[data-error]');
	const status = root.querySelector('[data-status]');
	const addBtn = root.querySelector('[data-action="add"]');
	const live = root.querySelector('[data-live]');
	const result = root.querySelector('.tt-result');
	const bar = root.querySelector('[data-bar]');
	const out = (k, v) => root.querySelectorAll(`[data-out="${k}"], [data-bar-out="${k}"]`).forEach((n) => (n.textContent = v));
	let serial = list.children.length;
	let current = null;

	const rows = () => [...list.querySelectorAll('[data-row]')];
	const read = () => rows().map((r) => ({
		sign: Number(r.querySelector('[data-field="sign"]').value),
		hours: r.querySelector('[data-field="hours"]').value,
		minutes: r.querySelector('[data-field="minutes"]').value,
	}));

	const renumber = () => {
		const all = rows();
		all.forEach((r, i) => {
			r.querySelectorAll('[data-rownum]').forEach((s) => (s.textContent = fill(t.row, String(i + 1))));
			r.querySelector('[data-remove-label]').textContent = fill(t.remove, String(i + 1));
			r.querySelector('[data-action="remove"]').hidden = all.length < 2;
		});
		addBtn.disabled = all.length >= MAX_ROWS;
	};

	// Screen-reader summary (tools/shared/live.js): never a total that is no longer on screen.
	const region = liveRegion(live);
	const announce = (text) => region.update(text);

	const render = () => {
		const res = calculate(read());
		current = res;
		rows().forEach((r, i) => {
			const code = res.codes[i];
			r.querySelectorAll('input').forEach((inp) => {
				const field = inp.getAttribute('data-field');
				const v = inp.value.trim();
				// Mark only the field that is wrong (the other one may be fine).
				const bad = !!code && v !== '' && (!/^\d{0,5}([.,]\d{1,4})?$/.test(v) || (field === 'minutes' && !/^\d+$/.test(v)));
				inp.setAttribute('aria-invalid', bad ? 'true' : 'false');
			});
			const msg = r.querySelector('[data-row-error]');
			msg.textContent = code ? (t.rowErrors[code] || t.rowErrors.invalid) : '';
			msg.hidden = !code;
			r.classList.toggle('has-error', !!code);
		});
		const bad = res.errors.length > 0;
		errorBox.hidden = !bad;
		errorBox.textContent = bad ? fill(res.errors.length === 1 ? t.error1 : t.error, res.errors.map((i) => String(i + 1)).join(', ')) : '';
		result.classList.toggle('is-invalid', bad);
		status.hidden = bad || res.hasData;
		if (bad) {
			['hm', 'dec', 'mins', 'days'].forEach((k) => out(k, '—'));
			announce(errorBox.textContent);
		} else {
			const d = toDaysHM(res.total);
			out('hm', formatHM(res.total));
			out('dec', formatDecimal(res.total));
			out('mins', String(res.total));
			out('days', `${res.total < 0 ? '-' : ''}${fill(t.days, String(d.days), String(d.hours), String(d.minutes))}`);
			announce(res.hasData ? fill(t.live, formatHM(res.total), formatDecimal(res.total)) : t.empty);
		}
		updateBar();
	};

	// Leaving a minutes field: 90 minutes show as 1 hour 30 minutes (the total is the same).
	const normalize = (input) => {
		if (input.getAttribute('data-field') !== 'minutes') return;
		const r = input.closest('[data-row]');
		const n = normalizeRow({ hours: r.querySelector('[data-field="hours"]').value, minutes: input.value });
		const note = r.querySelector('[data-row-note]');
		if (!n) {
			note.hidden = true;
			return;
		}
		r.querySelector('[data-field="hours"]').value = n.hours;
		input.value = n.minutes;
		note.textContent = fill(t.moved, String(n.moved / 60), String(n.moved));
		note.hidden = false;
	};

	const addRow = () => {
		if (rows().length >= MAX_ROWS) return;
		const html = tpl.innerHTML.replace(/__I__/g, String(serial++));
		list.insertAdjacentHTML('beforeend', html);
		renumber();
		rows().at(-1).querySelector('[data-field="hours"]').focus();
	};

	// Narrow screens: a total bar while the rows are on screen and the result panel is not.
	// Only with a real total (never empty, 0:00 or an error), and never over the first two
	// rows, the focused field or the buttons (tools/shared/sticky-bar.js).
	const seen = { rows: false, result: false };
	const updateBar = stickyBar({
		bar,
		wanted: () => !!current && current.hasData && !current.errors.length && seen.rows && !seen.result,
		keepClear: () => rows().slice(0, 2).concat([...root.querySelectorAll('[data-action="add"], [data-action="clear"]')]),
	});
	if ('IntersectionObserver' in window) {
		const io = new IntersectionObserver((entries) => {
			entries.forEach((e) => (seen[e.target === result ? 'result' : 'rows'] = e.isIntersecting));
			updateBar();
		}, { threshold: [0, 0.2] });
		io.observe(list);
		io.observe(result);
	}

	form.addEventListener('submit', (e) => e.preventDefault());
	form.addEventListener('input', (e) => {
		const note = e.target.closest('[data-row]') && e.target.closest('[data-row]').querySelector('[data-row-note]');
		if (note) note.hidden = true;
		render();
	});
	form.addEventListener('change', (e) => {
		normalize(e.target);
		render();
	});
	addBtn.addEventListener('click', addRow);
	list.addEventListener('click', (e) => {
		const btn = e.target.closest('[data-action="remove"]');
		if (!btn) return;
		const row = btn.closest('[data-row]');
		const next = row.nextElementSibling || row.previousElementSibling;
		row.remove();
		renumber();
		render();
		if (next) next.querySelector('[data-field="hours"]').focus();
	});
	root.querySelector('[data-action="clear"]').addEventListener('click', () => {
		rows().forEach((r, i) => {
			if (i > 1) r.remove();
			else r.querySelectorAll('input').forEach((inp) => (inp.value = ''));
			r.querySelector('[data-field="sign"]').value = '1';
			r.querySelector('[data-row-note]').hidden = true;
		});
		renumber();
		render();
		region.say(t.cleared);
		rows()[0].querySelector('[data-field="hours"]').focus();
	});
	renumber();
	render();
	region.flush(); // the summary matches the screen from the start
}

document.querySelectorAll('[data-tt-hc]').forEach(initHc);
