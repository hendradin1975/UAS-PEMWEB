<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 1
// =====================================================================
// ATURAN PENGAJUAN (dipakai oleh mahasiswa/* dan aksi/*)
// Satu tempat untuk daftar pilihan + aturan bisnis, supaya validasi
// di semua file selalu sama. Sumber: RAMS_Final_Project.pdf bagian 4, 5, 10.
// =====================================================================

// Pasangan kategori -> subkategori yang sah (harus sama dengan aset/js/skrip.js)
const SUBKATEGORI = [
    'akademik' => [
        'Kompetisi pemrograman',
        'Karya tulis ilmiah',
        'Olimpiade',
        'Desain UI/UX',
        'Penghargaan makalah terbaik',
        'Inovasi',
    ],
    'nonakademik' => [
        'Olahraga',
        'Seni dan budaya',
        'Kewirausahaan',
        'Kepemimpinan',
        'Minat dan bakat',
    ],
];

// Nilai ENUM tingkat_kegiatan => label yang ditampilkan
const TINGKAT_KEGIATAN = [
    'institusi'      => 'Institusi',
    'kabupaten_kota' => 'Kabupaten/Kota',
    'provinsi'       => 'Provinsi',
    'nasional'       => 'Nasional',
    'internasional'  => 'Internasional',
];

// Nilai ENUM status => label yang ditampilkan
const LABEL_STATUS = [
    'terkirim' => 'Terkirim',
    'tolak'    => 'Tolak',
    'terbit'   => 'Terbit',
];

/**
 * Boleh diubah oleh mahasiswa?  (Aturan bisnis no. 4 dan 8)
 *
 * @param string $status         status pengajuan sekarang: 'terkirim' | 'tolak' | 'terbit'
 * @param int    $jumlahRiwayat  jumlah baris di riwayat_verifikasi untuk pengajuan ini
 */
function bolehUbah(string $status, int $jumlahRiwayat): bool
{
    return $status === 'tolak' || ($status === 'terkirim' && $jumlahRiwayat === 0);
}

/**
 * Boleh dihapus oleh mahasiswa?  (Aturan bisnis no. 4 dan 8)
 */
function bolehHapus(string $status, int $jumlahRiwayat): bool
{
    return $status === 'terkirim' && $jumlahRiwayat === 0;
}

/**
 * Bersihkan + periksa isian formulir pengajuan (Aturan bisnis no. 10).
 * Mengembalikan [$data, $galat]: $galat kosong berarti semua valid.
 */
function validasiPengajuan(array $masukan): array
{
    $kolom = ['judul', 'kategori', 'subkategori', 'nama_kegiatan', 'penyelenggara',
              'tanggal_kegiatan', 'lokasi', 'tingkat_kegiatan', 'capaian', 'deskripsi', 'tautan_bukti'];
    $data = [];
    foreach ($kolom as $k) {
        $data[$k] = trim($masukan[$k] ?? '');
    }

    $galat = [];
    foreach (['judul', 'nama_kegiatan', 'penyelenggara', 'capaian', 'deskripsi'] as $wajib) {
        if ($data[$wajib] === '') {
            $galat[] = "Kolom $wajib wajib diisi.";
        }
    }
    // Panjang isian tidak boleh melebihi ukuran kolom di basis data
    $batas = ['judul' => 255, 'nama_kegiatan' => 255, 'penyelenggara' => 150, 'lokasi' => 150,
              'capaian' => 150, 'deskripsi' => 10000, 'tautan_bukti' => 500];
    foreach ($batas as $k => $maksimal) {
        if (mb_strlen($data[$k]) > $maksimal) {
            $galat[] = "Kolom $k maksimal $maksimal karakter.";
        }
    }
    if (!array_key_exists($data['kategori'], SUBKATEGORI)
        || !in_array($data['subkategori'], SUBKATEGORI[$data['kategori']], true)) {
        $galat[] = 'Pasangan kategori dan subkategori tidak valid.';
    }
    if (!array_key_exists($data['tingkat_kegiatan'], TINGKAT_KEGIATAN)) {
        $galat[] = 'Tingkat kegiatan tidak valid.';
    }
    $tanggal = DateTime::createFromFormat('Y-m-d', $data['tanggal_kegiatan']);
    if (!$tanggal || $tanggal->format('Y-m-d') !== $data['tanggal_kegiatan']) {
        $galat[] = 'Tanggal kegiatan tidak valid.';
    } elseif ($data['tanggal_kegiatan'] > date('Y-m-d')) {
        $galat[] = 'Tanggal kegiatan tidak boleh melewati hari ini.';
    }
    if ($data['tautan_bukti'] !== ''
        && (!filter_var($data['tautan_bukti'], FILTER_VALIDATE_URL)
            || !preg_match('#^https?://#i', $data['tautan_bukti']))) {
        $galat[] = 'Tautan bukti harus berupa URL yang diawali http:// atau https://.';
    }

    $data['lokasi']       = $data['lokasi'] === '' ? null : $data['lokasi'];
    $data['tautan_bukti'] = $data['tautan_bukti'] === '' ? null : $data['tautan_bukti'];

    return [$data, $galat];
}
