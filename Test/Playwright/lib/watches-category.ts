import type {Page} from '@playwright/test';
import {expect, test} from './gtm-objects';

export const categoryProductLinks = '.products .product-item a.product-item-link';

export async function openWatchesCategory(page: Page, query = '') {
    const response = await page.goto('/gear/watches.html' + query);
    test.skip(response?.status() === 404, 'Magento sample data category Gear > Watches is not installed');
    expect(response?.ok(), 'Gear > Watches response').toBe(true);
}
