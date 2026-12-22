/**
 * No Tax on Overtime calculator: pure module (no DOM). Money in integer cents, time in
 * integer minutes. Federal figures only, all from official sources (see TAX_YEARS).
 *
 * Deduction rules (IRS FS-2026-13, Schedule 1-A Part III, Form 1040 2025 instructions):
 * - Only the FLSA overtime premium counts: the "half" of time-and-a-half. Pay above 1.5x
 *   (double time) does not add to it.
 * - Limit $12,500 per return, $25,000 on a joint return. Married filing separately: no deduction.
 * - Reduced by $100 for each full $1,000 of MAGI over $150,000 ($300,000 joint).
 * - Tax years 2025 through 2028. It lowers federal income tax only (not Social Security,
 *   Medicare or state tax).
 */

const D = (dollars) => Math.round(dollars * 100); // dollars → cents

// Brackets: [upper limit of taxable income in dollars, rate %]; the last has no limit.
// 2025: Rev. Proc. 2024-40; standard deduction after the One, Big, Beautiful Bill Act
// (2025 Form 1040 instructions). 2026: Rev. Proc. 2025-32. 2027: Rev. Proc. 2026-35.
// Social Security wage base: Publication 15 (2025, 2026) and Topic 751 (2027).
export const TAX_YEARS = {
	2025: {
		std: { single: 15750, hoh: 23625, mfj: 31500, mfs: 15750 },
		ssWageBase: 176100,
		brackets: {
			single: [[11925, 10], [48475, 12], [103350, 22], [197300, 24], [250525, 32], [626350, 35], [null, 37]],
			hoh: [[17000, 10], [64850, 12], [103350, 22], [197300, 24], [250500, 32], [626350, 35], [null, 37]],
			mfj: [[23850, 10], [96950, 12], [206700, 22], [394600, 24], [501050, 32], [751600, 35], [null, 37]],
		},
	},
	2026: {
		std: { single: 16100, hoh: 24150, mfj: 32200, mfs: 16100 },
		ssWageBase: 184500,
		brackets: {
			single: [[12400, 10], [50400, 12], [105700, 22], [201775, 24], [256225, 32], [640600, 35], [null, 37]],
			hoh: [[17700, 10], [67450, 12], [105700, 22], [201750, 24], [256200, 32], [640600, 35], [null, 37]],
			mfj: [[24800, 10], [100800, 12], [211400, 22], [403550, 24], [512450, 32], [768700, 35], [null, 37]],
		},
	},
	2027: {
		std: { single: 16600, hoh: 24925, mfj: 33200, mfs: 16600 },
		ssWageBase: 192300,
		brackets: {
			single: [[12800, 10], [52025, 12], [109125, 22], [208325, 24], [264550, 32], [661375, 35], [null, 37]],
			hoh: [[18250, 10], [69650, 12], [109100, 22], [208300, 24], [264550, 32], [661350, 35], [null, 37]],
			mfj: [[25600, 10], [104050, 12], [218250, 22], [416650, 24], [529100, 32], [793650, 35], [null, 37]],
		},
	},
};
// 2028 figures are not published yet: the latest published year stands in (flagged in results).
export const YEARS = [2025, 2026, 2027, 2028];
export const STATUSES = ['single', 'hoh', 'mfj', 'mfs'];
export const PERIODS = { week: 52, biweekly: 26, month: 12, year: 1 };
const PERIOD_MAX_COUNT = { week: 53, biweekly: 27, month: 12, year: 1 };
const PERIOD_MAX_HOURS = { week: 128, biweekly: 256, month: 560, year: 6700 };

export const LIMITS = {
	cap: { single: D(12500), hoh: D(12500), mfj: D(25000), mfs: 0 },
	phaseStart: { single: D(150000), hoh: D(150000), mfj: D(300000), mfs: 0 },
	stepIncome: D(1000),
	stepCut: D(100),
	ssRate: 62, // per mille
	medicareRate: 145, // per 10,000
	addlMedicareRate: 9, // per 1,000
	addlMedicareStart: { single: D(200000), hoh: D(200000), mfj: D(250000), mfs: D(125000) },
};

