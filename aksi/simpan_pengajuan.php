<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 7
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];

[$data, $galat] = validasiPengajuan($_POST);
if ($galat) {
    $_SESSION['galat'] = implode(' ', $galat);
    $_SESSION['isian'] = $data;
    header('Location: ../mahasiswa/tambah_pengajuan.php');
    exit;
}

$stmt = $koneksi->prepare(
    "INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
        tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param(
    'isssssssssss',
    $id_pengguna, $data['kategori'], $data['subkategori'], $data['judul'],
    $data['nama_kegiatan'], $data['penyelenggara'], $data['tanggal_kegiatan'], $data['lokasi'],
    $data['tingkat_kegiatan'], $data['capaian'], $data['deskripsi'], $data['tautan_bukti']
);
$stmt->execute();

$_SESSION['pesan'] = 'Pengajuan berhasil dikirim dan menunggu pemeriksaan Tim Media.';
header('Location: ../mahasiswa/detail_pengajuan.php?id=' . $koneksi->insert_id);
exit;
