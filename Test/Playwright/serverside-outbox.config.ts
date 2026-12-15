import {defineConfig} from '@playwright/test';

if (!process.env.TEST_URL || !process.env.TEST_TOKEN || !process.env.GTM_TEST_HERSIR) {
    throw new Error('Set TEST_URL, TEST_TOKEN, and GTM_TEST_HERSIR to run the host outbox checks');
}

export default defineConfig({
    testDir: __dirname,
    testMatch: '**/gtm-serverside*-test.spec.ts',
    grep: /correlates a suppressed browser purchase/,
    workers: 1,
    timeout: 120_000,
    use: {baseURL: process.env.TEST_URL},
});
