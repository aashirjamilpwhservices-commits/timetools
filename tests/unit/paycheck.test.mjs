// Paycheck engine: IRS Publication 15-T (2026) Worksheet 1A, Publication 15 (2026) FICA rules
// and the Washington premiums (ESD employer toolkit, 2026), checked against hand calculations.
import { test, describe } from 'node:test';
import assert from 'node:assert/strict';
import * as pc from '../../wp-content/plugins/timetools-core/tools/paycheck/engine.js';

const line = (r, key) => r.lines.find((l) => l.key === key);
const tx25 = { state: 'TX', payType: 'hourly', rate: '25', hours: '40', frequency: 'biweekly', status: 'single' };
const wa20 = { state: 'WA', payType: 'hourly', rate: '20', hours: '40', otHours: '5', frequency: 'weekly', status: 'hoh' };

describe('federal withholding (Pub 15-T 2026, Worksheet 1A)', () => {
	test('standard tables: single, married filing jointly, head of household', () => {
		// $2,000 biweekly single: 52,000 − 8,600 = 43,400; 1,240 + 12% × (43,400 − 19,900) = 4,060 / 26.
		assert.equal(pc.federalWithholding(200000, 26, 'single'), 15615);
		// $2,500 semimonthly MFJ: 60,000 − 12,900 = 47,100; 2,480 + 12% × 3,000 = 2,840 / 24.
		assert.equal(pc.federalWithholding(250000, 24, 'mfj'), 11833);
		// $950 weekly HOH: 49,400 − 8,600 = 40,800; 1,770 + 12% × 7,550 = 2,676 / 52.
		assert.equal(pc.federalWithholding(95000, 52, 'hoh'), 5146);
	});
	test('below the first bracket nothing is withheld', () => {
		assert.equal(pc.federalWithholding(28800, 26, 'single'), 0); // $7,488 a year
		assert.equal(pc.federalWithholding(74000, 26, 'mfj'), 0); // $19,240 a year
	});
	test('Step 2 checkbox uses the checkbox table and drops the line 1g amount', () => {
		// 52,000 on the single checkbox table (no line 1g): 2,900 + 22% × (52,000 − 33,250) = 7,025 / 26.
		assert.equal(pc.federalWithholding(200000, 26, 'single', { step2: true }), 27019);
		assert.ok(pc.federalWithholding(200000, 26, 'single', { step2: true }) > pc.federalWithholding(200000, 26, 'single'));
	});
	test('Steps 3, 4(a), 4(b) and 4(c) move withholding the right way', () => {
		const base = pc.federalWithholding(200000, 26, 'single');
		assert.equal(pc.federalWithholding(200000, 26, 'single', { dependents: 220000 }), Math.round(406000 / 26 - 220000 / 26)); // (4,060 − 2,200) / 26, rounded once at the end
		assert.ok(pc.federalWithholding(200000, 26, 'single', { otherIncome: 500000 }) > base);
		assert.ok(pc.federalWithholding(200000, 26, 'single', { deductions: 500000 }) < base);
		assert.equal(pc.federalWithholding(200000, 26, 'single', { extra: 2500 }), base + 2500);
	});
	test('credits never push withholding below zero; extra still applies', () => {
		assert.equal(pc.federalWithholding(100000, 26, 'single', { dependents: 1000000 }), 0);
		assert.equal(pc.federalWithholding(100000, 26, 'single', { dependents: 1000000, extra: 1000 }), 1000);
	});
	test('top bracket row (37%)', () => {
		// $1,000,000 salary monthly, single: 192,979.25 + 37% × (991,400 − 648,100).
		assert.equal(pc.federalWithholding(8333333, 12, 'single'), Math.round((19297925 + (99139996 - 64810000) * 0.37) / 12));
	});
});

