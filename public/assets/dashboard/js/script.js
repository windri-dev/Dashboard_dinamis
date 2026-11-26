// ============= CONSTANTS & CONFIG =============
const CONFIG = {
    ALERT_AUTO_CLOSE_DELAY: 4000,
    ALERT_ANIMATION_DURATION: 300,
    RESIZE_DEBOUNCE_DELAY: 150,
    DEBUG: true, // Enable debugging
    THEME_STORAGE_KEY: 'dashboard_theme'
};

// Test console log to ensure script loads
console.log('🚀 Script.js loaded at top level!');

const ALERT_ICONS = {
    success: 'fas fa-check-circle',
    error: 'fas fa-exclamation-circle',
    warning: 'fas fa-exclamation-triangle',
    info: 'fas fa-info-circle'
};

const THEME_CONFIG = {
    themes: [
        { id: 'default', name: 'Default', colors: ['#0E2954', '#1F6E8C', '#48d1cc'] },
        { id: 'ocean', name: 'Ocean', colors: ['#0F3460', '#16537e', '#4A90A4'] },
        { id: 'sunset', name: 'Sunset', colors: ['#FF6B35', '#F7931E', '#06FFA5'] },
        { id: 'forest', name: 'Forest', colors: ['#2D5016', '#3F6B23', '#90EE90'] },
        { id: 'purple', name: 'Purple', colors: ['#4C1D95', '#7C3AED', '#EC4899'] },
        { id: 'dark', name: 'Dark', colors: ['#1F2937', '#374151', '#3B82F6'] },
        { id: 'rose', name: 'Rose Gold', colors: ['#BE185D', '#EC4899', '#FBBF24'] }
    ]
};

// ============= UTILITY FUNCTIONS =============
function debugLog(...args) {
    if (CONFIG.DEBUG) {
        console.log(...args);
    }
}

function debounce(func, delay) {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => func.apply(this, args), delay);
    };
}

// ============= THEME SYSTEM =============
class ThemeManager {
    constructor() {
        this.currentTheme = this.loadTheme();
        this.initializeThemeSelector();
        // Apply theme on load WITHOUT notification
        this.applyTheme(this.currentTheme, false);
    }

    loadTheme() {
        return localStorage.getItem(CONFIG.THEME_STORAGE_KEY) || 'default';
    }

    saveTheme(theme) {
        localStorage.setItem(CONFIG.THEME_STORAGE_KEY, theme);
    }

    applyTheme(themeId, showNotification = true) {
        // Remove existing theme classes
        document.documentElement.removeAttribute('data-theme');

        // Apply new theme
        if (themeId !== 'default') {
            document.documentElement.setAttribute('data-theme', themeId);
        }

        this.currentTheme = themeId;
        this.updateActiveThemeOption();
        this.saveTheme(themeId);

        // Only show notification if explicitly requested (user action)
        if (showNotification) {
            this.showThemeChangeNotification(themeId);
        }
    }

    updateActiveThemeOption() {
        const themeOptions = document.querySelectorAll('.theme-option');
        themeOptions.forEach(option => {
            option.classList.remove('active');
            if (option.dataset.theme === this.currentTheme) {
                option.classList.add('active');
            }
        });
    }

    showThemeChangeNotification(themeId) {
        const themeName = THEME_CONFIG.themes.find(t => t.id === themeId)?.name || 'Default';

        // Create notification
        const notification = document.createElement('div');
        notification.className = 'theme-notification';
        notification.innerHTML = `
            <i class="fas fa-palette"></i>
            <span>Tema diubah ke: ${themeName}</span>
        `;

        // Add to page
        document.body.appendChild(notification);

        // Animate in
        setTimeout(() => notification.classList.add('show'), 100);

        // Remove after delay
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => document.body.removeChild(notification), 300);
        }, 2000);
    }

    initializeThemeSelector() {
        const themeToggle = document.getElementById('themeToggle');
        const themeDropdown = document.getElementById('themeDropdown');
        const themeOptions = document.querySelectorAll('.theme-option');

        if (themeToggle && themeDropdown) {
            // Toggle dropdown
            themeToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                themeDropdown.classList.toggle('show');
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!themeToggle.contains(e.target) && !themeDropdown.contains(e.target)) {
                    themeDropdown.classList.remove('show');
                }
            });

            // Theme option selection
            themeOptions.forEach(option => {
                option.addEventListener('click', () => {
                    const themeId = option.dataset.theme;
                    this.applyTheme(themeId);
                    themeDropdown.classList.remove('show');
                });
            });
        }
    }
}

