import { test, describe } from 'node:test';
import assert from 'node:assert/strict';
import {
	parseTime, parseMinutes, parseHours, parseMoney,
	formatTime, formatHM, formatDecimal, formatMoney,
	roundPunch, shiftLength, emptyCard, resizeCard, periodDates,
	computeCard, splitWeek, timesheetRows, toCsv, toTsv,
} from '../../wp-content/plugins/timetools-core/tools/time-card-calculator/engine.js';

/** Builds a card from compact day specs: [['9:00 am','5:00 pm', 30], ...]. */
function card(dayShifts, extra = {}) {
	const weeks = extra.weeks || Math.max(1, Math.ceil(dayShifts.length / 7));
	const c = { ...emptyCard(weeks), ...extra, weeks };
	c.days = c.days.map((d, i) => {
		const spec = dayShifts[i];
		if (!spec) return d;
		const shifts = (Array.isArray(spec[0]) ? spec.filter(Array.isArray) : [spec]).map(([a, b]) => ({ in: a, inMer: 'am', out: b, outMer: 'pm' }));
		const brk = Array.isArray(spec[0]) ? spec.find((x) => typeof x === 'number') : spec[2];
		return { ...d, shifts, breakMinutes: brk != null ? String(brk) : '' };
	});
	return c;
}
const week = (n, spec) => Array.from({ length: n }, () => spec);

describe('parseTime', () => {
	test('12:00 AM is midnight, 12:00 PM is noon, 11:59 PM is the last minute', () => {
		assert.deepEqual(parseTime('12:00 AM'), { minutes: 0 });
		assert.deepEqual(parseTime('12:00 PM'), { minutes: 720 });
		assert.deepEqual(parseTime('11:59 PM'), { minutes: 1439 });
		assert.deepEqual(parseTime('12:30 am'), { minutes: 30 });
	});
	test('forgiving formats', () => {
		assert.deepEqual(parseTime('9a'), { minutes: 540 });
		assert.deepEqual(parseTime('9 p.m.'), { minutes: 1260 });
		assert.deepEqual(parseTime('930', { meridiem: 'am' }), { minutes: 570 });
		assert.deepEqual(parseTime('9.30pm'), { minutes: 1290 });
		assert.deepEqual(parseTime('21:30'), { minutes: 1290 });
		assert.deepEqual(parseTime('0930'), { minutes: 570 });
		assert.deepEqual(parseTime('noon'), { minutes: 720 });
		assert.deepEqual(parseTime('midnight'), { minutes: 0 });
	});
	test('12-hour field AM/PM setting applies when none is typed', () => {
		assert.deepEqual(parseTime('5:00', { meridiem: 'pm' }), { minutes: 1020 });
		assert.deepEqual(parseTime('12', { meridiem: 'am' }), { minutes: 0 });
		assert.deepEqual(parseTime('5:00'), { error: 'ambiguous' });
	});
	test('24-hour mode', () => {
		assert.deepEqual(parseTime('5:00', { format: '24h' }), { minutes: 300 });
		assert.deepEqual(parseTime('00:00', { format: '24h' }), { minutes: 0 });
		assert.deepEqual(parseTime('23:59', { format: '24h' }), { minutes: 1439 });
	});
	test('empty is null; nonsense is invalid', () => {
		assert.equal(parseTime(''), null);
		assert.equal(parseTime('   '), null);
		for (const bad of ['25:00', '9:75', '13 pm', 'abc', '9:5', '0 am', '12345']) {
			assert.deepEqual(parseTime(bad), { error: 'invalid' }, bad);
		}
	});
});

describe('other parsers', () => {
	test('break minutes', () => {
		assert.deepEqual(parseMinutes('30'), { minutes: 30 });
		assert.deepEqual(parseMinutes('0:45'), { minutes: 45 });
		assert.deepEqual(parseMinutes('1h'), { minutes: 60 });
		assert.deepEqual(parseMinutes('-5'), { error: 'invalid' });
		assert.equal(parseMinutes(''), null);
	});
	test('hours and money', () => {
		assert.deepEqual(parseHours('7.5'), { minutes: 450 });
		assert.deepEqual(parseHours('7:30'), { minutes: 450 });
		assert.deepEqual(parseMoney('$1,250.5'), { cents: 125050 });
		assert.deepEqual(parseMoney('18'), { cents: 1800 });
		assert.deepEqual(parseMoney('1.234'), { error: 'invalid' });
	});
});

