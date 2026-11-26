/**
 * Dashboard Stats AJAX Updater
 * Periodically refreshes dashboard statistics without page reload
 */

const STATS_CONFIG = {
    REFRESH_INTERVAL: 30000, // 30 seconds
    ENABLED: true,
    DEBUG: false
};

function updateDashboardStats() {
    if (!STATS_CONFIG.ENABLED) return;

    if (STATS_CONFIG.DEBUG) console.log('🔄 Fetching dashboard stats via AJAX...');

    axios.get('/dashboard/stats-api')
        .then(response => {
            if (response.data.success) {
                const data = response.data.data;

                // Map card titles to data keys
                const cardMap = {
                    'Total Menus': data.total_menus,
                    'Dynamic Tables': data.total_tables,
                    'API Requests': data.api_requests,
                    'DB Backups': data.db_backups,
                    'Total Users': data.total_users
                };

                // Find and update card values
                document.querySelectorAll('.card').forEach(card => {
                    const titleEl = card.querySelector('.card-title');
                    const valueEl = card.querySelector('.card-value');

                    if (titleEl && valueEl) {
                        const title = titleEl.textContent.trim();
                        if (cardMap.hasOwnProperty(title)) {
                            // Only update if value changed to avoid jarring effect
                            const newValue = cardMap[title].toLocaleString();
                            if (valueEl.textContent.trim() !== newValue) {
                                valueEl.classList.add('value-updating');
                                setTimeout(() => {
                                    valueEl.textContent = newValue;
                                    valueEl.classList.remove('value-updating');
                                }, 300);
                            }
                        }
                    }
                });
            }
        })
        .catch(error => {
            console.error('❌ Error fetching dashboard stats:', error);
        });
}

// Initial update and interval setup
document.addEventListener('DOMContentLoaded', () => {
    // Only run on dashboard home
    if (document.querySelector('.section-summary') && document.querySelector('.card-value')) {
        // Set interval for periodic updates
        setInterval(updateDashboardStats, STATS_CONFIG.REFRESH_INTERVAL);

        if (STATS_CONFIG.DEBUG) console.log('✅ Stats updater initialized');
    }
});
