/**
 * Paycheck calculator engine (pure module, no DOM). Money is integer cents throughout.
 *
 * Federal income tax withholding: IRS Publication 15-T (2026), Worksheet 1A and the
 * 2026 Percentage Method Tables for Automated Payroll Systems (Form W-4 2020 or later).
 * Social Security, Medicare, Additional Medicare withholding and pre-tax deduction rules:
 * IRS Publication 15 (2026). State rules live in STATES, so a state is added by adding an
 * entry there (and its page), without changing the calculation.
 */

export const TAX_YEAR = 2026;

export const FREQUENCIES = { weekly: 52, biweekly: 26, semimonthly: 24, monthly: 12 };
export const STATUSES = ['single', 'mfj', 'hoh'];

// Pub 15-T (2026) Worksheet 1A line 1g: subtracted when the Step 2 box is NOT checked.
const STEP1G = { mfj: 1290000, single: 860000, hoh: 860000 };

// Pub 15-T (2026) annual tables: [at least, tentative amount, percent], dollars.
// "std" = STANDARD Withholding Rate Schedules; "step2" = Form W-4, Step 2, Checkbox schedules.
const TABLES = {
	std: {
		mfj: [[0, 0, 0], [19300, 0, 10], [44100, 2480, 12], [120100, 11600, 22], [230700, 35932, 24], [422850, 82048, 32], [531750, 116896, 35], [788000, 206583.5, 37]],
		single: [[0, 0, 0], [7500, 0, 10], [19900, 1240, 12], [57900, 5800, 22], [113200, 17966, 24], [209275, 41024, 32], [263725, 58448, 35], [648100, 192979.25, 37]],
		hoh: [[0, 0, 0], [15550, 0, 10], [33250, 1770, 12], [83000, 7740, 22], [121250, 16155, 24], [217300, 39207, 32], [271750, 56631, 35], [656150, 191171, 37]],
	},
	step2: {
		mfj: [[0, 0, 0], [16100, 0, 10], [28500, 1240, 12], [66500, 5800, 22], [121800, 17966, 24], [217875, 41024, 32], [272325, 58448, 35], [400450, 103291.75, 37]],
		single: [[0, 0, 0], [8050, 0, 10], [14250, 620, 12], [33250, 2900, 22], [60900, 8983, 24], [108938, 20512, 32], [136163, 29224, 35], [328350, 96489.63, 37]],
		hoh: [[0, 0, 0], [12075, 0, 10], [20925, 885, 12], [45800, 3870, 22], [64925, 8077.5, 24], [112950, 19603.5, 32], [140175, 28315.5, 35], [332375, 95585.5, 37]],
	},
};

export const FEDERAL = {
	ssRate: 0.062,
	ssWageBase: 18450000, // $184,500 (Pub 15, 2026)
	medicareRate: 0.0145,
	addlMedicareRate: 0.009,
	addlMedicareThreshold: 20000000, // $200,000 of wages in the calendar year, any filing status
	supplementalRate: 22, // optional flat rate, supplemental wages up to $1 million
	supplementalHighRate: 37, // mandatory above $1 million
};

/**
 * State rules. incomeTax: null = the state has no income tax on wages (line shown as $0.00).
 * premiums: employee payroll premiums. rate = num / den, applied to gross wages (the state's
 * premium wage base; this tool has no tips input). cap: annual premium wage base in cents or null.
 */
export const STATES = {
	TX: { name: 'Texas', incomeTax: null, premiums: [] },
	FL: { name: 'Florida', incomeTax: null, premiums: [] },
	WA: {
		name: 'Washington',
		incomeTax: null,
		premiums: [
			// WA Cares: 0.58% of gross wages, no cap, employee-paid (ESD employer toolkit 2026).
			{ key: 'waCares', num: 58, den: 10000, cap: null, offWhen: 'waCaresExempt' },
			// Paid Leave 2026: 1.13% total x 71.43% employee share, wages up to $184,500.
			{ key: 'waPaidLeave', num: 113 * 7143, den: 100000000, cap: 18450000, offWhen: 'paidLeaveEmployerPays' },
		],
	},
};

const LIMITS = { rate: 100000, hours: 168, otHours: 128, salary: 100000000, perCheck: 100000000, annual: 100000000 };

/** Parses a dollar amount to cents. '' -> null. Returns { error } when invalid. */
export function parseMoney(value, maxDollars) {
	const s = String(value ?? '').trim().replace(/[$,\s]/g, '');
	if (s === '') return null;
	if (!/^\d+(\.\d{0,2})?$|^\.\d{1,2}$/.test(s)) return { error: 'invalid' };
	const cents = Math.round(parseFloat(s) * 100);
	if (cents > maxDollars * 100) return { error: 'range' };
	return cents;
}

/** Parses hours (decimal, up to 2 places). '' -> null. */
export function parseHours(value, max) {
	const s = String(value ?? '').trim().replace(/\s/g, '');
	if (s === '') return null;
	if (!/^\d+(\.\d{0,2})?$|^\.\d{1,2}$/.test(s)) return { error: 'invalid' };
	const h = parseFloat(s);
	if (h > max) return { error: 'range' };
	return Math.round(h * 100) / 100;
}

