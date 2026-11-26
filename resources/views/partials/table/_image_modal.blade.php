<!-- Image Preview Modal -->
<!-- Image Preview Modal -->
<div id="imageModal" class="custom-modal" style="display: none;">
    <div class="custom-modal-overlay" onclick="closeImageModal()"></div>
    <div class="custom-modal-container">
        <div class="custom-modal-content">
            <div class="custom-modal-header">
                <h3 class="custom-modal-title" id="imageModalLabel">
                    <i class="fas fa-image"></i> Image Preview
                </h3>
                <button type="button" class="custom-modal-close" onclick="closeImageModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="custom-modal-body text-center">
                <img src="" id="modalImage" class="img-fluid rounded" alt="Preview" style="max-width: 100%; height: auto;">
            </div>
        </div>
    </div>
</div>
