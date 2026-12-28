/**
 * Time card calculation engine.
 *
 * Pure functions only: no DOM, no network, no storage. Everything is computed in whole
 * minutes (integers) and whole cents, and converted only for display, so there are no
 * floating-point errors in totals.
 *
 * Rules implemented (sources cited on the page):
 * - Federal (FLSA): 1.5x for hours over 40 in a workweek. Each workweek stands alone;
 *   hours are never averaged across the weeks of a pay period.
 * - California: 1.5x over 8 hours in a day (up to 12) and over 40 in a week; 2x over 12 in
 *   a day. On the 7th consecutive day worked in a workweek: 1.5x for the first 8 hours,
 *   2x after 8. Weekly overtime counts only hours not already paid as daily overtime.
 * - Custom: overtime over an optional daily and/or weekly threshold, paid at 1.5x (default)
 *   or 2x for every overtime hour (no separate double-time band).
 * - None: every hour is regular time.
 *
 * Conventions (stated on the page):
 * - Workweeks start on the pay period's start date.
 * - An overnight shift (clock-out earlier than clock-in) ends the next day; its hours count
 *   on the day the shift started.
 * - Punch rounding, when chosen, rounds each punch to the nearest increment (halfway rounds
 *   up), e.g. 15 minutes = the "7-minute rule".
 */

export const DAY = 1440;
export const WEEK_DAYS = 7;
export const MAX_SHIFTS = 4;
export const LONG_SHIFT = 16 * 60;

/* ------------------------------------------------------------------ parsing */

const MERIDIEM_RE = /^(a|am|a\.m\.?|p|pm|p\.m\.?)$/;

/**
 * Parses a time typed by a person.
 * Accepts: "9", "9a", "9 am", "9:30", "9.30", "930", "0930", "21:30", "12:00 PM",
 * "noon", "midnight", "24:00" (end of day).
 *
 * @param {string} text
 * @param {{format?: '12h'|'24h', meridiem?: 'am'|'pm'|null}} [opts]
 *   meridiem: the field's AM/PM setting, used in 12-hour mode when the text has none.
 * @returns {{minutes:number}|{error:'invalid'|'ambiguous'}|null} null when empty.
 */
export function parseTime(text, opts = {}) {
	const format = opts.format || '12h';
	const raw = String(text == null ? '' : text).trim().toLowerCase();
	if (raw === '') return null;
	if (raw === 'noon') return { minutes: 720 };
	if (raw === 'midnight') return { minutes: 0 };

	const m = raw.match(/^(\d{1,4})(?:\s*[:.h]\s*(\d{1,2}))?\s*([ap]\.?m?\.?)?$/);
	if (!m) return { error: 'invalid' };

	let digits = m[1];
	let hours;
	let minutes;
	if (m[2] !== undefined) {
		if (digits.length > 2 || m[2].length !== 2) return { error: 'invalid' };
		hours = Number(digits);
		minutes = Number(m[2]);
	} else if (digits.length <= 2) {
		hours = Number(digits);
		minutes = 0;
	} else {
		// "930" → 9:30, "0930" → 09:30, "1730" → 17:30
		hours = Number(digits.slice(0, -2));
		minutes = Number(digits.slice(-2));
	}
	if (minutes > 59) return { error: 'invalid' };

	let mer = m[3] ? (m[3][0] === 'a' ? 'am' : 'pm') : null;
	if (m[3] && !MERIDIEM_RE.test(m[3].replace(/\s/g, '')) && !/^[ap]$/.test(m[3])) return { error: 'invalid' };

	if (mer) {
		if (hours < 1 || hours > 12) return { error: 'invalid' };
		return { minutes: ((hours % 12) + (mer === 'pm' ? 12 : 0)) * 60 + minutes };
	}
	if (hours === 24 && minutes === 0) return { minutes: DAY };
	if (hours > 23) return { error: 'invalid' };
	// 24-hour reading: 24h mode, hours 13-23, hour 0, or a leading zero ("09:00").
	if (format === '24h' || hours >= 13 || hours === 0 || /^0\d/.test(digits)) {
		return { minutes: hours * 60 + minutes };
	}
	// 12-hour mode, hour 1-12, no AM/PM typed: use the field's AM/PM setting.
	if (opts.meridiem === 'am' || opts.meridiem === 'pm') {
		return { minutes: ((hours % 12) + (opts.meridiem === 'pm' ? 12 : 0)) * 60 + minutes };
	}
	return { error: 'ambiguous' };
}

