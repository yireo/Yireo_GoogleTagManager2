define([
    'jquery',
    'yireoGoogleTagManagerPush'
], function($, pusher) {
    return function(config, element) {
        const productPath = config.productPath || '.product-items a.product';
        $(productPath).click(function(event) {
            const debugClicks = window['YIREO_GOOGLETAGMANAGER2_DEBUG_CLICKS'] || false;
            const parentId = $(this).closest('[id^=product-item-info_]').attr('id');
            const matches = parentId ? parentId.match(/^product-item-info_(\d+)$/) : null;
            if (!matches) {
                return;
            }

            const productId = matches[1];
            const productData = Object.assign({}, window['YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_' + productId]);
            productData.item_id = productData.item_id || productId;

            const eventData = {
                'event': 'select_item',
                'meta': {occurrence: event.originalEvent || event},
                'ecommerce': {
                    'items': [productData]
                }
            }

            pusher(eventData, 'push (page event "select_item") [clicks.js]');

            if (debugClicks && confirm("Press to continue with redirect") === false) {
                event.preventDefault();
            }
        });
    }
});