describe('brief test cases', () => {
	test('1. Texas $25/hour, 40 hours, biweekly, single', () => {
		const r = pc.calculate(tx25);
		assert.equal(r.gross.perCheck, 200000);
		assert.equal(line(r, 'federal').perCheck, 15615);
		assert.equal(line(r, 'socialSecurity').perCheck, 12400);
		assert.equal(line(r, 'medicare').perCheck, 2900);
		assert.equal(line(r, 'stateIncomeTax').perCheck, 0);
		assert.equal(r.net.perCheck, 169085);
		assert.equal(r.net.perYear, 169085 * 26);
		assert.ok(!line(r, 'waCares') && !line(r, 'waPaidLeave'));
	});
	test('2. Florida $60,000 salary, semimonthly, married filing jointly', () => {
		const r = pc.calculate({ state: 'FL', payType: 'salary', salary: '60000', frequency: 'semimonthly', status: 'mfj' });
		assert.equal(r.gross.perCheck, 250000);
		assert.equal(line(r, 'federal').perCheck, 11833);
		assert.equal(line(r, 'socialSecurity').perCheck, 15500);
		assert.equal(line(r, 'medicare').perCheck, 3625);
		assert.equal(r.net.perCheck, 219042);
	});
	test('3. Washington $20/hour, 40 + 5 overtime, weekly, HOH, with both toggles', () => {
		const r = pc.calculate(wa20);
		assert.equal(r.gross.perCheck, 95000);
		assert.equal(line(r, 'waCares').perCheck, 551); // 950 × 0.58%
		assert.equal(line(r, 'waPaidLeave').perCheck, 767); // 950 × 1.13% × 71.43%
		assert.equal(r.net.perCheck, 81268);
		const paid = pc.calculate({ ...wa20, paidLeaveEmployerPays: true });
		assert.equal(line(paid, 'waPaidLeave').perCheck, 0);
		assert.equal(paid.net.perCheck - r.net.perCheck, 767);
		const exempt = pc.calculate({ ...wa20, waCaresExempt: true });
		assert.equal(line(exempt, 'waCares').perCheck, 0);
		assert.equal(exempt.net.perCheck - r.net.perCheck, 551);
	});
	test('4. Washington salary above $184,500 with year-to-date wages', () => {
		const base = { state: 'WA', payType: 'salary', salary: '250000', frequency: 'biweekly', status: 'single' };
		const near = pc.calculate({ ...base, ytd: '180000' });
		assert.equal(line(near, 'waPaidLeave').perCheck, Math.round((450000 * 113 * 7143) / 1e8)); // only $4,500 left under the cap
		assert.equal(line(near, 'socialSecurity').perCheck, 27900); // 6.2% × $4,500
		assert.equal(line(near, 'waCares').perCheck, Math.round(961538 * 0.0058)); // no cap
		const over = pc.calculate({ ...base, ytd: '190000' });
		assert.equal(line(over, 'waPaidLeave').perCheck, 0);
		assert.equal(line(over, 'socialSecurity').perCheck, 0);
		assert.equal(line(over, 'waCares').perCheck, 5577);
		assert.equal(over.annualised, false);
		assert.equal(near.annualised, false);
	});
	test('5. switching state keeps $0 state tax and adds or removes only the Washington lines', () => {
		const t = pc.calculate(tx25);
		const w = pc.calculate({ ...tx25, state: 'WA' });
		assert.equal(line(w, 'stateIncomeTax').perCheck, 0);
		assert.ok(line(w, 'waCares') && line(w, 'waPaidLeave'));
		assert.equal(t.net.perCheck - w.net.perCheck, line(w, 'waCares').perCheck + line(w, 'waPaidLeave').perCheck);
		const f = pc.calculate({ ...tx25, state: 'FL' });
		assert.equal(f.net.perCheck, t.net.perCheck);
		assert.equal(f.lines.length, t.lines.length);
	});
	test('6. pre-tax and post-tax deductions follow the IRS rules', () => {
		const b = pc.calculate(tx25);
		const k = pc.calculate({ ...tx25, k401: '100' });
		assert.ok(line(k, 'federal').perCheck < line(b, 'federal').perCheck);
		assert.equal(line(k, 'socialSecurity').perCheck, line(b, 'socialSecurity').perCheck);
		assert.equal(line(k, 'medicare').perCheck, line(b, 'medicare').perCheck);
		const h = pc.calculate({ ...tx25, cafeteria: '100' });
		assert.ok(line(h, 'federal').perCheck < line(b, 'federal').perCheck);
		assert.equal(line(h, 'socialSecurity').perCheck, 12400 - 620);
		assert.equal(line(h, 'medicare').perCheck, 2900 - 145);
		const p = pc.calculate({ ...tx25, postTax: '50' });
		assert.equal(line(p, 'federal').perCheck, line(b, 'federal').perCheck);
		assert.equal(b.net.perCheck - p.net.perCheck, 5000);
		const x = pc.calculate({ ...tx25, extra: '25' });
		assert.equal(b.net.perCheck - x.net.perCheck, 2500);
	});
	test('6b. Washington premiums use gross wages, not wages after 401(k)', () => {
		const w = pc.calculate({ ...tx25, state: 'WA' });
		const wk = pc.calculate({ ...tx25, state: 'WA', k401: '100', cafeteria: '100' });
		assert.equal(line(wk, 'waCares').perCheck, line(w, 'waCares').perCheck);
		assert.equal(line(wk, 'waPaidLeave').perCheck, line(w, 'waPaidLeave').perCheck);
	});
	test('7. W-4 entries change federal withholding in the right direction', () => {
		const fed = (extra) => line(pc.calculate({ ...tx25, ...extra }), 'federal').perCheck;
		const b = fed({});
		assert.ok(fed({ step2: true }) > b);
		assert.ok(fed({ dependents: '2200' }) < b);
		assert.ok(fed({ otherIncome: '5000' }) > b);
		assert.ok(fed({ deductions: '5000' }) < b);
	});
});

