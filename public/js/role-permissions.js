/**
 * Role Permission Management System v2
 * Handles multi-level select all, bidirectional synchronization of checkboxes,
 * and form submission loading states.
 */

(function () {
    'use strict';

    function initRolePermissions() {
        const selectAllPermissions = document.getElementById('select_all_permissions');
        const permissionTable = document.querySelector('.permission-table');
        const roleForm = document.getElementById('roleForm');
        const submitBtn = document.getElementById('submitBtn');

        if (!permissionTable) return;

        // --- Core Functions ---

        const getCheckboxes = (selector) => {
            return Array.from(document.querySelectorAll(selector));
        };

        const updateMasterStatus = () => {
            if (!selectAllPermissions) return;
            const allCheckboxes = getCheckboxes('.permission-checkbox');
            if (allCheckboxes.length === 0) return;

            const allChecked = allCheckboxes.every(cb => cb.checked);
            selectAllPermissions.checked = allChecked;
        };

        const updateGroupStatus = (type, id) => {
            if (!id || id === "0") return;

            let selector, masterSelector;
            if (type === 'action') {
                selector = `.permission-checkbox[data-action="${id}"]`;
                masterSelector = `#select_all_action_${id}`;
            } else if (type === 'menu') {
                selector = `.permission-checkbox[data-menu="${id}"]`;
                masterSelector = `.select-menu-all[data-menu="${id}"]`;
            } else if (type === 'item') {
                selector = `.permission-checkbox[data-menu-item="${id}"]`;
                masterSelector = `.select-item-all[data-menu-item="${id}"]`;
            }

            const checkboxes = getCheckboxes(selector);
            const master = document.querySelector(masterSelector);

            if (checkboxes.length > 0 && master) {
                master.checked = checkboxes.every(cb => cb.checked);
            }
        };

        const updateAllGroupStatuses = () => {
            const all = getCheckboxes('.permission-checkbox');

            // Get unique IDs
            const actionIds = [...new Set(all.map(cb => cb.getAttribute('data-action')).filter(Boolean))];
            const menuIds = [...new Set(all.map(cb => cb.getAttribute('data-menu')).filter(id => id && id !== "0"))];
            const itemIds = [...new Set(all.map(cb => cb.getAttribute('data-menu-item')).filter(id => id && id !== "0"))];

            actionIds.forEach(id => updateGroupStatus('action', id));
            menuIds.forEach(id => updateGroupStatus('menu', id));
            itemIds.forEach(id => updateGroupStatus('item', id));

            updateMasterStatus();
        };

        // --- Event Listeners ---

        // Master Select All
        if (selectAllPermissions) {
            selectAllPermissions.addEventListener('change', function () {
                const isChecked = this.checked;
                getCheckboxes('.permission-checkbox').forEach(cb => cb.checked = isChecked);

                // Also update group master checkboxes
                getCheckboxes('.select-all-action, .select-menu-all, .select-item-all')
                    .forEach(cb => cb.checked = isChecked);

                if (isChecked) {
                    alert('Perhatian: Mengaktifkan semua izin akan memberikan akses penuh ke seluruh sistem!');
                }
            });
        }

        // Table Delegation for all other checkboxes
        permissionTable.addEventListener('change', function (e) {
            const target = e.target;

            // Individual checkbox change
            if (target.classList.contains('permission-checkbox')) {
                updateGroupStatus('action', target.getAttribute('data-action'));
                updateGroupStatus('menu', target.getAttribute('data-menu'));
                updateGroupStatus('item', target.getAttribute('data-menu-item'));
                updateMasterStatus();
            }

            // Action Group change
            if (target.classList.contains('select-all-action')) {
                const id = target.getAttribute('data-action');
                getCheckboxes(`.permission-checkbox[data-action="${id}"]`)
                    .forEach(cb => cb.checked = target.checked);
                updateAllGroupStatuses(); // Recalculate everything for consistency
            }

            // Menu Group change
            if (target.classList.contains('select-menu-all')) {
                const id = target.getAttribute('data-menu');
                getCheckboxes(`.permission-checkbox[data-menu="${id}"]`)
                    .forEach(cb => cb.checked = target.checked);
                updateAllGroupStatuses();
            }

            // Menu Item Group change
            if (target.classList.contains('select-item-all')) {
                const id = target.getAttribute('data-menu-item');
                getCheckboxes(`.permission-checkbox[data-menu-item="${id}"]`)
                    .forEach(cb => cb.checked = target.checked);
                updateAllGroupStatuses();
            }
        });

        // Form Loading State
        if (roleForm && submitBtn) {
            roleForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                const btnText = submitBtn.querySelector('.btn-text');
                const spinner = submitBtn.querySelector('.spinner-border');

                if (btnText) {
                    btnText.textContent = btnText.textContent.trim() === 'Simpan' ? 'Menyimpan...' : 'Memperbarui...';
                }
                if (spinner) spinner.classList.remove('d-none');
            });
        }

        // Initialize display
        updateAllGroupStatuses();
    }

    // Run on load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRolePermissions);
    } else {
        initRolePermissions();
    }
})();
