import {expect, test} from '@playwright/test';
import {DataLayerEvent} from './lib/data-layer-event';

const item = {item_id: 'sample-sku', item_name: 'Sample', item_list_id: '42', quantity: 1.5};

test.describe('Raw ecommerce event assertions', () => {
    const reset = {ecommerce: null};
    const event = (items: unknown, previousEntry?: Record<string, unknown>) =>
        new DataLayerEvent({event: 'view_item_list', ecommerce: {items}}, previousEntry);
    const listOptions = {requireValue: false, requireQuantity: true};

    test('accepts a reset followed by a nonempty JSON array', () => {
        event([item], reset).expectValidEcommerce(listOptions);
    });

    test('rejects items serialized as a keyed object or an empty array', () => {
        expect(() => event({0: item}, reset).expectValidEcommerce(listOptions)).toThrow(/JSON array/);
        expect(() => event([], reset).expectValidEcommerce(listOptions)).toThrow(/at least 1 item/);
    });

    test('rejects a missing adjacent reset, string quantities and numeric list IDs', () => {
        expect(() => event([item]).expectValidEcommerce(listOptions)).toThrow(/Reset immediately before/);
        expect(() => event([{...item, quantity: '1.5'}], reset).expectValidEcommerce(listOptions)).toThrow(/numeric quantity/);
        expect(() => event([{...item, item_list_id: 42}], reset).expectValidEcommerce(listOptions)).toThrow(/string list ID/);
    });
});
