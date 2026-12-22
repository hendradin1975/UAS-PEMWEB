document.addEventListener('DOMContentLoaded', function () {
    var tombolSidebar = document.getElementById('toggleSidebar');
    var sidebar = document.getElementById('ramsSidebar');
    var tampilanPonsel = window.matchMedia('(max-width: 767.98px)');

    // Sidebar hanya memakai class is-open pada layar ponsel.
    if (tombolSidebar && sidebar) {
        function tutupSidebar() {
            sidebar.classList.remove('is-open');
            tombolSidebar.setAttribute('aria-expanded', 'false');
        }

        tombolSidebar.addEventListener('click', function () {
            var sidebarTerbuka = sidebar.classList.toggle('is-open');
            tombolSidebar.setAttribute('aria-expanded', String(sidebarTerbuka));
        });

        document.addEventListener('click', function (event) {
            if (!tampilanPonsel.matches || !sidebar.classList.contains('is-open')) {
                return;
            }

            if (!sidebar.contains(event.target) && !tombolSidebar.contains(event.target)) {
                tutupSidebar();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && tampilanPonsel.matches) {
                tutupSidebar();
            }
        });

        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('.nav-link') && tampilanPonsel.matches) {
                tutupSidebar();
            }
        });

        window.addEventListener('resize', function () {
            if (!tampilanPonsel.matches) {
                tutupSidebar();
            }
        });
    }

    document.querySelectorAll('[data-nim-required]').forEach(function (pilihanPeran) {
        function sesuaikanNim() {
            var inputNim = document.getElementById(pilihanPeran.getAttribute('data-nim-required'));
            if (inputNim) {
                inputNim.required = pilihanPeran.value === 'mahasiswa';
            }
        }

        pilihanPeran.addEventListener('change', sesuaikanNim);
        sesuaikanNim();
    });

    // Tutup notifikasi biasa setelah beberapa detik, tetapi biarkan alert error tetap terlihat.
    var notifikasi = document.querySelectorAll(
        '.alert:not(.alert-danger):not(.alert-error):not(.alert-important):not([data-autoclose="false"])'
    );
    notifikasi.forEach(function (alert) {
        var durasi = Number(alert.getAttribute('data-autoclose')) || 5000;

        window.setTimeout(function () {
            if (document.body.contains(alert) && window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, durasi);
    });

    // Hubungkan data-preview-name dan data-preview-image pada input file ke ID elemen pratinjau.
    var inputFile = document.querySelectorAll('input[type="file"]');
    inputFile.forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files.length ? input.files[0] : null;
            var targetNama = input.getAttribute('data-preview-name');
            var targetGambar = input.getAttribute('data-preview-image');
            var elemenNama = targetNama ? document.getElementById(targetNama) : null;
            var elemenGambar = targetGambar ? document.getElementById(targetGambar) : null;

            if (elemenNama) {
                elemenNama.textContent = file ? file.name : '';
            }

            if (!elemenGambar || elemenGambar.tagName.toLowerCase() !== 'img') {
                return;
            }

            if (input.dataset.previewUrl) {
                URL.revokeObjectURL(input.dataset.previewUrl);
                delete input.dataset.previewUrl;
            }

            if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                elemenGambar.removeAttribute('src');
                elemenGambar.classList.add('d-none');
                return;
            }

            input.dataset.previewUrl = URL.createObjectURL(file);
            elemenGambar.src = input.dataset.previewUrl;
            elemenGambar.alt = file.name;
            elemenGambar.classList.remove('d-none');
        });
    });

    // Tombol pemicu dapat mengirim data-bs-id/title/message/action/confirm ke modal.
    var modalKonfirmasi = document.querySelectorAll('.modal');
    modalKonfirmasi.forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            var pemicu = event.relatedTarget;
            if (!pemicu) {
                return;
            }

            var judul = modal.querySelector('[data-modal-title]');
            var pesan = modal.querySelector('[data-modal-message]');
            var kolomId = modal.querySelector('[data-modal-id], input[name="id"]');
            var form = modal.querySelector('form[data-modal-form]');
            var tombolKonfirmasi = modal.querySelector('[data-modal-confirm]');

            if (judul && pemicu.hasAttribute('data-bs-title')) {
                judul.textContent = pemicu.getAttribute('data-bs-title');
            }
            if (pesan && pemicu.hasAttribute('data-bs-message')) {
                pesan.textContent = pemicu.getAttribute('data-bs-message');
            }
            if (kolomId) {
                kolomId.value = pemicu.getAttribute('data-bs-id') || '';
            }
            if (form && pemicu.hasAttribute('data-bs-action')) {
                form.action = pemicu.getAttribute('data-bs-action');
            }
            if (tombolKonfirmasi && pemicu.hasAttribute('data-bs-confirm')) {
                tombolKonfirmasi.textContent = pemicu.getAttribute('data-bs-confirm');
            }

            modal.querySelectorAll('[data-modal-field]').forEach(function (field) {
                var namaField = field.getAttribute('data-modal-field');
                var nilaiField = pemicu.getAttribute('data-modal-' + namaField);

                if (nilaiField !== null) {
                    field.value = nilaiField;
                    var inputNimId = field.getAttribute('data-nim-required');
                    var inputNim = inputNimId ? document.getElementById(inputNimId) : null;
                    if (inputNim) {
                        inputNim.required = field.value === 'mahasiswa';
                    }
                }
            });
        });
    });
});