describe('formatting', () => {
	test('decimal hours: 7h20m = 7.33', () => {
		assert.equal(formatDecimal(440), '7.33');
		assert.equal(formatDecimal(450), '7.50');
		assert.equal(formatDecimal(0), '0.00');
		assert.equal(formatDecimal(2550), '42.50');
	});
	test('h:mm and clock times (time-format toggle)', () => {
		assert.equal(formatHM(440), '7:20');
		assert.equal(formatHM(3000), '50:00');
		assert.equal(formatTime(0, '12h'), '12:00 AM');
		assert.equal(formatTime(720, '12h'), '12:00 PM');
		assert.equal(formatTime(1439, '12h'), '11:59 PM');
		assert.equal(formatTime(1439, '24h'), '23:59');
		assert.equal(formatTime(1500, '24h'), '01:00');
		assert.equal(formatMoney(123456), '$1,234.56');
	});
});

describe('days and shifts', () => {
	test('empty card and zero-hour days', () => {
		const r = computeCard(emptyCard());
		assert.equal(r.totals.worked, 0);
		assert.equal(r.hasData, false);
		assert.deepEqual(r.errors, []);
	});
	test('missing clock-out / clock-in are reported, not guessed', () => {
		const c = card([['9:00 am', '']]);
		const r = computeCard(c);
		assert.equal(r.totals.worked, 0);
		assert.equal(r.errors[0].code, 'missing-out');
		const c2 = card([['', '5:00 pm']]);
		assert.equal(computeCard(c2).errors[0].code, 'missing-in');
	});
	test('invalid time is reported', () => {
		const r = computeCard(card([['9:75 am', '5:00 pm']]));
		assert.equal(r.errors[0].code, 'time-invalid');
		assert.equal(r.totals.worked, 0);
	});
	test('same in and out time is an error', () => {
		assert.deepEqual(shiftLength(540, 540), { error: 'same-time' });
		assert.equal(computeCard(card([['9:00 am', '9:00 am']])).errors[0].code, 'same-time');
	});
	test('simple day with a 30-minute break', () => {
		const r = computeCard(card([['9:00 am', '5:30 pm', 30]]));
		assert.equal(r.totals.worked, 480);
		assert.equal(r.totals.breaks, 30);
	});
	test('intended overnight shift (10 PM → 6 AM) counts on the start day', () => {
		const c = card([['10:00 pm', '6:00 am']]);
		c.days[0].shifts[0].inMer = 'pm';
		c.days[0].shifts[0].outMer = 'am';
		const r = computeCard(c);
		assert.equal(r.days[0].worked, 480);
		assert.equal(r.days[0].shifts[0].overnight, true);
		assert.equal(r.days[1].worked, 0);
	});
	test('accidental overnight (AM/PM mix-up) is flagged as a long shift', () => {
		// 9:00 PM → 5:00 PM reads as a 20-hour overnight shift.
		const r = computeCard(card([['9:00 pm', '5:00 pm']]));
		assert.equal(r.days[0].worked, 20 * 60);
		assert.equal(r.warnings[0].code, 'long-shift');
	});
	test('overnight shift with a break', () => {
		const r = computeCard(card([['11:00 pm', '7:30 am', 30]]));
		assert.equal(r.days[0].worked, 480);
	});
	test('break as long as the shift is an error, never a negative day', () => {
		const r = computeCard(card([['9:00 am', '10:00 am', 60]]));
		assert.equal(r.errors[0].code, 'break-too-long');
		assert.equal(r.totals.worked, 0);
	});
	test('split shifts (up to 4 per day)', () => {
		const r = computeCard(card([[['7:00 am', '11:00 am'], ['1:00 pm', '5:00 pm'], ['6:00 pm', '7:00 pm'], ['8:00 pm', '8:30 pm']]]));
		assert.equal(r.days[0].worked, 4 * 60 + 4 * 60 + 60 + 30);
	});
	test('overlapping shifts are an error', () => {
		const r = computeCard(card([[['9:00 am', '1:00 pm'], ['12:00 pm', '5:00 pm']]]));
		assert.equal(r.errors[0].code, 'overlap');
	});
	test('lunch punches inside the shift are deducted', () => {
		const c = card([['8:00 am', '4:30 pm']], { breakMethod: 'punches' });
		Object.assign(c.days[0], { lunchOut: '12:00', lunchOutMer: 'pm', lunchIn: '12:30', lunchInMer: 'pm' });
		const r = computeCard(c);
		assert.equal(r.days[0].breakMinutes, 30);
		assert.equal(r.days[0].worked, 480);
	});
	test('lunch punches outside the shift are an error', () => {
		const c = card([['8:00 am', '11:00 am']], { breakMethod: 'punches' });
		Object.assign(c.days[0], { lunchOut: '12:00 pm', lunchIn: '12:30 pm' });
		assert.equal(computeCard(c).errors[0].code, 'lunch-outside-shift');
	});
	test('lunch punches across midnight in an overnight shift', () => {
		const c = card([['8:00 pm', '4:30 am']], { breakMethod: 'punches' });
		Object.assign(c.days[0], { lunchOut: '11:45 pm', lunchIn: '12:15 am' });
		const r = computeCard(c);
		assert.deepEqual(r.errors, []);
		assert.equal(r.days[0].worked, 480);
	});
	test('automatic break deduction is opt-in and only when no break is entered', () => {
		const spec = [['9:00 am', '5:00 pm'], ['9:00 am', '5:00 pm', 15], ['9:00 am', '1:00 pm']];
		assert.equal(computeCard(card(spec)).totals.worked, 480 + 465 + 240);
		const on = computeCard(card(spec, { autoDeduct: { enabled: true, minutes: '30', after: '6' } }));
		assert.equal(on.days[0].worked, 450); // deducted
		assert.equal(on.days[0].autoBreak, 30);
		assert.equal(on.days[1].worked, 465); // own break kept
		assert.equal(on.days[2].worked, 240); // under 6 hours
	});
	test('multiple days and weekly totals over 24 hours', () => {
		const r = computeCard(card(week(5, ['9:00 am', '5:00 pm'])));
		assert.equal(r.totals.worked, 2400);
		assert.equal(formatHM(r.totals.worked), '40:00');
		assert.equal(formatDecimal(r.totals.worked), '40.00');
	});
});