export function tablesFor(year) {
	const y = Number(year);
	if (TAX_YEARS[y]) return { tables: TAX_YEARS[y], estimated: false };
	return { tables: TAX_YEARS[2027], estimated: true };
}

/** Federal income tax in cents on taxable income in cents. */
export function incomeTax(taxableCents, brackets) {
	let left = Math.max(0, taxableCents);
	let lower = 0;
	let acc = 0; // cents × percent
	for (const [upper, rate] of brackets) {
		const top = upper === null ? Infinity : D(upper);
		const slice = Math.min(left, top - lower);
		if (slice <= 0) break;
		acc += slice * rate;
		left -= slice;
		lower = top;
	}
	return Math.round(acc / 100);
}

/** Marginal rate (percent) at a taxable income in cents. */
export function marginalRate(taxableCents, brackets) {
	for (const [upper, rate] of brackets) {
		if (upper === null || taxableCents <= D(upper)) return rate;
	}
	return brackets[brackets.length - 1][1];
}

/**
 * Deductible amount (cents): the smaller of qualified overtime and the limit, less $100 for
 * each full $1,000 of MAGI over the threshold (Schedule 1-A lines 21–27).
 */
export function deductionFor(qualifiedCents, magiCents, status) {
	if (status === 'mfs') return { deduction: 0, capped: false, reduction: 0, limited: 0 };
	const cap = LIMITS.cap[status];
	const limited = Math.min(qualifiedCents, cap);
	const over = magiCents - LIMITS.phaseStart[status];
	const reduction = over > 0 ? Math.floor(over / LIMITS.stepIncome) * LIMITS.stepCut : 0;
	return { deduction: Math.max(0, limited - reduction), capped: qualifiedCents > cap, reduction, limited };
}

// "12.5" → 1250 cents; "1,234.50" → 123450. Null when empty, {error} when invalid.
export function parseMoney(text, max = 1e9) {
	const raw = String(text == null ? '' : text).trim().replace(/[$\s,]/g, '');
	if (raw === '') return null;
	if (!/^\d{1,9}(\.\d{1,2})?$/.test(raw)) return { error: 'invalid' };
	const cents = Math.round(Number(raw) * 100);
	if (cents > max * 100) return { error: 'range' };
	return { cents };
}

// "7.5" → 450 minutes. Null when empty, {error} when invalid.
export function parseHours(text) {
	const raw = String(text == null ? '' : text).trim().replace(',', '.');
	if (raw === '') return null;
	if (!/^\d{0,4}(\.\d{1,2})?$/.test(raw) || raw === '.') return { error: 'invalid' };
	return { minutes: Math.round(Number(raw) * 60) };
}

/**
 * Validates and calculates.
 * @param {object} input strings: hours, period, count, rate, otMode ('1.5'|'2'|'custom'),
 *   otRate, status, year, income (other income for the year, before this overtime).
 * @returns {{ok:false, errors:object}|{ok:true, ...}}
 */
