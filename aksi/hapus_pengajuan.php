<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 12
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';

if ($_SESSION['peran'] !== 'mahasiswa' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];
$id = (int) ($_POST['id_pengajuan'] ?? 0);

$stmt = $koneksi->prepare(
    "DELETE FROM pengajuan
     WHERE id_pengajuan = ? AND id_pengguna = ? AND status = 'terkirim'
       AND NOT EXISTS (SELECT 1 FROM riwayat_verifikasi r WHERE r.id_pengajuan = pengajuan.id_pengajuan)"
);
$stmt->bind_param('ii', $id, $id_pengguna);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    $_SESSION['pesan'] = 'Pengajuan berhasil dihapus.';
} else {
    $_SESSION['galat'] = 'Pengajuan tidak dapat dihapus.';
}
header('Location: ../mahasiswa/pengajuan.php');
exit;