describe('rounding', () => {
	test('each increment rounds to nearest, halfway up', () => {
		assert.equal(roundPunch(542, 5), 540);
		assert.equal(roundPunch(543, 5), 545);
		assert.equal(roundPunch(543, 6), 546);
		assert.equal(roundPunch(544, 10), 540);
		assert.equal(roundPunch(545, 10), 550);
	});
	test('15 minutes follows the 7-minute rule', () => {
		assert.equal(roundPunch(540 + 7, 15), 540);
		assert.equal(roundPunch(540 + 8, 15), 555);
		assert.equal(roundPunch(540 + 52, 15), 585);
		assert.equal(roundPunch(540 + 53, 15), 600);
	});
	test('rounding applies to punches before totals', () => {
		const spec = [['8:53 am', '5:07 pm', 30]];
		// 8:53 AM - 5:07 PM with a 30-minute break.
		assert.equal(computeCard(card(spec)).totals.worked, 464);
		assert.equal(computeCard(card(spec, { rounding: 15 })).totals.worked, 450); // 9:00-5:00
		assert.equal(computeCard(card(spec, { rounding: 5 })).totals.worked, 460); // 8:55-5:05
		assert.equal(computeCard(card(spec, { rounding: 6 })).totals.worked, 462); // 8:54-5:06
		assert.equal(computeCard(card(spec, { rounding: 10 })).totals.worked, 470); // 8:50-5:10
	});
	test('rounding at midnight keeps overnight math correct', () => {
		const r = computeCard(card([['11:58 pm', '8:02 am']], { rounding: 15 }));
		assert.equal(r.days[0].worked, 480);
	});
});

describe('federal overtime', () => {
	test('full 7-day week: over 40 hours is overtime', () => {
		const r = computeCard(card(week(7, ['9:00 am', '5:00 pm'])));
		assert.equal(r.totals.worked, 56 * 60);
		assert.equal(r.totals.regular, 40 * 60);
		assert.equal(r.totals.overtime, 16 * 60);
		assert.equal(r.totals.double, 0);
	});
	test('no daily overtime under federal rules', () => {
		const r = computeCard(card([['6:00 am', '8:00 pm']]));
		assert.equal(r.totals.overtime, 0);
	});
	test('biweekly: each workweek stands alone (no averaging)', () => {
		const heavy = week(5, ['8:00 am', '6:00 pm']); // 50 h
		const light = week(3, ['9:00 am', '5:00 pm']); // 24 h
		const days = [...heavy, null, null, ...light];
		const r = computeCard(card(days, { weeks: 2 }));
		assert.equal(r.totals.worked, 74 * 60);
		assert.equal(r.weeks[0].overtime, 10 * 60);
		assert.equal(r.weeks[1].overtime, 0);
		assert.equal(r.totals.overtime, 10 * 60); // not 0 from averaging 74/2 = 37
	});
	test('pay estimate with an hourly rate', () => {
		const r = computeCard(card(week(5, ['8:00 am', '6:00 pm']), { rate: '20' }));
		assert.equal(r.pay.regular, 80000);
		assert.equal(r.pay.overtime, 30000);
		assert.equal(r.pay.total, 110000);
	});
	test('pay rounds to the nearest cent', () => {
		const r = computeCard(card([['9:00 am', '9:07 am']], { rate: '15.55' }));
		assert.equal(r.pay.regular, Math.round((7 * 1555) / 60));
	});
	test('no rate, no pay', () => {
		assert.equal(computeCard(card([['9:00 am', '5:00 pm']])).pay, null);
	});
});

