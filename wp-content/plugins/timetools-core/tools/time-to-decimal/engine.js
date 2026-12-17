/**
 * Time to decimal: pure conversion module (no DOM). Integer minutes internally.
 *
 * - Hours and minutes → decimal hours: minutes ÷ 60, rounded to the chosen places.
 * - Decimal hours → hours and minutes: hours × 60, rounded to the nearest minute.
 */

/**
 * Parses an amount of time typed as hours and minutes.
 * Accepts "7:45", "7h 45m", "7h45", "7 45", "45m", "45 min", "8", "8h", "0:05".
 *
 * @param {string} text
 * @returns {{minutes:number}|{error:'invalid'}|null} null when empty.
 */
export function parseHoursMinutes(text) {
	const raw = String(text == null ? '' : text).trim().toLowerCase();
	if (raw === '') return null;
	let m = raw.match(/^(\d{1,4})\s*[:\s]\s*(\d{1,2})$/);
	if (m) return Number(m[2]) > 59 ? { error: 'invalid' } : { minutes: Number(m[1]) * 60 + Number(m[2]) };
	m = raw.match(/^(\d{1,4})\s*(?:h|hr|hrs)\s*(\d{1,2})$/);
	if (m) return Number(m[2]) > 59 ? { error: 'invalid' } : { minutes: Number(m[1]) * 60 + Number(m[2]) };
	m = raw.match(/^(?:(\d{1,4})\s*(?:h|hr|hrs|hour|hours))?\s*(?:(\d{1,4})\s*(?:m|min|mins|minute|minutes))?$/);
	if (m && (m[1] !== undefined || m[2] !== undefined)) {
		const h = Number(m[1] || 0);
		const mins = Number(m[2] || 0);
		if (m[1] !== undefined && m[2] !== undefined && mins > 59) return { error: 'invalid' };
		return { minutes: h * 60 + mins };
	}
	if (/^\d{1,4}$/.test(raw)) return { minutes: Number(raw) * 60 };
	return { error: 'invalid' };
}

/**
 * Parses decimal hours: "7.75", ".5", "8", "7,75" (comma decimal).
 * @returns {{minutes:number}|{error:'invalid'}|null} minutes rounded to the nearest minute.
 */
export function parseDecimalHours(text) {
	const raw = String(text == null ? '' : text).trim().replace(',', '.');
	if (raw === '') return null;
	if (!/^\d{0,4}(\.\d{0,6})?$/.test(raw) || raw === '.') return { error: 'invalid' };
	return { minutes: Math.round(Number(raw) * 60) };
}

/** Decimal hours text with a fixed number of places (half rounds up). */
export function toDecimal(minutes, places = 2) {
	const f = 10 ** places;
	return (Math.round((minutes * f) / 60 + 1e-9) / f).toFixed(places);
}

/** "7:45" style text. */
export function toHM(minutes) {
	return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
}

/** Rows of the minutes-to-decimal chart, 1–60 minutes. */
export function minuteChart(places = 2) {
	return Array.from({ length: 60 }, (_, i) => [i + 1, toDecimal(i + 1, places)]);
}
