<style>
    /* Clean Bulk Actions Styling */
    .bulk-actions {
        margin-bottom: 15px;
        padding: 12px;
        background-color: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        animation: slideDown 0.3s ease-in-out;
    }

    .bulk-actions .btn {
        margin-right: 10px;
    }

    /* Checkbox Styling */
    .checkbox-cell {
        width: 40px;
        text-align: center;
        padding: 8px !important;
    }

    .checkbox-cell .form-check-input {
        width: 1.1em;
        height: 1.1em;
        cursor: pointer;
        margin: 0;
    }

    /* Selected row highlight */
    .table tbody tr.selected {
        background-color: rgba(0, 123, 255, 0.1);
    }

    /* Custom Togel Styling */
    .table-togel .togel-number {
        font-family: 'Courier New', Courier, monospace;
        font-weight: bold;
        color: var(--color-primary);
        font-size: 1.1rem;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* =============================================== */
    /*           CUSTOM MODAL STYLES                  */
    /* =============================================== */

    /* Modal Overlay */
    .custom-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
        opacity: 0;
        pointer-events: none;
        transition: opacity var(--transition);
        display: none;
    }

    .custom-modal.show {
        opacity: 1;
        pointer-events: all;
        display: block;
    }

    .custom-modal-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
        cursor: pointer;
    }

    /* Modal Container */
    .custom-modal-container {
        position: relative;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: var(--spacing);
        box-sizing: border-box;
    }

    /* Modal Content */
    .custom-modal-content {
        background: var(--gradient-card);
        border-radius: var(--border-radius-xl);
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--color-gray-light);
        max-width: 900px;
        width: 100%;
        max-height: 90vh;
        overflow: hidden;
        transform: scale(0.9) translateY(50px);
        transition: all var(--transition);
        position: relative;
    }

    .custom-modal.show .custom-modal-content {
        transform: scale(1) translateY(0);
    }

    /* Modal Header */
    .custom-modal-header {
        background: var(--gradient-primary);
        color: white;
        padding: var(--spacing-lg) var(--spacing-xl);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: none;
        position: relative;
    }

    .custom-modal-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--color-accent), var(--color-accent-light));
    }

    .custom-modal-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
    }

    .custom-modal-title i {
        font-size: 1.1rem;
        opacity: 0.9;
    }

    .custom-modal-close {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: var(--border-radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: var(--transition);
        font-size: 14px;
    }

    .custom-modal-close:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: scale(1.1);
    }

    /* Modal Body */
    .custom-modal-body {
        padding: var(--spacing-xl);
        background: var(--color-light);
        max-height: calc(90vh - 180px);
        overflow-y: auto;
    }

    /* Form Grid Layout */
    .form-grid {
        display: grid;
        gap: var(--spacing-lg);
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    }

    .form-group-full {
        grid-column: 1 / -1;
    }

    /* Form Elements */
    .form-group {
        display: flex;
        flex-direction: column;
        gap: var(--spacing-sm);
    }

    .form-label {
        font-weight: 600;
        color: var(--color-primary);
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: var(--spacing-xs);
    }

    .required-mark {
        color: var(--color-danger);
        font-weight: 700;
    }

    /* Input Styles */
    .custom-input,
    .custom-select,
    .custom-textarea,
    .custom-file-input {
        padding: var(--spacing-sm) var(--spacing);
        border: 2px solid var(--color-gray-light);
        border-radius: var(--border-radius);
        background: white;
        font-size: 0.95rem;
        transition: var(--transition);
        width: 100%;
        box-sizing: border-box;
    }

    .custom-input:focus,
    .custom-select:focus,
    .custom-textarea:focus,
    .custom-file-input:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(14, 41, 84, 0.1);
        background: var(--color-white);
    }

    .custom-textarea {
        resize: vertical;
        min-height: 100px;
        font-family: inherit;
    }

    .custom-select {
        cursor: pointer;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 8px center;
        background-repeat: no-repeat;
        background-size: 16px;
        padding-right: 40px;
    }

    /* File Input Styling */
    .custom-file-input {
        padding: var(--spacing-sm);
        cursor: pointer;
    }

    .custom-file-input::-webkit-file-upload-button {
        background: var(--gradient-primary);
        color: white;
        border: none;
        padding: var(--spacing-xs) var(--spacing);
        border-radius: var(--border-radius-sm);
        cursor: pointer;
        margin-right: var(--spacing-sm);
        transition: var(--transition);
    }

    .custom-file-input::-webkit-file-upload-button:hover {
        transform: translateY(-1px);
        box-shadow: var(--shadow);
    }

    /* Help Text and Error Messages */
    .help-text {
        font-size: 0.85rem;
        color: var(--color-gray-medium);
        font-style: italic;
    }

    .file-help {
        font-size: 0.8rem;
        color: var(--color-gray-medium);
        margin-top: var(--spacing-xs);
        padding: var(--spacing-xs) var(--spacing-sm);
        background: var(--color-gray);
        border-radius: var(--border-radius-sm);
        border-left: 3px solid var(--color-info);
    }

    .error-message {
        font-size: 0.85rem;
        color: var(--color-danger);
        background: rgba(231, 76, 60, 0.1);
        padding: var(--spacing-xs) var(--spacing-sm);
        border-radius: var(--border-radius-sm);
        border-left: 3px solid var(--color-danger);
    }

    /* Required Field Styling */
    .custom-input.required:invalid,
    .custom-select.required:invalid,
    .custom-textarea.required:invalid {
        border-color: var(--color-warning);
    }

    .custom-input.required:valid,
    .custom-select.required:valid,
    .custom-textarea.required:valid {
        border-color: var(--color-success);
    }

    /* Modal Footer */
    .custom-modal-footer {
        padding: var(--spacing-lg) var(--spacing-xl);
        background: var(--color-gray);
        border-top: 1px solid var(--color-gray-light);
        display: flex;
        justify-content: flex-end;
        gap: var(--spacing);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .custom-modal-container {
            padding: var(--spacing-sm);
        }
        
        .custom-modal-content {
            max-height: 95vh;
            margin: 0;
        }
        
        .form-grid {
            grid-template-columns: 1fr;
            gap: var(--spacing);
        }
        
        .custom-modal-header,
        .custom-modal-body,
        .custom-modal-footer {
            padding: var(--spacing);
        }
        
        .custom-modal-title {
            font-size: 1.1rem;
        }
        
        .custom-modal-footer {
            flex-direction: column;
        }
        
        .btn-primary,
        .btn-secondary {
            width: 100%;
        }
    }

    /* Animation for modal show/hide */
    @keyframes modalFadeIn {
        from {
            opacity: 0;
            transform: scale(0.9) translateY(50px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes modalFadeOut {
        from {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
        to {
            opacity: 0;
            transform: scale(0.9) translateY(50px);
        }
    }

    .custom-modal.closing .custom-modal-content {
        animation: modalFadeOut 0.3s ease forwards;
    }

    /* Body scroll lock when modal is open */
    body.modal-open {
        overflow: hidden;
        padding-right: 0 !important;
    }

    /* File and Image Preview Styles */
    .image-preview-container {
        position: relative;
        display: inline-block;
    }

    .table-image-preview {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }

    .table-image-preview:hover {
        border-color: #007bff;
        transform: scale(1.05);
    }

    .image-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
        border-radius: 8px;
    }

    .image-preview-container:hover .image-overlay {
        opacity: 1;
    }

    .image-overlay i {
        color: white;
        font-size: 16px;
    }

    .file-preview-container {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }

    .file-link {
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: #007bff;
        padding: 6px 12px;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        background: #f8f9fa;
        transition: all 0.3s ease;
        max-width: 200px;
    }

    .file-link:hover {
        background: #e9ecef;
        border-color: #007bff;
        text-decoration: none;
        color: #0056b3;
    }

    .file-name {
        font-size: 0.875rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
    }

    .file-size {
        font-size: 0.75rem;
        margin-left: 20px;
    }

    /* Sample Preview Styles */
    .sample-image-preview {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sample-image-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        background: #f8f9fa;
        border: 2px dashed #dee2e6;
        border-radius: 8px;
    }

    .sample-file-preview {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        opacity: 0.7;
    }

    .max-height-400 {
        max-height: 400px;
        width: auto;
    }

    /* File type specific colors */
    .file-link .fa-file-pdf {
        color: #dc3545;
    }

    .file-link .fa-file-word {
        color: #2b579a;
    }

    .file-link .fa-file-excel {
        color: #217346;
    }

    .file-link .fa-file-alt {
        color: #6c757d;
    }

    /* Modern Alert Styling */
    .modern-alert {
        position: relative;
        margin-bottom: var(--spacing);
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
    }

    .alert-content {
        display: flex;
        align-items: flex-start;
        gap: var(--spacing);
        padding: var(--spacing);
        background: white;
    }

    .alert-icon {
        font-size: 1.25rem;
        margin-top: 2px;
    }

    .alert-text {
        flex: 1;
    }

    .alert-text strong {
        display: block;
        margin-bottom: var(--spacing-xs);
        font-weight: 600;
    }

    .alert-text p {
        margin: 0;
        color: var(--color-gray-dark);
    }

    .alert-close {
        background: transparent;
        border: none;
        color: inherit;
        cursor: pointer;
        padding: var(--spacing-xs);
        border-radius: var(--border-radius-sm);
        transition: var(--transition);
    }

    .alert-close:hover {
        background: rgba(0, 0, 0, 0.1);
    }

    .alert-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        width: 100%;
        background: rgba(255, 255, 255, 0.3);
    }

    .alert-success {
        border-left: 4px solid var(--color-success);
    }

    .alert-success .alert-icon {
        color: var(--color-success);
    }

    .alert-success .alert-progress {
        background: var(--color-success);
    }

    .alert-error {
        border-left: 4px solid var(--color-danger);
    }

    .alert-error .alert-icon {
        color: var(--color-danger);
    }

    .alert-error .alert-progress {
        background: var(--color-danger);
    }

    .alert-warning {
        border-left: 4px solid var(--color-warning);
    }

    .alert-warning .alert-icon {
        color: var(--color-warning);
    }

    .alert-warning .alert-progress {
        background: var(--color-warning);
    }

    .alert-info {
        border-left: 4px solid var(--color-info);
    }

    .alert-info .alert-icon {
        color: var(--color-info);
    }

    .alert-info .alert-progress {
        background: var(--color-info);
    }

    @keyframes progressBar {
        from {
            width: 100%;
        }
        to {
            width: 0%;
        }
    }
</style>