/**
 * Parses a duration in minutes: "30", "30m", "0:30", "1:15", "1h", "1.5h".
 * @returns {{minutes:number}|{error:'invalid'}|null}
 */
export function parseMinutes(text) {
	const raw = String(text == null ? '' : text).trim().toLowerCase();
	if (raw === '') return null;
	let m;
	if ((m = raw.match(/^(\d{1,4})\s*(m|min|mins|minutes)?$/))) return { minutes: Number(m[1]) };
	if ((m = raw.match(/^(\d{1,2}):(\d{2})$/)) && Number(m[2]) < 60) return { minutes: Number(m[1]) * 60 + Number(m[2]) };
	if ((m = raw.match(/^(\d{1,2}(?:\.\d{1,2})?)\s*(h|hr|hrs|hours)$/))) return { minutes: Math.round(Number(m[1]) * 60) };
	return { error: 'invalid' };
}

/**
 * Parses hours as a decimal ("8", "7.5") or h:mm ("7:30") into minutes.
 * @returns {{minutes:number}|{error:'invalid'}|null}
 */
export function parseHours(text) {
	const raw = String(text == null ? '' : text).trim().toLowerCase().replace(/\s*(h|hr|hrs|hours)$/, '');
	if (raw === '') return null;
	let m;
	if ((m = raw.match(/^(\d{1,3})(?:\.(\d{1,2}))?$/))) return { minutes: Math.round(Number(raw) * 60) };
	if ((m = raw.match(/^(\d{1,3}):(\d{2})$/)) && Number(m[2]) < 60) return { minutes: Number(m[1]) * 60 + Number(m[2]) };
	return { error: 'invalid' };
}

/**
 * Parses a money amount into whole cents: "18", "18.5", "$18.50", "1,250.00".
 * @returns {{cents:number}|{error:'invalid'}|null}
 */
export function parseMoney(text) {
	const raw = String(text == null ? '' : text).trim().replace(/[$\s,]/g, '');
	if (raw === '') return null;
	const m = raw.match(/^(\d{1,6})(?:\.(\d{1,2}))?$/);
	if (!m) return { error: 'invalid' };
	return { cents: Number(m[1]) * 100 + Number((m[2] || '0').padEnd(2, '0')) };
}

/* --------------------------------------------------------------- formatting */

const pad2 = (n) => String(n).padStart(2, '0');

/** Minutes since midnight → "9:05 AM" (12h) or "09:05" (24h). */
export function formatTime(minutes, format = '12h') {
	if (minutes == null) return '';
	const m = ((minutes % DAY) + DAY) % DAY;
	const h = Math.floor(m / 60);
	const mm = pad2(m % 60);
	if (format === '24h') return `${pad2(h)}:${mm}`;
	return `${h % 12 === 0 ? 12 : h % 12}:${mm} ${h < 12 ? 'AM' : 'PM'}`;
}

/** Duration in minutes → "7:30". */
export function formatHM(minutes) {
	const m = Math.max(0, Math.round(minutes || 0));
	return `${Math.floor(m / 60)}:${pad2(m % 60)}`;
}

/** Duration in minutes → decimal hours with 2 places: 440 → "7.33". */
export function formatDecimal(minutes) {
	const hundredths = Math.round(((minutes || 0) * 100) / 60);
	return `${Math.floor(hundredths / 100)}.${pad2(hundredths % 100)}`;
}

/** Cents → "$1,234.50" (locale and currency configurable per tool). */
export function formatMoney(cents, currency = 'USD', locale = 'en-US') {
	return new Intl.NumberFormat(locale, { style: 'currency', currency }).format((cents || 0) / 100);
}

/* -------------------------------------------------------------------- dates */

const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/**
 * Dates of a pay period starting on an ISO date (UTC arithmetic: no DST surprises).
 * Without a start date, days are labelled "Day 1", "Day 2", ...
 * @returns {{iso:string, weekday:string, label:string}[]}
 */
export function periodDates(startIso, days) {
	const out = [];
	const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(startIso || '');
	for (let i = 0; i < days; i++) {
		if (!m) {
			out.push({ iso: '', weekday: '', label: `Day ${i + 1}` });
			continue;
		}
		const d = new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]) + i));
		out.push({
			iso: d.toISOString().slice(0, 10),
			weekday: WEEKDAYS[d.getUTCDay()],
			label: `${WEEKDAYS[d.getUTCDay()]}, ${MONTHS[d.getUTCMonth()]} ${d.getUTCDate()}`,
		});
	}
	return out;
}

