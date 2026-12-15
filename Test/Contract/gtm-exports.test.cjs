const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {test} = require('node:test');
const {join} = require('node:path');

const root = join(__dirname, '../..');
const read = file => readFileSync(join(root, file), 'utf8');
const readme = read('README.md');
const [standardInstructions, consentInstructions] = readme.split('## Tutorial with Consent');
const examples = [
    {file: 'gtm-example.json', instructions: standardInstructions, consentStatus: 'NOT_SET'},
    {file: 'gtm-consent-example.json', instructions: consentInstructions, consentStatus: 'NOT_NEEDED'},
];
const ecommerceEvents = [
    'view_item', 'view_item_list', 'select_item', 'add_to_cart', 'remove_from_cart',
    'view_cart', 'begin_checkout', 'add_payment_info', 'add_shipping_info', 'purchase',
];
const fields = {
    items: 'Ecommerce Items',
    transaction_id: 'Ecommerce Transaction ID',
    affiliation: 'Ecommerce Affiliation',
    value: 'Ecommerce Value',
    tax: 'Ecommerce Tax',
    shipping: 'Ecommerce Shipping',
    currency: 'Ecommerce Currency',
    coupon: 'Ecommerce Coupon',
};
const parameters = entries => Object.fromEntries(entries.map(entry => [entry.key, entry.value ?? entry.list]));

for (const {file, instructions, consentStatus} of examples) {
    const raw = read(`docs/${file}`);
    const {exportFormatVersion, containerVersion: container} = JSON.parse(raw);
    const [tag] = container.tag;
    const [trigger] = container.trigger;

    test(`${file} fires once per supported ecommerce event and nothing else`, () => {
        assert.equal(exportFormatVersion, 2);
        assert.equal(container.tag.length, 1);
        assert.equal(container.trigger.length, 1);
        assert.equal(trigger.type, 'CUSTOM_EVENT');
        assert.deepEqual(tag.firingTriggerId, [trigger.triggerId]);
        assert.equal(tag.tagFiringOption, 'ONCE_PER_EVENT');
        assert.equal(tag.consentSettings.consentStatus, consentStatus);

        assert.equal(trigger.customEventFilter.length, 1);
        const [filter] = trigger.customEventFilter;
        const {arg0, arg1} = parameters(filter.parameter);
        assert.equal(filter.type, 'MATCH_REGEX');
        assert.equal(arg0, '{{_event}}');
        const regex = new RegExp(arg1);
        for (const event of ecommerceEvents) {
            assert.ok(regex.test(event), `expected to match ${event}`);
            assert.ok(!regex.test(`pre_${event}`), `unexpected match for pre_${event}`);
            assert.ok(!regex.test(`${event}_extra`), `unexpected match for ${event}_extra`);
        }
        for (const event of ['gtm.js', 'login', 'logout', 'sign_up', 'add_to_wishlist', 'view_search_result', 'refund']) {
            assert.ok(!regex.test(event), `unexpected match for ${event}`);
        }
        assert.equal(arg1, `^(?:${ecommerceEvents.join('|')})$`);
        assert.ok(standardInstructions.includes('`' + arg1 + '`'), 'manual trigger regex must match the export');
    });

    test(`${file} maps ecommerce fields and resolves its references`, () => {
        const settings = parameters(tag.parameter);
        assert.equal(tag.type, 'gaawe');
        assert.equal(settings.measurementIdOverride, 'MEASUREMENT_ID');
        assert.equal(settings.eventName, '{{Event}}');
        assert.equal(settings.sendEcommerceData, 'true');
        assert.equal(settings.getEcommerceDataFrom, 'dataLayer');
        assert.deepEqual(
            Object.fromEntries(settings.eventParameters.map(entry => {
                const {name, value} = parameters(entry.map);
                return [name, value];
            })),
            Object.fromEntries(Object.entries(fields).map(([field, variable]) => [field, `{{${variable}}}`])),
        );
        const variables = new Map(container.variable.map(variable => [variable.name, variable]));
        assert.equal(variables.size, container.variable.length);
        const names = new Set([...variables.keys(), ...container.builtInVariable.map(variable => variable.name), '_event']);
        for (const [, name] of raw.matchAll(/\{\{\s*([^{}]+?)\s*\}\}/g)) {
            assert.ok(names.has(name), `undefined GTM variable ${name}`);
        }
        for (const [field, label] of Object.entries(fields)) {
            const variable = variables.get(label);
            assert.ok(variable, `undefined ecommerce field ${label}`);
            if (field === 'items') {
                assert.equal(variable.type, 'jsm');
                const {javascript} = parameters(variable.parameter);
                const getItems = new Function('ecommerce', `return (${javascript.replace('{{Ecommerce}}', 'ecommerce')})();`);
                const items = [{item_id: 'example-sku'}];
                assert.equal(getItems({items}), items);
                assert.equal(getItems(null), undefined);
            } else {
                assert.equal(variable.type, 'v');
                const settings = parameters(variable.parameter);
                assert.equal(settings.name, `ecommerce.${field}`);
                assert.equal(settings.dataLayerVersion, '2');
            }
        }
        assert.equal(variables.get('Ecommerce').type, 'v');
        const ecommerce = parameters(variables.get('Ecommerce').parameter);
        assert.equal(ecommerce.name, 'ecommerce');
        assert.equal(ecommerce.dataLayerVersion, '1');
    });

    test(`${file} documents every import placeholder`, () => {
        const placeholders = new Set(raw.match(/\b(?:ACCOUNT_ID|CONTAINER_ID|CONTAINER_NAME|GTM_PUBLIC_ID|MEASUREMENT_ID)\b/g));
        for (const placeholder of placeholders) {
            assert.ok(instructions.includes('`' + placeholder + '` should be replaced'), `missing instructions for ${placeholder}`);
        }
    });
}
