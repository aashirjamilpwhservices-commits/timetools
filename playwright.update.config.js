// Update tests (brief Part 9.3 / Phase 5): a separate WordPress Playground where the theme
// and plugin are installed from release ZIPs and GitHub is mocked (bin/update-test-site.sh).
// Dev-only. Run with `npm run test:update`.
const { defineConfig } = require('@playwright/test');

const PORT = Number(process.env.UPDATE_TEST_PORT || 9410);
const BASE = process.env.UPDATE_TEST_URL || `http://127.0.0.1:${PORT}`;

module.exports = defineConfig({
	testDir: 'tests/update',
	timeout: 180_000,
	fullyParallel: false,
	workers: 1,
	retries: 0,
	reporter: [['list']],
	outputDir: 'test-results/update-artifacts',
	use: { baseURL: BASE, trace: 'off', deviceScaleFactor: 1 },
	webServer: process.env.UPDATE_TEST_URL
		? undefined
		: {
				command: `bash bin/update-test-site.sh ${PORT}`,
				url: `${BASE}/terms/`,
				timeout: 300_000,
				// Always a fresh site: the tests change installed versions.
				reuseExistingServer: false,
				stdout: 'ignore',
				stderr: 'pipe',
			},
});
