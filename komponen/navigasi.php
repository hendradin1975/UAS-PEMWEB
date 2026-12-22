<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roleNavigasi = $_SESSION['role'] ?? $_SESSION['peran'] ?? '';
$roleNavigasi = is_string($roleNavigasi) ? strtolower(trim($roleNavigasi)) : '';
$mahasiswaLogin = $roleNavigasi === 'mahasiswa';
$mediaLogin = in_array($roleNavigasi, ['media', 'tim media', 'tim_media', 'tim-media'], true);
$tautanBeranda = $mahasiswaLogin ? '/mahasiswa/dasbor.php' : ($mediaLogin ? '/media/dasbor.php' : '#');

if (!isset($jalurAkar)) {
    $jalurSkrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $direktoriSkrip = dirname($jalurSkrip);
    $folderSkrip = basename($direktoriSkrip);
    $jalurAkar = in_array($folderSkrip, ['mahasiswa', 'media', 'pemeriksaan'], true)
        ? dirname($direktoriSkrip)
        : $direktoriSkrip;
    $jalurAkar = rtrim($jalurAkar, '/');
    if ($jalurAkar === '.' || $jalurAkar === '/') {
        $jalurAkar = '';
    }
}

$direktoriHalaman = basename(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '')));
$fileHalaman = basename($_SERVER['SCRIPT_NAME'] ?? '');
$menuNavigasi = [];
$judulMenu = '';

if ($mahasiswaLogin) {
    $judulMenu = 'Menu Mahasiswa';
    $menuNavigasi = [
        ['label' => 'Dashboard', 'folder' => 'mahasiswa', 'tautan' => '/mahasiswa/dasbor.php', 'ikon' => 'fa-house', 'aktif' => ['dasbor.php']],
        ['label' => 'Pengajuan prestasi', 'folder' => 'mahasiswa', 'tautan' => '/mahasiswa/tambah_pengajuan.php', 'ikon' => 'fa-file-circle-plus', 'aktif' => ['tambah_pengajuan.php']],
        ['label' => 'Pengajuan saya', 'folder' => 'mahasiswa', 'tautan' => '/mahasiswa/pengajuan.php', 'ikon' => 'fa-folder-open', 'aktif' => ['pengajuan.php', 'detail_pengajuan.php', 'ubah_pengajuan.php']],
    ];

    if (is_file(__DIR__ . '/../mahasiswa/profil.php')) {
        $menuNavigasi[] = ['label' => 'Profil', 'folder' => 'mahasiswa', 'tautan' => '/mahasiswa/profil.php', 'ikon' => 'fa-user', 'aktif' => ['profil.php']];
    }
} elseif ($mediaLogin) {
    $judulMenu = 'Menu Tim Media';
    $menuNavigasi = [
        ['label' => 'Dashboard', 'folder' => 'media', 'tautan' => '/media/dasbor.php', 'ikon' => 'fa-house', 'aktif' => ['dasbor.php']],
        ['label' => 'Pengelolaan pengajuan', 'folder' => 'media', 'tautan' => '/media/pengajuan.php', 'ikon' => 'fa-clipboard-check', 'aktif' => ['pengajuan.php', 'detail_pengajuan.php']],
        ['label' => 'Publikasi', 'folder' => 'media', 'tautan' => '/media/publikasi.php', 'ikon' => 'fa-bullhorn', 'aktif' => ['publikasi.php']],
        ['label' => 'Pengelolaan pengguna', 'folder' => 'media', 'tautan' => '/media/pengguna.php', 'ikon' => 'fa-users', 'aktif' => ['pengguna.php']],
        ['label' => 'Laporan', 'folder' => 'media', 'tautan' => '/media/laporan.php', 'ikon' => 'fa-chart-column', 'aktif' => ['laporan.php']],
    ];
}
?>
<aside class="rams-sidebar" id="ramsSidebar" aria-label="Navigasi utama">
    <a class="rams-sidebar-brand text-decoration-none" aria-label="RAMS - Beranda" href="<?= htmlspecialchars($jalurAkar . $tautanBeranda, ENT_QUOTES, 'UTF-8') ?>">
        <span class="rams-sidebar-logo" aria-hidden="true"><i class="fa-solid fa-award"></i></span>
        <span class="rams-sidebar-brand-text">
            <span class="d-block fw-bold">RAMS</span>
            <span class="rams-sidebar-description">Recognition and Achievement Management System</span>
        </span>
    </a>

    <?php if ($menuNavigasi): ?>
        <div class="rams-sidebar-menu">
            <p class="rams-sidebar-heading"><?= htmlspecialchars($judulMenu, ENT_QUOTES, 'UTF-8') ?></p>
            <nav class="nav flex-column" aria-label="<?= htmlspecialchars($judulMenu, ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($menuNavigasi as $item): ?>
                    <?php $menuAktif = $direktoriHalaman === $item['folder'] && in_array($fileHalaman, $item['aktif'], true); ?>
                    <a class="nav-link<?= $menuAktif ? ' active' : '' ?>"
                        href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') . $item['tautan'] ?>"
                        aria-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
                        title="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $menuAktif ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid <?= htmlspecialchars($item['ikon'], ENT_QUOTES, 'UTF-8') ?> me-2" aria-hidden="true"></i>
                        <span class="rams-sidebar-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    <?php else: ?>
        <p class="rams-sidebar-heading">Role pengguna tidak dikenali</p>
    <?php endif; ?>

    <div class="rams-sidebar-footer">
        <a class="btn btn-outline-light w-100 text-start" aria-label="Keluar" title="Keluar"
            href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/keluar.php">
            <i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>
            <span class="rams-sidebar-label">Keluar</span>
        </a>
    </div>
</aside>