/* ------------------------------------------------------------------- state */

/** A blank day (one empty shift). */
export function emptyDay() {
	return { shifts: [{ in: '', inMer: 'am', out: '', outMer: 'pm' }], breakMinutes: '', lunchOut: '', lunchOutMer: 'pm', lunchIn: '', lunchInMer: 'pm' };
}

/** A blank time card (used for first visit and "Clear all"). */
export function emptyCard(weeks = 1) {
	return {
		version: 1,
		employee: '',
		startDate: '',
		weeks,
		format: '12h',
		breakMethod: 'minutes',
		rounding: 0,
		overtimeRule: 'federal',
		customDaily: '8',
		customWeekly: '40',
		customRate: '1.5',
		autoDeduct: { enabled: false, minutes: '30', after: '6' },
		rate: '',
		days: Array.from({ length: weeks * WEEK_DAYS }, emptyDay),
	};
}

/** Resizes a card to a number of weeks, keeping entered days. */
export function resizeCard(card, weeks) {
	const days = card.days.slice(0, weeks * WEEK_DAYS);
	while (days.length < weeks * WEEK_DAYS) days.push(emptyDay());
	return { ...card, weeks, days };
}

/* ------------------------------------------------------------- calculation */

/** Rounds a punch to the nearest increment; halfway rounds up (15 → 7-minute rule). */
export function roundPunch(minutes, increment) {
	if (!increment) return minutes;
	const q = Math.floor(minutes / increment);
	const r = minutes - q * increment;
	return (r * 2 >= increment ? q + 1 : q) * increment;
}

/**
 * Length of a shift; clock-out at or before clock-in means the shift ends the next day.
 * @returns {{minutes:number, overnight:boolean}|{error:'same-time'}}
 */
export function shiftLength(inMin, outMin) {
	const a = inMin % DAY;
	const b = outMin % DAY;
	if (a === b) return { error: 'same-time' };
	return { minutes: (b - a + DAY) % DAY, overnight: b < a };
}

/**
 * Turns the raw card (strings, as typed) into numbers, collecting parse errors.
 * @returns {{input:object, errors:{day:number|null, field:string, code:string}[]}}
 */
export function parseCard(card) {
	const errors = [];
	const fmt = card.format === '24h' ? '24h' : '12h';
	const t = (text, mer, day, field) => {
		const r = parseTime(text, { format: fmt, meridiem: mer });
		if (r && r.error) {
			errors.push({ day, field, code: r.error === 'ambiguous' ? 'time-ambiguous' : 'time-invalid' });
			return { bad: true };
		}
		return r ? r.minutes : null;
	};
	const days = card.days.map((d, i) => {
		const shifts = (d.shifts || []).slice(0, MAX_SHIFTS).map((s, k) => ({
			in: t(s.in, s.inMer, i, `shift${k}-in`),
			out: t(s.out, s.outMer, i, `shift${k}-out`),
		}));
		let breakMinutes = null;
		if (card.breakMethod !== 'punches') {
			const b = parseMinutes(d.breakMinutes);
			if (b && b.error) errors.push({ day: i, field: 'break', code: 'break-invalid' });
			else breakMinutes = b ? b.minutes : null;
		}
		return {
			shifts,
			breakMinutes,
			lunchOut: card.breakMethod === 'punches' ? t(d.lunchOut, d.lunchOutMer, i, 'lunch-out') : null,
			lunchIn: card.breakMethod === 'punches' ? t(d.lunchIn, d.lunchInMer, i, 'lunch-in') : null,
		};
	});
	const hours = (text, field, fallback) => {
		const r = parseHours(text);
		if (r && r.error) {
			errors.push({ day: null, field, code: 'hours-invalid' });
			return fallback;
		}
		return r ? r.minutes : null;
	};
	const money = parseMoney(card.rate);
	if (money && money.error) errors.push({ day: null, field: 'rate', code: 'rate-invalid' });
	const auto = card.autoDeduct || {};
	const autoMin = parseMinutes(auto.minutes);
	const input = {
		weeks: Math.min(4, Math.max(1, Number(card.weeks) || 1)),
		breakMethod: card.breakMethod === 'punches' ? 'punches' : 'minutes',
		rounding: [0, 5, 6, 10, 15].includes(Number(card.rounding)) ? Number(card.rounding) : 0,
		overtime: {
			rule: ['federal', 'california', 'custom', 'none'].includes(card.overtimeRule) ? card.overtimeRule : 'federal',
			daily: card.overtimeRule === 'custom' ? hours(card.customDaily, 'custom-daily', null) : null,
			weekly: card.overtimeRule === 'custom' ? hours(card.customWeekly, 'custom-weekly', null) : null,
			// Overtime pay multiplier, in halves (3 = 1.5x, 4 = 2x) so pay stays integer maths.
			halves: card.overtimeRule === 'custom' && String(card.customRate) === '2' ? 4 : 3,
		},
		autoDeduct: {
			enabled: !!auto.enabled,
			minutes: autoMin && !autoMin.error ? autoMin.minutes : 0,
			after: auto.enabled ? hours(auto.after, 'auto-after', 0) : 0,
		},
		rateCents: money && !money.error ? money.cents : null,
		days,
	};
	return { input, errors };
}

