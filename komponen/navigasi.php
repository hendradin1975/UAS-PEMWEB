<?php
$fileHalaman = basename($_SERVER['SCRIPT_NAME']);

// 'aktif' berisi nama file yang membuat menu tersebut menyala
if ($_SESSION['peran'] === 'mahasiswa') {
    $menuNavigasi = [
        ['label' => 'Dashboard', 'tautan' => 'dasbor.php', 'ikon' => 'fa-table-cells-large', 'aktif' => ['dasbor.php']],
        ['label' => 'Pengajuan Saya', 'tautan' => 'pengajuan.php', 'ikon' => 'fa-file-lines', 'aktif' => ['pengajuan.php', 'detail_pengajuan.php', 'ubah_pengajuan.php']],
        ['label' => 'Pengajuan Baru', 'tautan' => 'tambah_pengajuan.php', 'ikon' => 'fa-square-plus', 'aktif' => ['tambah_pengajuan.php']],
        ['label' => 'Profil', 'tautan' => 'profil.php', 'ikon' => 'fa-id-badge', 'aktif' => ['profil.php']],
    ];
} else {
    $menuNavigasi = [
        ['label' => 'Dashboard', 'tautan' => 'dasbor.php', 'ikon' => 'fa-table-cells-large', 'aktif' => ['dasbor.php']],
        ['label' => 'Daftar Pengajuan', 'tautan' => 'pengajuan.php', 'ikon' => 'fa-file-lines', 'aktif' => ['pengajuan.php', 'detail_pengajuan.php']],
        ['label' => 'Publikasi', 'tautan' => 'publikasi.php', 'ikon' => 'fa-bullhorn', 'aktif' => ['publikasi.php']],
        ['label' => 'Pengguna', 'tautan' => 'pengguna.php', 'ikon' => 'fa-users', 'aktif' => ['pengguna.php']],
        ['label' => 'Rekapitulasi', 'tautan' => 'laporan.php', 'ikon' => 'fa-chart-column', 'aktif' => ['laporan.php']],
    ];
}
?>
<aside class="rams-sidebar" id="ramsSidebar" aria-label="Navigasi utama">
    <a class="rams-sidebar-brand text-decoration-none" href="dasbor.php" aria-label="RAMS - Beranda">
        <span class="rams-sidebar-logo"></span>
        <span class="rams-sidebar-brand-text">RAMS</span>
    </a>

    <nav class="rams-sidebar-menu nav flex-column">
        <?php foreach ($menuNavigasi as $item): ?>
            <a class="nav-link <?= in_array($fileHalaman, $item['aktif']) ? 'active' : '' ?>"
                href="<?= $item['tautan'] ?>" title="<?= $item['label'] ?>">
                <i class="fa-solid <?= $item['ikon'] ?>"></i>
                <span class="rams-sidebar-label"><?= $item['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="rams-sidebar-footer">
        <a class="btn w-100" href="../keluar.php" title="Keluar" aria-label="Keluar">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
        </a>
    </div>
</aside>
