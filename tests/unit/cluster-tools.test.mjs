// Engines of the cluster-page tools: time to decimal, hours from now, hours calculator.
import { test, describe } from 'node:test';
import assert from 'node:assert/strict';
import * as dec from '../../wp-content/plugins/timetools-core/tools/time-to-decimal/engine.js';
import * as hfn from '../../wp-content/plugins/timetools-core/tools/hours-from-now/engine.js';
import * as hc from '../../wp-content/plugins/timetools-core/tools/hours-calculator/engine.js';

describe('time to decimal', () => {
	test('reads hours and minutes in common forms', () => {
		for (const [t, m] of [['7:45', 465], ['7h 45m', 465], ['7h45', 465], ['7 45', 465], ['45m', 45], ['45 min', 45], ['8', 480], ['8h', 480], ['0:05', 5], ['40:24', 2424], ['2 hours 30 minutes', 150]]) {
			assert.deepEqual(dec.parseHoursMinutes(t), { minutes: m }, t);
		}
		assert.equal(dec.parseHoursMinutes(''), null);
		for (const t of ['7:60', 'abc', '7.5.5', 'h', '-1:00']) assert.deepEqual(dec.parseHoursMinutes(t), { error: 'invalid' }, t);
	});
	test('converts to decimal hours with the chosen places', () => {
		assert.equal(dec.toDecimal(465), '7.75');
		assert.equal(dec.toDecimal(2424), '40.40');
		assert.equal(dec.toDecimal(1), '0.02');
		assert.equal(dec.toDecimal(20, 3), '0.333');
		assert.equal(dec.toDecimal(3, 1), '0.1'); // 0.05 rounds half up
		assert.equal(dec.toDecimal(0), '0.00');
	});
	test('converts decimal hours back to hours and minutes', () => {
		assert.deepEqual(dec.parseDecimalHours('7.75'), { minutes: 465 });
		assert.deepEqual(dec.parseDecimalHours('.5'), { minutes: 30 });
		assert.deepEqual(dec.parseDecimalHours('7,25'), { minutes: 435 });
		assert.deepEqual(dec.parseDecimalHours('0.33'), { minutes: 20 }); // 19.8 → nearest minute
		assert.equal(dec.toHM(465), '7:45');
		assert.equal(dec.toHM(5), '0:05');
		for (const t of ['7.7.7', '-2', 'x', '.']) assert.deepEqual(dec.parseDecimalHours(t), { error: 'invalid' }, t);
	});
	test('chart has 60 rows and the familiar quarter-hour values', () => {
		const c = dec.minuteChart();
		assert.equal(c.length, 60);
		assert.deepEqual(c[14], [15, '0.25']);
		assert.deepEqual(c[29], [30, '0.50']);
		assert.deepEqual(c[44], [45, '0.75']);
		assert.deepEqual(c[59], [60, '1.00']);
	});
});

describe('hours from now', () => {
	test('reads amounts', () => {
		assert.deepEqual(hfn.parseAmount('8'), { minutes: 480 });
		assert.deepEqual(hfn.parseAmount('8.5'), { minutes: 510 });
		assert.deepEqual(hfn.parseAmount('8:30'), { minutes: 510 });
		assert.deepEqual(hfn.parseAmount('1,000'), { minutes: 60000 });
		assert.deepEqual(hfn.parseAmount('10001'), { error: 'too-large' });
		assert.deepEqual(hfn.parseAmount('8:75'), { error: 'invalid' });
		assert.deepEqual(hfn.parseAmount('-3'), { error: 'invalid' });
		assert.equal(hfn.parseAmount(' '), null);
	});
	test('shifts forward and back in elapsed time, across midnight', () => {
		const start = new Date(2026, 11, 17, 21, 15).getTime();
		const later = new Date(hfn.shift(start, 300, 1));
		assert.equal(later.getDate(), 18);
		assert.equal(later.getHours(), 2);
		assert.equal(later.getMinutes(), 15);
		assert.equal(hfn.dayDifference(start, later.getTime()), 1);
		const earlier = new Date(hfn.shift(start, 48 * 60, -1));
		assert.equal(earlier.getDate(), 15);
		assert.equal(hfn.dayDifference(start, earlier.getTime()), -2);
	});
	test('breaks minutes into days, hours, minutes', () => {
		assert.deepEqual(hfn.breakdown(100 * 60 + 5), { days: 4, hours: 4, minutes: 5 });
	});
	test('reads a start clock time on the same day', () => {
		const now = new Date(2026, 11, 17, 9, 0).getTime();
		const s = new Date(hfn.startFromClock('2:30 pm', now));
		assert.equal(s.getHours(), 14);
		assert.equal(s.getMinutes(), 30);
		assert.equal(new Date(hfn.startFromClock('0930', now)).getHours(), 9);
		assert.equal(new Date(hfn.startFromClock('23:05', now)).getMinutes(), 5);
		assert.deepEqual(hfn.startFromClock('25:00', now), { error: 'invalid' });
		assert.deepEqual(hfn.startFromClock('13 pm', now), { error: 'invalid' });
		assert.equal(hfn.startFromClock('', now), null);
	});
});

describe('hours calculator', () => {
	test('adds and subtracts rows, carrying minutes', () => {
		const r = hc.calculate([
			{ sign: 1, hours: '7', minutes: '45' },
			{ sign: 1, hours: '8', minutes: '30' },
			{ sign: -1, hours: '', minutes: '90' },
		]);
		assert.equal(r.total, 465 + 510 - 90);
		assert.equal(hc.formatHM(r.total), '14:45');
		assert.equal(hc.formatDecimal(r.total), '14.75');
		assert.ok(r.hasData);
	});
	test('decimal hours and negative totals', () => {
		const r = hc.calculate([{ sign: 1, hours: '1.5', minutes: '' }, { sign: -1, hours: '3', minutes: '5' }]);
		assert.equal(r.total, 90 - 185);
		assert.equal(hc.formatHM(r.total), '-1:35');
		assert.equal(hc.formatDecimal(r.total), '-1.58');
	});
	test('flags bad fields and leaves them out', () => {
		const r = hc.calculate([{ sign: 1, hours: 'x', minutes: '' }, { sign: 1, hours: '2', minutes: '1.5' }, { sign: 1, hours: '1', minutes: '' }]);
		assert.deepEqual(r.errors, [0, 1]);
		assert.equal(r.total, 60);
		assert.equal(hc.calculate([hc.emptyRow(), hc.emptyRow(-1)]).hasData, false);
	});
	test('days breakdown', () => {
		assert.deepEqual(hc.toDaysHM(-(26 * 60 + 3)), { days: 1, hours: 2, minutes: 3 });
	});
});
