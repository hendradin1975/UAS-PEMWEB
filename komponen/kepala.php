<?php
// Dipakai oleh semua halaman di folder mahasiswa/ dan media/
$judulAktif = $judulHalaman ?? 'RAMS';
$namaPengguna = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$labelPeran = $_SESSION['peran'] === 'media' ? 'Tim Media' : 'Mahasiswa';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judulAktif) ?> | RAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
    <link rel="stylesheet" href="../aset/css/gaya.css">
</head>

<body>
    <!-- Bilah atas, hanya tampil di layar kecil -->
    <header class="navbar rams-topbar sticky-top">
        <div class="container-fluid">
            <button class="btn btn-outline-primary" id="toggleSidebar" type="button"
                aria-label="Buka atau tutup menu navigasi" aria-controls="ramsSidebar" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="text-end">
                <span class="d-block fw-semibold"><?= htmlspecialchars($namaPengguna) ?></span>
                <span class="d-block small text-secondary"><?= $labelPeran ?></span>
            </span>
        </div>
    </header>
