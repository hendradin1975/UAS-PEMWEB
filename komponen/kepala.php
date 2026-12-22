<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$judulAktif = 'RAMS';
if (isset($judulHalaman) && is_string($judulHalaman) && trim($judulHalaman) !== '') {
    $judulAktif = trim($judulHalaman);
} elseif (isset($judul_halaman) && is_string($judul_halaman) && trim($judul_halaman) !== '') {
    $judulAktif = trim($judul_halaman);
} elseif (isset($judul) && is_string($judul) && trim($judul) !== '') {
    $judulAktif = trim($judul);
}

$jalurSkrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$direktoriSkrip = dirname($jalurSkrip);
$folderSkrip = basename($direktoriSkrip);
if (in_array($folderSkrip, ['mahasiswa', 'media', 'pemeriksaan'], true)) {
    $jalurAkar = dirname($direktoriSkrip);
} else {
    $jalurAkar = $direktoriSkrip;
}

$jalurAkar = rtrim($jalurAkar, '/');
if ($jalurAkar === '.' || $jalurAkar === '/') {
    $jalurAkar = '';
}

$namaPengguna = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
if (!is_string($namaPengguna) || trim($namaPengguna) === '') {
    $namaPengguna = 'Pengguna';
}

$roleSession = $_SESSION['role'] ?? $_SESSION['peran'] ?? '';
$rolePengguna = is_string($roleSession) ? strtolower(trim($roleSession)) : '';
if (in_array($rolePengguna, ['media', 'tim media', 'tim_media', 'tim-media'], true)) {
    $labelRole = 'Tim Media';
} elseif ($rolePengguna === 'mahasiswa') {
    $labelRole = 'Mahasiswa';
} else {
    $labelRole = 'Pengguna';
}

$profilMahasiswaTersedia = $labelRole === 'Mahasiswa' && is_file(__DIR__ . '/../mahasiswa/profil.php');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judulAktif, ENT_QUOTES, 'UTF-8') ?> | RAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
    <!-- $dasar = '../' diisi oleh halaman di dalam subfolder (mahasiswa/, media/) -->
    <link rel="stylesheet" href="<?= $dasar ?? '' ?>aset/css/gaya.css">
</head>

<body>
    <header class="navbar rams-topbar sticky-top">
        <div class="container-fluid">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-primary d-md-none" id="toggleSidebar" type="button"
                    aria-label="Buka atau tutup menu navigasi" aria-controls="ramsSidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <span class="rams-topbar-title"><?= htmlspecialchars($judulAktif, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" type="button"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-regular fa-circle-user" aria-hidden="true"></i>
                    <span class="text-start">
                        <span class="d-block fw-semibold"><?= htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="d-block small text-secondary"><?= htmlspecialchars($labelRole, ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($profilMahasiswaTersedia): ?>
                        <li>
                            <a class="dropdown-item" href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/mahasiswa/profil.php">
                                <i class="fa-regular fa-user me-2" aria-hidden="true"></i>Profil
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                    <?php endif; ?>
                    <li>
                        <a class="dropdown-item text-danger" href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/keluar.php">
                            <i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>
