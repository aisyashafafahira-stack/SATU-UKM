/* SATU-UKM - JavaScript murni (tanpa library) */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Sidebar (buka/tutup di layar kecil)
    var toggle = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('sidebarOverlay');

    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // 2. Dropdown menu pengguna
    document.querySelectorAll('.dropdown-toggle').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.stopPropagation();
            button.parentElement.classList.toggle('open');
        });
    });
    document.addEventListener('click', function () {
        document.querySelectorAll('.dropdown.open').forEach(function (dropdown) {
            dropdown.classList.remove('open');
        });
    });

    // 3. Notifikasi: tombol tutup dan hilang otomatis untuk notifikasi sukses
    document.querySelectorAll('[data-dismiss="alert"]').forEach(function (button) {
        button.addEventListener('click', function () {
            var alertBox = button.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });
    document.querySelectorAll('.alert-success').forEach(function (alertBox) {
        setTimeout(function () {
            alertBox.remove();
        }, 5000);
    });

    // 4. Tombol lihat/sembunyikan kata sandi
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.dataset.togglePassword);
            if (!input) {
                return;
            }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyi' : 'Lihat';
        });
    });

    // 5. Pencarian tabel: <input data-filter-table="#idTabel">
    document.querySelectorAll('[data-filter-table]').forEach(function (input) {
        var table = document.querySelector(input.dataset.filterTable);
        if (!table) {
            return;
        }
        input.addEventListener('input', function () {
            var keyword = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    });
});
