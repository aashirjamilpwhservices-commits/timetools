// Playwright configuration: browser and layout checks against WordPress Playground.
// Dev-only. Starts bin/playground.sh unless PLAYGROUND_URL points at a running site.
const { defineConfig } = require('@playwright/test');

const PORT = Number(process.env.PLAYGROUND_PORT || 9400);
const BASE = process.env.PLAYGROUND_URL || `http://127.0.0.1:${PORT}`;

module.exports = defineConfig({
	testDir: 'tests/e2e',
	timeout: 120_000,
	fullyParallel: false,
	workers: 1,
	retries: process.env.CI ? 1 : 0,
	reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
	outputDir: 'test-results/artifacts',
	use: {
		baseURL: BASE,
		trace: 'off',
		deviceScaleFactor: 1,
	},
	// Every test runs in both colour modes (the site follows the system setting on a first
	// visit). Screenshots: test-results/screenshots/light/ and …/dark/.
	projects: [
		{ name: 'light', use: { colorScheme: 'light' } },
		{ name: 'dark', use: { colorScheme: 'dark' } },
	],
	webServer: process.env.PLAYGROUND_URL
		? undefined
		: {
				command: `bash bin/playground.sh ${PORT}`,
				// Ready only when the dev content import has finished (the last imported page exists).
				url: `${BASE}/terms/`,
				timeout: 300_000,
				reuseExistingServer: true,
				stdout: 'ignore',
				stderr: 'pipe',
			},
});
