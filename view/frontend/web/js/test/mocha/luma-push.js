const assert = require('assert');
const loadAmd = require('./helpers/load-amd');

describe('Luma push.js', function () {
    let window;
    let push;

    beforeEach(function () {
        window = {location: {pathname: '/checkout/cart/'}, dataLayer: []};
        push = loadAmd('push.js', {
            window,
            btoa(value) {
                return Buffer.from(value, 'binary').toString('base64');
            }
        }, {
            yireoGoogleTagManagerLogger() {}
        });
    });

    it('skips an event when none of its allowed pages match the current path', function () {
        push({event: 'view_cart', meta: {allowed_pages: ['/account/', '/catalog/']}});

        assert.deepStrictEqual(window.dataLayer, []);
    });

    it('pushes an event without metadata when any allowed page matches the current path', function () {
        const eventData = {event: 'view_cart', meta: {allowed_pages: ['/account/', '/checkout/']}};

        push(eventData);

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [{event: 'view_cart'}]);
        assert.deepStrictEqual(eventData.meta, {allowed_pages: ['/account/', '/checkout/']});
    });

    it('allows an event with an empty allowed_pages list', function () {
        push({event: 'view_cart', meta: {allowed_pages: []}});

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [{event: 'view_cart'}]);
    });

    it('deduplicates identical payloads despite different metadata but allows a changed payload', function () {
        push({event: 'login', customer_id: 42, meta: {allowed_pages: ['/checkout/']}});
        push({event: 'login', customer_id: 42, meta: {allowed_pages: []}});
        push({event: 'login', customer_id: 43, meta: {allowed_pages: []}});

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [
            {event: 'login', customer_id: 42},
            {event: 'login', customer_id: 43}
        ]);
    });

    it('pushes an ecommerce reset immediately before each ecommerce event and not before other events', function () {
        const viewCart = {event: 'view_cart', ecommerce: {value: 10}};
        const beginCheckout = {event: 'begin_checkout', ecommerce: {value: 10}};
        const login = {event: 'login'};

        push(viewCart);
        push(login);
        push(beginCheckout);

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [
            {ecommerce: null}, viewCart, login, {ecommerce: null}, beginCheckout
        ]);
    });

    it('sends distinct identical clicks but not two deliveries of the same click', function () {
        const eventData = {event: 'select_item', ecommerce: {items: [{item_id: 'sample-sku'}]}};
        const firstClick = {};
        push({...eventData, meta: {occurrence: firstClick}});
        push({...eventData, meta: {occurrence: firstClick}});
        push({...eventData, meta: {occurrence: {}}});

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [
            {ecommerce: null}, eventData, {ecommerce: null}, eventData
        ]);
    });

    it('sends identical successful adds once per cart action', function () {
        const eventData = {event: 'add_to_cart', ecommerce: {items: [{item_id: 'sample-sku'}]}};
        push({...eventData, meta: {cart_action_id: 'first'}});
        push({...eventData, meta: {cart_action_id: 'first'}});
        push({...eventData, meta: {cart_action_id: 'second'}});

        assert.deepStrictEqual(window.dataLayer.map(entry => ({...entry})), [
            {ecommerce: null}, eventData, {ecommerce: null}, eventData
        ]);
    });
});
