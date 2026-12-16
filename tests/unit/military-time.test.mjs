import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
	numberWords, toMilitary, toStandard, spoken, parseMilitary, parseStandard, describe, hourlyChart,
} from '../../wp-content/plugins/timetools-core/tools/military-time-converter/engine.js';

test('number words', () => {
	assert.equal(numberWords(0), 'zero');
	assert.equal(numberWords(15), 'fifteen');
	assert.equal(numberWords(20), 'twenty');
	assert.equal(numberWords(45), 'forty-five');
});

test('standard ↔ military for the common lookups', () => {
	const cases = { 0: '0000', 60: '0100', 720: '1200', 780: '1300', 900: '1500', 1020: '1700', 1080: '1800', 1140: '1900', 1320: '2200', 1439: '2359' };
	for (const [min, mil] of Object.entries(cases)) {
		assert.equal(toMilitary(Number(min)), mil);
		assert.deepEqual(parseMilitary(mil), { minutes: Number(min) });
	}
	assert.equal(toStandard(0), '12:00 AM');
	assert.equal(toStandard(720), '12:00 PM');
	assert.equal(toStandard(1140), '7:00 PM');
	assert.equal(toStandard(1439), '11:59 PM');
});

test('spoken forms', () => {
	assert.equal(spoken(1140), 'nineteen hundred');
	assert.equal(spoken(1170), 'nineteen thirty');
	assert.equal(spoken(545), 'zero nine zero five');
	assert.equal(spoken(0), 'zero hundred');
	assert.equal(spoken(30), 'zero zero thirty');
	assert.equal(spoken(600), 'ten hundred');
	assert.equal(spoken(60), 'zero one hundred');
	assert.equal(spoken(1305), 'twenty-one forty-five');
	assert.equal(describe(1440).military, '2400');
});

test('parsing military input', () => {
	assert.deepEqual(parseMilitary('730'), { minutes: 450 });
	assert.deepEqual(parseMilitary('19:30'), { minutes: 1170 });
	assert.deepEqual(parseMilitary('1930 hours'), { minutes: 1170 });
	assert.deepEqual(parseMilitary('2400'), { minutes: 1440 });
	assert.equal(parseMilitary(''), null);
	for (const bad of ['2460', '2500', '19', 'abc', '12345']) assert.deepEqual(parseMilitary(bad), { error: 'invalid' }, bad);
});

test('parsing standard input', () => {
	assert.deepEqual(parseStandard('7:30 pm'), { minutes: 1170 });
	assert.deepEqual(parseStandard('730p'), { minutes: 1170 });
	assert.deepEqual(parseStandard('12:00 AM'), { minutes: 0 });
	assert.deepEqual(parseStandard('12 pm'), { minutes: 720 });
	assert.deepEqual(parseStandard('9', 'am'), { minutes: 540 });
	assert.deepEqual(parseStandard('9'), { error: 'ambiguous' });
	assert.deepEqual(parseStandard('13:00 pm'), { error: 'invalid' });
	assert.deepEqual(parseStandard('noon'), { minutes: 720 });
});

test('hourly chart covers 0000–2300 in order', () => {
	const chart = hourlyChart();
	assert.equal(chart.length, 24);
	assert.equal(chart[0].military, '0000');
	assert.equal(chart[19].standard, '7:00 PM');
	assert.equal(chart[23].military, '2300');
});
