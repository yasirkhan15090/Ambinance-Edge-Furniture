/**
 * Notification System
 * Shows toast notifications with icons and actions
 */

const Notification = {
    container: null,
    notifications: [],

    init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'notification-container';
            this.container.className = 'fixed top-4 right-4 z-[9998] flex flex-col gap-3';
            document.body.appendChild(this.container);
        }
    },

    show(options) {
        this.init();

        const {
            message = 'Notification',
            type = 'info', // success, error, info, warning
            icon = null,
            duration = 3000,
            action = null
        } = options;

        // Create notification element
        const notification = document.createElement('div');
        const id = 'notif-' + Date.now();
        notification.id = id;
        notification.className = `notification ${type} show`;

        // Icon mapping
        const icons = {
            success: 'check-circle',
            error: 'alert-circle',
            info: 'info',
            warning: 'alert-triangle'
        };

        const iconName = icon || icons[type] || 'info';

        notification.innerHTML = `
            <i data-lucide="${iconName}" class="w-5 h-5 flex-shrink-0"></i>
            <span class="flex-1 text-sm font-medium text-charcoal">${message}</span>
            ${action ? `<a href="${action.href}" class="text-xs font-bold text-bronze hover:underline">${action.text}</a>` : ''}
            <button onclick="Notification.hide('${id}')" class="text-charcoal/40 hover:text-charcoal transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        `;

        this.container.appendChild(notification);
        this.notifications.push(id);

        // Re-initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Auto-hide after duration
        if (duration > 0) {
            setTimeout(() => this.hide(id), duration);
        }

        return id;
    },

    hide(id) {
        const notification = document.getElementById(id);
        if (notification) {
            notification.classList.remove('show');
            setTimeout(() => {
                notification.remove();
                this.notifications = this.notifications.filter(n => n !== id);
            }, 300);
        }
    },

    success(message, options = {}) {
        return this.show({ ...options, message, type: 'success' });
    },

    error(message, options = {}) {
        return this.show({ ...options, message, type: 'error' });
    },

    info(message, options = {}) {
        return this.show({ ...options, message, type: 'info' });
    },

    warning(message, options = {}) {
        return this.show({ ...options, message, type: 'warning' });
    }
};

// Make available globally
window.Notification = Notification;

// Backward compatibility with existing showNotification function
window.showNotification = function (message, type = 'success') {
    if (typeof message === 'object') {
        Notification.show(message);
    } else {
        Notification.show({ message, type });
    }
};
