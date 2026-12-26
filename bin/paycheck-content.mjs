#!/usr/bin/env node
// Builds the state paycheck pages' launch content from dev/paycheck-content/<slug>.html.
// Every number in their tables and examples comes from the paycheck engine, so the content
// can never drift from the tool. tests/unit/paycheck-content.test.mjs fails when a built file
// is out of date.
//
// Template tokens:
//   {{calc:key=value,...|field}}   one figure, e.g. {{calc:rate=25|net}} (state = the page's)
//       defaults: payType hourly when rate is given (else salary), hours 40, biweekly, single.
//       fields: gross, net, federal, ss, medicare, addl, waCares, waPaidLeave, premiums,
//       fica, taxes, deductions (+ "Year" suffix for the yearly value), effective, keep.
//   {{bonus:1000|federal|ss|medicare|waCares|waPaidLeave|kept}}
//   {{table:hourly}} {{table:salary}} {{table:paychecks}} {{table:frequency:60000}}
//   {{table:brackets}} {{table:standard}} {{table:hourlyRows:15,20}}
//
// Usage: node bin/paycheck-content.mjs [--check]
import { readFileSync, writeFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { calculate, formatMoney, formatPercent, bonusWithholding, STATES } from '../wp-content/plugins/timetools-core/tools/paycheck/engine.js';
import { TAX_YEARS } from '../wp-content/plugins/timetools-core/tools/no-tax-on-overtime/engine.js';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
export const PAGES = { 'texas-paycheck-calculator': 'TX', 'florida-paycheck-calculator': 'FL', 'washington-paycheck-calculator': 'WA' };

const money = (c) => formatMoney(c);
const whole = (dollars) => `$${Number(dollars).toLocaleString('en-US')}`;

export function scenario(state, spec) {
	const o = { state, frequency: 'biweekly', status: 'single', hours: '40' };
	for (const part of spec.split(',').filter(Boolean)) {
		const [k, v] = part.split('=');
		o[k.trim()] = v.trim();
	}
	if (!o.payType) o.payType = o.rate ? 'hourly' : 'salary';
	for (const k of ['step2', 'paidLeaveEmployerPays', 'waCaresExempt']) if (o[k] !== undefined) o[k] = o[k] === '1';
	const r = calculate(o);
	if (!r.ok) throw new Error(`paycheck-content: bad scenario "${spec}": ${JSON.stringify(r.errors)}`);
	return r;
}

const pick = (r, key, year) => {
	const l = r.lines.find((x) => x.key === key);
	return l ? l[year ? 'perYear' : 'perCheck'] : 0;
};

export function field(r, name) {
	const year = name.endsWith('Year');
	const base = year ? name.slice(0, -4) : name;
	const k = year ? 'perYear' : 'perCheck';
	switch (base) {
		case 'gross': return money(r.gross[k]);
		case 'net': return money(r.net[k]);
		case 'federal': return money(pick(r, 'federal', year));
		case 'ss': return money(pick(r, 'socialSecurity', year));
		case 'medicare': return money(pick(r, 'medicare', year));
		case 'addl': return money(pick(r, 'addlMedicare', year));
		case 'waCares': return money(pick(r, 'waCares', year));
		case 'waPaidLeave': return money(pick(r, 'waPaidLeave', year));
		case 'premiums': return money(pick(r, 'waCares', year) + pick(r, 'waPaidLeave', year));
		case 'fica': return money(pick(r, 'socialSecurity', year) + pick(r, 'medicare', year) + pick(r, 'addlMedicare', year));
		case 'taxes': return money(r.taxes[k]);
		case 'withheld': return money(r.gross[k] - r.net[k]);
		case 'effective': return formatPercent(r.effectiveTaxRate);
		case 'keep': return formatPercent(r.takeHomeShare);
		case 'taken': return formatPercent(1 - r.takeHomeShare);
		default: throw new Error(`paycheck-content: unknown field "${name}"`);
	}
}

const hasPremiums = (state) => STATES[state].premiums.length > 0;

function table(caption, head, rows, note) {
	const th = head.map((h) => `<th>${h}</th>`).join('');
	const body = rows.map((r) => `<tr>${r.map((c) => `<td>${c}</td>`).join('')}</tr>`).join('\n');
	return `<figure class="wp-block-table"><table><caption>${caption}</caption><thead><tr>${th}</tr></thead><tbody>\n${body}\n</tbody></table>${note ? `<figcaption>${note}</figcaption>` : ''}</figure>`;
}

function columns(state) {
	const head = ['Gross per paycheck', 'Federal income tax', 'Social Security + Medicare', 'State income tax'];
	if (hasPremiums(state)) head.push('WA Cares + Paid Leave');
	head.push('Take-home per paycheck', 'Take-home per year');
	return head;
}
function cells(r, state) {
	const c = [field(r, 'gross'), field(r, 'federal'), field(r, 'fica'), money(0)];
	if (hasPremiums(state)) c.push(field(r, 'premiums'));
	c.push(`<strong>${field(r, 'net')}</strong>`, field(r, 'netYear'));
	return c;
}

const CAPTIONS = {
	TX: {
		hourly: 'Texas hourly paycheck after taxes, 2026: 40 hours a week, paid every two weeks, single filer',
		salary: 'Texas salary paycheck after taxes, 2026: paid every two weeks, single filer',
		paychecks: 'A $500 and a $1,200 Texas paycheck after taxes (gross per biweekly paycheck, single)',
		frequency: 'Same Texas salary, four pay schedules (single filer, 2026)',
	},
	FL: {
		hourly: 'Florida take-home pay by hourly wage, 2026 (40 hours a week, biweekly pay, filing single)',
		salary: 'Florida take-home pay by yearly salary, 2026 (biweekly pay, filing single)',
		paychecks: 'What a $500 or $1,200 Florida paycheck keeps (biweekly gross pay, filing single)',
		frequency: 'One Florida salary paid on four different schedules (filing single, 2026)',
	},
	WA: {
		hourly: 'Washington hourly paycheck after taxes and premiums, 2026 (40 hours a week, biweekly, single)',
		salary: 'Washington salary after taxes and premiums, 2026 (biweekly, single)',
		paychecks: 'A $500 and a $1,200 Washington paycheck after taxes and premiums (biweekly gross, single)',
		frequency: 'The same Washington salary on four pay schedules (single, 2026)',
	},
};
const NOTE = 'No 401(k), health or other deductions. Federal withholding follows IRS Publication 15-T (2026) for a 2020-or-later Form W-4 with only Step 1 filled in.';

export function tableHtml(state, spec) {
	const [kind, arg] = spec.split(':');
	const cap = CAPTIONS[state];
	if (kind === 'hourly' || kind === 'hourlyRows') {
		const rates = arg ? arg.split(',') : ['15', '20', '25', '30'];
		const rows = rates.map((rate) => [money(Math.round(Number(rate) * 100)), ...cells(scenario(state, `rate=${rate}`), state)]);
		return table(cap.hourly, ['Hourly rate', ...columns(state)], rows, NOTE);
	}
	if (kind === 'salary') {
		const salaries = [40000, 50000, 60000, 75000, 100000, 125000, 150000];
		const head = ['Yearly salary', ...columns(state), hasPremiums(state) ? 'Share taken out' : 'Share taxed'];
		const rows = salaries.map((s) => {
			const r = scenario(state, `salary=${s}`);
			return [whole(s), ...cells(r, state), field(r, 'taken')];
		});
		return table(cap.salary, head, rows, NOTE);
	}
	if (kind === 'paychecks') {
		const head = ['Gross paycheck', 'Federal income tax', 'Social Security', 'Medicare', 'State income tax'];
		if (hasPremiums(state)) head.push('WA Cares', 'WA Paid Leave');
		head.push('Take-home', 'Share kept');
		const rows = ['500', '1200'].map((g) => {
			const r = scenario(state, `salary=${Number(g) * 26}`);
			const c = [field(r, 'gross'), field(r, 'federal'), field(r, 'ss'), field(r, 'medicare'), money(0)];
			if (hasPremiums(state)) c.push(field(r, 'waCares'), field(r, 'waPaidLeave'));
			c.push(`<strong>${field(r, 'net')}</strong>`, field(r, 'keep'));
			return c;
		});
		return table(cap.paychecks, head, rows, NOTE);
	}
	if (kind === 'frequency') {
		const salary = arg || '60000';
		const names = { weekly: 'Weekly (52)', biweekly: 'Every two weeks (26)', semimonthly: 'Twice a month (24)', monthly: 'Monthly (12)' };
		const rows = Object.keys(names).map((f) => {
			const r = scenario(state, `salary=${salary},frequency=${f}`);
			return [names[f], field(r, 'gross'), field(r, 'withheld'), `<strong>${field(r, 'net')}</strong>`, field(r, 'netYear')];
		});
		return table(`${cap.frequency}: ${whole(salary)} a year`, ['Pay schedule', 'Gross per paycheck', hasPremiums(state) ? 'Taxes and premiums' : 'Taxes withheld', 'Take-home per paycheck', 'Take-home per year'], rows, 'Yearly take-home can differ by a few cents between schedules because each paycheck is rounded to the cent.');
	}
	if (kind === 'brackets') {
		const b = TAX_YEARS[2026].brackets;
		const fmt = (list, i) => {
			const lo = i === 0 ? 0 : list[i - 1][0];
			const hi = list[i][0];
			return hi === null ? `Over ${whole(lo)}` : `${whole(lo)} to ${whole(hi)}`;
		};
		const rows = b.single.map((row, i) => [`${row[1]}%`, fmt(b.single, i), fmt(b.mfj, i), fmt(b.hoh, i)]);
		return table('2026 federal income tax brackets (taxable income after the standard deduction)', ['Rate', 'Single', 'Married filing jointly', 'Head of household'], rows, 'Source: IRS Revenue Procedure 2025-32.');
	}
	if (kind === 'standard') {
		const s = TAX_YEARS[2026].std;
		return table('2026 standard deduction by filing status', ['Filing status', 'Standard deduction'], [['Single', whole(s.single)], ['Married filing jointly', whole(s.mfj)], ['Head of household', whole(s.hoh)]], 'Source: IRS Revenue Procedure 2025-32.');
	}
	throw new Error(`paycheck-content: unknown table "${spec}"`);
}

export function build(slug) {
	const state = PAGES[slug];
	const src = readFileSync(join(root, 'dev/paycheck-content', `${slug}.html`), 'utf8');
	return src
		.replace(/\{\{table:([^}]+)\}\}/g, (_, spec) => tableHtml(state, spec))
		.replace(/\{\{calc:([^|}]*)\|(\w+)\}\}/g, (_, spec, f) => field(scenario(state, spec), f))
		.replace(/\{\{bonus:(\d+)\|(\w+)\}\}/g, (_, amount, f) => {
			const b = bonusWithholding(Number(amount) * 100, state);
			const p = Object.fromEntries(b.premiums.map((x) => [x.key, x.amount]));
			const v = { federal: b.federal, ss: b.ss, medicare: b.medicare, kept: b.kept, ...p }[f];
			if (v === undefined) throw new Error(`paycheck-content: unknown bonus field "${f}"`);
			return money(v);
		})
		.replace(/\{\{[^}]*\}\}/g, (m) => {
			throw new Error(`paycheck-content: unknown token ${m}`);
		});
}

export const outPath = (slug) => join(root, 'wp-content/plugins/timetools-core/launch-content', `${slug}.html`);

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
	const check = process.argv.includes('--check');
	let stale = 0;
	for (const slug of Object.keys(PAGES)) {
		const html = build(slug);
		if (check) {
			let cur = '';
			try {
				cur = readFileSync(outPath(slug), 'utf8');
			} catch (e) {
				cur = '';
			}
			if (cur !== html) {
				stale++;
				console.error(`${slug}.html is out of date: run node bin/paycheck-content.mjs`);
			}
		} else {
			writeFileSync(outPath(slug), html);
			console.log(`wrote ${slug}.html`);
		}
	}
	process.exit(stale ? 1 : 0);
}