describe('California overtime', () => {
	const ca = { overtimeRule: 'california' };
	test('daily: over 8 is 1.5x, over 12 is 2x', () => {
		const r = computeCard(card([['6:00 am', '8:00 pm']], ca)); // 14 h
		assert.equal(r.days[0].regular, 480);
		assert.equal(r.days[0].overtime, 240);
		assert.equal(r.days[0].double, 120);
	});
	test('weekly over 40 without double counting daily overtime', () => {
		// 5 x 10 h = 50 h: 10 h daily OT, 40 h regular, nothing extra weekly.
		const r = computeCard(card(week(5, ['8:00 am', '6:00 pm']), ca));
		assert.equal(r.totals.regular, 2400);
		assert.equal(r.totals.overtime, 600);
		// 6 x 8 h = 48 h: no daily OT, 8 h weekly OT.
		const r2 = computeCard(card(week(6, ['9:00 am', '5:00 pm']), ca));
		assert.equal(r2.totals.regular, 2400);
		assert.equal(r2.totals.overtime, 480);
	});
	test('7th consecutive day: first 8 hours 1.5x, after 8 hours 2x', () => {
		const days = [...week(6, ['9:00 am', '3:00 pm']), ['8:00 am', '6:00 pm']]; // 6 x 6 h + 10 h
		const r = computeCard(card(days, ca));
		assert.equal(r.days[6].seventhDay, true);
		assert.equal(r.days[6].overtime, 480);
		assert.equal(r.days[6].double, 120);
		assert.equal(r.totals.regular, 36 * 60);
	});
	test('7th-day rule needs all seven days worked', () => {
		const days = [null, ...week(5, ['9:00 am', '3:00 pm']), ['8:00 am', '6:00 pm']];
		const r = computeCard(card(days, ca));
		assert.equal(r.days[6].seventhDay, false);
		assert.equal(r.days[6].overtime, 120);
	});
	test('splitWeek totals always add up', () => {
		const worked = [600, 780, 0, 480, 900, 300, 60];
		for (const rule of ['federal', 'california', 'none']) {
			const s = splitWeek(worked, { rule });
			s.forEach((d, i) => assert.equal(d.regular + d.overtime + d.double, worked[i], `${rule} day ${i}`));
		}
	});
	test('California pay: 1.5x and 2x', () => {
		const r = computeCard(card([['6:00 am', '8:00 pm']], { ...ca, rate: '20' }));
		assert.equal(r.pay.regular, 16000);
		assert.equal(r.pay.overtime, 12000);
		assert.equal(r.pay.double, 8000);
	});
});

describe('custom and no overtime', () => {
	test('custom daily and weekly thresholds', () => {
		const r = computeCard(card(week(5, ['8:00 am', '6:00 pm']), { overtimeRule: 'custom', customDaily: '9', customWeekly: '' }));
		assert.equal(r.totals.overtime, 5 * 60);
	});
	test('no overtime: everything regular', () => {
		const r = computeCard(card(week(7, ['9:00 am', '5:00 pm']), { overtimeRule: 'none' }));
		assert.equal(r.totals.regular, 56 * 60);
		assert.equal(r.totals.overtime, 0);
	});
});

