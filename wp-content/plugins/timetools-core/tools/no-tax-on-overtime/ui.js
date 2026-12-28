/**
 * No Tax on Overtime calculator: browser controller. Inputs stay in this browser
 * (localStorage, and the #hash of a link you choose to copy, which browsers never send to the
 * server). bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import { calculate, formatMoney, formatHours, PERIODS, LIMITS } from './engine.js';
import { liveRegion } from '../shared/live.js';

const STORE = 'timetools-no-tax-overtime-v1';
const FIELDS = ['hours', 'period', 'count', 'rate', 'otMode', 'otRate', 'status', 'year', 'income', 'notes'];
const EXAMPLE = { hours: '10', period: 'week', count: '50', rate: '25', otMode: '1.5', otRate: '', status: 'single', year: '2026', income: '52000' };

function initNtot(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]).replace('%%', '%');
	const form = root.querySelector('form');
	const field = (name) => form.elements[name];
	const live = root.querySelector('[data-live]');
	const notesList = root.querySelector('[data-notes]');
	const summaryError = root.querySelector('[data-error-summary]');
	const out = (k, v) => {
		const n = root.querySelector(`[data-out="${k}"]`);
		if (n) n.textContent = v;
	};
	const touched = new Set();
	let showAll = false;
	let last = null;
	const region = liveRegion(live); // tools/shared/live.js
	const defaultYear = field('year').value;

	const read = () => Object.fromEntries(FIELDS.map((f) => [f, field(f).value]));
	const write = (data) => {
		FIELDS.forEach((f) => {
			if (data[f] !== undefined && field(f)) field(f).value = data[f];
		});
		updateModes();
	};

	const save = () => {
		try {
			const data = read();
			const empty = FIELDS.every((f) => ['period', 'otMode', 'status', 'year'].includes(f) || data[f] === '');
			if (empty) localStorage.removeItem(STORE);
			else localStorage.setItem(STORE, JSON.stringify(data));
		} catch (e) {
			/* Storage off or full: the calculator still works. */
		}
	};

	function updateModes() {
		const period = field('period').value;
		const countField = root.querySelector('[data-count-field]');
		countField.hidden = period === 'year';
		if (period !== 'year') {
			root.querySelector('[data-count-label]').textContent = t.countLabel[period];
			field('count').placeholder = `e.g. ${PERIODS[period]}`;
		}
		root.querySelector('[data-otrate-field]').hidden = field('otMode').value !== 'custom';
	}

	const showErrors = (errors) => {
		root.querySelectorAll('[data-error]').forEach((p) => {
			const name = p.getAttribute('data-error');
			const code = errors[name];
			const visible = code && (showAll || touched.has(name));
			p.hidden = !visible;
			p.textContent = visible ? t.errors[name][code] : '';
			field(name).setAttribute('aria-invalid', visible ? 'true' : 'false');
		});
	};

	const renderNotes = (r) => {
		const notes = [];
		if (!r.eligible) notes.push(t.mfs);
		else {
			notes.push(fill(r.capped ? t.capped : t.notCapped, formatMoney(r.cap)));
			if (r.reduction > 0) notes.push(fill(t.phased, formatMoney(r.reduction), formatMoney(LIMITS.phaseStart[r.status])));
		}
		if (r.belowFlsa) notes.push(t.belowFlsa);
		if (r.estimatedTables) notes.push(t.estimated2028);
		notes.push(t.withholding);
		notesList.replaceChildren(...notes.map((n) => Object.assign(document.createElement('li'), { textContent: n })));
		notesList.hidden = false;
	};

	const zero = () => {
		['saving', 'otPay', 'qualified', 'deduction', 'incomeTaxOnOt', 'fica', 'keep'].forEach((k) => out(k, formatMoney(0)));
		root.querySelector('[data-out="marginal"]').hidden = true;
		notesList.hidden = true;
		notesList.replaceChildren();
	};

	const render = () => {
		const r = calculate(read());
		showErrors(r.ok ? {} : r.errors);
		if (!r.ok) {
			last = null;
			summaryError.hidden = !showAll;
			summaryError.textContent = showAll ? t.fixErrors : '';
			zero();
			// Nothing stale: the region is emptied (or names the fields to fix).
			region.update(showAll ? t.fixErrors : '');
			return r;
		}
		summaryError.hidden = true;
		last = r;
		out('saving', formatMoney(r.saving));
		out('otPay', formatMoney(r.otPay));
		out('qualified', formatMoney(r.qualified));
		out('deduction', formatMoney(r.deduction));
		out('incomeTaxOnOt', formatMoney(r.incomeTaxOnOt));
		out('fica', formatMoney(r.fica));
		out('keep', formatMoney(r.keep));
		const badge = root.querySelector('[data-out="marginal"]');
		badge.textContent = fill(t.marginal, String(r.marginal));
		badge.hidden = !r.eligible;
		renderNotes(r);
		region.update(fill(t.live, formatMoney(r.deduction), formatMoney(r.saving)));
		return r;
	};

	const summaryText = () => {
		const d = read();
		if (!last) return '';
		const lines = [
			`${t.summaryTitle} (${last.year})`,
			fill(t.hoursLine, formatHours(last.minutes), formatMoney(last.otRateCents)),
			`${t.status[last.status]}`,
			'',
		];
		root.querySelectorAll('.tt-nt__result .tt-result__total, .tt-nt__result .tt-result__row').forEach((row) => {
			const [a, b] = row.children;
			lines.push(`${a.textContent.trim()}: ${b.textContent.trim()}`);
		});
		lines.push('');
		root.querySelectorAll('[data-notes] li').forEach((li) => lines.push(`- ${li.textContent}`));
		if (d.notes.trim()) lines.push('', `${t.notes}: ${d.notes.trim()}`);
		lines.push('', t.disclaimer, window.location.href.split('#')[0]);
		return lines.join('\n');
	};

	const copyText = (text, okMsg) => {
		const done = (ok) => region.say(ok ? okMsg : t.copyFailed);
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

	const validateAll = () => {
		showAll = true;
		const r = render();
		if (!r.ok) {
			const first = FIELDS.find((f) => r.errors[f]);
			if (first) field(first).focus();
		}
		return r.ok;
	};

	const actions = {
		example() {
			write({ ...EXAMPLE, notes: field('notes').value });
			showAll = false;
			touched.clear();
			render();
			save();
			region.say(t.example);
		},
		clear() {
			form.reset();
			field('year').value = defaultYear;
			updateModes();
			showAll = false;
			touched.clear();
			render();
			try {
				localStorage.removeItem(STORE);
			} catch (e) {
				/* ignore */
			}
			if (window.location.hash.startsWith('#nt=')) history.replaceState(null, '', window.location.pathname + window.location.search);
			region.say(t.cleared);
			field('hours').focus();
		},
		print() {
			if (!validateAll()) return;
			const sheet = root.querySelector('[data-print]');
			if (sheet) sheet.textContent = summaryText();
			document.documentElement.classList.add('tt-nt-printing');
			const restore = () => {
				document.documentElement.classList.remove('tt-nt-printing');
				window.removeEventListener('afterprint', restore);
			};
			window.addEventListener('afterprint', restore);
			window.print();
		},
		copy() {
			if (!validateAll()) return;
			copyText(summaryText(), t.copied);
		},
		link() {
			if (!validateAll()) return;
			const d = read();
			delete d.notes;
			const url = `${window.location.href.split('#')[0]}#nt=${encodeURIComponent(new URLSearchParams(d).toString())}`;
			history.replaceState(null, '', url);
			copyText(url, t.linkCopied);
		},
	};

	form.addEventListener('submit', (e) => {
		e.preventDefault(); // Enter never reloads the page.
		if (validateAll()) {
			save();
			root.querySelector('[data-result]').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
		}
	});
	form.addEventListener('input', (e) => {
		if (e.target.name === 'notes') {
			save();
			return;
		}
		render();
		save();
	});
	form.addEventListener('change', (e) => {
		if (e.target.name) touched.add(e.target.name);
		updateModes();
		render();
		save();
	});
	form.addEventListener('focusout', (e) => {
		if (e.target.name && e.target.value !== '') {
			touched.add(e.target.name);
			render();
		}
	});
	root.addEventListener('click', (e) => {
		const btn = e.target.closest('[data-action]');
		if (btn && actions[btn.getAttribute('data-action')]) actions[btn.getAttribute('data-action')]();
	});

	// Start: a shared link wins over what this browser saved.
	let start = null;
	if (window.location.hash.startsWith('#nt=')) {
		try {
			start = Object.fromEntries(new URLSearchParams(decodeURIComponent(window.location.hash.slice(4))));
		} catch (e) {
			start = null;
		}
	}
	if (!start) {
		try {
			start = JSON.parse(localStorage.getItem(STORE) || 'null');
		} catch (e) {
			start = null;
		}
	}
	if (start) write(start);
	else updateModes();
	const sheet = document.createElement('pre');
	sheet.className = 'tt-nt__print';
	sheet.setAttribute('data-print', '');
	sheet.setAttribute('aria-hidden', 'true');
	root.append(sheet);
	render();
}

document.querySelectorAll('[data-tt-ntot]').forEach(initNtot);
