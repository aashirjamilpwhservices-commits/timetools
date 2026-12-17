/**
 * Hours from now: pure date module (no DOM). Works in elapsed time: adding 5 hours means
 * 5 real hours later, so a daylight-saving change shows up as a different clock hour.
 */

export const MAX_HOURS = 10000;

/**
 * Parses an amount like "8", "8.5", "8:30", "1,000".
 * @returns {{minutes:number}|{error:'invalid'|'too-large'}|null}
 */
export function parseAmount(text) {
	const raw = String(text == null ? '' : text).trim().replace(/,(?=\d{3}\b)/g, '');
	if (raw === '') return null;
	let minutes;
	let m = raw.match(/^(\d{1,5}):(\d{2})$/);
	if (m) {
		if (Number(m[2]) > 59) return { error: 'invalid' };
		minutes = Number(m[1]) * 60 + Number(m[2]);
	} else if (/^\d{0,5}(\.\d{1,4})?$/.test(raw) && raw !== '') {
		minutes = Math.round(Number(raw) * 60);
	} else {
		return { error: 'invalid' };
	}
	if (minutes > MAX_HOURS * 60) return { error: 'too-large' };
	return { minutes };
}

/**
 * Moves a moment by a number of minutes.
 * @param {number} fromMs epoch milliseconds
 * @param {number} minutes
 * @param {1|-1} direction 1 = from now (later), -1 = ago (earlier)
 * @returns {number} epoch milliseconds
 */
export function shift(fromMs, minutes, direction = 1) {
	return fromMs + direction * minutes * 60000;
}

/** Whole calendar days between two local dates (b − a), ignoring the time of day. */
export function dayDifference(aMs, bMs) {
	const a = new Date(aMs);
	const b = new Date(bMs);
	const ua = Date.UTC(a.getFullYear(), a.getMonth(), a.getDate());
	const ub = Date.UTC(b.getFullYear(), b.getMonth(), b.getDate());
	return Math.round((ub - ua) / 86400000);
}

/** "2 days 5 hours" style breakdown of minutes. */
export function breakdown(minutes) {
	const d = Math.floor(minutes / 1440);
	const h = Math.floor((minutes % 1440) / 60);
	const m = minutes % 60;
	return { days: d, hours: h, minutes: m };
}

/**
 * Builds a local start moment from today's date and a typed clock time ("14:30", "2:30 pm").
 * @returns {number|null|{error:'invalid'}}
 */
export function startFromClock(text, nowMs) {
	const raw = String(text == null ? '' : text).trim().toLowerCase();
	if (raw === '') return null;
	const m = raw.match(/^(\d{1,2})(?::?(\d{2}))?\s*([ap])?\.?m?\.?$/);
	if (!m) return { error: 'invalid' };
	let h = Number(m[1]);
	const min = Number(m[2] || 0);
	if (min > 59) return { error: 'invalid' };
	if (m[3]) {
		if (h < 1 || h > 12) return { error: 'invalid' };
		h = (h % 12) + (m[3] === 'p' ? 12 : 0);
	} else if (h > 23) {
		return { error: 'invalid' };
	}
	const d = new Date(nowMs);
	d.setHours(h, min, 0, 0);
	return d.getTime();
}
