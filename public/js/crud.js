/* SATU-UKM - JavaScript untuk modal konfirmasi hapus */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('deleteModal');
    var form = document.getElementById('deleteForm');
    var nameBox = document.getElementById('deleteModalName');

    if (!modal || !form) {
        return;
    }

    function openModal(url, name) {
        form.setAttribute('action', url);
        nameBox.textContent = name || 'data ini';
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    // Semua tombol dengan atribut data-delete-url membuka modal yang sama
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-delete-url]');

        if (trigger) {
            event.preventDefault();
            openModal(trigger.getAttribute('data-delete-url'), trigger.getAttribute('data-delete-name'));
            return;
        }

        if (event.target.closest('[data-modal-close]') || event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
});
