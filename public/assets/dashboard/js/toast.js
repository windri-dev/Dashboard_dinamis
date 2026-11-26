/**
 * Global Toast Notification System
 * Lightweight, accessible, and theme-compatible
 */
class Toast {
    static init() {
        if (document.getElementById('toast-container')) return;

        const container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        `;
        document.body.appendChild(container);

        // Add base styles
        const styles = document.createElement('style');
        styles.textContent = `
            .toast-notification {
                min-width: 300px;
                padding: 15px 20px;
                border-radius: 8px;
                background: white;
                color: #333;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 12px;
                animation: toast-in 0.3s ease-out forwards;
                opacity: 0;
                border-left: 5px solid #ccc;
            }
            .toast-notification.success { border-left-color: #28a745; }
            .toast-notification.error { border-left-color: #dc3545; }
            .toast-notification.warning { border-left-color: #ffc107; }
            .toast-notification.info { border-left-color: #17a2b8; }
            
            @keyframes toast-in {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes toast-out {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(styles);
    }

    static show(message, type = 'info', duration = 5000) {
        this.init();
        const container = document.getElementById('toast-container');

        const toast = document.createElement('div');
        toast.className = `toast-notification ${type}`;

        const icon = this.getIcon(type);
        toast.innerHTML = `
            <i class="${icon}"></i>
            <div style="flex: 1">${message}</div>
            <i class="fas fa-times" style="cursor: pointer; opacity: 0.5" onclick="this.parentElement.remove()"></i>
        `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'toast-out 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    static getIcon(type) {
        switch (type) {
            case 'success': return 'fas fa-check-circle';
            case 'error': return 'fas fa-exclamation-circle';
            case 'warning': return 'fas fa-exclamation-triangle';
            default: return 'fas fa-info-circle';
        }
    }

    static success(msg) { this.show(msg, 'success'); }
    static error(msg) { this.show(msg, 'error'); }
    static warning(msg) { this.show(msg, 'warning'); }
    static info(msg) { this.show(msg, 'info'); }
}

// Global exposure
window.Toast = Toast;
window.showToast = (msg, type) => Toast.show(msg, type);