/**
 * Calculates one day: shifts, breaks, worked minutes, and that day's errors/warnings.
 */
export function calculateDay(day, opts) {
	const errors = [];
	const warnings = [];
	const shifts = [];
	const round = (m) => (m == null || m.bad ? m : roundPunch(m, opts.rounding));

	day.shifts.forEach((s, k) => {
		if ((s.in && s.in.bad) || (s.out && s.out.bad)) return; // parse error already reported
		if (s.in == null && s.out == null) return;
		if (s.in == null) return errors.push({ field: `shift${k}-in`, code: 'missing-in' });
		if (s.out == null) return errors.push({ field: `shift${k}-out`, code: 'missing-out' });
		const start = round(s.in);
		const end = round(s.out);
		const len = shiftLength(start, end);
		if (len.error) return errors.push({ field: `shift${k}-out`, code: 'same-time' });
		if (len.minutes > LONG_SHIFT) warnings.push({ field: `shift${k}-out`, code: 'long-shift' });
		const a = start % DAY;
		shifts.push({ index: k, start: a, end: a + len.minutes, minutes: len.minutes, overnight: len.overnight, rawIn: s.in, rawOut: s.out });
	});

	// Overlapping shifts on the same day are an entry mistake.
	const sorted = [...shifts].sort((x, y) => x.start - y.start);
	for (let i = 1; i < sorted.length; i++) {
		if (sorted[i].start < sorted[i - 1].end) errors.push({ field: `shift${sorted[i].index}-in`, code: 'overlap' });
	}

	const gross = shifts.reduce((n, s) => n + s.minutes, 0);
	let breakMinutes = 0;
	let breakSource = 'none';

	if (opts.breakMethod === 'punches') {
		const lo = day.lunchOut;
		const li = day.lunchIn;
		if (!(lo && lo.bad) && !(li && li.bad) && (lo != null || li != null)) {
			if (lo == null) errors.push({ field: 'lunch-out', code: 'missing-lunch-out' });
			else if (li == null) errors.push({ field: 'lunch-in', code: 'missing-lunch-in' });
			else {
				const out = round(lo) % DAY;
				const inn = round(li) % DAY;
				// The lunch must sit inside one shift: shift start < lunch out < lunch in < shift end.
				const host = shifts.find((s) => {
					const o = (out - s.start + DAY) % DAY;
					const n = (inn - s.start + DAY) % DAY;
					return o > 0 && o < n && n < s.minutes;
				});
				if (!host) errors.push({ field: 'lunch-in', code: 'lunch-outside-shift' });
				else {
					breakMinutes = (inn - out + DAY) % DAY;
					breakSource = 'punches';
				}
			}
		}
	} else if (day.breakMinutes != null && day.breakMinutes > 0) {
		breakMinutes = day.breakMinutes;
		breakSource = 'minutes';
	}

	let autoBreak = 0;
	if (opts.autoDeduct.enabled && breakSource === 'none' && opts.autoDeduct.minutes > 0 && gross > opts.autoDeduct.after) {
		autoBreak = opts.autoDeduct.minutes;
	}

	const deducted = breakMinutes + autoBreak;
	if (gross > 0 && deducted >= gross) {
		errors.push({ field: breakSource === 'punches' ? 'lunch-in' : 'break', code: deducted > gross ? 'break-longer' : 'break-too-long' });
	}
	if (gross === 0 && breakMinutes > 0 && breakSource === 'minutes') {
		warnings.push({ field: 'break', code: 'break-without-shift' });
	}

	const valid = errors.length === 0;
	return {
		shifts,
		gross: valid ? gross : 0,
		breakMinutes: valid ? breakMinutes : 0,
		autoBreak: valid ? autoBreak : 0,
		worked: valid ? Math.max(0, gross - deducted) : 0,
		errors,
		warnings,
	};
}

