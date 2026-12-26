// The state paycheck pages' tables and examples are generated from the paycheck engine
// (bin/paycheck-content.mjs). This fails when a built page no longer matches the engine or
// its template, so content can never show a figure the tool would not give.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { PAGES, build, outPath, scenario, field } from '../../bin/paycheck-content.mjs';

for (const slug of Object.keys(PAGES)) {
	test(`${slug}: built content matches the engine`, () => {
		assert.equal(readFileSync(outPath(slug), 'utf8'), build(slug), 'run node bin/paycheck-content.mjs');
	});
	test(`${slug}: no unfilled tokens, NaN or undefined`, () => {
		const html = readFileSync(outPath(slug), 'utf8');
		assert.doesNotMatch(html, /\{\{|NaN|undefined/);
		assert.match(html, /^<p>\[paycheck_calculator\]<\/p>/);
	});
}

test('content examples match the brief test cases', () => {
	assert.equal(field(scenario('TX', 'rate=25'), 'net'), '$1,690.85');
	assert.equal(field(scenario('FL', 'salary=60000,frequency=semimonthly,status=mfj'), 'net'), '$2,190.42');
	assert.equal(field(scenario('WA', 'rate=20,otHours=5,frequency=weekly,status=hoh'), 'net'), '$812.68');
	assert.equal(field(scenario('WA', 'rate=20,otHours=5,frequency=weekly,status=hoh,paidLeaveEmployerPays=1'), 'net'), '$820.35');
	assert.equal(field(scenario('WA', 'salary=250000,ytd=190000'), 'waPaidLeave'), '$0.00');
});
