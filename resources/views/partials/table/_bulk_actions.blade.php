<div id="bulkActions" class="bulk-actions" style="display: none;">
    <strong>Aksi Massal:</strong>
    @if($isSuperAdmin || ($tablePermissions['delete'] ?? false))
        <button type="button" class="btn btn-danger btn-sm" onclick="bulkDelete()">
            <i class="fas fa-trash"></i> Hapus Terpilih
        </button>
    @endif
    <button type="button" class="btn btn-success btn-sm" onclick="bulkDownload()">
        <i class="fas fa-download"></i> Download Terpilih
    </button>
    <button type="button" class="btn btn-secondary btn-sm" onclick="clearSelection()">
        <i class="fas fa-times"></i> Batal
    </button>
</div>
