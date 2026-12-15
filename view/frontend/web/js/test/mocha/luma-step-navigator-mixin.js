const assert = require('assert');
const loadAmd = require('./helpers/load-amd');

describe('Luma step-navigator mixin', function () {
    function notifySteps(steps, eventData) {
        const window = {YIREO_GOOGLETAGMANAGER2_ENABLED: true};
        if (eventData !== undefined) {
            window.YIREO_GOOGLETAGMANAGER2_BEGIN_CHECKOUT = eventData;
        }
        const pushes = [];
        let subscriber;
        const stepNavigator = {
            steps: {
                subscribe(callback) {
                    subscriber = callback;
                }
            }
        };
        const applyMixin = loadAmd('mixins/step-navigator-mixin.js', {window}, {
            'mage/utils/wrapper': {},
            yireoGoogleTagManagerPush(payload) {
                pushes.push(payload);
            },
            yireoGoogleTagManagerLogger() {}
        });
        assert.strictEqual(applyMixin(stepNavigator), stepNavigator);
        assert.strictEqual(typeof subscriber, 'function');
        subscriber(steps);

        return pushes;
    }

    it('does not push undefined when there are no registered steps and checkout event data is absent', function () {
        assert.deepStrictEqual(notifySteps([]), []);
    });

    it('does not push undefined when the first step is visible and checkout event data is absent', function () {
        assert.deepStrictEqual(notifySteps([{isVisible: () => true}]), []);
    });

    it('does not push when the checkout template supplied an empty array', function () {
        assert.deepStrictEqual(notifySteps([], []), []);
    });

    it('pushes the available begin_checkout event when there are no registered steps', function () {
        const eventData = {event: 'begin_checkout', ecommerce: {value: 10}};

        assert.deepStrictEqual(notifySteps([], eventData), [eventData]);
    });

    it('pushes the available begin_checkout event when the first step is visible', function () {
        const eventData = {event: 'begin_checkout', ecommerce: {value: 10}};

        assert.deepStrictEqual(notifySteps([{isVisible: () => true}], eventData), [eventData]);
    });
});
