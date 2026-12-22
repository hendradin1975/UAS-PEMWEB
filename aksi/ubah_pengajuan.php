<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 11
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];
$id = (int) ($_POST['id_pengajuan'] ?? 0);

[$data, $galat] = validasiPengajuan($_POST);
if ($galat) {
    $_SESSION['galat'] = implode(' ', $galat);
    $_SESSION['isian'] = $data;
    header('Location: ../mahasiswa/ubah_pengajuan.php?id=' . $id);
    exit;
}

$koneksi->begin_transaction();

$stmt = $koneksi->prepare("SELECT status FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ? FOR UPDATE");
$stmt->bind_param('ii', $id, $id_pengguna);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

$stmt = $koneksi->prepare("SELECT COUNT(*) AS jumlah FROM riwayat_verifikasi WHERE id_pengajuan = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$jumlahRiwayat = (int) $stmt->get_result()->fetch_assoc()['jumlah'];

if (!$p || !bolehUbah($p['status'], $jumlahRiwayat)) {
    $koneksi->rollback();
    $_SESSION['galat'] = 'Pengajuan ini tidak dapat diubah lagi.';
    header('Location: ../mahasiswa/pengajuan.php');
    exit;
}

$stmt = $koneksi->prepare(
    "UPDATE pengajuan SET kategori = ?, subkategori = ?, judul = ?, nama_kegiatan = ?, penyelenggara = ?,
        tanggal_kegiatan = ?, lokasi = ?, tingkat_kegiatan = ?, capaian = ?, deskripsi = ?, tautan_bukti = ?,
        status = 'terkirim'
     WHERE id_pengajuan = ? AND id_pengguna = ?"
);
$stmt->bind_param(
    'sssssssssssii',
    $data['kategori'], $data['subkategori'], $data['judul'], $data['nama_kegiatan'],
    $data['penyelenggara'], $data['tanggal_kegiatan'], $data['lokasi'], $data['tingkat_kegiatan'],
    $data['capaian'], $data['deskripsi'], $data['tautan_bukti'], $id, $id_pengguna
);
$stmt->execute();

$koneksi->commit();

$_SESSION['pesan'] = $p['status'] === 'tolak'
    ? 'Perbaikan berhasil dikirim ulang ke Tim Media.'
    : 'Perubahan pengajuan berhasil disimpan.';
header('Location: ../mahasiswa/detail_pengajuan.php?id=' . $id);
exit;
