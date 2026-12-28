/**
 * Paycheck calculator: browser controller. Recalculates on every change (no Calculate button).
 * Fields open empty (placeholders are examples only); no result shows until the required
 * fields are filled in. Inputs stay in this browser (localStorage only), saved per state page,
 * so entries made on one state's page never appear on another's. A share link carries the
 * inputs after the # of the URL, only when the visitor asks for one: browsers never send that
 * part to the server, so the entries still never leave the browser.
 * bin/build-assets.mjs bundles this file with engine.js.
 */
import { calculate, formatMoney, STATES } from './engine.js';

// One key per state page. v1 held the old pre-filled example and v2 was shared by all three
// pages; neither is restored (a Texas entry must never look like a Florida result).
const STORE_PREFIX = 'timetools-paycheck-v3-';
const OLD_STORES = ['timetools-paycheck', 'timetools-paycheck-v2'];
const SHARE_PARAM = 'pay';
const TEXT = ['rate', 'hours', 'otHours', 'otMultCustom', 'salary', 'frequency', 'status', 'dependents', 'otherIncome', 'deductions', 'extra', 'k401', 'cafeteria', 'postTax', 'bonus', 'ytd'];
const RADIOS = ['payType', 'otMult'];
const CHECKS = ['step2', 'paidLeaveEmployerPays', 'waCaresExempt'];
const DEFAULTS = { payType: 'hourly', otMult: '1.5', frequency: 'biweekly', status: 'single' };
const LIVE_DELAY = 600;
const pct = (n) => `${n.toFixed(1)}%`;

