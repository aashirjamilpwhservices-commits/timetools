// Shared e2e helpers. The suite runs twice, as the "light" and "dark" Playwright projects
// (system colour scheme emulated), so screenshots go to one folder per mode for comparing
// side by side: test-results/screenshots/light/… and …/dark/….
const { test } = require('@playwright/test');

function shot(name) {
	return `test-results/screenshots/${test.info().project.name}/${name}`;
}

// Chromium logs this when it skips the optional cross-document fade (for example when the
// dev server answers slowly). The navigation itself completes; it is not a page error.
function benignConsoleError(text) {
	return /Transition was aborted because of invalid state/.test(text);
}

module.exports = { shot, benignConsoleError };
