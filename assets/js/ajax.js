/**
 * AgriAssist - AJAX Helper Foundation
 *
 * Lightweight Fetch API wrapper prepared for future asynchronous modules.
 */

'use strict';

const AgriAjax = {
    /**
     * Sends a JSON-oriented HTTP request and returns parsed JSON.
     *
     * @param {string} url
     * @param {RequestInit} options
     * @returns {Promise<any>}
     */
    async request(url, options = {}) {
        const defaultHeaders = {
            'X-Requested-With': 'XMLHttpRequest',
        };

        const config = {
            credentials: 'same-origin',
            ...options,
            headers: {
                ...defaultHeaders,
                ...(options.headers || {}),
            },
        };

        const response = await fetch(url, config);
        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }
        return response.json();
    },

    get(url) {
        return this.request(url, { method: 'GET' });
    },

    post(url, body) {
        const isFormData = body instanceof FormData;
        return this.request(url, {
            method: 'POST',
            headers: isFormData ? {} : { 'Content-Type': 'application/json' },
            body: isFormData ? body : JSON.stringify(body),
        });
    },
};
