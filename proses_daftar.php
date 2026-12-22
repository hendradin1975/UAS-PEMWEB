<?php
session_start();
require_once 'konfigurasi/basis_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: daftar.php');
    exit;
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$nomor_identitas = trim($_POST['nomor_identitas'] ?? '');
$surel = trim($_POST['surel'] ?? '');
$kata_sandi = $_POST['kata_sandi'] ?? '';
$konfirmasi = $_POST['konfirmasi'] ?? '';

// Periksa isian satu per satu
$galat = '';
if ($nama_lengkap === '' || $nomor_identitas === '' || $surel === '') {
    $galat = 'Nama, NIM, dan email wajib diisi.';
} elseif (mb_strlen($nama_lengkap) > 150 || mb_strlen($nomor_identitas) > 30 || mb_strlen($surel) > 150) {
    $galat = 'Nama, NIM, atau email terlalu panjang.';
} elseif (!filter_var($surel, FILTER_VALIDATE_EMAIL)) {
    $galat = 'Format email tidak valid.';
} elseif (strlen($kata_sandi) < 8) {
    $galat = 'Kata sandi minimal 8 karakter.';
} elseif ($kata_sandi !== $konfirmasi) {
    $galat = 'Konfirmasi kata sandi tidak sama.';
} else {
    // Email dan NIM tidak boleh dipakai dua kali
    $stmt = $koneksi->prepare("SELECT id_pengguna FROM pengguna WHERE surel = ? OR nomor_identitas = ?");
    $stmt->bind_param('ss', $surel, $nomor_identitas);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $galat = 'Email atau NIM sudah terdaftar.';
    }
}

if ($galat !== '') {
    $_SESSION['galat'] = $galat;
    $_SESSION['isian'] = [
        'nama_lengkap' => $nama_lengkap,
        'nomor_identitas' => $nomor_identitas,
        'surel' => $surel,
    ];
    header('Location: daftar.php');
    exit;
}

// Peran selalu mahasiswa, tidak diambil dari formulir
$hash = password_hash($kata_sandi, PASSWORD_DEFAULT);
$stmt = $koneksi->prepare(
    "INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran)
     VALUES (?, ?, ?, ?, 'mahasiswa')"
);
$stmt->bind_param('ssss', $nama_lengkap, $nomor_identitas, $surel, $hash);
$stmt->execute();

$_SESSION['pesan'] = 'Akun berhasil dibuat. Silakan masuk.';
header('Location: masuk.php');
exit;
