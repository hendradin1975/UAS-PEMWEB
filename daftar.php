<?php
session_start();

// Kalau sudah masuk, tidak perlu mendaftar lagi
if (isset($_SESSION['id_pengguna'])) {
    header('Location: index.php');
    exit;
}

// Isian lama ditampilkan lagi kalau pendaftaran gagal
$isian = $_SESSION['isian'] ?? [];
unset($_SESSION['isian']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | RAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
    <link rel="stylesheet" href="aset/css/gaya.css">
</head>

<body class="rams-auth">
<div class="container-fluid p-4">
    <div class="row">
        <div class="col-lg-6 rams-auth-form">
            <form method="post" action="proses_daftar.php">
                <h1 class="h4 fw-bold text-center">Daftar Akun Mahasiswa</h1>
                <p class="text-center mb-4">Lengkapi data diri untuk mulai mengajukan prestasi</p>
                <?php require_once 'komponen/pesan.php'; ?>

                <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-user"></i></span>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" maxlength="150" required
                        value="<?= htmlspecialchars($isian['nama_lengkap'] ?? '') ?>">
                </div>

                <label for="nomor_identitas" class="form-label fw-semibold">NIM</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-id-card"></i></span>
                    <input type="text" id="nomor_identitas" name="nomor_identitas" class="form-control" placeholder="Masukkan NIM" maxlength="30" required
                        value="<?= htmlspecialchars($isian['nomor_identitas'] ?? '') ?>">
                </div>

                <label for="surel" class="form-label fw-semibold">Email</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" id="surel" name="surel" class="form-control" placeholder="Masukkan email Anda" maxlength="150" required
                        value="<?= htmlspecialchars($isian['surel'] ?? '') ?>">
                </div>

                <label for="kata_sandi" class="form-label fw-semibold">Kata Sandi</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="kata_sandi" name="kata_sandi" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required>
                    <button type="button" class="btn border bg-white tombol-sandi" aria-label="Lihat kata sandi">
                        <i class="fa-solid fa-eye-slash"></i>
                    </button>
                </div>

                <label for="konfirmasi" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="konfirmasi" name="konfirmasi" class="form-control" placeholder="Ulangi kata sandi" minlength="8" required>
                    <button type="button" class="btn border bg-white tombol-sandi" aria-label="Lihat kata sandi">
                        <i class="fa-solid fa-eye-slash"></i>
                    </button>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mt-2">Buat Akun</button>

                <p class="text-center mt-4">Sudah punya akun? <a href="masuk.php" class="text-decoration-none">Masuk</a></p>
                <hr>
                <p class="text-center text-secondary small">Registrasi khusus mahasiswa. Akun Tim Media dibuat oleh pengelola sistem</p>
            </form>
        </div>
        <div class="col-lg-6 d-none d-lg-flex rams-auth-logo">
            <img src="aset/img/logo.png" alt="Logo Sistem Informasi" width="300">
            <h2 class="fw-bold mt-4">RAMS</h2>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/js/all.min.js"></script>
<script src="aset/js/skrip.js"></script>
</body>
</html>
