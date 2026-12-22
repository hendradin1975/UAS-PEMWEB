// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 4
// Subkategori dinamis: isi pilihan subkategori sesuai kategori yang dipilih.
const pilihKategori = document.getElementById('kategori');
const pilihSub = document.getElementById('subkategori');

if (pilihKategori && pilihSub) {
    const daftar = JSON.parse(pilihKategori.dataset.pilihan);

    function isiSubkategori() {
        pilihSub.innerHTML = '<option value="">— pilih subkategori —</option>';
        (daftar[pilihKategori.value] || []).forEach(function (nama) {
            const terpilih = nama === pilihSub.dataset.terpilih;
            pilihSub.add(new Option(nama, nama, terpilih, terpilih));
        });
    }

    pilihKategori.addEventListener('change', isiSubkategori);
    isiSubkategori();
}

// Tombol menu di layar kecil
const tombolMenu = document.getElementById('toggleSidebar');
if (tombolMenu) {
    tombolMenu.addEventListener('click', function () {
        const terbuka = document.getElementById('ramsSidebar').classList.toggle('is-open');
        tombolMenu.setAttribute('aria-expanded', terbuka);
    });
}

// Tombol mata: tampilkan atau sembunyikan kata sandi
document.querySelectorAll('.tombol-sandi').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        const kolom = tombol.parentElement.querySelector('input');
        kolom.type = kolom.type === 'password' ? 'text' : 'password';
        tombol.innerHTML = '<i class="fa-solid ' + (kolom.type === 'password' ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
    });
});

// Halaman pengguna: NIM hanya wajib untuk mahasiswa
document.querySelectorAll('[data-nim-required]').forEach(function (peran) {
    peran.addEventListener('change', function () {
        document.getElementById(peran.dataset.nimRequired).required = peran.value === 'mahasiswa';
    });
});

// Halaman pengguna: isi modal ubah/hapus dari data pada tombol yang diklik
document.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    const id = event.target.querySelector('[data-modal-id]');
    if (!tombol || !id) return;

    id.value = tombol.getAttribute('data-bs-id');
    event.target.querySelectorAll('[data-modal-field]').forEach(function (kolom) {
        kolom.value = tombol.getAttribute('data-modal-' + kolom.dataset.modalField);
        kolom.dispatchEvent(new Event('change'));
    });
    const pesan = event.target.querySelector('[data-modal-message]');
    if (pesan) pesan.textContent = tombol.getAttribute('data-bs-message');
});
