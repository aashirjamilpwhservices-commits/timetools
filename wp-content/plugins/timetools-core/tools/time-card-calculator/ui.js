/**
 * Time card calculator: browser controller.
 *
 * Reads the form into a card object, runs the pure engine, and writes the results back.
 * Data is saved to localStorage on this device only; nothing is ever sent over the network.
 * "Copy link" puts the card after the # of the page URL, only when the visitor clicks it;
 * browsers never send that part to the server (the employee name is left out of links).
 * bin/build-assets.mjs bundles this file with engine.js into calculator.min.js.
 */
import {
	MAX_SHIFTS, WEEK_DAYS, emptyCard, emptyDay, resizeCard, computeCard, parseTime,
	formatTime, formatHM, formatDecimal, formatMoney, periodDates, timesheetRows, toCsv, toTsv,
} from './engine.js';
import { stickyBar } from '../shared/sticky-bar.js';
import { liveRegion } from '../shared/live.js';

const STORAGE_KEY = 'timetools-time-card-v1';
const SHARE_PARAM = 'card';
const TIME_FIELDS = ['in', 'out', 'lunchOut', 'lunchIn'];

function sprintf(str, ...args) {
	let i = 0;
	return String(str).replace(/%(?:(\d)\$)?([sd])/g, (m, pos) => String(args[pos ? Number(pos) - 1 : i++]));
}

