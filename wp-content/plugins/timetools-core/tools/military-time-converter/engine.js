/**
 * Military time conversion engine. Pure functions, minutes since midnight internally.
 * Used by the converter on the Military Time Chart page and by the chart generator.
 */

const ONES = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty'];

/** 0–59 in words: 7 → "seven", 23 → "twenty-three". */
export function numberWords(n) {
	if (n < 20) return ONES[n];
	return TENS[Math.floor(n / 10)] + (n % 10 ? `-${ONES[n % 10]}` : '');
}

const pad2 = (n) => String(n).padStart(2, '0');

/** Minutes since midnight → "1930". */
export function toMilitary(minutes) {
	const m = ((minutes % 1440) + 1440) % 1440;
	return `${pad2(Math.floor(m / 60))}${pad2(m % 60)}`;
}

/** Minutes since midnight → "7:30 PM". */
export function toStandard(minutes) {
	const m = ((minutes % 1440) + 1440) % 1440;
	const h = Math.floor(m / 60);
	return `${h % 12 === 0 ? 12 : h % 12}:${pad2(m % 60)} ${h < 12 ? 'AM' : 'PM'}`;
}

/**
 * How a military time is usually said aloud.
 * 1900 → "nineteen hundred", 1930 → "nineteen thirty", 0905 → "zero nine zero five",
 * 0000 → "zero hundred", 0030 → "zero zero thirty", 1000 → "ten hundred".
 */
export function spoken(minutes) {
	const m = ((minutes % 1440) + 1440) % 1440;
	const h = Math.floor(m / 60);
	const min = m % 60;
	const hourWords = h < 10 ? `zero ${ONES[h]}` : numberWords(h);
	if (min === 0) return h === 0 ? 'zero hundred' : `${hourWords} hundred`;
	const hourPart = h === 0 ? 'zero zero' : hourWords;
	const minPart = min < 10 ? `zero ${ONES[min]}` : numberWords(min);
	return `${hourPart} ${minPart}`;
}

/**
 * Parses military time: "1930", "0730", "730", "19:30", "1930 hours", "2400" (end of day).
 * @returns {{minutes:number}|{error:'invalid'}|null}
 */
export function parseMilitary(text) {
	const raw = String(text == null ? '' : text).trim().toLowerCase().replace(/\s*(hours|hrs|h)$/, '');
	if (raw === '') return null;
	const m = raw.match(/^(\d{1,2}):?(\d{2})$/);
	if (!m) return { error: 'invalid' };
	const h = Number(m[1]);
	const min = Number(m[2]);
	if (h === 24 && min === 0) return { minutes: 1440 };
	if (h > 23 || min > 59) return { error: 'invalid' };
	return { minutes: h * 60 + min };
}

/**
 * Parses standard 12-hour time: "7:30 pm", "7pm", "730p", "12:00 AM", "noon", "midnight".
 * Without AM/PM, `meridiem` ('am'|'pm') is used.
 * @returns {{minutes:number}|{error:'invalid'|'ambiguous'}|null}
 */
export function parseStandard(text, meridiem) {
	const raw = String(text == null ? '' : text).trim().toLowerCase();
	if (raw === '') return null;
	if (raw === 'noon') return { minutes: 720 };
	if (raw === 'midnight') return { minutes: 0 };
	const m = raw.match(/^(\d{1,2})(?::?(\d{2}))?\s*(a|am|a\.m\.|p|pm|p\.m\.)?$/);
	if (!m) return { error: 'invalid' };
	const h = Number(m[1]);
	const min = m[2] === undefined ? 0 : Number(m[2]);
	if (h < 1 || h > 12 || min > 59) return { error: 'invalid' };
	const mer = m[3] ? (m[3][0] === 'a' ? 'am' : 'pm') : meridiem;
	if (mer !== 'am' && mer !== 'pm') return { error: 'ambiguous' };
	return { minutes: (h % 12) * 60 + min + (mer === 'pm' ? 720 : 0) };
}

/** Full description of one time, for the converter output and the chart. */
export function describe(minutes) {
	if (minutes === 1440) return { military: '2400', standard: '12:00 AM (end of day)', spoken: 'twenty-four hundred' };
	return { military: toMilitary(minutes), standard: toStandard(minutes), spoken: spoken(minutes) };
}

/** The 24 hourly rows of the chart (0000–2300). */
export function hourlyChart() {
	return Array.from({ length: 24 }, (_, h) => describe(h * 60));
}
