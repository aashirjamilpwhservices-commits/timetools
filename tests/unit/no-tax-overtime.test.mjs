// No Tax on Overtime engine: the IRS rules (premium only, limits, phase-out) and the federal
// tax tables, checked against figures printed in the IRS documents.
import { test, describe } from 'node:test';
import assert from 'node:assert/strict';
import * as nt from '../../wp-content/plugins/timetools-core/tools/no-tax-on-overtime/engine.js';

const base = { hours: '10', period: 'week', count: '50', rate: '25', otMode: '1.5', otRate: '', status: 'single', year: '2026', income: '52000' };

describe('tax tables (IRS Rev. Procs. 2024-40, 2025-32, 2026-35)', () => {
	test('tax at each table row matches the printed base amounts', () => {
		const t = nt.TAX_YEARS;
		assert.equal(nt.incomeTax(4847500, t[2025].brackets.single), 557850); // $5,578.50
		assert.equal(nt.incomeTax(6485000, t[2025].brackets.hoh), 744200); // $7,442
		assert.equal(nt.incomeTax(75160000, t[2025].brackets.mfj), 20215450); // $202,154.50
		assert.equal(nt.incomeTax(5040000, t[2026].brackets.single), 580000); // $5,800
		assert.equal(nt.incomeTax(10570000, t[2026].brackets.single), 1796600); // $17,966
		assert.equal(nt.incomeTax(76870000, t[2026].brackets.mfj), 20658350); // $206,583.50
		assert.equal(nt.incomeTax(64060000, t[2026].brackets.hoh), 19117100); // $191,171
		assert.equal(nt.incomeTax(10405000, t[2027].brackets.mfj), 1197400); // $11,974
		assert.equal(nt.incomeTax(66137500, t[2027].brackets.single), 19923775); // $199,237.75
		assert.equal(nt.incomeTax(66135000, t[2027].brackets.hoh), 19736000); // $197,360
		assert.equal(nt.incomeTax(0, t[2026].brackets.single), 0);
	});
	test('standard deductions', () => {
		assert.deepEqual(nt.TAX_YEARS[2025].std, { single: 15750, hoh: 23625, mfj: 31500, mfs: 15750 });
		assert.deepEqual(nt.TAX_YEARS[2026].std, { single: 16100, hoh: 24150, mfj: 32200, mfs: 16100 });
		assert.deepEqual(nt.TAX_YEARS[2027].std, { single: 16600, hoh: 24925, mfj: 33200, mfs: 16600 });
	});
	test('2028 uses the latest published tables and says so', () => {
		assert.equal(nt.tablesFor(2028).estimated, true);
		assert.equal(nt.tablesFor(2027).estimated, false);
		const r = nt.calculate({ ...base, year: '2028' });
		assert.equal(r.estimatedTables, true);
	});
});

describe('deduction rules (IRS FS-2026-13, Schedule 1-A Part III)', () => {
	test('only the FLSA half counts, also with double time (FAQ 16 example: $100)', () => {
		const r = nt.calculate({ hours: '10', period: 'year', rate: '20', otMode: '2', status: 'single', year: '2026', income: '' });
		assert.equal(r.otPay, 40000);
		assert.equal(r.qualified, 10000);
		assert.equal(r.basePart, 20000);
	});
	test('limit $12,500, or $25,000 joint; married filing separately gets none', () => {
		assert.equal(nt.deductionFor(3000000, 5000000, 'single').deduction, 1250000);
		assert.equal(nt.deductionFor(3000000, 5000000, 'hoh').deduction, 1250000);
		assert.equal(nt.deductionFor(3000000, 5000000, 'mfj').deduction, 2500000);
		assert.equal(nt.deductionFor(3000000, 5000000, 'single').capped, true);
		assert.equal(nt.deductionFor(3000000, 5000000, 'mfs').deduction, 0);
		assert.equal(nt.calculate({ ...base, status: 'mfs' }).eligible, false);
	});
	test('phase-out: $100 per full $1,000 over $150,000 ($300,000 joint)', () => {
		assert.equal(nt.deductionFor(2700000, 16500000, 'single').deduction, 1100000); // $11,000
		assert.equal(nt.deductionFor(1000000, 15099999, 'single').reduction, 0);
		assert.equal(nt.deductionFor(1000000, 15100000, 'single').reduction, 10000);
		assert.equal(nt.deductionFor(1250000, 27500000, 'single').deduction, 0); // fully phased out
		assert.equal(nt.deductionFor(2500000, 55000000, 'mfj').deduction, 0);
		assert.equal(nt.deductionFor(2500000, 30100000, 'mfj').deduction, 2490000);
	});
});

