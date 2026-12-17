/**
 * Hours calculator: browser controller. Nothing is stored or sent anywhere.
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { MAX_ROWS, calculate, formatHM, formatDecimal, toDaysHM } from './engine.js';

function initHc(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const form = root.querySelector('form');
	const list = root.querySelector('[data-rows]');
	const tpl = root.querySelector('template[data-template="row"]');
	const errorBox = root.querySelector('[data-error]');
	const addBtn = root.querySelector('[data-action="add"]');
	const live = root.querySelector('.tt-result');
	const out = (k, v) => (root.querySelector(`[data-out="${k}"]`).textContent = v);
	let serial = list.children.length;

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

	const render = () => {
		const res = calculate(read());
		rows().forEach((r, i) => {
			const bad = res.errors.includes(i);
			r.querySelectorAll('input').forEach((inp) => inp.setAttribute('aria-invalid', bad ? 'true' : 'false'));
		});
		errorBox.hidden = res.errors.length === 0;
		errorBox.textContent = res.errors.length ? t.error : '';
		const d = toDaysHM(res.total);
		out('hm', formatHM(res.total));
		out('dec', formatDecimal(res.total));
		out('mins', String(res.total));
		out('days', `${res.total < 0 ? '-' : ''}${fill(t.days, String(d.days), String(d.hours), String(d.minutes))}`);
	};

	const addRow = () => {
		if (rows().length >= MAX_ROWS) return;
		const html = tpl.innerHTML.replace(/__I__/g, String(serial++));
		list.insertAdjacentHTML('beforeend', html);
		renumber();
		rows().at(-1).querySelector('[data-field="hours"]').focus();
	};

	form.addEventListener('submit', (e) => e.preventDefault());
	form.addEventListener('input', render);
	form.addEventListener('change', render);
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
		});
		renumber();
		render();
		live.setAttribute('aria-label', t.cleared);
		rows()[0].querySelector('[data-field="hours"]').focus();
	});
	renumber();
	render();
}

document.querySelectorAll('[data-tt-hc]').forEach(initHc);
