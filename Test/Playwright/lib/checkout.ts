import type {Page} from '@playwright/test';
import {expect} from './gtm';

export const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'john.doe@example.com',
};

export const checkoutConfig = {
    'carriers/flatrate/active': 1,
    'carriers/flatrate/type': 'O',
    'carriers/flatrate/price': 5,
    'carriers/flatrate/handling_fee': 0,
    'carriers/flatrate/sallowspecific': 0,
    'payment/checkmo/active': 1,
    'payment/checkmo/allowspecific': 0,
};

export async function rest<T = unknown>(page: Page, path: string, data?: Record<string, unknown>): Promise<T> {
    const response = await page.request.post('/rest/default/V1/' + path, {data: data ?? {}});
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();
    return JSON.parse(body) as T;
}

export async function createGuestCart(page: Page, sku: string): Promise<string> {
    const cartId = await rest<string>(page, 'guest-carts');
    expect(cartId, 'REST masked guest cart ID').toMatch(/^[a-z0-9]{32}$/i);
    const item = await rest(page, `guest-carts/${cartId}/items`, {cartItem: {sku, qty: 1, quote_id: cartId}});
    expect(item).toMatchObject({sku, qty: 1});
    return cartId;
}

export async function saveGuestShipping(page: Page, cartId: string, guestAddress = address) {
    return rest(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: guestAddress,
            billing_address: guestAddress,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });
}

export async function saveGuestPayment(page: Page, cartId: string, guestAddress = address, placeOrder = false) {
    return rest<number | boolean>(page, `guest-carts/${cartId}/${placeOrder ? 'payment-information' : 'set-payment-information'}`, {
        email: guestAddress.email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: guestAddress,
    });
}

export async function placeGuestOrder(page: Page, sku: string, guestAddress = address): Promise<string> {
    await page.goto('/');
    const cartId = await createGuestCart(page, sku);
    await saveGuestShipping(page, cartId, guestAddress);
    const orderId = await saveGuestPayment(page, cartId, guestAddress, true);
    await page.goto('/checkout/onepage/success/');
    return String(orderId);
}