describe('Social Security cap and Additional Medicare', () => {
	test('annualised: yearly Social Security stops at the $184,500 wage base', () => {
		const r = pc.calculate({ state: 'TX', payType: 'salary', salary: '250000', frequency: 'biweekly', status: 'single' });
		assert.equal(line(r, 'socialSecurity').perYear, Math.round(18450000 * 0.062));
		assert.equal(line(r, 'addlMedicare').perYear, Math.round(5000000 * 0.009)); // 0.9% × $50,000
		assert.equal(r.annualised, true);
	});
	test('with YTD: Additional Medicare starts on the paycheck that crosses $200,000', () => {
		const base = { state: 'TX', payType: 'salary', salary: '260000', frequency: 'biweekly', status: 'mfj' };
		const cross = pc.calculate({ ...base, ytd: '195000' }); // paycheck $10,000: $5,000 over
		assert.equal(line(cross, 'addlMedicare').perCheck, 4500);
		const under = pc.calculate({ ...base, ytd: '100000' });
		assert.equal(line(under, 'addlMedicare').perCheck, 0);
	});
	test('yearly lines add up to yearly net', () => {
		const r = pc.calculate({ ...wa20, k401: '40', postTax: '10' });
		const sum = r.lines.reduce((s, l) => s + l.perYear, 0);
		assert.equal(r.net.perYear, r.gross.perYear - sum);
		assert.equal(r.net.perCheck, r.gross.perCheck - r.lines.reduce((s, l) => s + l.perCheck, 0));
	});
});

describe('pay frequency and overtime', () => {
	test('the same salary gives the same annual gross at every frequency', () => {
		for (const f of Object.keys(pc.FREQUENCIES)) {
			const r = pc.calculate({ state: 'TX', payType: 'salary', salary: '62400', frequency: f, status: 'single' });
			assert.equal(r.gross.perYear, 6240000);
		}
	});
	test('overtime hours at 1.5x and 2x', () => {
		assert.equal(pc.calculate({ ...tx25, otHours: '10' }).gross.perCheck, 2 * (100000 + 37500));
		assert.equal(pc.calculate({ ...tx25, otHours: '10', otMult: '2' }).gross.perCheck, 2 * (100000 + 50000));
	});
	test('semimonthly and monthly hourly pay use 52 weeks a year', () => {
		assert.equal(pc.calculate({ ...tx25, frequency: 'semimonthly' }).gross.perCheck, Math.round((100000 * 52) / 24));
		assert.equal(pc.calculate({ ...tx25, frequency: 'monthly' }).gross.perCheck, Math.round((100000 * 52) / 12));
	});
});

