/**
 * Paycheck calculator: browser controller. Recalculates on every change (no Calculate button).
 * Inputs stay in this browser (localStorage only). The page's state comes from data-state;
 * saved entries never override it. bin/build-assets.mjs bundles this file with engine.js.
 */
import { calculate, formatMoney, formatPercent, STATES } from './engine.js';

const STORE = 'timetools-paycheck-v1';
const TEXT = ['payType', 'rate', 'hours', 'otHours', 'otMult', 'salary', 'frequency', 'status', 'dependents', 'otherIncome', 'deductions', 'extra', 'k401', 'cafeteria', 'postTax', 'ytd'];
const CHECKS = ['step2', 'paidLeaveEmployerPays', 'waCaresExempt'];
const DEFAULTS = { payType: 'hourly', rate: '25', hours: '40', otHours: '', otMult: '1.5', salary: '60000', frequency: 'biweekly', status: 'single' };

function initPaycheck(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const form = root.querySelector('form');
	const el = (name) => form.elements[name];
	const live = root.querySelector('[data-live]');
	const rows = root.querySelector('[data-rows]');
	const out = (k, v) => {
		const n = root.querySelector(`[data-out="${k}"]`);
		if (n) n.textContent = v;
	};
	let last = null;
	let liveTimer = 0;

	const read = () => {
		const d = { state: el('state').value };
		TEXT.forEach((f) => {
			d[f] = f === 'payType' ? form.querySelector('[name="payType"]:checked').value : el(f).value;
		});
		CHECKS.forEach((f) => (d[f] = el(f).checked));
		return d;
	};
	const write = (d) => {
		TEXT.forEach((f) => {
			if (d[f] === undefined) return;
			if (f === 'payType') {
				const r = form.querySelector(`[name="payType"][value="${d[f] === 'salary' ? 'salary' : 'hourly'}"]`);
				r.checked = true;
			} else if (el(f)) el(f).value = d[f];
		});
		CHECKS.forEach((f) => {
			if (d[f] !== undefined) el(f).checked = !!d[f];
		});
	};
	const save = () => {
		try {
			const d = read();
			delete d.state; // each page opens on its own state
			localStorage.setItem(STORE, JSON.stringify(d));
		} catch (e) {
			/* Storage off or full: the calculator still works. */
		}
	};

	const updateModes = () => {
		const type = form.querySelector('[name="payType"]:checked').value;
		root.querySelectorAll('[data-mode]').forEach((g) => (g.hidden = g.getAttribute('data-mode') !== type));
		const state = STATES[el('state').value];
		root.querySelector('[data-wa]').hidden = !state || !state.premiums.length;
	};

	const showErrors = (errors) => {
		root.querySelectorAll('[data-error]').forEach((p) => {
			const key = p.getAttribute('data-error');
			const code = errors[key];
			const input = el(key);
			let msg = '';
			if (key === 'deductionsTotal') msg = code ? t.errors.deductionsTotal : '';
			else if (code) msg = (t.errors[key] || t.errors.money)[code] || t.errors.money.invalid;
			p.textContent = msg;
			p.hidden = !msg;
			if (input && input.setAttribute) {
				if (msg) input.setAttribute('aria-invalid', 'true');
				else input.removeAttribute('aria-invalid');
			}
		});
		// An error inside the closed "Optional details" box opens it, so it can be seen.
		const more = root.querySelector('[data-more]');
		if (Object.keys(errors).some((k) => more.querySelector(`[data-error="${k}"]`))) more.open = true;
	};

	const lineLabel = (l, r) => (l.key === 'stateIncomeTax' ? fill(t.lines.stateIncomeTax, r.stateName) : t.lines[l.key]);
	const lineNote = (l, r) => {
		if (l.key === 'stateIncomeTax' && l.noIncomeTax) return fill(t.noStateTax, r.stateName);
		if (l.key === 'waCares' && l.off) return t.exemptNote;
		if (l.key === 'waPaidLeave' && l.off) return t.employerPay;
		if (l.key === 'waPaidLeave' && l.capped) return t.capNote;
		return '';
	};
	const visible = (r) => r.lines.filter((l) => l.key !== 'addlMedicare' || l.applies);

	const row = (label, a, b, cls, note) => {
		const tr = document.createElement('tr');
		if (cls) tr.className = cls;
		const th = document.createElement('th');
		th.scope = 'row';
		th.textContent = label;
		if (note) {
			const s = document.createElement('span');
			s.className = 'tt-pc__note';
			s.textContent = note;
			th.append(s);
		}
		const c1 = document.createElement('td');
		c1.textContent = a;
		const c2 = document.createElement('td');
		c2.textContent = b;
		tr.append(th, c1, c2);
		return tr;
	};

	const render = () => {
		updateModes();
		const r = calculate(read());
		showErrors(r.ok ? {} : r.errors);
		const fix = root.querySelector('[data-fix]');
		root.querySelector('[data-result]').classList.toggle('is-invalid', !r.ok);
		if (!r.ok) {
			last = null;
			fix.textContent = t.fixErrors;
			fix.hidden = false;
			out('net', '—');
			out('netYear', '\u00a0'); // keeps its line so nothing below moves
			out('effective', '—');
			out('keep', '—');
			rows.replaceChildren();
			return r;
		}
		fix.hidden = true;
		last = r;
		const minus = (c) => (c ? `−${formatMoney(c)}` : formatMoney(0));
		const frag = document.createDocumentFragment();
		frag.append(row(t.lines.gross, formatMoney(r.gross.perCheck), formatMoney(r.gross.perYear), 'tt-pc__gross'));
		visible(r).forEach((l) => frag.append(row(lineLabel(l, r), minus(l.perCheck), minus(l.perYear), l.key === 'stateIncomeTax' ? 'tt-pc__state' : '', lineNote(l, r))));
		frag.append(row(t.lines.net, formatMoney(r.net.perCheck), formatMoney(r.net.perYear), 'tt-pc__net'));
		rows.replaceChildren(frag);
		out('net', formatMoney(r.net.perCheck));
		out('netYear', `${formatMoney(r.net.perYear)} ${t.perYear.toLowerCase()}`);
		out('freq', `${r.stateName} · ${t.freq[r.frequency]}`);
		out('effective', formatPercent(r.effectiveTaxRate));
		out('keep', formatPercent(r.takeHomeShare));
		out('basis', r.annualised ? t.annualised : t.ytdNote);
		clearTimeout(liveTimer);
		liveTimer = setTimeout(() => {
			if (last) live.textContent = fill(t.live, formatMoney(last.net.perCheck), formatMoney(last.gross.perCheck));
		}, 1200);
		return r;
	};

	const summaryText = () => {
		const r = last;
		const v = r.values;
		const pay = v.payType === 'hourly'
			? fill(t.hourlyLine, formatMoney(v.rate), String(v.hours), String(v.otHours || 0), String(v.otMult))
			: fill(t.salaryLine, formatMoney(v.salary));
		const lines = [
			t.summaryTitle,
			`${r.stateName} · ${pay} · ${t.freq[r.frequency]} · ${t.status[r.status]}`,
			'',
			`${t.lines.gross}: ${formatMoney(r.gross.perCheck)} (${formatMoney(r.gross.perYear)} ${t.perYear.toLowerCase()})`,
		];
		visible(r).forEach((l) => {
			const note = lineNote(l, r);
			lines.push(`${lineLabel(l, r)}: ${formatMoney(l.perCheck)} (${formatMoney(l.perYear)} ${t.perYear.toLowerCase()})${note ? ` - ${note}` : ''}`);
		});
		lines.push(
			`${t.lines.net}: ${formatMoney(r.net.perCheck)} (${formatMoney(r.net.perYear)} ${t.perYear.toLowerCase()})`,
			`${t.effective}: ${formatPercent(r.effectiveTaxRate)} · ${t.keepShare}: ${formatPercent(r.takeHomeShare)}`,
			'',
			r.annualised ? t.annualised : t.ytdNote,
			t.disclaimer,
			window.location.href.split('#')[0]
		);
		return lines.join('\n');
	};

	const copyText = (text) => {
		const done = (ok) => (live.textContent = ok ? t.copied : t.copyFailed);
		const fallback = () => {
			const ta = document.createElement('textarea');
			ta.className = 'screen-reader-text';
			ta.value = text;
			document.body.append(ta);
			ta.select();
			let ok = false;
			try {
				ok = document.execCommand('copy');
			} catch (e) {
				ok = false;
			}
			ta.remove();
			done(ok);
		};
		if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(() => done(true), fallback);
		else fallback();
	};

	const focusFirstError = (r) => {
		const key = Object.keys(r.errors)[0];
		if (key && el(key) && el(key).focus) el(key).focus();
	};

	const actions = {
		print() {
			const r = render();
			if (!r.ok) return focusFirstError(r);
			const sheet = root.querySelector('[data-print]');
			sheet.textContent = summaryText();
			document.documentElement.classList.add('tt-pc-printing');
			const restore = () => {
				document.documentElement.classList.remove('tt-pc-printing');
				window.removeEventListener('afterprint', restore);
			};
			window.addEventListener('afterprint', restore);
			window.print();
		},
		copy() {
			const r = render();
			if (!r.ok) return focusFirstError(r);
			copyText(summaryText());
		},
		reset() {
			const state = el('state').value;
			form.reset();
			el('state').value = state;
			write(DEFAULTS);
			render();
			try {
				localStorage.removeItem(STORE);
			} catch (e) {
				/* ignore */
			}
			live.textContent = t.reset;
		},
	};

	form.addEventListener('submit', (e) => e.preventDefault()); // Enter never reloads the page.
	form.addEventListener('input', () => {
		render();
		save();
	});
	form.addEventListener('change', () => {
		render();
		save();
	});
	root.addEventListener('click', (e) => {
		const btn = e.target.closest('[data-action]');
		if (btn && actions[btn.getAttribute('data-action')]) actions[btn.getAttribute('data-action')]();
	});

	const pageState = root.getAttribute('data-state');
	if (STATES[pageState]) el('state').value = pageState;
	try {
		const saved = JSON.parse(localStorage.getItem(STORE) || 'null');
		if (saved && typeof saved === 'object') write(saved);
	} catch (e) {
		/* ignore */
	}
	const sheet = document.createElement('pre');
	sheet.className = 'tt-pc__print';
	sheet.setAttribute('data-print', '');
	sheet.setAttribute('aria-hidden', 'true');
	root.append(sheet);
	render();
}

document.querySelectorAll('[data-tt-paycheck]').forEach(initPaycheck);
