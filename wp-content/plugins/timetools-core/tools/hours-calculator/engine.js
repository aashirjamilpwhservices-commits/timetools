/**
 * Hours calculator: add and subtract hours and minutes. Pure module (no DOM), integer
 * minutes internally.
 */

export const MAX_ROWS = 20;

/** A blank row: sign 1 adds, -1 subtracts. */
export function emptyRow(sign = 1) {
	return { sign, hours: '', minutes: '' };
}

/**
 * Parses one number field. Hours may be decimal ("1.5" = 1 h 30 min); minutes are whole.
 * A minus sign is its own error: subtracting is done with the row's Subtract option.
 * @returns {{minutes:number}|{error:'invalid'|'negative'}|null}
 */
export function parseField(text, unit) {
	const raw = String(text == null ? '' : text).trim().replace(',', '.');
	if (raw === '') return null;
	if (/^[-−–]\s*\d/.test(raw)) return { error: 'negative' };
	if (unit === 'hours') {
		if (!/^\d{0,5}(\.\d{1,4})?$/.test(raw) || raw === '.') return { error: 'invalid' };
		return { minutes: Math.round(Number(raw) * 60) };
	}
	if (!/^\d{1,6}$/.test(raw)) return { error: 'invalid' };
	return { minutes: Number(raw) };
}

/**
 * Totals the rows. Minutes over 59 are allowed in a row and carry into hours.
 * A row with an error is not counted; `errors` lists those rows and `codes` says why
 * (the interface shows the total as not available until they are fixed).
 * @param {{sign:number, hours:string, minutes:string}[]} rows
 * @returns {{total:number, rows:{minutes:number, error:string|false}[], errors:number[], codes:object, hasData:boolean}}
 */
export function calculate(rows) {
	const out = [];
	const errors = [];
	const codes = {};
	let total = 0;
	let hasData = false;
	rows.forEach((r, i) => {
		const h = parseField(r.hours, 'hours');
		const m = parseField(r.minutes, 'minutes');
		const bad = (h && h.error) || (m && m.error);
		if (bad) {
			errors.push(i);
			codes[i] = bad;
			out.push({ minutes: 0, error: bad });
			return;
		}
		const mins = (h ? h.minutes : 0) + (m ? m.minutes : 0);
		if (h || m) hasData = true;
		total += (r.sign < 0 ? -1 : 1) * mins;
		out.push({ minutes: mins, error: false });
	});
	return { total, rows: out, errors, codes, hasData };
}

/**
 * Whole hours and 0-59 minutes for one row, for showing "90 minutes" as 1 h 30 min.
 * Only when the hours field is empty or a whole number (a decimal hours entry is left alone).
 * @returns {{hours:string, minutes:string, moved:number}|null} null when nothing changes.
 */
export function normalizeRow(row) {
	const h = String(row.hours == null ? '' : row.hours).trim();
	const m = parseField(row.minutes, 'minutes');
	if (!m || m.error || m.minutes < 60 || !/^\d{0,5}$/.test(h)) return null;
	const carry = Math.floor(m.minutes / 60);
	return { hours: String((h === '' ? 0 : Number(h)) + carry), minutes: String(m.minutes % 60), moved: carry * 60 };
}

/** "-3:05" style text for signed minutes. */
export function formatHM(minutes) {
	const a = Math.abs(minutes);
	return `${minutes < 0 ? '-' : ''}${Math.floor(a / 60)}:${String(a % 60).padStart(2, '0')}`;
}

/** Signed decimal hours with 2 places. */
export function formatDecimal(minutes) {
	const a = Math.abs(minutes);
	return `${minutes < 0 ? '-' : ''}${(Math.round((a * 100) / 60 + 1e-9) / 100).toFixed(2)}`;
}

/** Days, hours and minutes of an unsigned total. */
export function toDaysHM(minutes) {
	const a = Math.abs(minutes);
	return { days: Math.floor(a / 1440), hours: Math.floor((a % 1440) / 60), minutes: a % 60 };
}
