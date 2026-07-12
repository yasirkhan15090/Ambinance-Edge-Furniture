/**
 * Loading Overlay Utility
 * Shows/hides loading spinner with optional message
 */

const LoadingOverlay = {
    overlay: null,

    show(message = 'Loading...') {
        // Remove existing overlay if any
        this.hide();

        // Create overlay
        this.overlay = document.createElement('div');
        this.overlay.id = 'loading-overlay';
        this.overlay.className = 'fixed inset-0 bg-black/50 z-[9999] flex items-center justify-center';
        this.overlay.innerHTML = `
            <div class="bg-white rounded-2xl p-8 shadow-2xl max-w-sm mx-4">
                <div class="spinner mx-auto mb-4"></div>
                <p class="text-charcoal font-medium text-center">${message}</p>
            </div>
        `;

        document.body.appendChild(this.overlay);

        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    },

    hide() {
        if (this.overlay) {
            this.overlay.remove();
            this.overlay = null;
        }

        // Restore body scroll
        document.body.style.overflow = '';
    },

    updateMessage(message) {
        if (this.overlay) {
            const messageEl = this.overlay.querySelector('p');
            if (messageEl) {
                messageEl.textContent = message;
            }
        }
    }
};

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LoadingOverlay;
}

// Make available globally
window.LoadingOverlay = LoadingOverlay;
