// Shared e2e helpers. The suite runs twice, as the "light" and "dark" Playwright projects
// (system colour scheme emulated), so screenshots go to one folder per mode for comparing
// side by side: test-results/screenshots/light/… and …/dark/….
const { test } = require('@playwright/test');

function shot(name) {
	return `test-results/screenshots/${test.info().project.name}/${name}`;
}

module.exports = { shot };
