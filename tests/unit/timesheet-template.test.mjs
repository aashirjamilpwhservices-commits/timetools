import { test } from 'node:test';
import assert from 'node:assert/strict';
import { templateRows, periodLabel } from '../../wp-content/plugins/timetools-core/tools/timesheet-template/engine.js';

test('weekly and biweekly row counts', () => {
	assert.equal(templateRows('', 1).length, 7);
	assert.equal(templateRows('', 2).length, 14);
	assert.deepEqual(templateRows('', 1)[0], { date: '', day: '' });
});

test('dates cross month, year and DST changes without gaps', () => {
	const rows = templateRows('2026-12-28', 2);
	assert.deepEqual(rows[0], { date: '12/28/2026', day: 'Monday' });
	assert.deepEqual(rows[4], { date: '1/1/2027', day: 'Friday' });
	const dst = templateRows('2027-03-08', 1).map((r) => r.date);
	assert.deepEqual(dst, ['3/8/2027', '3/9/2027', '3/10/2027', '3/11/2027', '3/12/2027', '3/13/2027', '3/14/2027']);
	assert.equal(periodLabel('2026-12-14', 2), '12/14/2026 – 12/27/2026');
	assert.equal(periodLabel('', 1), '');
});