/**
 * Splits one workweek's daily worked minutes into regular / overtime / double time.
 * @param {number[]} worked 7 daily totals in minutes, in workweek order.
 * @param {{rule:string, daily:number|null, weekly:number|null}} ot
 */
export function splitWeek(worked, ot) {
	const days = worked.map(() => ({ regular: 0, overtime: 0, double: 0, seventhDay: false }));
	if (ot.rule === 'none') {
		worked.forEach((w, i) => (days[i].regular = w));
		return days;
	}
	const daily = ot.rule === 'california' ? 480 : ot.rule === 'custom' ? ot.daily : null;
	const weekly = ot.rule === 'custom' ? ot.weekly : 2400;
	const allSevenWorked = worked.length === WEEK_DAYS && worked.every((w) => w > 0);

	worked.forEach((w, i) => {
		const d = days[i];
		if (ot.rule === 'california' && allSevenWorked && i === WEEK_DAYS - 1) {
			d.seventhDay = true;
			d.overtime = Math.min(w, 480);
			d.double = Math.max(w - 480, 0);
		} else if (ot.rule === 'california') {
			d.regular = Math.min(w, 480);
			d.overtime = Math.min(Math.max(w - 480, 0), 240);
			d.double = Math.max(w - 720, 0);
		} else if (daily != null) {
			d.regular = Math.min(w, daily);
			d.overtime = w - d.regular;
		} else {
			d.regular = w;
		}
	});

	// Weekly threshold: regular hours past it become overtime, in day order.
	if (weekly != null) {
		let running = 0;
		days.forEach((d) => {
			const room = Math.max(weekly - running, 0);
			const keep = Math.min(d.regular, room);
			running += d.regular;
			d.overtime += d.regular - keep;
			d.regular = keep;
		});
	}
	return days;
}

const sum = (arr, key) => arr.reduce((n, x) => n + x[key], 0);

/**
 * Calculates the whole card.
 * @returns {{days:object[], weeks:object[], totals:object, pay:object|null, errors:object[], warnings:object[], hasData:boolean}}
 */
export function calculate(input) {
	const opts = { rounding: input.rounding, breakMethod: input.breakMethod, autoDeduct: input.autoDeduct };
	const dayResults = input.days.map((d) => calculateDay(d, opts));
	const weeks = [];
	for (let w = 0; w < input.days.length / WEEK_DAYS; w++) {
		const slice = dayResults.slice(w * WEEK_DAYS, (w + 1) * WEEK_DAYS);
		const split = splitWeek(slice.map((d) => d.worked), input.overtime);
		slice.forEach((d, i) => Object.assign(d, split[i]));
		weeks.push({
			index: w,
			worked: sum(slice, 'worked'),
			regular: sum(slice, 'regular'),
			overtime: sum(slice, 'overtime'),
			double: sum(slice, 'double'),
			breaks: sum(slice, 'breakMinutes') + sum(slice, 'autoBreak'),
			daysWorked: slice.filter((d) => d.worked > 0).length,
		});
	}
	const totals = {
		worked: sum(weeks, 'worked'),
		regular: sum(weeks, 'regular'),
		overtime: sum(weeks, 'overtime'),
		double: sum(weeks, 'double'),
		breaks: sum(weeks, 'breaks'),
		daysWorked: sum(weeks, 'daysWorked'),
	};
	let pay = null;
	if (input.rateCents != null) {
		const r = input.rateCents;
		const regular = Math.round((totals.regular * r) / 60);
		const halves = input.overtime.halves || 3;
		const overtime = Math.round((totals.overtime * r * halves) / 120);
		const double = Math.round((totals.double * r * 2) / 60);
		pay = { rateCents: r, overtimeMultiplier: halves / 2, regular, overtime, double, total: regular + overtime + double };
	}
	const errors = [];
	const warnings = [];
	dayResults.forEach((d, i) => {
		d.errors.forEach((e) => errors.push({ day: i, ...e }));
		d.warnings.forEach((e) => warnings.push({ day: i, ...e }));
	});
	return { days: dayResults, weeks, totals, pay, errors, warnings, hasData: totals.worked > 0 };
}

/** Convenience: raw card → result, with parse errors merged in. */
export function computeCard(card) {
	const { input, errors } = parseCard(card);
	const result = calculate(input);
	result.errors = [...errors, ...result.errors];
	return result;
}

/* ------------------------------------------------------- timesheet output */

