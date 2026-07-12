/**
 * API Utility
 * Handles all API requests with proper error handling
 */

const API = {
    /**
     * Make an API request
     * @param {string} url - API endpoint
     * @param {object} options - Fetch options
     * @returns {Promise} Response data
     */
    async request(url, options = {}) {
        const defaultOptions = {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        const config = { ...defaultOptions, ...options };

        try {
            const response = await fetch(url, config);

            // Check if response is OK
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            // Parse JSON
            const data = await response.json();

            // Check if API returned success
            if (data.success === false) {
                throw new Error(data.message || 'Request failed');
            }

            return data;

        } catch (error) {
            console.error('API Error:', error);

            // Log to error tracking if available
            if (window.Sentry) {
                Sentry.captureException(error);
            }

            throw error;
        }
    },

    /**
     * GET request
     */
    async get(url, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const fullUrl = queryString ? `${url}?${queryString}` : url;

        return this.request(fullUrl, {
            method: 'GET'
        });
    },

    /**
     * POST request
     */
    async post(url, data = {}) {
        const formData = new FormData();

        Object.keys(data).forEach(key => {
            formData.append(key, data[key]);
        });

        return this.request(url, {
            method: 'POST',
            body: formData
        });
    },

    /**
     * POST with JSON body
     */
    async postJSON(url, data = {}) {
        return this.request(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        });
    }
};

// Make available globally
window.API = API;
