<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Dashboard Tim Media';
$namaMedia = $_SESSION['nama_lengkap'];

// Sapaan mengikuti jam sekarang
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
$pesanKesalahan = '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    // 1. Hitung pengajuan untuk setiap status
    $statistikPengajuan = ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
    $hasil = $koneksi->query("SELECT status, COUNT(*) AS jumlah FROM pengajuan GROUP BY status");
    while ($baris = $hasil->fetch_assoc()) {
        $statistikPengajuan[$baris['status']] = $baris['jumlah'];
    }
    $statistikPengajuan['total'] = array_sum($statistikPengajuan);

    // 2. Ambil lima pengajuan terbaru
    $hasil = $koneksi->query(
        "SELECT p.*, u.nama_lengkap
         FROM pengajuan AS p
         INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
         ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC
         LIMIT 5"
    );
    $pengajuanTerbaru = $hasil->fetch_all(MYSQLI_ASSOC);

    $dashboardSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat dashboard: ' . $exception->getMessage());
    $pesanKesalahan = 'Data dashboard belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
}

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php';
?>
<main class="rams-content">
    <div class="container-fluid">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 rams-page-title mb-1">Dashboard Tim Media</h1>
                <p class="text-secondary mb-0">
                    <?= $sapaan ?>,
                    <?= htmlspecialchars($namaMedia) ?>. Berikut ringkasan pengajuan prestasi.
                </p>
            </div>
            <div class="text-secondary">
                <i class="fa-regular fa-calendar me-2" aria-hidden="true"></i>
                <time datetime="<?= date('Y-m-d') ?>">
                    <?= date('d/m/Y') ?>
                </time>
            </div>
        </div>

        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanKesalahan) ?>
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
                        <div class="card rams-card rams-stat-card h-100 <?= $kartu['kelas'] ?>">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-secondary mb-1"><?= $kartu['judul'] ?></p>
                                    <p class="h3 mb-0"><?= number_format((int) $kartu['nilai'], 0, ',', '.') ?></p>
                                </div>
                                <span class="rams-stat-icon" aria-hidden="true">
                                    <i class="fa-solid <?= $kartu['ikon'] ?>"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card rams-card mb-4">
                <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                    <h2 class="h5 mb-0">Pengajuan Terbaru</h2>
                    <a class="btn btn-sm btn-outline-primary" href="pengajuan.php">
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
                                        <td class="fw-semibold"><?= htmlspecialchars($pengajuan['judul']) ?></td>
                                        <td><?= htmlspecialchars($pengajuan['nama_lengkap']) ?></td>
                                        <td>
                                            <?= $tanggalPengajuan !== false ? date('d/m/Y', $tanggalPengajuan) : '-' ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $badgeStatus['kelas'] ?>">
                                                <?= $badgeStatus['label'] ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-primary"
                                                href="detail_pengajuan.php?id_pengajuan=<?= (int) $pengajuan['id_pengajuan'] ?>">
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
                    ['judul' => 'Pengelolaan Pengajuan', 'deskripsi' => 'Periksa dan kelola pengajuan prestasi.', 'ikon' => 'fa-clipboard-check', 'tautan' => 'pengajuan.php'],
                    ['judul' => 'Publikasi', 'deskripsi' => 'Kelola tautan publikasi prestasi.', 'ikon' => 'fa-bullhorn', 'tautan' => 'publikasi.php'],
                    ['judul' => 'Pengelolaan Pengguna', 'deskripsi' => 'Lihat daftar pengguna RAMS.', 'ikon' => 'fa-users', 'tautan' => 'pengguna.php'],
                    ['judul' => 'Laporan', 'deskripsi' => 'Lihat ringkasan laporan prestasi.', 'ikon' => 'fa-chart-column', 'tautan' => 'laporan.php'],
                ];
                ?>
                <?php foreach ($pintasan as $item): ?>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <a class="card rams-card rams-shortcut-card h-100 text-decoration-none"
                            href="<?= $item['tautan'] ?>">
                            <div class="card-body">
                                <i class="fa-solid <?= $item['ikon'] ?> text-primary mb-3" aria-hidden="true"></i>
                                <h3 class="h6 text-primary"><?= $item['judul'] ?></h3>
                                <p class="small text-secondary mb-0"><?= $item['deskripsi'] ?></p>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