describe('calculate', () => {
	test('worked example on the page: $25/hr, 10 h a week for 50 weeks, single, 2026', () => {
		const r = nt.calculate(base);
		assert.equal(r.ok, true);
		assert.equal(r.otPay, 1875000); // $18,750
		assert.equal(r.qualified, 625000); // $6,250
		assert.equal(r.deduction, 625000);
		assert.equal(r.magi, 7075000);
		assert.equal(r.saving, 117500); // $1,175
		assert.equal(r.marginal, 22);
		assert.equal(r.ss, 116250);
		assert.equal(r.medicare, 27188);
		assert.equal(r.fica, 143438);
		assert.equal(r.incomeTaxOnOt, 150000);
		assert.equal(r.keep, 1581562);
		assert.equal(nt.formatMoney(r.keep), '$15,815.62');
	});
	test('period and count: weeks default to 52, pay periods to 26', () => {
		assert.equal(nt.calculate({ ...base, count: '' }).minutes, 600 * 52);
		assert.equal(nt.calculate({ ...base, period: 'biweekly', count: '' }).minutes, 600 * 26);
		assert.equal(nt.calculate({ ...base, period: 'year', count: '7' }).minutes, 600);
	});
	test('custom overtime rate: premium is what is paid above the regular rate, at most half', () => {
		assert.equal(nt.calculate({ ...base, otMode: 'custom', otRate: '40', period: 'year', hours: '1' }).qualified, 1250);
		const low = nt.calculate({ ...base, otMode: 'custom', otRate: '30', period: 'year', hours: '1' });
		assert.equal(low.qualified, 500);
		assert.equal(low.belowFlsa, true);
	});
	test('Social Security stops at the wage base; Additional Medicare over $200,000', () => {
		const r = nt.calculate({ ...base, income: '180000' }); // 2026 base $184,500
		assert.equal(r.ss, Math.round((450000 * 62) / 1000));
		const hi = nt.calculate({ ...base, income: '195000' }); // magi 213,750 → 13,750 over
		assert.equal(hi.addlMedicare, Math.round((1375000 * 9) / 1000));
	});
	test('errors for empty and invalid inputs', () => {
		assert.deepEqual(nt.calculate({ ...base, hours: '', rate: '' }).errors, { hours: 'required', rate: 'required' });
		assert.equal(nt.calculate({ ...base, hours: 'abc' }).errors.hours, 'invalid');
		assert.equal(nt.calculate({ ...base, hours: '200' }).errors.hours, 'range');
		assert.equal(nt.calculate({ ...base, count: '60' }).errors.count, 'range');
		assert.equal(nt.calculate({ ...base, otMode: 'custom', otRate: '' }).errors.otRate, 'required');
		assert.equal(nt.calculate({ ...base, otMode: 'custom', otRate: '20' }).errors.otRate, 'low');
		assert.equal(nt.calculate({ ...base, income: '12x' }).errors.income, 'invalid');
		assert.equal(nt.calculate({ ...base, rate: '$1,000.50' }).errors.rate, 'range');
		assert.equal(nt.parseMoney('$52,000').cents, 5200000);
	});
});
