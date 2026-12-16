/**
 * Timesheet template engine: the date labels of a blank weekly or biweekly timesheet.
 * Pure functions; UTC arithmetic so daylight-saving changes never skip or repeat a day.
 */
const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

/**
 * @param {string} startIso First day, YYYY-MM-DD, or '' for an undated template.
 * @param {number} weeks 1 or 2.
 * @returns {{date:string, day:string}[]} One row per day; blank cells when undated.
 */
export function templateRows(startIso, weeks) {
	const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(startIso || '');
	const days = (weeks === 2 ? 2 : 1) * 7;
	return Array.from({ length: days }, (_, i) => {
		if (!m) return { date: '', day: '' };
		const d = new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]) + i));
		return { date: `${d.getUTCMonth() + 1}/${d.getUTCDate()}/${d.getUTCFullYear()}`, day: WEEKDAYS[d.getUTCDay()] };
	});
}

/** "12/14/2026 – 12/27/2026", or '' when undated. */
export function periodLabel(startIso, weeks) {
	const rows = templateRows(startIso, weeks);
	return rows[0].date ? `${rows[0].date} – ${rows[rows.length - 1].date}` : '';
}