/**
 * Rows of the printable timesheet and the CSV export (one source for both).
 * @returns {{header:string[], rows:string[][], weekRows:string[][], totalRow:string[]}}
 */
export function timesheetRows(card, result) {
	const fmt = card.format === '24h' ? '24h' : '12h';
	const dates = periodDates(card.startDate, card.days.length);
	const maxShifts = Math.max(1, ...result.days.map((d) => d.shifts.length ? Math.max(...d.shifts.map((s) => s.index + 1)) : 0));
	const header = ['Date'];
	for (let k = 0; k < maxShifts; k++) header.push(maxShifts > 1 ? `In ${k + 1}` : 'In', maxShifts > 1 ? `Out ${k + 1}` : 'Out');
	header.push('Unpaid break', 'Hours (h:mm)', 'Hours (decimal)', 'Regular', 'Overtime', 'Double time');

	const rows = result.days.map((d, i) => {
		const row = [dates[i].label];
		for (let k = 0; k < maxShifts; k++) {
			const s = d.shifts.find((x) => x.index === k);
			row.push(s ? formatTime(s.start, fmt) : '', s ? formatTime(s.end, fmt) + (s.overnight ? ' (+1)' : '') : '');
		}
		const brk = d.breakMinutes + d.autoBreak;
		row.push(brk ? `${brk} min` : '', d.worked ? formatHM(d.worked) : '', d.worked ? formatDecimal(d.worked) : '', d.regular ? formatDecimal(d.regular) : '', d.overtime ? formatDecimal(d.overtime) : '', d.double ? formatDecimal(d.double) : '');
		return row;
	});
	// Total rows: label, empty In/Out cells, total unpaid break, then the five hour columns.
	const blank = Array(maxShifts * 2).fill('');
	const totalCells = (t) => [t.breaks ? `${t.breaks} min` : '', formatHM(t.worked), formatDecimal(t.worked), formatDecimal(t.regular), formatDecimal(t.overtime), formatDecimal(t.double)];
	const weekRows = result.weeks.map((w) => [`Week ${w.index + 1} total`, ...blank, ...totalCells(w)]);
	const totalRow = ['Pay period total', ...blank, ...totalCells(result.totals)];
	return { header, rows, weekRows, totalRow };
}

/**
 * The export table as rows of cells: employee and period, the timesheet, then pay.
 * One source for the CSV download and the copy-to-spreadsheet text.
 */
function exportRows(card, result, currency, locale) {
	const { header, rows, weekRows, totalRow } = timesheetRows(card, result);
	const dates = periodDates(card.startDate, card.days.length);
	const out = [['Employee', card.employee || '']];
	if (dates[0].iso) out.push(['Pay period', `${dates[0].iso} to ${dates[dates.length - 1].iso}`]);
	out.push([], header);
	rows.forEach((r, i) => {
		out.push(r);
		if ((i + 1) % WEEK_DAYS === 0) out.push(weekRows[(i + 1) / WEEK_DAYS - 1]);
	});
	out.push(totalRow);
	if (result.pay) {
		const m = String(result.pay.overtimeMultiplier || 1.5);
		out.push([],
			['Hourly rate', formatMoney(result.pay.rateCents, currency, locale)],
			['Regular pay', formatMoney(result.pay.regular, currency, locale)],
			[`Overtime pay (${m}x)`, formatMoney(result.pay.overtime, currency, locale)],
			['Double-time pay (2x)', formatMoney(result.pay.double, currency, locale)],
			['Gross pay estimate', formatMoney(result.pay.total, currency, locale)]);
	}
	return out;
}

// Neutralise spreadsheet formula injection (a cell starting with = + - @ tab or CR).
const safeCell = (v) => {
	const s = String(v == null ? '' : v);
	return /^[=+\-@\t\r]/.test(s) ? `'${s}` : s;
};

/** CSV text of the time card (opens in Excel / Google Sheets). Every field quoted. */
export function toCsv(card, result, currency = 'USD', locale = 'en-US') {
	return exportRows(card, result, currency, locale)
		.map((r) => r.map((v) => `"${safeCell(v).replace(/"/g, '""')}"`).join(','))
		.join('\r\n') + '\r\n';
}

/** Tab-separated text for pasting straight into Excel or Google Sheets. */
export function toTsv(card, result, currency = 'USD', locale = 'en-US') {
	return exportRows(card, result, currency, locale)
		.map((r) => r.map((v) => safeCell(v).replace(/[\t\r\n]+/g, ' ')).join('\t'))
		.join('\n') + '\n';
}