export function formatMoney(cents) {
	const neg = cents < 0;
	const s = (Math.abs(Math.round(cents)) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	return `${neg ? '−' : ''}$${s}`;
}

export function formatPercent(fraction) {
	return `${(Math.round(fraction * 1000) / 10).toFixed(1)}%`;
}

/** Annual tentative withholding (cents) from a Pub 15-T annual table. */
function tableTax(adjustedAnnualCents, table) {
	let row = table[0];
	for (const r of table) if (adjustedAnnualCents >= r[0] * 100) row = r;
	return Math.round(row[1] * 100 + (adjustedAnnualCents - row[0] * 100) * row[2] / 100);
}

/**
 * Federal income tax withholding for one paycheck (Pub 15-T 2026, Worksheet 1A).
 * All amounts in cents; w4: { step2, dependents, otherIncome, deductions, extra }.
 */
export function federalWithholding(taxableWagesCents, periods, status, w4 = {}) {
	const annual = taxableWagesCents * periods; // 1c
	const line1e = annual + (w4.otherIncome || 0); // 1d, 1e
	const line1h = (w4.deductions || 0) + (w4.step2 ? 0 : STEP1G[status]); // 1f, 1g, 1h
	const adjusted = Math.max(0, line1e - line1h); // 1i
	const tentativeAnnual = tableTax(adjusted, TABLES[w4.step2 ? 'step2' : 'std'][status]); // 2g
	const tentative = tentativeAnnual / periods; // 2h
	const afterCredits = Math.max(0, tentative - (w4.dependents || 0) / periods); // 3c
	return Math.round(afterCredits) + (w4.extra || 0); // 4b
}

/**
 * Validates and parses raw inputs (strings from the form or numbers).
 * Returns { errors, values }.
 */
export function parseInput(input) {
	const errors = {};
	const v = {};
	const take = (key, result, required) => {
		if (result && typeof result === 'object' && result.error) errors[key] = result.error;
		else if (result === null && required) errors[key] = 'required';
		else v[key] = result === null ? 0 : result;
	};
	v.payType = input.payType === 'salary' ? 'salary' : 'hourly';
	v.state = STATES[input.state] ? input.state : 'TX';
	v.frequency = FREQUENCIES[input.frequency] ? input.frequency : 'biweekly';
	v.status = STATUSES.includes(input.status) ? input.status : 'single';
	if (v.payType === 'hourly') {
		take('rate', parseMoney(input.rate, LIMITS.rate), true);
		take('hours', parseHours(input.hours, LIMITS.hours), true);
		take('otHours', parseHours(input.otHours, LIMITS.otHours), false);
		const mult = parseFloat(input.otMult);
		v.otMult = [1.5, 2].includes(mult) ? mult : 1.5;
		if (!errors.hours && !errors.otHours && v.hours + v.otHours > 168) errors.otHours = 'week';
		if (!errors.rate && v.rate === 0) errors.rate = 'zero';
	} else {
		take('salary', parseMoney(input.salary, LIMITS.salary), true);
		if (!errors.salary && v.salary === 0) errors.salary = 'zero';
	}
	take('dependents', parseMoney(input.dependents, LIMITS.annual), false);
	take('otherIncome', parseMoney(input.otherIncome, LIMITS.annual), false);
	take('deductions', parseMoney(input.deductions, LIMITS.annual), false);
	take('extra', parseMoney(input.extra, LIMITS.perCheck), false);
	take('k401', parseMoney(input.k401, LIMITS.perCheck), false);
	take('cafeteria', parseMoney(input.cafeteria, LIMITS.perCheck), false);
	take('postTax', parseMoney(input.postTax, LIMITS.perCheck), false);
	const ytd = parseMoney(input.ytd, LIMITS.annual);
	if (ytd && ytd.error) errors.ytd = ytd.error;
	else v.ytd = ytd; // null = not given: annualised estimate
	v.step2 = !!input.step2;
	v.waCaresExempt = !!input.waCaresExempt;
	v.paidLeaveEmployerPays = !!input.paidLeaveEmployerPays;
	return { errors, values: v };
}

/** Gross pay for one paycheck (cents). */
export function grossPerCheck(v) {
	const periods = FREQUENCIES[v.frequency];
	if (v.payType === 'salary') return Math.round(v.salary / periods);
	const weekly = v.rate * v.hours + v.rate * v.otMult * (v.otHours || 0);
	return Math.round((weekly * 52) / periods);
}

/**
 * Full paycheck breakdown. Returns { ok:false, errors } or { ok:true, ... }.
 * Each line has { key, perCheck, perYear } in cents.
 */
export function calculate(input) {
	const { errors, values: v } = parseInput(input);
	if (Object.keys(errors).length) return { ok: false, errors };
	const periods = FREQUENCIES[v.frequency];
	const state = STATES[v.state];
	const gross = grossPerCheck(v);
	const preTax = v.k401 + v.cafeteria;
	if (preTax + v.postTax > gross) return { ok: false, errors: { deductionsTotal: 'tooHigh' } };

	const hasYtd = v.ytd !== null;
	const ytd = hasYtd ? v.ytd : 0;
	const annualGross = gross * periods;
	const lines = [];
	const add = (key, perCheck, perYear, extra = {}) => lines.push({ key, perCheck, perYear, ...extra });

	// Federal income tax: 401(k)/403(b) and cafeteria (section 125) deductions reduce taxable wages.
	const fitWages = gross - preTax;
	const fit = federalWithholding(fitWages, periods, v.status, v);
	add('federal', fit, fit * periods);

	// FICA wages: cafeteria deductions are excluded, 401(k) deferrals are not.
	const fica = gross - v.cafeteria;
	const annualFica = fica * periods;
	const ssYear = Math.round(Math.min(annualFica, FEDERAL.ssWageBase) * FEDERAL.ssRate);
	const ssCheck = hasYtd
		? Math.round(Math.min(fica, Math.max(0, FEDERAL.ssWageBase - ytd)) * FEDERAL.ssRate)
		: Math.round(ssYear / periods);
	add('socialSecurity', ssCheck, ssYear, { capped: annualFica > FEDERAL.ssWageBase });

	const med = Math.round(fica * FEDERAL.medicareRate);
	add('medicare', med, med * periods);

	const addlYear = Math.round(Math.max(0, annualFica - FEDERAL.addlMedicareThreshold) * FEDERAL.addlMedicareRate);
	const addlCheck = hasYtd
		? Math.round(Math.max(0, Math.min(fica, ytd + fica - FEDERAL.addlMedicareThreshold)) * FEDERAL.addlMedicareRate)
		: Math.round(addlYear / periods);
	add('addlMedicare', addlCheck, addlYear, { applies: addlYear > 0 || addlCheck > 0 });

	add('stateIncomeTax', 0, 0, { noIncomeTax: state.incomeTax === null });

	for (const p of state.premiums) {
		const off = !!v[p.offWhen];
		const amount = (wagesCents) => Math.round((wagesCents * p.num) / p.den);
		let perYear = amount(p.cap ? Math.min(annualGross, p.cap) : annualGross);
		let perCheck;
		if (!p.cap) perCheck = amount(gross);
		else if (hasYtd) perCheck = amount(Math.min(gross, Math.max(0, p.cap - ytd)));
		else perCheck = Math.round(perYear / periods);
		if (!p.cap) perYear = perCheck * periods;
		if (off) {
			perCheck = 0;
			perYear = 0;
		}
		add(p.key, perCheck, perYear, { premium: true, off, capped: !!p.cap && annualGross > p.cap });
	}

	if (v.k401) add('k401', v.k401, v.k401 * periods, { deduction: true });
	if (v.cafeteria) add('cafeteria', v.cafeteria, v.cafeteria * periods, { deduction: true });
	if (v.postTax) add('postTax', v.postTax, v.postTax * periods, { deduction: true });

	const sum = (k) => lines.reduce((s, l) => s + l[k], 0);
	const netCheck = gross - sum('perCheck');
	const netYear = annualGross - sum('perYear');
	const taxKeys = ['federal', 'socialSecurity', 'medicare', 'addlMedicare', 'stateIncomeTax'];
	const taxesCheck = lines.filter((l) => taxKeys.includes(l.key)).reduce((s, l) => s + l.perCheck, 0);
	const taxesYear = lines.filter((l) => taxKeys.includes(l.key)).reduce((s, l) => s + l.perYear, 0);

	return {
		ok: true,
		state: v.state,
		stateName: state.name,
		frequency: v.frequency,
		periods,
		status: v.status,
		payType: v.payType,
		annualised: !hasYtd,
		values: v,
		gross: { perCheck: gross, perYear: annualGross },
		lines,
		net: { perCheck: netCheck, perYear: netYear },
		taxes: { perCheck: taxesCheck, perYear: taxesYear },
		effectiveTaxRate: annualGross ? taxesYear / annualGross : 0,
		takeHomeShare: annualGross ? netYear / annualGross : 0,
	};
}

/**
 * Withholding on a bonus paid separately, using the IRS optional flat 22% method
 * (supplemental wages up to $1 million in the year). Returns cents per item.
 */
export function bonusWithholding(bonusCents, stateCode) {
	const federal = Math.round((bonusCents * FEDERAL.supplementalRate) / 100);
	const ss = Math.round(bonusCents * FEDERAL.ssRate);
	const medicare = Math.round(bonusCents * FEDERAL.medicareRate);
	const premiums = (STATES[stateCode] || STATES.TX).premiums.map((p) => ({ key: p.key, amount: Math.round((bonusCents * p.num) / p.den) }));
	const kept = bonusCents - federal - ss - medicare - premiums.reduce((s, p) => s + p.amount, 0);
	return { federal, ss, medicare, premiums, kept };
}