function mondayOfThisWeek() {
	const d = new Date();
	d.setDate(d.getDate() - ((d.getDay() + 6) % 7));
	return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function freshCard() {
	const card = emptyCard(1);
	card.startDate = mondayOfThisWeek();
	return card;
}

const str = (v, max = 40) => (typeof v === 'string' ? v.slice(0, max) : typeof v === 'number' ? String(v) : '');
const mer = (v, fallback) => (v === 'am' || v === 'pm' ? v : fallback);

/** Rebuilds a saved card defensively: unknown keys dropped, every value coerced. */
function sanitizeCard(raw) {
	const base = emptyCard(1);
	if (!raw || typeof raw !== 'object' || raw.version !== 1) return null;
	const weeks = Math.min(4, Math.max(1, Number(raw.weeks) || 1));
	const card = {
		...base,
		employee: str(raw.employee, 80),
		startDate: /^\d{4}-\d{2}-\d{2}$/.test(raw.startDate) ? raw.startDate : '',
		weeks,
		format: raw.format === '24h' ? '24h' : '12h',
		breakMethod: raw.breakMethod === 'punches' ? 'punches' : 'minutes',
		rounding: [0, 5, 6, 10, 15].includes(Number(raw.rounding)) ? Number(raw.rounding) : 0,
		overtimeRule: ['federal', 'california', 'custom', 'none'].includes(raw.overtimeRule) ? raw.overtimeRule : 'federal',
		customDaily: str(raw.customDaily, 5),
		customWeekly: str(raw.customWeekly, 5),
		customRate: String(raw.customRate) === '2' ? '2' : '1.5',
		autoDeduct: {
			enabled: !!(raw.autoDeduct && raw.autoDeduct.enabled),
			minutes: str(raw.autoDeduct && raw.autoDeduct.minutes, 3),
			after: str(raw.autoDeduct && raw.autoDeduct.after, 5),
		},
		rate: str(raw.rate, 10),
	};
	const days = Array.isArray(raw.days) ? raw.days : [];
	card.days = Array.from({ length: weeks * WEEK_DAYS }, (_, i) => {
		const d = days[i];
		if (!d || typeof d !== 'object') return emptyDay();
		const shifts = (Array.isArray(d.shifts) ? d.shifts : []).slice(0, MAX_SHIFTS).map((s) => ({
			in: str(s && s.in, 10), inMer: mer(s && s.inMer, 'am'), out: str(s && s.out, 10), outMer: mer(s && s.outMer, 'pm'),
		}));
		return {
			shifts: shifts.length ? shifts : emptyDay().shifts,
			breakMinutes: str(d.breakMinutes, 5),
			lunchOut: str(d.lunchOut, 10), lunchOutMer: mer(d.lunchOutMer, 'pm'),
			lunchIn: str(d.lunchIn, 10), lunchInMer: mer(d.lunchInMer, 'pm'),
		};
	});
	return card;
}

/** { card, from: 'link' | 'saved' | null } — a card from a share link wins over a saved one. */
function loadCard() {
	try {
		const prefix = `#${SHARE_PARAM}=`;
		const raw = window.location.hash.startsWith(prefix) ? window.location.hash.slice(prefix.length) : '';
		const shared = raw && sanitizeCard(JSON.parse(fromBase64Url(raw)));
		if (shared) return { card: shared, from: 'link' };
	} catch (e) {
		// A broken or edited link: ignore it.
	}
	try {
		const raw = window.localStorage.getItem(STORAGE_KEY);
		const saved = raw && sanitizeCard(JSON.parse(raw));
		if (saved && JSON.stringify(saved) !== JSON.stringify(freshCard())) return { card: saved, from: 'saved' };
	} catch (e) {
		// Storage blocked: start empty.
	}
	return { card: freshCard(), from: null };
}

const toBase64Url = (text) => btoa(String.fromCharCode(...new TextEncoder().encode(text))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
function fromBase64Url(b64) {
	const bin = atob(b64.replace(/-/g, '+').replace(/_/g, '/'));
	return new TextDecoder().decode(Uint8Array.from(bin, (c) => c.charCodeAt(0)));
}

function dropShareParam() {
	try {
		if (!window.location.hash.startsWith(`#${SHARE_PARAM}=`)) return;
		window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
	} catch (e) {
		// Old browser: the link stays in the address bar, the card is still cleared.
	}
}

function todayIso() {
	const d = new Date();
	return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function debounce(fn, ms) {
	let t;
	return (...a) => {
		clearTimeout(t);
		t = setTimeout(() => fn(...a), ms);
	};
}

function el(tag, attrs, ...children) {
	const node = document.createElement(tag);
	Object.entries(attrs || {}).forEach(([k, v]) => {
		if (k === 'class') node.className = v;
		else node.setAttribute(k, v);
	});
	children.flat().forEach((c) => node.append(c instanceof Node ? c : document.createTextNode(String(c))));
	return node;
}

function initTimeCard(root) {
	const config = JSON.parse(root.getAttribute('data-config') || '{}');
	const t = config.i18n || {};
	const currency = config.currency || 'USD';
	const locale = config.locale || 'en-US';
	const form = root.querySelector('.tt-tc');
	const daysBox = root.querySelector('[data-days]');
	const dayTpl = root.querySelector('template[data-template="day"]');
	const shiftTpl = root.querySelector('template[data-template="shift"]');
	const live = root.querySelector('[data-live]');
	const sheet = root.querySelector('[data-timesheet]');
	const q = (sel) => root.querySelector(sel);
	const out = (name, text) => {
		const node = q(`[data-out="${name}"]`);
		if (node) node.textContent = text;
	};

	const loaded = loadCard();
	let card = loaded.card;
	let result = null;
	let updateBar = () => {}; // set below, once the page is built
	// A card opened from a share link is not saved over this browser's own card until the
	// visitor changes something.
	let holdSave = loaded.from === 'link';

	// An untouched card is not stored at all, so a cleared card leaves nothing behind.
	const save = debounce(() => {
		if (holdSave) return;
		try {
			const json = JSON.stringify(card);
			if (json === JSON.stringify(freshCard())) window.localStorage.removeItem(STORAGE_KEY);
			else window.localStorage.setItem(STORAGE_KEY, json);
		} catch (e) {
			// Storage full or blocked (private mode): the calculator still works for this visit.
		}
	}, 300);

	/**
	 * The spoken summary of what is on screen: the same totals, plus the entries to fix.
	 * An entry with an error counts as 0:00 on screen, so it is never "no hours entered".
	 */
	function summaryText() {
		if (!result) return '';
		const errs = result.errors.length;
		if (!result.hasData && !errs) return t.noEntries || '';
		const tot = result.totals;
		let text = sprintf(t.summary, formatHM(tot.worked), formatDecimal(tot.worked), formatDecimal(tot.regular), formatDecimal(tot.overtime + tot.double));
		if (result.pay) text += ` ${sprintf(t.summaryPay, formatMoney(result.pay.total, currency, locale))}`;
		if (errs) text += ` ${sprintf(errs === 1 ? t.summaryFix1 : t.summaryFix, errs)}`;
		return text;
	}
	// Screen-reader summary (tools/shared/live.js): when the totals change, the old text is
	// removed at once and the new totals are written once typing pauses, so it never names a
	// total that is no longer on screen. It changes only when the totals change, so a
	// "Copied" or "CSV downloaded" message is not talked over by the same totals.
	const region = liveRegion(live);
	let lastSummary = '';
	const announce = () => {
		const text = summaryText();
		if (text === lastSummary) return;
		lastSummary = text;
		region.update(text);
	};
	const say = (text) => region.say(text);

	/* ---------------------------------------------------------- structure */

	function cloneTemplate(tpl, map) {
		let html = tpl.innerHTML;
		Object.entries(map).forEach(([k, v]) => (html = html.split(k).join(String(v))));
		const wrap = document.createElement('div');
		wrap.innerHTML = html.trim(); // template markup comes from our own server render
		return wrap.firstElementChild;
	}

	const dayNodes = () => Array.from(daysBox.querySelectorAll(':scope > [data-day]'));

	function buildShifts(dayNode, d) {
		const box = dayNode.querySelector('[data-shifts]');
		const shifts = card.days[d].shifts;
		box.replaceChildren(...shifts.map((_, s) => cloneTemplate(shiftTpl, { __D__: d, __S__: s, __N__: s + 1 })));
	}

	function ensureDays() {
		const want = card.days.length;
		let nodes = dayNodes();
		nodes.slice(want).forEach((n) => n.remove());
		for (let d = nodes.length; d < want; d++) {
			daysBox.append(cloneTemplate(dayTpl, { __D__: d, __LABEL__: '' }));
		}
		// Week headings before days 1, 8, 15, 22 when the period has more than one week.
		daysBox.querySelectorAll('[data-week-heading]').forEach((h, i) => i > 0 && h.remove());
		const first = daysBox.querySelector('[data-week-heading]');
		first.hidden = card.weeks < 2;
		nodes = dayNodes();
		for (let w = 1; w < card.weeks; w++) {
			const h = first.cloneNode(true);
			h.textContent = sprintf(t.week, w + 1);
			nodes[w * WEEK_DAYS].before(h);
		}
		nodes.forEach((n, d) => {
			if (n.querySelectorAll('[data-shift]').length !== card.days[d].shifts.length) buildShifts(n, d);
		});
	}

	/* ------------------------------------------------------- state ↔ DOM */

	function getPath(obj, path) {
		return path.split('.').reduce((o, k) => (o ? o[k] : undefined), obj);
	}
	function setPath(obj, path, value) {
		const keys = path.split('.');
		const last = keys.pop();
		keys.reduce((o, k) => o[k], obj)[last] = value;
	}

	function writeDom() {
		ensureDays();
		form.querySelectorAll('[data-setting]').forEach((input) => {
			const v = getPath(card, input.dataset.setting);
			if (input.type === 'checkbox') input.checked = !!v;
			else input.value = v == null ? '' : String(v);
		});
		dayNodes().forEach((node, d) => {
			const day = card.days[d];
			node.querySelectorAll('[data-shift]').forEach((row, s) => {
				row.querySelectorAll('[data-field]').forEach((f) => (f.value = day.shifts[s][f.dataset.field] || ''));
			});
			node.querySelectorAll(':scope > .tt-tc-day__break [data-field], :scope > .tt-tc-day__lunch [data-field]').forEach((f) => (f.value = day[f.dataset.field] || ''));
		});
		updateModes();
	}

	function updateModes() {
		const is24 = card.format === '24h';
		form.classList.toggle('tt-tc--24h', is24);
		form.querySelectorAll('.tt-tc-time__mer').forEach((s) => (s.hidden = is24));
		const punches = card.breakMethod === 'punches';
		const dates = periodDates(card.startDate, card.days.length);
		dayNodes().forEach((node, d) => {
			node.querySelector('[data-break-minutes]').hidden = punches;
			node.querySelector('[data-break-punches]').hidden = !punches;
			const n = card.days[d].shifts.length;
			node.querySelector('[data-action="add-shift"]').hidden = n >= MAX_SHIFTS;
			node.querySelector('[data-action="copy-previous"]').hidden = d === 0;
			node.querySelectorAll('[data-action="remove-shift"]').forEach((b) => (b.hidden = n < 2));
			node.querySelectorAll('[data-shift-name]').forEach((s) => s.classList.toggle('screen-reader-text', n < 2));
			const label = dates[d].iso ? dates[d].label : sprintf(t.day, d + 1);
			node.querySelector('[data-day-name]').textContent = label;
			node.querySelector('[data-day-legend]').textContent = label;
		});
		form.querySelectorAll('[data-custom-ot]').forEach((f) => (f.hidden = card.overtimeRule !== 'custom'));
		const auto = q('[data-auto-fields]');
		auto.querySelectorAll('input').forEach((i) => (i.disabled = !card.autoDeduct.enabled));
		auto.classList.toggle('is-disabled', !card.autoDeduct.enabled);
		q('[data-ot-help]').textContent = (t.otHelp || {})[card.overtimeRule] || '';
		const rate = String(card.rate || '').trim();
		q('[data-more-hint]').textContent = [
			((t.rules || {})[card.overtimeRule] || '').split(':')[0],
			rate ? sprintf(t.hintRate, `$${rate}`) : t.hintNoRate,
			t.hintMore,
		].filter(Boolean).join(' · ');
	}

	function readField(input) {
		if (input.dataset.setting) {
			const path = input.dataset.setting;
			const value = input.type === 'checkbox' ? input.checked : input.value;
			if (path === 'weeks') {
				card = resizeCard(card, Number(value));
				writeDom();
				return;
			}
			if (path === 'format' && value !== card.format) convertFormat(value);
			setPath(card, path, path === 'rounding' ? Number(value) : value);
			if (path === 'overtimeRule' && value === 'custom') q('.tt-tc-more').open = true;
			updateModes();
			return;
		}
		const dayNode = input.closest('[data-day]');
		if (!dayNode || !input.dataset.field) return;
		const day = card.days[Number(dayNode.dataset.day)];
		const row = input.closest('[data-shift]');
		if (row) day.shifts[Number(row.dataset.shift)][input.dataset.field] = input.value;
		else day[input.dataset.field] = input.value;
	}

	/** Re-writes every typed time when the time format changes. */
	function convertFormat(next) {
		const fmt = card.format;
		const convert = (holder, key) => {
			const r = parseTime(holder[key], { format: fmt, meridiem: holder[`${key}Mer`] });
			if (!r || r.error) return;
			const text = formatTime(r.minutes, next);
			if (next === '24h') holder[key] = text;
			else {
				holder[key] = text.slice(0, -3);
				holder[`${key}Mer`] = r.minutes % 1440 < 720 ? 'am' : 'pm';
			}
		};
		card.days.forEach((d) => {
			d.shifts.forEach((s) => (convert(s, 'in'), convert(s, 'out')));
			convert(d, 'lunchOut');
			convert(d, 'lunchIn');
		});
		card.format = next;
		writeDom();
	}

	/** Tidies a time field after the person leaves it: "930p" → "9:30" + PM. */
	function normalizeTime(input) {
		const merSelect = input.parentElement.querySelector('.tt-tc-time__mer');
		const r = parseTime(input.value, { format: card.format, meridiem: merSelect ? merSelect.value : null });
		if (!r || r.error) return;
		const text = formatTime(r.minutes, card.format);
		if (card.format === '24h') input.value = text;
		else {
			input.value = text.slice(0, -3);
			merSelect.value = r.minutes % 1440 < 720 ? 'am' : 'pm';
			readField(merSelect);
		}
		readField(input);
	}

	/* ------------------------------------------------------------ results */

	function fieldId(day, field) {
		if (day == null) {
			return { 'custom-daily': 'tt-tc-custom-daily', 'custom-weekly': 'tt-tc-custom-weekly', 'auto-after': 'tt-tc-auto-after', rate: 'tt-tc-rate' }[field];
		}
		const m = /^shift(\d)-(in|out)$/.exec(field);
		if (m) return `tt-tc-d${day}-s${m[1]}-${m[2]}`;
		return { break: `tt-tc-d${day}-break`, 'lunch-out': `tt-tc-d${day}-lo`, 'lunch-in': `tt-tc-d${day}-li` }[field];
	}

	function render() {
		result = computeCard(card);
		const dates = periodDates(card.startDate, card.days.length);
		const errText = (code) => (t.errors || {})[code] || code;

		form.querySelectorAll('[aria-invalid]').forEach((f) => f.removeAttribute('aria-invalid'));
		const msgs = card.days.map(() => []);
		const issues = [];
		result.errors.forEach((e) => {
			const id = fieldId(e.day, e.field);
			const input = id && document.getElementById(id);
			if (input) input.setAttribute('aria-invalid', 'true');
			if (e.day != null) msgs[e.day].push({ type: 'error', text: errText(e.code) });
			issues.push({ id, text: `${e.day != null ? `${dates[e.day].iso ? dates[e.day].label : sprintf(t.day, e.day + 1)}: ` : ''}${errText(e.code)}` });
		});
		result.warnings.forEach((w) => msgs[w.day].push({ type: 'warning', text: errText(w.code) }));

		dayNodes().forEach((node, d) => {
			const r = result.days[d];
			if (r.autoBreak) msgs[d].push({ type: 'info', text: sprintf(t.autoBreak, r.autoBreak) });
			if (r.seventhDay && r.worked) msgs[d].push({ type: 'info', text: t.seventhDay });
			if (r.shifts.some((s) => s.overnight)) msgs[d].push({ type: 'info', text: t.overnight });
			node.querySelector('[data-day-total]').textContent = r.worked ? `${formatHM(r.worked)} (${formatDecimal(r.worked)})` : '0:00';
			node.classList.toggle('has-error', msgs[d].some((m) => m.type === 'error'));
			const p = node.querySelector('[data-day-msg]');
			p.replaceChildren(...msgs[d].map((m) => el('span', { class: `tt-tc-msg tt-tc-msg--${m.type}` }, m.text)));
		});

		const tot = result.totals;
		out('total-hm', formatHM(tot.worked));
		out('total-dec', formatDecimal(tot.worked));
		['regular', 'overtime', 'double'].forEach((k) => {
			out(`${k}-dec`, formatDecimal(tot[k]));
			out(`${k}-hm`, formatHM(tot[k]));
		});
		out('breaks-hm', formatHM(tot.breaks));
		out('days', String(tot.daysWorked));
		const future = q('[data-future-note]');
		if (future) future.hidden = !(card.startDate && card.startDate > todayIso());
		// Print, CSV and copy need at least one shift: they look disabled until then (still
		// focusable, so a click explains what is missing instead of doing nothing).
		root.querySelectorAll('.tt-tc-actions [data-action="print"], .tt-tc-actions [data-action="csv"], .tt-tc-actions [data-action="copy"], .tt-tc-actions [data-action="share"]')
			.forEach((b) => b.setAttribute('aria-disabled', result.hasData ? 'false' : 'true'));
		q('[data-row="double"]').hidden = card.overtimeRule !== 'california' && tot.double === 0;
		q('[data-result-rule]').textContent = (t.rules || {})[card.overtimeRule] || '';

		const weeksBox = q('[data-weeks]');
		weeksBox.hidden = card.weeks < 2;
		if (card.weeks > 1) {
			const wt = t.weekTable || {};
			const showDouble = card.overtimeRule === 'california' || tot.double > 0;
			const head = [wt.week, wt.total, wt.regular, wt.overtime].concat(showDouble ? [wt.double] : []);
			const table = el('table', { class: 'tt-table' },
				el('caption', { class: 'screen-reader-text' }, wt.caption || ''),
				el('thead', {}, el('tr', {}, head.map((h) => el('th', { scope: 'col' }, h)))),
				el('tbody', {}, result.weeks.map((w) => el('tr', {},
					el('th', { scope: 'row' }, String(w.index + 1)),
					el('td', {}, formatDecimal(w.worked)), el('td', {}, formatDecimal(w.regular)), el('td', {}, formatDecimal(w.overtime)),
					showDouble ? el('td', {}, formatDecimal(w.double)) : [],
				))),
			);
			weeksBox.replaceChildren(el('div', { class: 'tt-table-wrap', tabindex: '0', role: 'region', 'aria-label': wt.caption || '' }, table));
		}

		out('ot-mult', card.overtimeRule === 'custom' && card.customRate === '2' ? '2' : '1.5');

		// Sticky totals bar (a visual copy of the result panel; screen readers get the panel).
		const bar = (name, text) => (q(`[data-bar-out="${name}"]`).textContent = text);
		bar('total', formatDecimal(tot.worked));
		bar('regular', formatDecimal(tot.regular));
		bar('overtime', formatDecimal(tot.overtime + tot.double));
		q('[data-bar-pay]').hidden = !result.pay;
		if (result.pay) bar('pay', formatMoney(result.pay.total, currency, locale));
		updateBar();

		const payBox = q('[data-pay]');
		payBox.hidden = !result.pay;
		if (result.pay) {
			out('pay-regular', formatMoney(result.pay.regular, currency, locale));
			out('pay-overtime', formatMoney(result.pay.overtime, currency, locale));
			out('pay-double', formatMoney(result.pay.double, currency, locale));
			out('pay-total', formatMoney(result.pay.total, currency, locale));
			q('[data-row="pay-double"]').hidden = card.overtimeRule !== 'california' && result.pay.double === 0;
		}

		const issuesBox = q('[data-issues]');
		issuesBox.hidden = issues.length === 0;
		// Rebuild only on change: a re-render on blur must not swap a link while it is clicked.
		const issuesKey = JSON.stringify(issues);
		if (issuesBox.dataset.key !== issuesKey) {
			issuesBox.dataset.key = issuesKey;
			q('[data-issues-list]').replaceChildren(...issues.map((i) => el('li', {},
				i.id ? el('a', { href: `#${i.id}`, 'data-focus': i.id }, i.text) : i.text)));
		}

		renderTimesheet();
		save();
		announce();
	}

	function renderTimesheet() {
		const p = t.print || {};
		const rows = timesheetRows(card, result);
		const dates = periodDates(card.startDate, card.days.length);
		const meta = [];
		if (card.employee) meta.push([p.employee, card.employee]);
		if (dates[0].iso) meta.push([p.period, `${dates[0].label}, ${dates[0].iso.slice(0, 4)} – ${dates[dates.length - 1].label}, ${dates[dates.length - 1].iso.slice(0, 4)}`]);
		meta.push([p.rule, (t.rules || {})[card.overtimeRule] || '']);
		meta.push([p.rounding, card.rounding ? sprintf(p.minutes, card.rounding) : p.none]);
		const body = [];
		rows.rows.forEach((r, i) => {
			body.push(el('tr', {}, r.map((c, k) => (k === 0 ? el('th', { scope: 'row' }, c) : el('td', {}, c)))));
			if ((i + 1) % WEEK_DAYS === 0 && card.weeks > 1) body.push(el('tr', { class: 'tt-timesheet__sub' }, rows.weekRows[(i + 1) / WEEK_DAYS - 1].map((c, k) => (k === 0 ? el('th', { scope: 'row' }, c) : el('td', {}, c)))));
		});
		body.push(el('tr', { class: 'tt-timesheet__total' }, rows.totalRow.map((c, k) => (k === 0 ? el('th', { scope: 'row' }, c) : el('td', {}, c)))));
		const parts = [
			el('h2', { class: 'tt-timesheet__title' }, p.title || ''),
			el('dl', { class: 'tt-timesheet__meta' }, meta.map(([k, v]) => el('div', {}, el('dt', {}, k), el('dd', {}, v)))),
			el('table', { class: 'tt-timesheet__table' }, el('thead', {}, el('tr', {}, rows.header.map((h) => el('th', { scope: 'col' }, h)))), el('tbody', {}, body)),
		];
		if (result.pay) {
			parts.push(el('dl', { class: 'tt-timesheet__meta tt-timesheet__pay' },
				[[q('[data-out="pay-regular"]').previousElementSibling.textContent, result.pay.regular],
					[q('[data-out="pay-overtime"]').previousElementSibling.textContent, result.pay.overtime],
					...(result.pay.double ? [[q('[data-out="pay-double"]').previousElementSibling.textContent, result.pay.double]] : []),
					[q('[data-out="pay-total"]').previousElementSibling.textContent, result.pay.total]]
					.map(([k, v]) => el('div', {}, el('dt', {}, k), el('dd', {}, formatMoney(v, currency, locale))))));
			parts.push(el('p', { class: 'tt-timesheet__note' }, p.estimate || ''));
		}
		parts.push(el('div', { class: 'tt-timesheet__signs' },
			[p.empSign, p.supSign].map((s) => el('div', { class: 'tt-timesheet__sign' }, el('span', {}, s), el('span', {}, p.date)))));
		parts.push(el('p', { class: 'tt-timesheet__note' }, sprintf(p.generated, new Date().toLocaleDateString(locale, { year: 'numeric', month: 'long', day: 'numeric' }))));
		sheet.replaceChildren(...parts);
	}

	/* ------------------------------------------------------------ actions */

	function focusFirst(node) {
		const f = node && node.querySelector('input:not([disabled]), button:not([hidden])');
		if (f) f.focus();
	}

	const actions = {
		'add-shift'(dayNode, d) {
			if (card.days[d].shifts.length >= MAX_SHIFTS) return;
			card.days[d].shifts.push({ in: '', inMer: 'am', out: '', outMer: 'pm' });
			writeDom();
			const rows = dayNode.querySelectorAll('[data-shift]');
			focusFirst(rows[rows.length - 1]);
		},
		'remove-shift'(dayNode, d, button) {
			const s = Number(button.closest('[data-shift]').dataset.shift);
			card.days[d].shifts.splice(s, 1);
			writeDom();
			const rows = dayNode.querySelectorAll('[data-shift]');
			focusFirst(rows[Math.max(0, s - 1)]);
		},
		'copy-previous'(dayNode, d) {
			if (d === 0) return;
			card.days[d] = JSON.parse(JSON.stringify(card.days[d - 1]));
			writeDom();
			focusFirst(dayNode);
		},
		print() {
			if (!result.hasData) {
				say(t.nothingToExport);
				return;
			}
			render();
			document.body.append(sheet);
			document.documentElement.classList.add('tt-tc-printing');
			const restore = () => {
				document.documentElement.classList.remove('tt-tc-printing');
				root.append(sheet);
				window.removeEventListener('afterprint', restore);
			};
			window.addEventListener('afterprint', restore);
			window.print();
		},
		share() {
			if (!result.hasData) {
				say(t.nothingToExport);
				return;
			}
			// Days with nothing entered are sent as 0 (rebuilt as empty days), to keep links short.
			const blank = JSON.stringify(emptyDay());
			const shared = { ...card, employee: '', days: card.days.map((d) => (JSON.stringify(d) === blank ? 0 : d)) };
			const url = new URL(window.location.href);
			url.hash = `${SHARE_PARAM}=${toBase64Url(JSON.stringify(shared))}`;
			const text = url.toString();
			const done = (ok) => say(ok ? t.linkCopied : t.copyFailed);
			const fallback = () => {
				const ta = el('textarea', { class: 'screen-reader-text', readonly: '', 'aria-hidden': 'true' });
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
		},
		'restored-clear'() {
			actions['clear-confirm']();
		},
		csv() {
			if (!result.hasData) {
				say(t.nothingToExport);
				return;
			}
			const blob = new Blob(['﻿' + toCsv(card, result, currency, locale)], { type: 'text/csv;charset=utf-8' });
			const url = URL.createObjectURL(blob);
			const a = el('a', { href: url, download: `timesheet-${card.startDate || new Date().toISOString().slice(0, 10)}.csv`, hidden: '' });
			document.body.append(a);
			a.click();
			a.remove();
			setTimeout(() => URL.revokeObjectURL(url), 1000);
			say(t.csvDone);
		},
		copy() {
			if (!result.hasData) {
				say(t.nothingToExport);
				return;
			}
			const text = toTsv(card, result, currency, locale);
			const label = q('[data-copy-label]');
			const done = (ok) => {
				say(ok ? t.copyDone : t.copyFailed);
				if (!ok || !label) return;
				label.dataset.text = label.dataset.text || label.textContent;
				label.textContent = t.copied;
				clearTimeout(label.timer);
				label.timer = setTimeout(() => (label.textContent = label.dataset.text), 2000);
			};
			const fallback = () => {
				// Older browsers / non-secure contexts: copy through a hidden textarea.
				const ta = el('textarea', { class: 'screen-reader-text', readonly: '', 'aria-hidden': 'true' });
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
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(() => done(true), fallback);
			} else {
				fallback();
			}
		},
		// Clear all asks first, on the page (no browser dialog): Yes clears, Cancel or Escape keeps.
		clear(dayNode, d, button) {
			const box = q('[data-confirm]');
			box.hidden = false;
			button.setAttribute('aria-expanded', 'true');
			box.querySelector('[data-action="clear-cancel"]').focus();
		},
		'clear-cancel'() {
			closeConfirm();
		},
		'clear-confirm'() {
			closeConfirm(false);
			try {
				window.localStorage.removeItem(STORAGE_KEY);
			} catch (e) {
				// Nothing saved to remove.
			}
			card = freshCard();
			holdSave = false;
			dropShareParam();
			showRestored(null);
			writeDom();
			render();
			q('.tt-tc-more').open = false;
			lastSummary = summaryText(); // the empty totals are not announced over "cleared"
			say(t.cleared);
			q('#tt-tc-weeks').focus();
		},
	};

	// "Showing your last entries" / "Showing a shared time card", with its own Clear button.
	function showRestored(from) {
		const n = q('[data-restored]');
		if (!n) return;
		n.hidden = !from;
		if (from) n.querySelector('[data-restored-text]').textContent = from === 'link' ? t.sharedNotice : t.restoredNotice;
	}

	function closeConfirm(refocus = true) {
		const box = q('[data-confirm]');
		const button = q('[data-action="clear"]');
		box.hidden = true;
		button.setAttribute('aria-expanded', 'false');
		if (refocus) button.focus();
	}

	/* ------------------------------------------------------------- events */

	form.addEventListener('submit', (e) => e.preventDefault());
	form.addEventListener('input', (e) => {
		holdSave = false;
		if (e.target.type === 'checkbox' || e.target.tagName === 'SELECT') return; // handled on change
		readField(e.target);
		render();
	});
	form.addEventListener('change', (e) => {
		holdSave = false;
		const target = e.target;
		if (target.classList.contains('tt-tc-time__input')) normalizeTime(target);
		else readField(target);
		render();
	});
	form.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && !q('[data-confirm]').hidden) {
			closeConfirm();
			return;
		}
		// Enter in a text field moves on instead of submitting the form.
		if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'checkbox') {
			e.preventDefault();
			const fields = Array.from(form.querySelectorAll('input:not([disabled]):not([type="checkbox"])')).filter((f) => f.offsetParent !== null);
			const next = fields[fields.indexOf(e.target) + 1];
			if (next) next.focus();
		}
	});
	root.addEventListener('click', (e) => {
		const link = e.target.closest('[data-focus]');
		if (link) {
			e.preventDefault();
			const f = document.getElementById(link.dataset.focus);
			if (f) {
				const details = f.closest('details');
				if (details) details.open = true;
				f.focus();
			}
			return;
		}
		const button = e.target.closest('[data-action]');
		if (!button || !actions[button.dataset.action]) return;
		const dayNode = button.closest('[data-day]');
		actions[button.dataset.action](dayNode, dayNode ? Number(dayNode.dataset.day) : null, button);
		render();
	});

	// Sticky totals bar: only with real totals, never over the first day row, the focused field
	// or the action buttons (tools/shared/sticky-bar.js).
	const barEl = q('[data-bar]');
	updateBar = stickyBar({
		bar: barEl,
		wanted: () => !!result && result.hasData && getComputedStyle(barEl).display !== 'none',
		keepClear: () => [q('[data-day="0"]'), q('.tt-tc-actions')],
	});

	writeDom();
	showRestored(loaded.from);
	render();
	// The live text matches the visible totals from the start (set once, before any change).
	lastSummary = summaryText();
	say(lastSummary);
	root.classList.add('is-ready');
}

document.querySelectorAll('[data-tt-time-card]').forEach(initTimeCard);
