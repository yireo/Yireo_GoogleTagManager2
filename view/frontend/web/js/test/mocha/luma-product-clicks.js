const assert = require('assert');
const {JSDOM} = require('jsdom');
const loadAmd = require('./helpers/load-amd');

describe('Luma product click tracking', function () {
    let window;
    let pushes;

    beforeEach(function () {
        ({window} = new JSDOM());
        pushes = [];
    });

    afterEach(function () {
        window.close();
    });

    function clickProduct(markup) {
        window.document.body.innerHTML = `<div class="product-items">${markup}</div>`;
        const link = window.document.querySelector('a.product');
        const $ = function (target) {
            if (typeof target === 'string') {
                const selected = window.document.querySelector(target);
                return {
                    click(handler) {
                        assert.strictEqual(selected, link);
                        clickHandler = handler;
                    }
                };
            }
            return {
                closest(selector) {
                    const match = target.closest(selector);
                    return {
                        attr(name) {
                            return match ? match.getAttribute(name) : undefined;
                        }
                    };
                }
            };
        };
        let clickHandler;
        const initialize = loadAmd('product/clicks.js', {window}, {
            jquery: $,
            yireoGoogleTagManagerPush(eventData) {
                pushes.push(eventData);
            }
        });
        initialize({});
        assert.strictEqual(typeof clickHandler, 'function');

        const event = new window.MouseEvent('click', {cancelable: true});
        assert.doesNotThrow(() => clickHandler.call(link, event));
        assert.strictEqual(event.defaultPrevented, false);
    }

    it('preserves the mapped item ID without sharing the product data object', function () {
        const mapped = {item_id: 'sample-sku', item_name: 'Sample'};
        window.YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_42 = mapped;

        clickProduct('<div id="product-item-info_42"><a class="product" href="/sample/">Sample</a></div>');

        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].event, 'select_item');
        assert.strictEqual(pushes[0].ecommerce.items.length, 1);
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, 'sample-sku');
        assert.strictEqual(pushes[0].ecommerce.items[0].item_name, 'Sample');
        assert.notStrictEqual(pushes[0].ecommerce.items[0], mapped);
        assert.strictEqual(mapped.item_id, 'sample-sku');
    });

    it('falls back to the product entity ID when product data is absent', function () {
        clickProduct('<div id="product-item-info_42"><a class="product" href="/sample/">Sample</a></div>');

        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, '42');
    });

    it('ignores a click without a product-item-info_ wrapper without throwing or blocking navigation', function () {
        clickProduct('<a class="product" href="/sample/">Sample</a>');

        assert.deepStrictEqual(pushes, []);
    });

    it('ignores a product-item-info_ wrapper without a numeric suffix without throwing or blocking navigation', function () {
        clickProduct('<div id="product-item-info_sample"><a class="product" href="/sample/">Sample</a></div>');

        assert.deepStrictEqual(pushes, []);
    });

    it('ignores a product-item-info_ wrapper id with a trailing suffix', function () {
        clickProduct('<div id="product-item-info_42_7"><a class="product" href="/sample/">Sample</a></div>');

        assert.deepStrictEqual(pushes, []);
    });
});
