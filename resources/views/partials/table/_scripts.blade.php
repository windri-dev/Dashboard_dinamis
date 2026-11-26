<script>
    // ===============================================
    //           CUSTOM MODAL JAVASCRIPT
    // ===============================================

    document.addEventListener('DOMContentLoaded', function() {
        initializeAlerts();
        initializeFormValidation();
        handleServerValidationErrors();
    });

    // ============= MODAL FUNCTIONS =============

    function openAddModal() {
        const modal = document.getElementById('addDataModal');
        const form = document.getElementById('addDataForm');
        
        if (modal && form) {
            form.reset();
            clearValidationErrors();
            
            const submitBtn = document.getElementById('addSubmitBtn');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Simpan Data';
            }
            
            showModal(modal);
        }
    }

    function closeAddModal() {
        const modal = document.getElementById('addDataModal');
        if (modal) {
            hideModal(modal);
        }
    }

    function openEditModal(id, data) {
        sessionStorage.setItem('lastEditData', JSON.stringify({id: id, ...data}));
        
        const modal = document.getElementById('editDataModal');
        const form = document.getElementById('editForm');
        
        if (!modal || !form) {
            console.error('Edit modal or form not found!');
            return;
        }
        
        // Update form action URL
        const baseUrl = "{{ route('dashboard.table.update', [$dynamicTable->id, 0]) }}".replace('/0', '');
        form.action = `${baseUrl}/${id}`;
        
        form.reset();
        clearValidationErrors();
        
        const submitBtn = document.getElementById('editSubmitBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Update Data';
        }
        
        // Fill form fields with data
        Object.keys(data).forEach(key => {
            if (['id', 'created_at', 'updated_at'].includes(key)) return;
            
            const field = document.getElementById('edit_' + key);
            if (field) {
                if (field.type === 'checkbox') {
                    field.checked = data[key] ? true : false;
                } else if (field.tagName === 'SELECT') {
                    field.value = data[key] ?? '';
                } else if (field.type === 'datetime-local') {
                    if (data[key]) {
                        try {
                            const d = new Date(data[key]);
                            const y = d.getFullYear();
                            const m = String(d.getMonth() + 1).padStart(2, '0');
                            const day = String(d.getDate()).padStart(2, '0');
                            const h = String(d.getHours()).padStart(2, '0');
                            const min = String(d.getMinutes()).padStart(2, '0');
                            field.value = `${y}-${m}-${day}T${h}:${min}`;
                        } catch (e) {
                            field.value = '';
                        }
                    } else {
                        field.value = '';
                    }
                } else if (field.type === 'date') {
                    if (data[key]) {
                        field.value = data[key].split(' ')[0];
                    } else {
                        field.value = '';
                    }
                } else {
                    field.value = data[key] ?? '';
                }
            }
        });
        
        showModal(modal);
    }

    function closeEditModal() {
        const modal = document.getElementById('editDataModal');
        if (modal) {
            hideModal(modal);
        }
    }

    function openGenerateModal() {
        const modal = document.getElementById('generateDataModal');
        if (modal) {
            showModal(modal);
            const recordCountInput = document.getElementById('record_count');
            if (recordCountInput) {
                setTimeout(() => recordCountInput.focus(), 100);
            }
        }
    }

    function closeGenerateModal() {
        const modal = document.getElementById('generateDataModal');
        if (modal) {
            hideModal(modal);
        }
    }

    // ============= MODAL UTILITY FUNCTIONS =============

    function showModal(modal) {
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        modal.style.display = 'block';
        modal.offsetHeight; // force reflow
        modal.classList.add('show');
        
        const firstInput = modal.querySelector('input, select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 300);
        }
    }

    function hideModal(modal) {
        modal.classList.add('closing');
        modal.classList.remove('show');
        
        setTimeout(() => {
            modal.style.display = 'none';
            modal.classList.remove('closing');
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
        }, 300);
    }

    // ============= FORM VALIDATION =============

    function initializeFormValidation() {
        const addForm = document.getElementById('addDataForm');
        if (addForm) {
            addForm.addEventListener('submit', function(e) {
                const submitBtn = document.getElementById('addSubmitBtn');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
                    sessionStorage.setItem('lastModalType', 'add');
                }
            });
        }
        
        const editForm = document.getElementById('editForm');
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                const submitBtn = document.getElementById('editSubmitBtn');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupdate...';
                    sessionStorage.setItem('lastModalType', 'edit');
                }
            });
        }
        
        const inputs = document.querySelectorAll('.custom-input, .custom-select, .custom-textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', validateField);
            input.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    validateField.call(this);
                }
            });
        });
    }

    function validateField() {
        const field = this;
        const isRequired = field.hasAttribute('required') || field.classList.contains('required');
        const value = field.value.trim();
        
        field.classList.remove('error');
        const existingError = field.parentNode.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        if (isRequired && !value) {
            showFieldError(field, 'Field ini wajib diisi');
            return false;
        }
        
        if (field.type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                showFieldError(field, 'Format email tidak valid');
                return false;
            }
        }
        
        if (field.type === 'number' && value && isNaN(value)) {
            showFieldError(field, 'Harus berupa angka');
            return false;
        }
        
        return true;
    }

    function showFieldError(field, message) {
        field.classList.add('error');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }

    function clearValidationErrors() {
        document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
        document.querySelectorAll('.error-message').forEach(el => el.remove());
    }

    // ============= SERVER VALIDATION HANDLER =============
    function handleServerValidationErrors() {
        @if($errors->any())
            const modalType = sessionStorage.getItem('lastModalType');
            if (modalType === 'add') {
                setTimeout(() => openAddModal(), 100);
            } else if (modalType === 'edit') {
                setTimeout(() => {
                    const editData = sessionStorage.getItem('lastEditData');
                    if (editData) {
                        const data = JSON.parse(editData);
                        openEditModal(data.id, data);
                    }
                }, 100);
            }
            sessionStorage.removeItem('lastModalType');
            sessionStorage.removeItem('lastEditData');
        @endif
    }

    // ============= IMAGE MODAL =============
    function showImageModal(imageSrc, title) {
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        const modalLabel = document.getElementById('imageModalLabel');
        
        if (modalImg) modalImg.src = imageSrc;
        if (modalLabel) modalLabel.textContent = title || 'Image Preview';
        
        if (modal) {
            showModal(modal);
        }
    }

    function closeImageModal() {
        const modal = document.getElementById('imageModal');
        if (modal) {
            hideModal(modal);
        }
    }

    // ============= CHECKBOX LOGIC =============
    document.addEventListener('DOMContentLoaded', function() {
        const selectAllCheckbox = document.getElementById('selectAll');
        const bulkActions = document.getElementById('bulkActions');
        
        if (selectAllCheckbox && bulkActions) {
            selectAllCheckbox.addEventListener('change', function() {
                const rowCheckboxes = document.querySelectorAll('.row-checkbox');
                rowCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                    toggleRowHighlight(checkbox);
                });
                toggleBulkActions();
            });

            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('row-checkbox')) {
                    toggleRowHighlight(e.target);
                    updateSelectAllState();
                    toggleBulkActions();
                }
            });
        }
    });

    function toggleRowHighlight(checkbox) {
        const row = checkbox.closest('tr');
        if (row) {
            if (checkbox.checked) row.classList.add('selected');
            else row.classList.remove('selected');
        }
    }

    function updateSelectAllState() {
        const selectAllCheckbox = document.getElementById('selectAll');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkedBoxes.length === rowCheckboxes.length && rowCheckboxes.length > 0;
        }
    }

    function toggleBulkActions() {
        const bulkActions = document.getElementById('bulkActions');
        const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
        if (bulkActions) {
            bulkActions.style.display = checkedBoxes.length > 0 ? 'block' : 'none';
        }
    }

    // ============= BULK ACTIONS =============
    function bulkDelete() {
        const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
        const ids = Array.from(checkedBoxes).map(cb => cb.value);
        
        if (ids.length === 0) {
            alert('Pilih minimal satu data untuk dihapus');
            return;
        }

        if (confirm(`Yakin ingin menghapus ${ids.length} data terpilih?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("dashboard.table.bulk-delete", $dynamicTable->id) }}';
            
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            ids.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    }

    function bulkDownload() {
        const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
        const ids = Array.from(checkedBoxes).map(cb => cb.value);
        
        if (ids.length === 0) {
            alert('Pilih minimal satu data untuk didownload');
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("dashboard.table.bulk-download", $dynamicTable->id) }}';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        form.appendChild(csrfToken);
        
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            form.appendChild(input);
        });
        
        document.body.appendChild(form);
        form.submit();
    }

    function clearSelection() {
        document.querySelectorAll('.row-checkbox:checked').forEach(checkbox => {
            checkbox.checked = false;
            const row = checkbox.closest('tr');
            if (row) row.classList.remove('selected');
        });
        const selectAll = document.getElementById('selectAll');
        if (selectAll) selectAll.checked = false;
        const bulkActions = document.getElementById('bulkActions');
        if (bulkActions) bulkActions.style.display = 'none';
    }

    // ============= ALERTS =============
    function initializeAlerts() {
        const alerts = document.querySelectorAll('.modern-alert');
        alerts.forEach(alert => {
            const progress = alert.querySelector('.alert-progress');
            if (progress) {
                progress.style.animation = 'progressBar 5s linear forwards';
            }
            
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100%)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
        
        document.querySelectorAll('[data-alert-close]').forEach(button => {
            button.addEventListener('click', function() {
                const alert = this.closest('.modern-alert');
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100%)';
                setTimeout(() => alert.remove(), 300);
            });
        });
    }

    // ============= SEARCH & FILTER =============
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const dateFromInput = document.getElementById('dateFromInput');
        const dateToInput = document.getElementById('dateToInput');
        const searchForm = document.getElementById('searchForm');
        let searchTimeout;

        if (searchInput && searchForm) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => searchForm.submit(), 500);
            });
        }

        if ((dateFromInput || dateToInput) && searchForm) {
            const triggerSubmit = () => searchForm.submit();
            if (dateFromInput) dateFromInput.addEventListener('change', triggerSubmit);
            if (dateToInput) dateToInput.addEventListener('change', triggerSubmit);
        }
    });

    // ============= AUTO REFRESH (TOGEL ONLY) =============
    @if(stripos($dynamicTable->name, 'togel') !== false || stripos($dynamicTable->table_name, 'togel') !== false)
    document.addEventListener('DOMContentLoaded', function() {
        let autoRefreshInterval;
        
        function startAutoRefresh() {
            autoRefreshInterval = setInterval(function() {
                if (!document.querySelector('.custom-modal.show')) {
                    location.reload();
                }
            }, 30000);
        }
        
        function stopAutoRefresh() {
            if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        }
        
        startAutoRefresh();
        
        const header = document.querySelector('.page-title');
        if (header) {
            const refreshIndicator = document.createElement('span');
            refreshIndicator.innerHTML = ' <i class="fas fa-sync-alt fa-spin" style="color: #28a745; font-size: 0.8rem;" title="Auto refresh aktif setiap 30 detik"></i>';
            header.appendChild(refreshIndicator);
        }
    });
    @endif

    // ============= KEYBOARD EVENTS =============
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAddModal();
            closeEditModal();
            closeGenerateModal();
            closeImageModal();
        }
    });

    // Expose functions to window
    window.openAddModal = openAddModal;
    window.closeAddModal = closeAddModal;
    window.openEditModal = openEditModal;
    window.closeEditModal = closeEditModal;
    window.openGenerateModal = openGenerateModal;
    window.closeGenerateModal = closeGenerateModal;
    window.showImageModal = showImageModal;
    window.closeImageModal = closeImageModal;
    window.bulkDelete = bulkDelete;
    window.bulkDownload = bulkDownload;
    window.clearSelection = clearSelection;
</script>