export function calculate(input) {
	const errors = {};
	const period = PERIODS[input.period] ? input.period : 'week';
	const hours = parseHours(input.hours);
	if (!hours) errors.hours = 'required';
	else if (hours.error) errors.hours = 'invalid';
	else if (hours.minutes <= 0) errors.hours = 'required';
	else if (hours.minutes > PERIOD_MAX_HOURS[period] * 60) errors.hours = 'range';

	let count = 1;
	if (period !== 'year') {
		const raw = String(input.count == null ? '' : input.count).trim();
		if (raw === '') count = PERIODS[period];
		else if (!/^\d{1,2}$/.test(raw) || Number(raw) < 1 || Number(raw) > PERIOD_MAX_COUNT[period]) errors.count = 'range';
		else count = Number(raw);
	}

	const rate = parseMoney(input.rate, 1000);
	if (!rate) errors.rate = 'required';
	else if (rate.error) errors.rate = rate.error;
	else if (rate.cents <= 0) errors.rate = 'required';

	let otRateCents = 0;
	const mode = ['1.5', '2', 'custom'].includes(input.otMode) ? input.otMode : '1.5';
	if (!errors.rate) {
		if (mode === '1.5') otRateCents = Math.round((rate.cents * 3) / 2);
		else if (mode === '2') otRateCents = rate.cents * 2;
		else {
			const ot = parseMoney(input.otRate, 3000);
			if (!ot) errors.otRate = 'required';
			else if (ot.error) errors.otRate = ot.error;
			else if (ot.cents <= rate.cents) errors.otRate = 'low';
			else otRateCents = ot.cents;
		}
	}

	const status = STATUSES.includes(input.status) ? input.status : 'single';
	const year = YEARS.includes(Number(input.year)) ? Number(input.year) : 2026;
	const income = parseMoney(input.income, 100000000);
	if (income && income.error) errors.income = income.error;

	if (Object.keys(errors).length) return { ok: false, errors };

	const minutes = hours.minutes * count;
	const otPay = Math.round((minutes * otRateCents) / 60);
	// Premium per hour: what is paid above the regular rate, at most the FLSA half.
	const premium = Math.min(otRateCents - rate.cents, Math.round(rate.cents / 2));
	const qualified = Math.round((minutes * premium) / 60);
	const other = income ? income.cents : 0;
	const magi = other + otPay;

	const { tables, estimated } = tablesFor(year);
	const ded = deductionFor(qualified, magi, status);
	const bracketKey = status === 'mfs' ? 'single' : status; // not eligible: no tax figures shown
	const brackets = tables.brackets[bracketKey];
	const std = D(tables.std[status]);
	const taxableBefore = Math.max(0, magi - std);
	const taxableAfter = Math.max(0, magi - std - ded.deduction);
	const taxOther = incomeTax(Math.max(0, other - std), brackets);
	const taxBefore = incomeTax(taxableBefore, brackets);
	const taxAfter = incomeTax(taxableAfter, brackets);
	const saving = taxBefore - taxAfter;

	// Social Security stops at the wage base; Medicare has no limit; 0.9% Additional Medicare
	// Tax applies to wages over the filing-status threshold. Treats other income as wages.
	const ssWage = Math.max(0, Math.min(otPay, D(tables.ssWageBase) - other));
	const ss = Math.round((ssWage * LIMITS.ssRate) / 1000);
	const medicare = Math.round((otPay * LIMITS.medicareRate) / 10000);
	const addlBase = Math.max(0, Math.min(otPay, magi - LIMITS.addlMedicareStart[status]));
	const addl = Math.round((addlBase * LIMITS.addlMedicareRate) / 1000);
	const fica = ss + medicare + addl;
	const incomeTaxOnOt = taxAfter - taxOther;

	return {
		ok: true,
		year,
		status,
		estimatedTables: estimated,
		eligible: status !== 'mfs',
		belowFlsa: otRateCents * 2 < rate.cents * 3,
		minutes,
		rateCents: rate.cents,
		otRateCents,
		otPay,
		basePart: Math.round((minutes * rate.cents) / 60),
		qualified,
		magi,
		cap: LIMITS.cap[status],
		capped: ded.capped,
		reduction: ded.reduction,
		deduction: ded.deduction,
		saving,
		marginal: marginalRate(taxableBefore, brackets),
		std,
		ss,
		medicare,
		addlMedicare: addl,
		fica,
		incomeTaxOnOt,
		keep: otPay - incomeTaxOnOt - fica,
	};
}

/** "$1,234.56" from cents. */
export function formatMoney(cents) {
	const sign = cents < 0 ? '-' : '';
	const a = Math.abs(Math.round(cents));
	const dollars = String(Math.floor(a / 100)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
	return `${sign}$${dollars}.${String(a % 100).padStart(2, '0')}`;
}

/** "12.5" style hours from minutes (up to 2 decimals, no trailing zeros). */
export function formatHours(minutes) {
	return String(Math.round((minutes / 60) * 100) / 100);
}
