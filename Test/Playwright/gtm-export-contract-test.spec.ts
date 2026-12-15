import {spawnSync} from 'node:child_process';
import {join} from 'node:path';
import {expect, test} from '@playwright/test';

test('bundled GTM exports match the documented ecommerce contract', () => {
    const result = spawnSync(process.execPath, [
        '--test', join(__dirname, '../Contract/gtm-exports.test.cjs'),
    ], {encoding: 'utf8', timeout: 10_000});

    expect(result.error).toBeUndefined();
    expect(result.status, `${result.stdout}\n${result.stderr}`).toBe(0);
});
