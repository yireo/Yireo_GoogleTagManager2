define(['yireoGoogleTagManagerLogger'], function (logger) {
    const pushedOccurrences = new WeakSet();

    return function (eventData, message) {
        window.YIREO_GOOGLETAGMANAGER2_PAST_EVENTS = window.YIREO_GOOGLETAGMANAGER2_PAST_EVENTS || [];

        const metaData = Object.assign({}, eventData.meta);

        const cleanEventData = Object.assign({}, eventData);
        if (cleanEventData.meta) {
            delete cleanEventData.meta;
        }

        if (cleanEventData.length === 0) {
            return;
        }

        if (metaData && metaData.allowed_pages && metaData.allowed_pages.length > 0
            && false === metaData.allowed_pages.some(page => window.location.pathname.includes(page))) {
            logger('Warning: Skipping event, not in allowed pages', window.location.pathname, eventData);
            return;
        }

        const occurrence = cleanEventData.event === 'select_item' && typeof metaData.occurrence === 'object'
            ? metaData.occurrence
            : null;
        const cartActionId = cleanEventData.event === 'add_to_cart' && typeof metaData.cart_action_id === 'string'
            ? metaData.cart_action_id
            : '';
        const eventHash = occurrence ? null : cartActionId
            ? 'add_to_cart:' + cartActionId
            : btoa(encodeURIComponent(JSON.stringify(cleanEventData, (key, value) => key === 'index' ? undefined : (value === null ? '' : value))));
        if (occurrence ? pushedOccurrences.has(occurrence) : window.YIREO_GOOGLETAGMANAGER2_PAST_EVENTS.includes(eventHash)) {
            logger('Warning: Event already triggered', eventData);
            return;
        }

        if (!message) {
            message = 'push (unknown) [unknown]';
        }

        logger(message, eventData);
        window.dataLayer = window.dataLayer || [];

        if (cleanEventData.ecommerce) {
            window.dataLayer.push({ecommerce: null});
        }

        window.dataLayer.push(cleanEventData);
        if (occurrence) {
            pushedOccurrences.add(occurrence);
        } else {
            window.YIREO_GOOGLETAGMANAGER2_PAST_EVENTS.push(eventHash);
        }
    };
});
