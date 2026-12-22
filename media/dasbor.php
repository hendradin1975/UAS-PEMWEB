<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Dashboard Tim Media';
$namaMedia = $_SESSION['nama_lengkap'] ?? 'Tim Media';
$namaMedia = is_string($namaMedia) && trim($namaMedia) !== '' ? trim($namaMedia) : 'Tim Media';

$jamSekarang = (int) date('G');
if ($jamSekarang < 11) {
    $sapaan = 'Selamat pagi';
} elseif ($jamSekarang < 15) {
    $sapaan = 'Selamat siang';
} elseif ($jamSekarang < 18) {
    $sapaan = 'Selamat sore';
} else {
    $sapaan = 'Selamat malam';
}

$dashboardSiap = false;
$statistikPengajuan = [];
$pengajuanTerbaru = [];
$pesanKesalahan = '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    $hasilStatistik = $koneksi->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'terkirim'), 0) AS terkirim,
            COALESCE(SUM(status = 'terbit'), 0) AS terbit,
            COALESCE(SUM(status = 'tolak'), 0) AS tolak
        FROM pengajuan"
    );
    $statistikPengajuan = $hasilStatistik->fetch_assoc();

    $hasilPengajuan = $koneksi->query(
        "SELECT p.id_pengajuan, p.judul, p.dibuat_pada, p.status, u.nama_lengkap
        FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
        ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC
        LIMIT 5"
    );
    while ($barisPengajuan = $hasilPengajuan->fetch_assoc()) {
        $pengajuanTerbaru[] = $barisPengajuan;
    }

    $dashboardSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat dashboard Tim Media: ' . $exception->getMessage());
    $pesanKesalahan = 'Data dashboard belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
}

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php';

$jalurAkar = $jalurAkar ?? '';
?>
<main class="rams-content">
    <div class="container-fluid">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 rams-page-title mb-1">Dashboard Tim Media</h1>
                <p class="text-secondary mb-0">
                    <?= htmlspecialchars($sapaan, ENT_QUOTES, 'UTF-8') ?>,
                    <?= htmlspecialchars($namaMedia, ENT_QUOTES, 'UTF-8') ?>. Berikut ringkasan pengajuan prestasi.
                </p>
            </div>
            <div class="text-secondary">
                <i class="fa-regular fa-calendar me-2" aria-hidden="true"></i>
                <time datetime="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(date('d/m/Y'), ENT_QUOTES, 'UTF-8') ?>
                </time>
            </div>
        </div>

        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanKesalahan, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($dashboardSiap): ?>
            <section class="row g-3 mb-4" aria-label="Statistik pengajuan">
                <?php
                $kartuStatistik = [
                    ['judul' => 'Total Pengajuan', 'nilai' => $statistikPengajuan['total'], 'ikon' => 'fa-file-lines', 'kelas' => ''],
                    ['judul' => 'Terkirim', 'nilai' => $statistikPengajuan['terkirim'], 'ikon' => 'fa-clock', 'kelas' => 'rams-stat-terkirim'],
                    ['judul' => 'Terbit', 'nilai' => $statistikPengajuan['terbit'], 'ikon' => 'fa-circle-check', 'kelas' => 'rams-stat-terbit'],
                    ['judul' => 'Ditolak', 'nilai' => $statistikPengajuan['tolak'], 'ikon' => 'fa-circle-xmark', 'kelas' => 'rams-stat-tolak'],
                ];
                ?>
                <?php foreach ($kartuStatistik as $kartu): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card rams-card rams-stat-card h-100 <?= htmlspecialchars($kartu['kelas'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-secondary mb-1"><?= htmlspecialchars($kartu['judul'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="h3 mb-0"><?= number_format((int) $kartu['nilai'], 0, ',', '.') ?></p>
                                </div>
                                <span class="rams-stat-icon" aria-hidden="true">
                                    <i class="fa-solid <?= htmlspecialchars($kartu['ikon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card rams-card mb-4">
                <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                    <h2 class="h5 mb-0">Pengajuan Terbaru</h2>
                    <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/pengajuan.php">
                        Lihat Semua Pengajuan
                    </a>
                </div>
                <?php if ($pengajuanTerbaru): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Judul Prestasi</th>
                                    <th scope="col">Nama Mahasiswa</th>
                                    <th scope="col">Tanggal Pengajuan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pengajuanTerbaru as $pengajuan): ?>
                                    <?php
                                    $status = $pengajuan['status'];
                                    $badgeStatus = [
                                        'terkirim' => ['label' => 'Terkirim', 'kelas' => 'rams-badge-terkirim'],
                                        'tolak' => ['label' => 'Ditolak', 'kelas' => 'rams-badge-tolak'],
                                        'terbit' => ['label' => 'Terbit', 'kelas' => 'rams-badge-terbit'],
                                    ][$status] ?? ['label' => 'Tidak diketahui', 'kelas' => 'text-bg-secondary'];
                                    $tanggalPengajuan = strtotime($pengajuan['dibuat_pada']);
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($pengajuan['judul'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($pengajuan['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= $tanggalPengajuan !== false ? htmlspecialchars(date('d/m/Y', $tanggalPengajuan), ENT_QUOTES, 'UTF-8') : '-' ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= htmlspecialchars($badgeStatus['kelas'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($badgeStatus['label'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-primary"
                                                href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/detail_pengajuan.php?id_pengajuan=<?= (int) $pengajuan['id_pengajuan'] ?>">
                                                Detail / Periksa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="card-body text-center py-5">
                        <i class="fa-regular fa-folder-open fa-2x text-secondary mb-3" aria-hidden="true"></i>
                        <h3 class="h6">Belum ada pengajuan</h3>
                        <p class="text-secondary mb-0">Pengajuan prestasi terbaru akan ditampilkan di bagian ini.</p>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section aria-labelledby="judul-pintasan">
            <h2 class="h5 mb-3" id="judul-pintasan">Pintasan Cepat</h2>
            <div class="row g-3">
                <?php
                $pintasan = [
                    ['judul' => 'Pengelolaan Pengajuan', 'deskripsi' => 'Periksa dan kelola pengajuan prestasi.', 'ikon' => 'fa-clipboard-check', 'tautan' => '/media/pengajuan.php'],
                    ['judul' => 'Publikasi', 'deskripsi' => 'Kelola tautan publikasi prestasi.', 'ikon' => 'fa-bullhorn', 'tautan' => '/media/publikasi.php'],
                    ['judul' => 'Pengelolaan Pengguna', 'deskripsi' => 'Lihat daftar pengguna RAMS.', 'ikon' => 'fa-users', 'tautan' => '/media/pengguna.php'],
                    ['judul' => 'Laporan', 'deskripsi' => 'Lihat ringkasan laporan prestasi.', 'ikon' => 'fa-chart-column', 'tautan' => '/media/laporan.php'],
                ];
                ?>
                <?php foreach ($pintasan as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <a class="card rams-card rams-shortcut-card h-100 text-decoration-none"
                            href="<?= htmlspecialchars($jalurAkar . $item['tautan'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="card-body">
                                <i class="fa-solid <?= htmlspecialchars($item['ikon'], ENT_QUOTES, 'UTF-8') ?> text-primary mb-3" aria-hidden="true"></i>
                                <h3 class="h6 text-primary"><?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="small text-secondary mb-0"><?= htmlspecialchars($item['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