function initPaycheck(root) {
	const t = JSON.parse(root.getAttribute('data-i18n') || '{}');
	const fill = (s, ...a) => a.reduce((str, v, i) => str.replace(`%${i + 1}$s`, v), s).replace('%s', a[0]);
	const form = root.querySelector('form');
	const state = STATES[root.getAttribute('data-state')] ? root.getAttribute('data-state') : 'TX';
	const STORE = STORE_PREFIX + state;
	const el = (name) => form.elements[name];
	const q = (sel) => root.querySelector(sel);
	const live = q('[data-live]');
	const rows = q('[data-rows]');
	const status = q('[data-status]');
	const bar = q('[data-bar]');
	const result = q('[data-result]');
	const out = (k, v) => {
		const n = q(`[data-out="${k}"]`);
		if (n) n.textContent = v;
	};
	let last = null;
	let updateBar = () => {};
	let liveTimer = 0;
	let liveText = '';
	let movedNote = ''; // "Moved 5 hours over 40 to Overtime hours." until the next edit there
	const initialRows = rows.innerHTML; // the dash rows, restored on Clear (no stale notes)

	const radio = (name) => (form.querySelector(`[name="${name}"]:checked`) || {}).value || DEFAULTS[name];
	const read = () => {
		const d = { state };
		RADIOS.forEach((f) => (d[f] = radio(f)));
		TEXT.forEach((f) => (d[f] = el(f) ? el(f).value : ''));
		CHECKS.forEach((f) => (d[f] = el(f) ? el(f).checked : false));
		return d;
	};
	const write = (d) => {
		RADIOS.forEach((f) => {
			const r = d[f] !== undefined && form.querySelector(`[name="${f}"][value="${CSS.escape(String(d[f]))}"]`);
			if (r) r.checked = true;
		});
		TEXT.forEach((f) => {
			if (d[f] !== undefined && el(f)) el(f).value = String(d[f]);
		});
		CHECKS.forEach((f) => {
			if (d[f] !== undefined && el(f)) el(f).checked = !!d[f];
		});
	};
	// Anything the visitor typed or changed from the defaults.
	const hasEntries = (d) => TEXT.some((f) => !(f in DEFAULTS) && String(d[f] || '').trim() !== '')
		|| CHECKS.some((f) => d[f])
		|| Object.keys(DEFAULTS).some((f) => d[f] !== undefined && d[f] !== DEFAULTS[f]);
	const save = () => {
		try {
			const d = read();
			delete d.state; // each page keeps its own state
			if (hasEntries(d)) localStorage.setItem(STORE, JSON.stringify(d));
			else localStorage.removeItem(STORE);
		} catch (e) {
			/* Storage off or full: the calculator still works. */
		}
	};

	const updateModes = () => {
		const type = radio('payType');
		root.querySelectorAll('[data-mode]').forEach((g) => (g.hidden = g.getAttribute('data-mode') !== type));
		q('[data-custom-mult]').hidden = radio('otMult') !== 'other';
		q('[data-required]').textContent = t.required[type];
	};

	// Field errors. "required" is never shown as an error while typing: an empty required
	// field is the empty state, not a mistake.
	// The one exception is the custom overtime multiplier: choosing "Other" asks for it.
	const shown = (errors) => Object.fromEntries(Object.entries(errors).filter(([k, code]) => code !== 'required' || k === 'otMultCustom'));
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
		const more = q('[data-more]');
		if (Object.keys(errors).some((k) => more.querySelector(`[data-error="${k}"]`))) more.open = true;
	};

	// Regular hours over 40 are calculated as overtime (engine). While typing, a note says so;
	// when the field is left, the form shows the split (40 regular, the rest overtime).
	const warnHours = () => {
		const w = q('[data-warn="hours"]');
		const h = parseFloat(String(el('hours').value).trim());
		const msg = radio('payType') === 'hourly' && h > 40 ? w.getAttribute('data-text') : movedNote;
		if (w.textContent !== msg) w.textContent = msg;
		w.classList.toggle('is-on', !!msg);
	};
	const applySplit = (r) => {
		if (!r || !r.ok || !r.movedToOvertime) return false;
		el('hours').value = '40';
		el('otHours').value = String(r.values.otHours);
		movedNote = fill(t.movedNote, String(r.movedToOvertime));
		return true;
	};

	const lineLabel = (l, r) => (l.key === 'stateIncomeTax' ? fill(t.lines.stateIncomeTax, r.stateName) : t.lines[l.key]);
	const lineNote = (l, r) => {
		if (l.key === 'stateIncomeTax' && l.noIncomeTax) return fill(t.noStateTax, r.stateName);
		if (l.key === 'waCares' && l.off) return t.exemptNote;
		if (l.key === 'waPaidLeave' && l.off) return t.employerPay;
		if (l.key === 'waPaidLeave' && l.capped) return t.capNote;
		if (l.key === 'socialSecurity' && r.ssCapSpread) return t.ssSpread;
		return '';
	};
	const visible = (r) => r.lines.filter((l) => l.key !== 'addlMedicare' || l.applies);
	// Only when per-paycheck rounding makes the paychecks add up to a different yearly figure.
	const roundNote = (r) => (r.statedYear !== r.gross.perYear ? fill(t.roundNote, String(r.periods), formatMoney(r.regular.perCheck), formatMoney(r.regular.perYear)) : '');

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

	// One polite announcement after typing pauses (or at once for a menu, button or leaving a
	// field); every render replaces the pending text, so the last word is always current.
	const say = (text) => {
		clearTimeout(liveTimer);
		liveText = text;
		if (live.textContent !== text) live.textContent = text;
	};
	let pending = '';
	const announce = (text) => {
		pending = text;
		clearTimeout(liveTimer);
		liveTimer = setTimeout(() => say(pending), LIVE_DELAY);
	};
	const flush = () => {
		if (pending) say(pending);
	};

	const setBar = (r) => {
		q('[data-bar-net]').textContent = r ? formatMoney(r.net.perCheck) : '';
		q('[data-bar-year]').textContent = r ? `${formatMoney(r.net.perYear)} ${t.perYear.toLowerCase()}` : '';
		bar.classList.toggle('has-result', !!r);
		updateBar();
	};

	const setActions = (ok) => {
		root.querySelectorAll('[data-action="print"], [data-action="copy"], [data-action="share"]').forEach((b) => {
			b.disabled = !ok;
			b.setAttribute('aria-disabled', ok ? 'false' : 'true');
		});
	};

	// Result area without numbers: the empty state, or a short list of what to fix.
	const showStatus = (errors) => {
		status.replaceChildren();
		const keys = Object.keys(errors);
		if (!keys.length) {
			status.textContent = t.empty;
			return t.empty;
		}
		if (errors.deductionsTotal) {
			status.textContent = t.fixDeductions;
			return t.fixDeductions;
		}
		const p = document.createElement('p');
		p.textContent = t.fixErrors;
		const ul = document.createElement('ul');
		keys.forEach((k) => {
			const li = document.createElement('li');
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'tt-pc__link';
			b.textContent = t.fieldNames[k] || k;
			b.addEventListener('click', () => el(k) && el(k).focus());
			li.append(b);
			ul.append(li);
		});
		status.append(p, ul);
		return `${t.fixErrors} ${keys.map((k) => t.fieldNames[k] || k).join(', ')}.`;
	};

	const clearResult = () => {
		last = null;
		out('net', '—');
		out('netYear', '\u00a0'); // keeps its line so nothing below moves
		out('basis', '');
		out('freq', `${STATES[state].name} · ${t.freq[el('frequency').value] || ''}`);
		root.querySelectorAll('[data-share]').forEach((d) => (d.textContent = '—'));
		q('[data-warn-cap]').hidden = true;
		rows.innerHTML = initialRows;
		setBar(null);
		setActions(false);
	};

	const render = () => {
		updateModes();
		warnHours();
		const r = calculate(read());
		if (!r.ok) {
			const errs = shown(r.errors);
			showErrors(errs);
			result.classList.toggle('is-invalid', Object.keys(errs).length > 0);
			result.classList.add('is-empty');
			status.hidden = false;
			clearResult();
			announce(showStatus(errs));
			return r;
		}
		showErrors({});
		result.classList.remove('is-invalid', 'is-empty');
		status.hidden = true;
		last = r;
		const minus = (c) => (c ? `−${formatMoney(c)}` : formatMoney(0));
		const frag = document.createDocumentFragment();
		if (r.bonus) {
			frag.append(row(t.lines.regular, formatMoney(r.regular.perCheck), formatMoney(r.regular.perYear)));
			frag.append(row(t.lines.bonus, formatMoney(r.bonus), formatMoney(r.bonus), '', t.bonusNote));
		}
		frag.append(row(t.lines.gross, formatMoney(r.gross.perCheck), formatMoney(r.statedYear), 'tt-pc__gross', roundNote(r)));
		visible(r).forEach((l) => frag.append(row(lineLabel(l, r), minus(l.perCheck), minus(l.perYear), l.key === 'stateIncomeTax' ? 'tt-pc__state' : '', lineNote(l, r))));
		frag.append(row(t.lines.total, minus(r.totalDeductions.perCheck), minus(r.totalDeductions.perYear), 'tt-pc__total'));
		frag.append(row(t.lines.net, formatMoney(r.net.perCheck), formatMoney(r.net.perYear), 'tt-pc__net'));
		rows.replaceChildren(frag);
		out('net', formatMoney(r.net.perCheck));
		out('netYear', `${formatMoney(r.net.perYear)} ${t.perYear.toLowerCase()}`);
		out('freq', `${r.stateName} · ${t.freq[r.frequency]}`);
		Object.entries(r.shares).forEach(([k, v]) => {
			const d = q(`[data-share="${k}"]`);
			if (d) d.textContent = pct(v);
		});
		out('basis', r.annualised ? t.annualized : t.ytdNote);
		q('[data-warn-cap]').hidden = !r.ssCapSpread;
		setBar(r);
		setActions(true);
		announce(fill(t.live, r.stateName, formatMoney(r.net.perCheck), formatMoney(r.gross.perCheck), t.freq[r.frequency]));
		return r;
	};

	const summaryText = () => {
		const r = last;
		const v = r.values;
		const pay = v.payType === 'hourly'
			? fill(t.hourlyLine, formatMoney(v.rate), String(v.hours), String(v.otHours || 0), String(v.otMult))
			: fill(t.salaryLine, formatMoney(v.salary));
		const y = t.perYear.toLowerCase();
		const lines = [t.summaryTitle, `${r.stateName} · ${pay} · ${t.freq[r.frequency]} · ${t.status[r.status]}`, ''];
		if (r.movedToOvertime) lines.push(fill(t.movedNote, String(r.movedToOvertime)));
		if (r.bonus) lines.push(`${t.lines.bonus}: ${formatMoney(r.bonus)}`);
		lines.push(`${t.lines.gross}: ${formatMoney(r.gross.perCheck)} (${formatMoney(r.statedYear)} ${y})`);
		if (roundNote(r)) lines.push(roundNote(r));
		visible(r).forEach((l) => {
			const note = lineNote(l, r);
			lines.push(`${lineLabel(l, r)}: ${formatMoney(l.perCheck)} (${formatMoney(l.perYear)} ${y})${note ? ` - ${note}` : ''}`);
		});
		const shares = Object.entries(r.shares).filter(([k]) => k !== 'premiums' || STATES[state].premiums.length).map(([k, n]) => `${t.shares[k]}: ${pct(n)}`);
		lines.push(
			`${t.lines.total}: ${formatMoney(r.totalDeductions.perCheck)} (${formatMoney(r.totalDeductions.perYear)} ${y})`,
			`${t.lines.net}: ${formatMoney(r.net.perCheck)} (${formatMoney(r.net.perYear)} ${y})`,
			shares.join(' · '),
			'',
			r.annualised ? t.annualized : t.ytdNote,
			t.disclaimer,
			window.location.href.split('#')[0]
		);
		if (r.ssCapSpread) lines.splice(lines.length - 3, 0, t.ssCapWarn);
		return lines.join('\n');
	};

	const copyText = (text, okText = t.copied) => {
		const done = (ok) => say(ok ? okText : t.copyFailed);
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

	// One notice, two wordings: saved entries restored, or values opened from a share link.
	const showRestored = (kind) => {
		const n = q('[data-restored]');
		n.hidden = !kind;
		if (kind) n.querySelector('span').textContent = kind === 'shared' ? t.sharedNotice : t.restoredNotice;
	};
	// Share link: this page's URL with the entries after "#pay=". Built only when the visitor
	// clicks "Copy link"; the # part is never sent to the server.
	const shareUrl = () => {
		const d = read();
		const p = new URLSearchParams();
		p.set('st', state);
		Object.entries(d).forEach(([k, v]) => {
			if (k === 'state') return;
			if (typeof v === 'boolean') {
				if (v) p.set(k, '1');
			} else if (String(v).trim() !== '') p.set(k, String(v).trim());
		});
		const url = new URL(window.location.href);
		url.hash = `${SHARE_PARAM}=${encodeURIComponent(p.toString())}`;
		return url.toString();
	};
	const readShared = () => {
		try {
			const prefix = `#${SHARE_PARAM}=`;
			if (!window.location.hash.startsWith(prefix)) return null;
			const p = new URLSearchParams(decodeURIComponent(window.location.hash.slice(prefix.length)));
			if (p.get('st') !== state) return null; // another state's link: ignore it here
			const d = {};
			RADIOS.concat(TEXT).forEach((f) => {
				if (p.has(f)) d[f] = p.get(f).slice(0, 40);
			});
			CHECKS.forEach((f) => (d[f] = p.get(f) === '1'));
			return d;
		} catch (e) {
			return null;
		}
	};
	const dropShareParam = () => {
		try {
			if (!window.location.hash.startsWith(`#${SHARE_PARAM}=`)) return;
			window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
		} catch (e) {
			/* ignore */
		}
	};

	const actions = {
		print() {
			if (!render().ok) return;
			const sheet = q('[data-print]');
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
			if (render().ok) copyText(summaryText());
		},
		share() {
			if (render().ok) copyText(shareUrl(), t.linkCopied);
		},
		clear() {
			form.reset(); // the markup's own defaults: empty fields, Hourly, 1.5×, Biweekly, Single
			write(DEFAULTS);
			try {
				localStorage.removeItem(STORE);
			} catch (e) {
				/* ignore */
			}
			dropShareParam();
			movedNote = '';
			showRestored(false);
			render();
			pending = '';
			say(t.cleared);
			const first = radio('payType') === 'salary' ? el('salary') : el('rate');
			if (first) first.focus({ preventScroll: true });
		},
	};

	form.addEventListener('submit', (e) => e.preventDefault()); // Enter never reloads the page.
	const onEdit = (e) => {
		if (e.target === el('hours') || e.target === el('otHours')) movedNote = '';
		const r = render();
		// Leaving the hours field (a change event) shows the overtime split in the form.
		if (e.type === 'change' && applySplit(r)) render();
		save();
		if (e.type === 'change') flush();
	};
	form.addEventListener('input', onEdit);
	form.addEventListener('change', onEdit);
	root.addEventListener('click', (e) => {
		const btn = e.target.closest('[data-action]');
		if (btn && !btn.disabled && actions[btn.getAttribute('data-action')]) actions[btn.getAttribute('data-action')]();
	});

	// Narrow screens: the mini result bar shows while the form is on screen and the full result
	// is not, and only with a result (never an empty or stale amount). Where the result sits
	// beside the form the bar is hidden by CSS.
	// It also hides while the Clear, Copy and Print buttons are on screen, so it never covers them.
	const seen = { form: false, result: false, actions: false };
	const actionsBox = q('.tt-pc__actions');
	updateBar = () => {
		const on = !!last && seen.form && !seen.result && !seen.actions;
		bar.classList.toggle('is-shown', on);
		document.documentElement.classList.toggle('tt-pc-bar-on', on);
	};
	if ('IntersectionObserver' in window) {
		const io = new IntersectionObserver((entries) => {
			entries.forEach((e) => {
				const key = e.target === result ? 'result' : e.target === actionsBox ? 'actions' : 'form';
				seen[key] = e.isIntersecting;
			});
			updateBar();
		}, { threshold: [0, 0.2] });
		io.observe(q('.tt-pc__inputs'));
		io.observe(result);
		if (actionsBox) io.observe(actionsBox);
	}
	// A focused field is never left under the bar.
	// Measured a frame later, after the browser's own scroll to the focused field.
	const clearOfBar = (e) => {
		const field = e.target;
		if (!field.matches('input, select')) return;
		requestAnimationFrame(() => {
			if (!bar.classList.contains('is-shown')) return;
			const gap = field.getBoundingClientRect().bottom - bar.getBoundingClientRect().top + 12;
			if (gap > 0) window.scrollBy(0, gap);
		});
	};
	form.addEventListener('focusin', clearOfBar);

	try {
		OLD_STORES.forEach((k) => localStorage.removeItem(k));
	} catch (e) {
		/* ignore */
	}
	// A share link for this state wins over saved entries for this visit (it is saved only
	// once the visitor edits something); otherwise this state page's own saved entries.
	const shared = readShared();
	if (shared && hasEntries(shared)) {
		write(shared);
		showRestored('shared');
	} else {
		try {
			const saved = JSON.parse(localStorage.getItem(STORE) || 'null');
			if (saved && typeof saved === 'object' && hasEntries(saved)) {
				write(saved);
				showRestored('saved');
			}
		} catch (e) {
			/* ignore */
		}
	}
	const sheet = document.createElement('pre');
	sheet.className = 'tt-pc__print';
	sheet.setAttribute('data-print', '');
	sheet.setAttribute('aria-hidden', 'true');
	root.append(sheet);
	if (applySplit(render())) render();
	clearTimeout(liveTimer); // nothing to announce on page load
	pending = '';
	liveText = live.textContent;
}

document.querySelectorAll('[data-tt-paycheck]').forEach(initPaycheck);
