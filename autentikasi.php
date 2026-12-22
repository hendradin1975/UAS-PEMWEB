<?php
// Cookie sesi tidak ikut terkirim pada formulir dari situs lain
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once 'konfigurasi/basis_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: masuk.php');
    exit;
}

$surel = trim($_POST['surel'] ?? '');
$kata_sandi = $_POST['kata_sandi'] ?? '';

// Cari pengguna berdasarkan surel
$stmt = $koneksi->prepare("SELECT * FROM pengguna WHERE surel = ?");
$stmt->bind_param('s', $surel);
$stmt->execute();
$pengguna = $stmt->get_result()->fetch_assoc();

// Cocokkan kata sandi dengan hash di basis data
if (!$pengguna || !password_verify($kata_sandi, $pengguna['kata_sandi'])) {
    $_SESSION['galat'] = 'Email atau kata sandi salah.';
    header('Location: masuk.php');
    exit;
}

// Berhasil: buat ID sesi baru, lalu simpan data pengguna
session_regenerate_id(true);
$_SESSION['id_pengguna'] = $pengguna['id_pengguna'];
$_SESSION['nama_lengkap'] = $pengguna['nama_lengkap'];
$_SESSION['peran'] = $pengguna['peran'];

if ($pengguna['peran'] === 'media') {
    header('Location: media/dasbor.php');
} else {
    header('Location: mahasiswa/dasbor.php');
}
exit;
