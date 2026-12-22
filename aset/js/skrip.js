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