describe('input checks never produce NaN', () => {
	test('required and invalid fields', () => {
		assert.deepEqual(pc.calculate({ ...tx25, rate: '' }).errors, { rate: 'required' });
		assert.deepEqual(pc.calculate({ ...tx25, rate: 'abc' }).errors, { rate: 'invalid' });
		assert.deepEqual(pc.calculate({ ...tx25, rate: '0' }).errors, { rate: 'zero' });
		assert.deepEqual(pc.calculate({ ...tx25, hours: '200' }).errors, { hours: 'range' });
		assert.deepEqual(pc.calculate({ ...tx25, hours: '100', otHours: '100' }).errors, { otHours: 'week' });
		assert.deepEqual(pc.calculate({ state: 'TX', payType: 'salary', salary: '' }).errors, { salary: 'required' });
		assert.deepEqual(pc.calculate({ ...tx25, ytd: '-5' }).errors, { ytd: 'invalid' });
	});
	test('deductions larger than the paycheck are refused', () => {
		assert.deepEqual(pc.calculate({ ...tx25, k401: '1500', postTax: '600' }).errors, { deductionsTotal: 'tooHigh' });
	});
	test('money input accepts $ and commas', () => {
		assert.equal(pc.parseMoney('$60,000'), 6000000);
		assert.equal(pc.parseMoney('25.5'), 2550);
		assert.deepEqual(pc.parseMoney('1.234'), { error: 'invalid' });
	});
	test('unknown state, frequency and status fall back to safe defaults', () => {
		const r = pc.calculate({ ...tx25, state: 'ZZ', frequency: 'daily', status: 'qw' });
		assert.equal(r.state, 'TX');
		assert.equal(r.frequency, 'biweekly');
		assert.equal(r.status, 'single');
	});
});

describe('bonus (optional flat 22%, Pub 15 2026)', () => {
	test('$1,000 bonus in Texas and Washington', () => {
		const t = pc.bonusWithholding(100000, 'TX');
		assert.deepEqual([t.federal, t.ss, t.medicare, t.kept], [22000, 6200, 1450, 70350]);
		const w = pc.bonusWithholding(100000, 'WA');
		assert.deepEqual(w.premiums.map((p) => p.amount), [580, 807]);
		assert.equal(w.kept, 70350 - 580 - 807);
	});
});

const money = (c) => pc.formatMoney(c);
const cents = (r, k) => (r.lines.find((l) => l.key === k) || { perCheck: 0 }).perCheck;
const H = { payType: 'hourly', rate: '25', hours: '40', frequency: 'biweekly', status: 'single' };
const S = { payType: 'salary', salary: '60000', frequency: 'biweekly', status: 'single' };

