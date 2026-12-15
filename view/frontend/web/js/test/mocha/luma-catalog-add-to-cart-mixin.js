const assert = require('assert');
const {JSDOM} = require('jsdom');
const loadAmd = require('./helpers/load-amd');

describe('Luma catalog-add-to-cart mixin', function () {
    let window;

    beforeEach(function () {
        ({window} = new JSDOM());
        window.YIREO_GOOGLETAGMANAGER2_ENABLED = true;
        window.YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_42 = {item_id: 'sample-sku'};
    });

    afterEach(function () {
        window.close();
    });

    function submitForm(fields) {
        window.document.body.innerHTML = `<form><input name="product" value="42">${fields}</form>`;
        const form = [window.document.querySelector('form')];
        const targetWidget = {};
        const pushes = [];
        const $ = {
            mage: {},
            widget(name, target, mixin) {
                assert.strictEqual(name, 'mage.catalogAddToCart');
                assert.strictEqual(target, targetWidget);
                this.mage.catalogAddToCart = mixin;
            }
        };
        const applyMixin = loadAmd('mixins/catalog-add-to-cart-mixin.js', {window, FormData: window.FormData}, {
            jquery: $,
            yireoGoogleTagManagerPush(eventData) {
                pushes.push(eventData);
            }
        });
        const widget = applyMixin(targetWidget);
        const result = Symbol('original submit result');
        widget._super = function (submittedForm) {
            assert.strictEqual(submittedForm, form);
            return result;
        };
        assert.strictEqual(widget.submitForm(form), result);
        assert.strictEqual(pushes.length, 1);
        assert.strictEqual(pushes[0].event, 'add_to_cart');
        assert.strictEqual(pushes[0].ecommerce.items[0].item_id, 'sample-sku');

        return pushes[0].ecommerce.items[0];
    }

    it('pushes a submitted quantity as a number rather than a form string', function () {
        const item = submitForm('<input type="number" step="any" name="qty" value="2.5">');

        assert.strictEqual(item.quantity, 2.5);
        assert.strictEqual(window.YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_42.quantity, undefined);
    });

    it('pushes a numeric quantity of one when the form has no quantity field', function () {
        const item = submitForm('');

        assert.strictEqual(item.quantity, 1);
    });
});
