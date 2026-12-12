<div class="modal" id="deleteModal" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true">
        <h3>Hapus data?</h3>
        <p>Anda akan menghapus <strong id="deleteModalName"></strong>. Tindakan ini tidak dapat dibatalkan.</p>
        <form method="POST" id="deleteForm">
            @csrf
            @method('DELETE')
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Ya, hapus</button>
            </div>
        </form>
    </div>
</div>
