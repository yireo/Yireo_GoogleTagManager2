import {randomUUID} from 'node:crypto';
import type {Page} from '@playwright/test';
import {expect} from './gtm';

type Customer = {
    email: string;
    password: string;
    firstname: string;
    lastname: string;
};

export function createCustomer(): Customer {
    return {
        email: `gtm-${randomUUID()}@example.com`,
        password: 'Playwright123!',
        firstname: 'Playwright',
        lastname: 'Tester',
    };
}

export async function loginCustomer(page: Page, customer: Customer) {
    await page.goto('/customer/account/login/');
    const form = page.locator('form.form-login');
    await form.locator('[name="login[username]"]').fill(customer.email);
    await form.locator('[name="login[password]"]').fill(customer.password);
    await form.getByRole('button', {name: 'Sign In', exact: true}).click();
    await expect(page).toHaveURL(/\/customer\/account\/?(?:\?.*)?$/);
}

export async function registerCustomer(page: Page, customer: Customer) {
    await page.goto('/customer/account/create/');
    const form = page.locator('form.form-create-account');
    await form.locator('[name="firstname"]').fill(customer.firstname);
    await form.locator('[name="lastname"]').fill(customer.lastname);
    await form.locator('[name="email"]').fill(customer.email);
    await form.locator('[name="password"]').fill(customer.password);
    await form.locator('[name="password_confirmation"]').fill(customer.password);
    await form.getByRole('button', {name: 'Create an Account', exact: true}).click();
    await expect(page).toHaveURL(/\/customer\/account\/?(?:\?.*)?$/);
}