describe('owner acceptance cases (2026-12-27 fixes brief)', () => {
	test('hourly $25, 40 h, biweekly, single: Texas and Florida identical', () => {
		for (const state of ['TX', 'FL']) {
			const r = pc.calculate({ ...H, state });
			assert.deepEqual([r.gross.perCheck, cents(r, 'federal'), cents(r, 'socialSecurity'), cents(r, 'medicare'), cents(r, 'stateIncomeTax'), r.net.perCheck, r.net.perYear], [200000, 15615, 12400, 2900, 0, 169085, 4396210]);
		}
	});
	test('hourly $25 in Washington, and with both exemptions', () => {
		const r = pc.calculate({ ...H, state: 'WA' });
		assert.deepEqual([cents(r, 'waCares'), cents(r, 'waPaidLeave'), r.net.perCheck, r.net.perYear], [1160, 1614, 166311, 4324078]);
		assert.equal(pc.calculate({ ...H, state: 'WA', waCaresExempt: true, paidLeaveEmployerPays: true }).net.perCheck, 169085);
	});
	test('salary $60,000 biweekly, single', () => {
		const r = pc.calculate({ ...S, state: 'TX' });
		assert.deepEqual([r.gross.perCheck, cents(r, 'federal'), cents(r, 'socialSecurity'), cents(r, 'medicare'), r.net.perCheck, r.net.perYear], [230769, 19308, 14308, 3346, 193807, 5038990]);
		assert.equal(r.statedYear, 6000000); // shown as the yearly gross (C3)
		const w = pc.calculate({ ...S, state: 'WA' });
		assert.deepEqual([cents(w, 'waCares'), cents(w, 'waPaidLeave'), w.net.perCheck, w.net.perYear], [1338, 1863, 190606, 4955773]);
	});
	test('overtime 40 + 5 at 1.5x biweekly (federal $201.15 by Pub 15-T; take-home as briefed)', () => {
		const f = pc.calculate({ ...H, state: 'FL', otHours: '5', otMult: '1.5' });
		assert.deepEqual([f.gross.perCheck, cents(f, 'federal'), cents(f, 'socialSecurity'), cents(f, 'medicare'), f.net.perCheck], [237500, 20115, 14725, 3444, 199216]);
		assert.equal(pc.calculate({ ...H, state: 'WA', otHours: '5', otMult: '1.5' }).net.perCheck, 195921);
	});
	test('Florida $60,000 semimonthly single (federal $209.17 by Pub 15-T; take-home as briefed)', () => {
		const r = pc.calculate({ ...S, state: 'FL', frequency: 'semimonthly' });
		assert.deepEqual([r.gross.perCheck, cents(r, 'federal'), cents(r, 'socialSecurity'), cents(r, 'medicare'), r.net.perCheck], [250000, 20917, 15500, 3625, 209958]);
	});
	test('deductions and extra withholding: separate lines that add up to the old combined figure', () => {
		const r = pc.calculate({ ...S, state: 'TX', k401: '100', cafeteria: '50', postTax: '25', extra: '10' });
		assert.equal(cents(r, 'federal'), 17508);
		assert.equal(cents(r, 'extraWithholding'), 1000);
		assert.equal(cents(r, 'federal') + cents(r, 'extraWithholding'), pc.federalWithholding(230769 - 15000, 26, 'single', { extra: 1000 }));
		assert.deepEqual([cents(r, 'socialSecurity'), cents(r, 'medicare'), r.net.perCheck], [13998, 3274, 177489]);
		assert.equal(r.lines.some((l) => l.key === 'extraWithholding'), true);
		assert.equal(pc.calculate({ ...S, state: 'TX' }).lines.some((l) => l.key === 'extraWithholding'), false);
	});
	test('gross − total deductions = take-home, to the cent, per paycheck and per year', () => {
		for (const input of [{ ...H, state: 'WA', bonus: '750', k401: '80', extra: '15', ytd: '20000' }, { ...S, state: 'TX', salary: '250000' }, { ...H, state: 'FL', otHours: '7.5', otMult: '2' }]) {
			const r = pc.calculate(input);
			const sum = (k) => r.lines.reduce((s, l) => s + l[k], 0);
			assert.equal(r.totalDeductions.perCheck, sum('perCheck'));
			assert.equal(r.gross.perCheck - r.totalDeductions.perCheck, r.net.perCheck);
			assert.equal(r.gross.perYear - r.totalDeductions.perYear, r.net.perYear);
		}
	});
	test('shown percentages always add up to 100.0%', () => {
		for (const input of [{ ...H, state: 'WA' }, { ...S, state: 'WA', k401: '200', postTax: '33' }, { ...H, state: 'TX', rate: '17.37', hours: '33.5' }]) {
			const s = pc.calculate(input).shares;
			assert.equal(Math.round((s.taxes + s.premiums + s.deductions + s.keep) * 10), 1000);
		}
		assert.deepEqual(pc.calculate({ ...H, state: 'WA' }).shares, { taxes: 15.5, premiums: 1.4, deductions: 0, keep: 83.1 });
	});
	test('Social Security cap spread is flagged without year-to-date pay', () => {
		const r = pc.calculate({ ...S, state: 'TX', salary: '10000000' });
		assert.equal(cents(r, 'socialSecurity'), 43996);
		assert.equal(r.ssCapSpread, true);
		assert.equal(pc.calculate({ ...S, state: 'TX', salary: '10000000', ytd: '0' }).ssCapSpread, false);
		assert.equal(pc.calculate({ ...S, state: 'TX' }).ssCapSpread, false);
	});
});

describe('married filing separately (Pub 15-T 2026: "Single or Married Filing Separately" column)', () => {
	test('uses the single figures, with and without the Step 2 box', () => {
		for (const w4 of [{}, { step2: true }, { dependents: 50000, deductions: 100000 }]) {
			assert.equal(pc.federalWithholding(230769, 26, 'mfs', w4), pc.federalWithholding(230769, 26, 'single', w4));
		}
		const r = pc.calculate({ ...S, state: 'TX', status: 'mfs' });
		assert.equal(r.status, 'mfs');
		assert.equal(cents(r, 'federal'), 19308);
	});
});

