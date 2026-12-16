import { defineConfig } from '@playwright/test';

// The site runs on the test database (webappbacninh_test) and its own address, never on the real data.
const port = 8765;
const baseURL = `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: 'tests/e2e',
    globalTeardown: './tests/e2e/teardown.js',
    outputDir: process.env.E2E_OUTPUT ?? 'test-results',
    reporter: 'list',
    use: { baseURL },
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port} --no-reload`,
        url: baseURL,
        reuseExistingServer: false,
        timeout: 60_000,
        env: {
            APP_URL: baseURL,
            APP_ENV: 'testing',
            DB_DATABASE: 'webappbacninh_test',
            CACHE_STORE: 'array',
            SESSION_DRIVER: 'file',
            QUEUE_CONNECTION: 'sync',
            // No key file, so the dashboard never asks Google for the real figures.
            GOOGLE_SERVICE_ACCOUNT_JSON: 'no-google-in-tests.json',
        },
    },
});
