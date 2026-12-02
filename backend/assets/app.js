// SIMPAB — interaksi kecil untuk aplikasi PHP native.
(function () {
    'use strict';

    // Konfirmasi untuk form yang punya atribut data-confirm.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Lanjutkan?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Tampilkan / sembunyikan kata sandi.
    var togglePassword = document.getElementById('toggle-password');
    var passwordInput = document.getElementById('password');
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            var showing = passwordInput.type === 'text';
            passwordInput.type = showing ? 'password' : 'text';
            togglePassword.querySelector('.material-symbols-outlined').textContent = showing ? 'visibility' : 'visibility_off';
        });
    }

    // Tombol role di halaman login hanya mengisi contoh username.
    var roleButtons = document.querySelectorAll('.role-option');
    var usernameInput = document.getElementById('username');
    roleButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            roleButtons.forEach(function (other) { other.classList.remove('is-active'); });
            button.classList.add('is-active');
            if (usernameInput && button.dataset.username) {
                usernameInput.value = button.dataset.username;
            }
        });
    });

    // Pilih semua checkbox label barcode.
    var checkAll = document.getElementById('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.label-check').forEach(function (checkbox) {
                checkbox.checked = checkAll.checked;
            });
        });
        document.querySelectorAll('.label-check').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                var all = Array.prototype.slice.call(document.querySelectorAll('.label-check'));
                checkAll.checked = all.length > 0 && all.every(function (item) { return item.checked; });
            });
        });
    }

    // Cetak label.
    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });

    // Input scan barcode pada form peminjaman.
    var scanInput = document.getElementById('scan-barcode');
    var alatSelect = document.getElementById('id_alat');
    if (scanInput && alatSelect) {
        scanInput.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();

            var value = scanInput.value.trim().toUpperCase();
            if (!value) return;

            var base = value.replace(/-U\d{2,}$/, '');
            var options = Array.prototype.slice.call(alatSelect.options);
            var found = options.find(function (option) {
                var kode = (option.dataset.kode || '').toUpperCase();
                var barcode = (option.dataset.barcode || '').toUpperCase();
                return kode === base || barcode === base;
            });

            if (!found) {
                found = options.find(function (option) {
                    var kode = (option.dataset.kode || '').toUpperCase();
                    var barcode = (option.dataset.barcode || '').toUpperCase();
                    return kode && (value.indexOf(kode) !== -1 || kode.indexOf(value) !== -1)
                        || barcode && (value.indexOf(barcode) !== -1 || barcode.indexOf(value) !== -1);
                });
            }

            if (found) {
                alatSelect.value = found.value;
                alatSelect.dispatchEvent(new Event('change', { bubbles: true }));
                scanInput.value = '';
                var note = document.getElementById('scan-note');
                if (!note) {
                    note = document.createElement('p');
                    note.id = 'scan-note';
                    note.className = 'hint';
                    scanInput.closest('.field').appendChild(note);
                }
                note.textContent = 'Barcode dikenali: ' + found.textContent.trim();
            } else {
                window.alert('Barcode "' + value + '" tidak ditemukan pada data alat.');
            }
        });
    }

    // Scanner global (keyboard wedge): saat tidak fokus di input, scan akan
    // membuka halaman peminjaman dengan parameter barcode.
    var buffer = '';
    var lastKeyAt = 0;
    document.addEventListener('keydown', function (event) {
        var target = event.target;
        var tag = (target && target.tagName ? target.tagName : '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable)) {
            return;
        }

        var now = Date.now();
        if (now - lastKeyAt > 120) buffer = '';
        lastKeyAt = now;

        if (event.key === 'Enter') {
            if (buffer.length >= 4) {
                window.location.href = 'peminjaman.php?barcode=' + encodeURIComponent(buffer);
            }
            buffer = '';
            return;
        }

        if (event.key.length === 1) {
            buffer += event.key;
        }
    });

    // Sembunyikan alert sukses/info otomatis.
    document.querySelectorAll('.alert-success, .alert-info').forEach(function (alert) {
        window.setTimeout(function () { alert.style.display = 'none'; }, 7000);
    });
})();