// ============= MAIN DASHBOARD INITIALIZATION =============
document.addEventListener('DOMContentLoaded', function () {

    console.log('🚀 Dashboard JavaScript loaded successfully!');

    // ===== INITIALIZE THEME MANAGER =====
    const themeManager = new ThemeManager();

    // ===== PROFILE DROPDOWN & 2FA MODAL =====
    const profileBtn = document.getElementById('userProfileBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const profileOverlay = document.getElementById('profileModalOverlay');
    const open2FAModalBtn = document.getElementById('open2FAModal');
    const twoFAModal = document.getElementById('twoFAModal');
    const close2FAModalBtn = document.getElementById('close2FAModal');
    const twoFAModalBody = document.getElementById('twoFAModalBody');

    if (profileBtn && profileDropdown && profileOverlay) {
        // Toggle Profile Dropdown
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            profileDropdown.classList.toggle('show');
            console.log('📱 Profile dropdown toggled');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (!profileBtn.contains(e.target)) {
                profileDropdown.classList.remove('show');
            }
        });

        // Open 2FA Modal
        if (open2FAModalBtn && twoFAModal) {
            open2FAModalBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                // Close dropdown
                profileDropdown.classList.remove('show');

                // Show 2FA modal & overlay
                twoFAModal.style.display = 'block';
                profileOverlay.classList.add('show');
                setTimeout(() => twoFAModal.classList.add('show'), 10);

                load2FAStatus();
            });
        }

        // Close 2FA Modal
        const closeTwoFAModal = () => {
            twoFAModal.classList.remove('show');
            setTimeout(() => {
                twoFAModal.style.display = 'none';
                profileOverlay.classList.remove('show');
            }, 300);
            console.log('📱 2FA modal closed');
        };

        if (close2FAModalBtn) {
            close2FAModalBtn.addEventListener('click', closeTwoFAModal);
        }

        profileOverlay.addEventListener('click', closeTwoFAModal);

        // Close on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeTwoFAModal();
                profileDropdown.classList.remove('show');
            }
        });

        // Function to load 2FA status (reused from previous implementation)
        async function load2FAStatus() {
            twoFAModalBody.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--color-primary);"></i>
                    <p style="margin-top: 10px; color: #666;">Memuat data keamanan...</p>
                </div>
            `;

            try {
                const response = await fetch('/2fa/status');
                const data = await response.json();
                render2FAModal(data);
            } catch (error) {
                twoFAModalBody.innerHTML = `<p style="color: red; text-align: center;">Gagal memuat data. Silakan coba lagi.</p>`;
            }
        }

        function render2FAModal(data) {
            if (data.enabled) {
                twoFAModalBody.innerHTML = `
                    <div style="text-align: center;">
                        <div style="background: #f0fdf4; color: #166534; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                            <i class="fas fa-check-double fa-2x mb-2"></i>
                            <p style="margin: 0; font-weight: 600;">2FA Aktif</p>
                            <p style="margin: 0; font-size: 0.85rem; color: #16a34a;">Akun Anda terlindungi dengan keamanan ganda.</p>
                        </div>
                        <form id="disable2faForm">
                            <input type="text" name="code" placeholder="000000" maxlength="6" required 
                                   style="text-align: center; font-size: 1.5rem; letter-spacing: 5px; width: 100%; height: 50px; border-radius: 10px; border: 2px solid #e2e8f0; margin-bottom: 15px;">
                            <button type="submit" class="btn btn-danger" style="width: 100%; padding: 12px; border-radius: 10px; font-weight: 600;">
                                Nonaktifkan 2FA
                            </button>
                        </form>
                    </div>
                `;
                setupDisableForm();
            } else {
                twoFAModalBody.innerHTML = `
                    <div style="text-align: center;">
                        <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 15px;">Scan QR Code dengan Google Authenticator:</p>
                        <div style="background: white; padding: 10px; display: inline-block; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
                            ${data.qrCodeSvg}
                        </div>
                        <p style="font-size: 0.75rem; color: #94a3b8;">Atau masuk manual: <code>${data.secret}</code></p>
                        <form id="enable2faForm">
                            <input type="text" name="code" placeholder="000000" maxlength="6" required 
                                   style="text-align: center; font-size: 1.5rem; letter-spacing: 5px; width: 100%; height: 50px; border-radius: 10px; border: 2px solid #e2e8f0; margin-top: 15px; margin-bottom: 15px;">
                            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; border-radius: 10px; font-weight: 600; background: #6366f1; border: none; color: white;">
                                Verifikasi & Aktifkan
                            </button>
                        </form>
                    </div>
                `;
                setupEnableForm();
            }
        }

        function setupEnableForm() {
            const form = document.getElementById('enable2faForm');
            if (!form) return;
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const code = form.querySelector('input').value;
                const response = await fetch('/2fa/enable', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ code })
                });
                if (response.ok) {
                    location.reload();
                } else {
                    const errorData = await response.json();
                    alert(errorData.error || 'Verifikasi gagal');
                }
            });
        }

        function setupDisableForm() {
            const form = document.getElementById('disable2faForm');
            if (!form) return;
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!confirm('Yakin ingin menonaktifkan 2FA?')) return;
                const code = form.querySelector('input').value;
                const response = await fetch('/2fa/disable', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ code })
                });
                if (response.ok) {
                    location.reload();
                } else {
                    alert('Gagal menonaktifkan 2FA');
                }
            });
        }
    }

    // ===== SIDEBAR TOGGLE =====
    const toggleSidebarBtn = document.querySelector('.toggle-sidebar');
    const container = document.querySelector('.container');
    const overlay = document.querySelector('.overlay');
    const sidebar = document.querySelector('.sidebar');

    if (toggleSidebarBtn) {
        toggleSidebarBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (window.innerWidth <= 768) {
                if (sidebar) sidebar.classList.toggle('show');
                if (overlay) overlay.classList.toggle('show');
            } else {
                if (container) container.classList.toggle('sidebar-collapsed');
            }
            console.log('📱 Sidebar toggled');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function (e) {
            e.stopPropagation();
            if (sidebar) sidebar.classList.remove('show');
            overlay.classList.remove('show');
            console.log('📱 Overlay clicked');
        });
    }

    // ===== SIDEBAR DROPDOWN FUNCTIONS =====
    const closeAllDropdowns = (exceptDropdown = null) => {
        const allDropdowns = document.querySelectorAll('.sidebar .dropdown');
        console.log('🔄 Closing all dropdowns, found:', allDropdowns.length);

        allDropdowns.forEach(dropdown => {
            if (dropdown !== exceptDropdown) {
                const dropdownContent = dropdown.querySelector('.dropdown-content');
                const dropdownIcon = dropdown.querySelector('.dropdown-icon');

                dropdown.classList.remove('active');
                if (dropdownIcon) {
                    dropdownIcon.classList.remove('rotate');
                }
                if (dropdownContent) {
                    dropdownContent.style.maxHeight = '0px';
                    console.log('📁 Closed dropdown content');
                }
            }
        });
    };

    // ===== SIDEBAR DROPDOWN MENU =====
    const dropdowns = document.querySelectorAll('.sidebar .dropdown');

    console.log('🔍 Found dropdowns:', dropdowns.length);

    dropdowns.forEach((dropdown, index) => {
        const dropdownHeader = dropdown.querySelector('.dropdown-header');
        const dropdownContent = dropdown.querySelector('.dropdown-content');
        const dropdownIcon = dropdown.querySelector('.dropdown-icon');

        console.log(`📂 Dropdown ${index + 1}:`, {
            header: !!dropdownHeader,
            content: !!dropdownContent,
            icon: !!dropdownIcon,
            menuText: dropdownHeader ? dropdownHeader.querySelector('.menu-text')?.textContent : 'No text'
        });

        if (dropdownHeader && dropdownContent) {
            dropdownHeader.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const isCurrentlyActive = dropdown.classList.contains('active');
                console.log(`🎯 Dropdown "${dropdownHeader.querySelector('.menu-text')?.textContent}" clicked. Currently active:`, isCurrentlyActive);

                if (isCurrentlyActive) {
                    // Close dropdown
                    dropdown.classList.remove('active');
                    if (dropdownIcon) {
                        dropdownIcon.classList.remove('rotate');
                    }
                    dropdownContent.style.maxHeight = '0px';
                    console.log('🔒 Dropdown closed');
                } else {
                    // Close all other dropdowns first
                    closeAllDropdowns(dropdown);

                    // Open this dropdown
                    dropdown.classList.add('active');
                    if (dropdownIcon) {
                        dropdownIcon.classList.add('rotate');
                    }

                    // Calculate the proper height
                    const scrollHeight = dropdownContent.scrollHeight;
                    dropdownContent.style.maxHeight = scrollHeight + 'px';
                    console.log(`🔓 Dropdown opened with height: ${scrollHeight}px`);
                }
            });

            console.log(`✅ Event listener attached to dropdown ${index + 1}`);
        } else {
            console.warn(`⚠️ Missing elements in dropdown ${index + 1}:`, {
                header: !!dropdownHeader,
                content: !!dropdownContent
            });
        }
    });

    // ===== MENU ITEMS HANDLER =====
    const menuItems = document.querySelectorAll('.sidebar .menu-item:not(.dropdown)');

    menuItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAllDropdowns();

            menuItems.forEach(menuItem => {
                menuItem.classList.remove('active');
            });

            this.classList.add('active');
            console.log('📌 Menu item activated:', this.querySelector('.menu-text')?.textContent || 'Unknown');
        });
    });

    // ===== SUB-MENU ITEMS HANDLER =====
    const subMenuItems = document.querySelectorAll('.sidebar .sub-menu-item');

    subMenuItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.stopPropagation();

            subMenuItems.forEach(subItem => {
                subItem.classList.remove('active');
            });

            this.classList.add('active');
            console.log('📎 Sub-menu item activated:', this.querySelector('.menu-text')?.textContent || 'Unknown');
        });
    });

    // ===== NOTIFICATION HANDLER =====
    const notificationBtn = document.querySelector('.notification');

    if (notificationBtn) {
        notificationBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            showAlert('info', 'Notifikasi', 'Anda memiliki 3 pemberitahuan baru');
        });
    }

    // ===== CHARTS SETUP =====
    initializeCharts();

    // ===== INITIALIZE ALERTS ===== ✅ TAMBAHAN PENTING
    initializeAlerts();

    // ===== RESPONSIVE HANDLER WITH DEBOUNCE =====
    const handleResize = debounce(function () {
        if (window.innerWidth <= 768) {
            if (container) {
                container.classList.remove('sidebar-collapsed');
            }
            if (sidebar && sidebar.classList.contains('show') && overlay) {
                overlay.classList.add('show');
            }
        } else {
            if (overlay) {
                overlay.classList.remove('show');
            }
        }
    }, CONFIG.RESIZE_DEBOUNCE_DELAY);

    window.addEventListener('resize', handleResize);

    // ===== GLOBAL CLICK HANDLER =====
    document.addEventListener('click', function (e) {
        const clickedElement = e.target;

        // Jangan close apa-apa jika click di dalam modal
        if (clickedElement.closest('.modal')) {
            return;
        }

        // Close navbar dropdown jika click di luar profile
        if (dropdownContentNavbar && !clickedElement.closest('.profile')) {
            dropdownContentNavbar.classList.remove('show');
        }

        // Close sidebar dropdown jika click di luar sidebar
        if (!clickedElement.closest('.sidebar')) {
            closeAllDropdowns();
        }
    });

    debugLog('Dashboard JavaScript initialized successfully');
});

// ============= CHARTS INITIALIZATION =============
function initializeCharts() {
    // Monthly Activity Chart
    const monthlyChartElement = document.getElementById('monthlyActivityChart');
    if (monthlyChartElement) {
        const activityChartCtx = monthlyChartElement.getContext('2d');
        new Chart(activityChartCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Aktivitas 2025',
                    data: [65, 59, 80, 81, 56, 55, 40, 45, 60, 70, 75, 80],
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    // User Distribution Chart
    const userChartElement = document.getElementById('userDistributionChart');
    if (userChartElement) {
        const userChartCtx = userChartElement.getContext('2d');
        new Chart(userChartCtx, {
            type: 'pie',
            data: {
                labels: ['Desktop', 'Mobile', 'Tablet'],
                datasets: [{
                    label: 'Distribusi Pengguna',
                    data: [45, 40, 15],
                    backgroundColor: [
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(255, 206, 86, 0.7)'
                    ],
                    borderColor: [
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 206, 86, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    // Hide chart placeholders
    const chartPlaceholders = document.querySelectorAll('.chart-placeholder');
    chartPlaceholders.forEach(placeholder => {
        placeholder.style.display = 'none';
    });
}

// ============= ALERT SYSTEM =============
function initializeAlerts() {
    const alerts = document.querySelectorAll('.modern-alert');
    debugLog('Found alerts:', alerts.length);

    alerts.forEach((alert, index) => {
        debugLog(`Initializing alert ${index}`);

        if (!alert.hasAttribute('data-initialized')) {
            setupAlertHandlers(alert);
            alert.setAttribute('data-initialized', 'true');

            alert._timerId = setTimeout(() => {
                debugLog(`Auto closing alert ${index}`);
                closeAlert(alert);
            }, CONFIG.ALERT_AUTO_CLOSE_DELAY);
        }
    });
}

function setupAlertHandlers(alert) {
    const closeBtn = alert.querySelector('[data-alert-close="true"]');
    if (closeBtn) {
        const handler = (e) => handleAlertClose(e, alert);
        closeBtn.addEventListener('click', handler);
        alert._closeHandler = handler;
    }
}

function handleAlertClose(e, alert) {
    e.preventDefault();
    e.stopPropagation();

    if (alert) {
        debugLog('Manual close triggered');
        closeAlert(alert);
    }
}

function closeAlert(alertElement) {
    // Validasi element
    if (!alertElement || !alertElement.classList) {
        debugLog('Invalid alert element');
        return;
    }

    // Cek apakah sudah dalam proses closing
    if (alertElement.dataset.isClosing === 'true') {
        debugLog('Alert already closing');
        return;
    }

    debugLog('Closing alert');

    // Tandai sebagai closing
    alertElement.dataset.isClosing = 'true';

    // Cancel timer jika ada
    if (alertElement._timerId) {
        clearTimeout(alertElement._timerId);
        delete alertElement._timerId;
    }

    // Remove event listener untuk mencegah memory leak
    const closeBtn = alertElement.querySelector('[data-alert-close="true"]');
    if (closeBtn && alertElement._closeHandler) {
        closeBtn.removeEventListener('click', alertElement._closeHandler);
        delete alertElement._closeHandler;
    }

    // Start closing animation
    alertElement.classList.add('closing');

    // Remove from DOM after animation
    setTimeout(() => {
        if (alertElement && alertElement.parentNode) {
            debugLog('Removing alert from DOM');
            alertElement.remove();
        }
    }, CONFIG.ALERT_ANIMATION_DURATION);
}

function showAlert(type, title, message) {
    const container = document.getElementById('alertContainer');
    if (!container) {
        console.error('Alert container not found');
        return;
    }

    debugLog(`Creating ${type} alert:`, title, message);

    const icon = ALERT_ICONS[type] || ALERT_ICONS.info;

    const alertHTML = `
        <div class="modern-alert alert-${type}" role="alert">
            <div class="alert-content">
                <div class="alert-icon">
                    <i class="${icon}"></i>
                </div>
                <div class="alert-text">
                    <strong>${title}</strong>
                    <p>${message}</p>
                </div>
                <button class="alert-close" data-alert-close="true" aria-label="Close alert">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="alert-progress"></div>
        </div>
    `;

    container.insertAdjacentHTML('beforeend', alertHTML);
    const newAlert = container.lastElementChild;

    // Setup handlers untuk alert baru
    setupAlertHandlers(newAlert);
    newAlert.setAttribute('data-initialized', 'true');

    // Auto close timer
    newAlert._timerId = setTimeout(() => {
        debugLog('Auto closing new alert');
        closeAlert(newAlert);
    }, CONFIG.ALERT_AUTO_CLOSE_DELAY);
}