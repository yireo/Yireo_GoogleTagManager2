import {readFileSync} from 'fs';
import {join} from 'path';
import type {Locator} from '@playwright/test';
import {configureGtm, expect, test} from './gtm-objects';
import {openWatchesCategory} from './watches-category';

function isDeveloperMode() {
    const mode = process.env.MAGE_MODE
        ?? readFileSync(join(process.env.MAGENTO_ROOT!, 'app/etc/env.php'), 'utf8')
            .match(/['"]MAGE_MODE['"]\s*=>\s*['"]([^'"]+)['"]/)?.[1];
    return mode === 'developer';
}

async function waitForLumaClickTracking(link: Locator) {
    await expect.poll(() => link.evaluate(element => {
        const require = (window as any).require;
        return Boolean(require?.defined?.('jquery') && require('jquery')._data(element, 'events')?.click?.length);
    }), {message: 'product click handler to be bound'}).toBe(true);
}

export function defineDebugTests({title, configure, luma = false}: {
    title: string;
    configure: typeof configureGtm;
    luma?: boolean;
}) {
    test.describe(title, function () {
        test('logs a module push when debug is enabled', async function ({page, dataLayer}) {
            await configure(page, {config: {'googletagmanager2/settings/debug': 1}});
            const logs: string[] = [];
            page.on('console', message => {
                if (message.type() === 'log') {
                    logs.push(message.text());
                }
            });

            await page.goto('/');
            await dataLayer.expectState({page_type: 'cms/index/index'});
            await expect.poll(() => logs).toContainEqual(expect.stringMatching(/%cYireo_GoogleTagManager2 .*push \(initial page\)/));
        });

        test('lets a debug confirmation control product navigation in developer mode only', async function ({page, dataLayer}) {
            await configure(page, {config: {
                'googletagmanager2/settings/debug': 1,
                'googletagmanager2/settings/debug_clicks': 1,
            }});
            await openWatchesCategory(page);
            await dataLayer.event('view_item_list').toBePushed();

            const link = page.locator('.products .product-item a.product-item-photo').first();
            await expect(link).toBeVisible();
            if (luma) {
                await waitForLumaClickTracking(link);
            }

            const categoryUrl = page.url();
            const destination = new URL((await link.getAttribute('href'))!, categoryUrl).href;

            if (!isDeveloperMode()) {
                const dialogs: string[] = [];
                page.on('dialog', async dialog => {
                    dialogs.push(dialog.message());
                    await dialog.accept();
                });
                await Promise.all([page.waitForURL(destination), link.click()]);
                expect(dialogs, 'Confirmation dialogs outside Magento developer mode').toEqual([]);
                return;
            }

            const clickWithConfirmation = async (accept: boolean) => {
                const [dialog] = await Promise.all([
                    page.waitForEvent('dialog', {timeout: 10_000}).then(async dialog => {
                        const details = {type: dialog.type(), message: dialog.message()};
                        await (accept ? dialog.accept() : dialog.dismiss());
                        return details;
                    }),
                    link.click(),
                ]);
                expect(dialog).toEqual({type: 'confirm', message: 'Press to continue with redirect'});
            };

            await clickWithConfirmation(false);
            await dataLayer.event('select_item').toBePushed();
            await expect(page).toHaveURL(categoryUrl);

            await Promise.all([page.waitForURL(destination), clickWithConfirmation(true)]);
            await dataLayer.event('view_item').toBePushed();
        });
    });
}