describe('custom overtime multiplier', () => {
	test('1.25x is accepted and used', () => {
		const r = pc.calculate({ ...H, state: 'TX', otHours: '5', otMult: 'other', otMultCustom: '1.25' });
		assert.equal(r.gross.perCheck, Math.round(((2500 * 40 + 2500 * 1.25 * 5) * 52) / 26));
	});
	test('empty, zero, text or too large is an error', () => {
		const err = (v) => pc.calculate({ ...H, state: 'TX', otMult: 'other', otMultCustom: v }).errors;
		assert.deepEqual(err(''), { otMultCustom: 'required' });
		assert.deepEqual(err('0'), { otMultCustom: 'zero' });
		assert.deepEqual(err('abc'), { otMultCustom: 'invalid' });
		assert.deepEqual(err('11'), { otMultCustom: 'range' });
	});
});

describe('bonus in this paycheck', () => {
	test('$1,000 bonus: added to gross, 22% federal on the bonus only, FICA and premiums on all wages', () => {
		const base = pc.calculate({ ...H, state: 'WA' });
		const r = pc.calculate({ ...H, state: 'WA', bonus: '1000' });
		assert.equal(r.gross.perCheck, 300000);
		assert.equal(cents(r, 'federal'), cents(base, 'federal'));
		assert.equal(cents(r, 'federalBonus'), 22000);
		assert.equal(cents(r, 'socialSecurity'), 18600);
		assert.equal(cents(r, 'medicare'), 4350);
		assert.equal(cents(r, 'waCares'), 1740);
		// The year counts the bonus once.
		assert.equal(r.gross.perYear, 200000 * 26 + 100000);
		assert.equal(r.lines.find((l) => l.key === 'federalBonus').perYear, 22000);
	});
	test('supplemental wages over $1 million: 37% on the excess', () => {
		const r = pc.calculate({ ...S, state: 'TX', salary: '100000', bonus: '1500000' });
		assert.equal(cents(r, 'federalBonus'), 22000000 + 18500000);
	});
	test('no bonus line without a bonus', () => {
		assert.equal(pc.calculate({ ...H, state: 'TX' }).lines.some((l) => l.key === 'federalBonus'), false);
	});
});

describe('splitPercent', () => {
	test('largest remainders get the leftover tenths', () => {
		assert.deepEqual(pc.splitPercent({ a: 1, b: 1, c: 1 }, 3), { a: 33.4, b: 33.3, c: 33.3 });
		assert.deepEqual(pc.splitPercent({ a: 0 }, 0), { a: 0 });
	});
	test('money values stay displayable', () => {
		assert.equal(money(193807), '$1,938.07');
	});
});

describe('regular hours over 40 (2026-12-28 brief A5)', () => {
	test('45 regular hours are paid as 40 regular + 5 overtime, never straight time', () => {
		const r = pc.calculate({ ...H, state: 'FL', hours: '45' });
		assert.equal(r.ok, true);
		assert.equal(r.movedToOvertime, 5);
		assert.equal(r.values.hours, 40);
		assert.equal(r.values.otHours, 5);
		assert.equal(r.gross.perCheck, 237500);
		const same = pc.calculate({ ...H, state: 'FL', hours: '40', otHours: '5' });
		assert.equal(r.net.perCheck, same.net.perCheck);
		assert.equal(r.net.perCheck, 199216);
	});
	test('existing overtime hours are added to, at the chosen multiplier', () => {
		const r = pc.calculate({ ...H, hours: '42.5', otHours: '2', otMult: '2' });
		assert.equal(r.movedToOvertime, 2.5);
		assert.equal(r.values.otHours, 4.5);
		assert.equal(r.gross.perCheck, Math.round(((25 * 40 + 25 * 2 * 4.5) * 52) / 26 * 100));
	});
	test('40 or fewer regular hours move nothing', () => {
		assert.equal(pc.calculate({ ...H }).movedToOvertime, 0);
	});
});
