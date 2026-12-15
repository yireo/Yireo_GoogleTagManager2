const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const moduleRoot = path.resolve(__dirname, '../../../../../..');

function readTemplateScript(relativePath) {
    const template = fs.readFileSync(path.join(moduleRoot, relativePath), 'utf8');
    const match = template.match(/<script(?:<\?=[\s\S]*?\?>)?>\s*([\s\S]*?)\s*<\/script>/);
    assert.ok(match, `No <script> block found in ${relativePath}`);
    return match[1];
}

function createElement(tagName, { id = '', value = '', parentElement = null, attributes = {} } = {}) {
    return {
        tagName: tagName.toUpperCase(),
        id,
        value,
        parentElement,
        attributes,
        children: [],
        getAttribute(name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name) ? this.attributes[name] : null;
        }
    };
}

function attach(parent, child) {
    child.parentElement = parent;
    parent.children.push(child);
    return child;
}

function matchesSelector(element, selector) {
    if (selector === 'input[name="product"]') {
        return element.tagName === 'INPUT' && element.name === 'product';
    }
    if (selector === 'a.product-item-link') {
        return element.tagName === 'A' && element.getAttribute('class') === 'product-item-link';
    }

    const attribute = selector.match(/^\[([\w-]+)\]$/);
    if (attribute) {
        return element.getAttribute(attribute[1]) !== null;
    }

    const prefix = selector.match(/^\[id\^="(.+)"\]$/);
    return Boolean(prefix) && element.id.startsWith(prefix[1]);
}

function decorate(element) {
    element.querySelector = function (selector) {
        for (const child of this.children) {
            if (matchesSelector(child, selector)) {
                return child;
            }
            const nested = child.querySelector(selector);
            if (nested) {
                return nested;
            }
        }
        return null;
    };
    element.closest = function (selector) {
        for (let current = this; current; current = current.parentElement) {
            if (matchesSelector(current, selector)) {
                return current;
            }
        }
        return null;
    };
    return element;
}

function buildTile({ withForm, withInput, tileId = 'product-item-info_42', inputValue = '42', entityId = null }) {
    const tile = decorate(createElement('div', { id: tileId }));
    let container = tile;
    if (withForm) {
        container = attach(tile, decorate(createElement('form')));
    }
    if (entityId !== null) {
        container.attributes['data-entity_id'] = entityId;
    }
    if (withInput) {
        const input = attach(container, decorate(createElement('input', { value: inputValue })));
        input.name = 'product';
    }
    const link = attach(container, decorate(createElement('a')));
    return { tile, link };
}

function clickProduct(link, mapped = { item_name: 'Sample' }) {
    let clickHandler;
    const productLink = {
        addEventListener(type, handler) {
            if (type === 'click') {
                clickHandler = handler;
            }
        }
    };
    const pushes = [];
    const context = vm.createContext({
        window: { YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_42: mapped },
        document: { querySelectorAll: () => [productLink] },
        confirm: () => true,
        yireoGoogleTagManager2Pusher(eventData) {
            pushes.push(eventData);
        }
    });
    const script = readTemplateScript('view/frontend/templates/hyva/script-product-clicks.phtml')
        .replace(/<\?=[\s\S]*?\?>/g, 'a');

    vm.runInContext(script, context, { filename: 'script-product-clicks.phtml' });
    clickHandler({ target: link, preventDefault() {} });

    return pushes;
}

describe('Hyva product click tracking', function () {
    it('preserves the mapped item ID without sharing the product data object', function () {
        const { link } = buildTile({ withForm: true, withInput: true });
        const mapped = { item_id: 'sample-sku', item_name: 'Sample' };
        const pushes = clickProduct(link, mapped);

        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, 'sample-sku');
        assert.notStrictEqual(pushes[0].ecommerce.items[0], mapped);
        assert.strictEqual(mapped.item_id, 'sample-sku');
    });

    it('pushes select_item with the id from the product input of the form', function () {
        const { link } = buildTile({ withForm: true, withInput: true, tileId: 'unrelated' });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('does not throw and still pushes select_item when the form has no product input', function () {
        const { link } = buildTile({ withForm: true, withInput: false });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('still pushes select_item when the tile has no form at all', function () {
        const { link } = buildTile({ withForm: false, withInput: false });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('pushes select_item with the data-entity_id of a Hyva tile without form', function () {
        const { link } = buildTile({ withForm: false, withInput: false, tileId: 'unrelated', entityId: '42' });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('uses the visible name and tile SKU when a formless tile has no mapped data', function () {
        const {tile, link} = buildTile({withForm: false, withInput: false, entityId: '42'});
        tile.attributes['data-sku'] = 'out-of-stock';
        link.attributes.class = 'product-item-link';
        link.textContent = ' Out of stock ';
        const item = clickProduct(link, null)[0].ecommerce.items[0];

        assert.strictEqual(item.item_id, 'out-of-stock');
        assert.strictEqual(item.item_name, 'Out of stock');
    });

    it('prefers the data-entity_id of the tile over a product input of another product', function () {
        const { link } = buildTile({ withForm: true, withInput: true, inputValue: '7', tileId: 'unrelated', entityId: '42' });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('ignores a non-numeric data-entity_id', function () {
        const { link } = buildTile({ withForm: true, withInput: true, tileId: 'unrelated', entityId: 'abc' });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('pushes nothing for an empty product input', function () {
        const { link } = buildTile({ withForm: true, withInput: true, inputValue: '', tileId: 'unrelated' });

        assert.deepStrictEqual(clickProduct(link), []);
    });

    it('falls back to the wrapper id for a non-numeric product input', function () {
        const { link } = buildTile({ withForm: true, withInput: true, inputValue: 'abc' });
        const pushes = clickProduct(link);

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('pushes nothing for a non-numeric product input without wrapper id', function () {
        const { link } = buildTile({ withForm: true, withInput: true, inputValue: 'abc', tileId: 'unrelated' });

        assert.deepStrictEqual(clickProduct(link), []);
    });

    it('ignores a product-item-info wrapper id with a trailing suffix', function () {
        const { link } = buildTile({ withForm: false, withInput: false, tileId: 'product-item-info_42_7' });

        assert.deepStrictEqual(clickProduct(link), []);
    });

    it('pushes nothing when no product id can be found', function () {
        const { link } = buildTile({ withForm: true, withInput: false, tileId: 'unrelated' });

        assert.deepStrictEqual(clickProduct(link), []);
    });
});