describe('card state, print and CSV', () => {
	test('reset / clear all gives an empty card', () => {
		const c = emptyCard(2);
		assert.equal(c.days.length, 14);
		assert.equal(c.days[0].shifts[0].in, '');
		assert.equal(c.rate, '');
	});
	test('resizing keeps entered days', () => {
		const c = card([['9:00 am', '5:00 pm']]);
		const big = resizeCard(c, 2);
		assert.equal(big.days.length, 14);
		assert.equal(big.days[0].shifts[0].in, '9:00 am');
		assert.equal(resizeCard(big, 1).days.length, 7);
	});
	test('period dates cross months correctly', () => {
		const d = periodDates('2026-12-28', 7);
		assert.equal(d[0].label, 'Mon, Dec 28');
		assert.equal(d[4].iso, '2027-01-01');
		assert.equal(periodDates('', 2)[1].label, 'Day 2');
	});
	test('print rows follow the time-format toggle', () => {
		const c = card([['10:00 pm', '6:00 am']], { startDate: '2026-12-14' });
		c.days[0].shifts[0].inMer = 'pm';
		const r = computeCard(c);
		const rows12 = timesheetRows(c, r);
		assert.deepEqual(rows12.rows[0].slice(0, 3), ['Mon, Dec 14', '10:00 PM', '6:00 AM (+1)']);
		const rows24 = timesheetRows({ ...c, format: '24h' }, r);
		assert.deepEqual(rows24.rows[0].slice(1, 3), ['22:00', '06:00 (+1)']);
		assert.deepEqual(rows12.totalRow.slice(-5), ['8:00', '8.00', '8.00', '0.00', '0.00']);
		for (const row of [...rows12.rows, ...rows12.weekRows, rows12.totalRow]) assert.equal(row.length, rows12.header.length);
		const split = card([[['7:00 am', '11:00 am'], ['1:00 pm', '5:00 pm']]], { weeks: 2 });
		const rs = timesheetRows(split, computeCard(split));
		assert.equal(rs.header.length, 11);
		for (const row of [...rs.rows, ...rs.weekRows, rs.totalRow]) assert.equal(row.length, rs.header.length);
	});
	test('CSV export: quoted cells, week totals, pay, formula-safe', () => {
		const c = card(week(5, ['9:00 am', '5:00 pm']), { employee: '=HYPERLINK("x")', rate: '20' });
		const csv = toCsv(c, computeCard(c));
		assert.match(csv, /^"Employee","'=HYPERLINK\(""x""\)"\r\n/);
		assert.match(csv, /"Week 1 total"/);
		assert.match(csv, /"Pay period total"(,"[^"]*")*,"40:00","40.00","40.00","0.00","0.00"/);
		assert.match(csv, /"Gross pay estimate","\$800.00"/);
	});
	test('Copy-to-spreadsheet text: tab-separated, same rows as CSV, formula-safe', () => {
		const c = card(week(5, ['9:00 am', '5:00 pm']), { employee: '=SUM(A1)\tx', rate: '20' });
		const tsv = toTsv(c, computeCard(c));
		const lines = tsv.trimEnd().split('\n');
		assert.equal(lines[0], "Employee\t'=SUM(A1) x");
		assert.equal(lines.length, toCsv(c, computeCard(c)).trimEnd().split('\r\n').length);
		assert.ok(lines.some((l) => /^Pay period total(\t[^\t]*)*\t40:00\t40.00\t40.00\t0.00\t0.00$/.test(l)));
		assert.ok(lines.includes('Gross pay estimate\t$800.00'));
	});
});

describe('custom overtime pay rate', () => {
	test('custom rule pays overtime at 2x when chosen, 1.5x by default', () => {
		const spec = week(5, ['8:00 am', '6:00 pm']); // 10 h a day, 50 h, 10 h overtime
		const r15 = computeCard(card(spec, { overtimeRule: 'custom', customDaily: '', customWeekly: '40', rate: '20' }));
		assert.equal(r15.totals.overtime, 600);
		assert.equal(r15.pay.overtime, 30000);
		assert.equal(r15.pay.overtimeMultiplier, 1.5);
		const c2 = card(spec, { overtimeRule: 'custom', customDaily: '', customWeekly: '40', customRate: '2', rate: '20' });
		const r2 = computeCard(c2);
		assert.equal(r2.pay.overtime, 40000);
		assert.equal(r2.pay.total, 80000 + 40000);
		assert.match(toCsv(c2, r2), /"Overtime pay \(2x\)","\$400.00"/);
	});
	test('the 2x choice only applies to the custom rule', () => {
		const r = computeCard(card(week(5, ['8:00 am', '6:00 pm']), { overtimeRule: 'federal', customRate: '2', rate: '20' }));
		assert.equal(r.pay.overtime, 30000);
		assert.equal(r.pay.overtimeMultiplier, 1.5);
	});
});
