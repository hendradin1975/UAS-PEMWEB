<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Laporan Prestasi';
$daftarTingkat = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];
$labelStatus = [
    'terkirim' => ['nama' => 'Terkirim', 'kelas' => 'rams-badge-terkirim'],
    'tolak' => ['nama' => 'Ditolak', 'kelas' => 'rams-badge-tolak'],
    'terbit' => ['nama' => 'Terbit', 'kelas' => 'rams-badge-terbit'],
];

// Isian dari formulir filter
$tanggalMulai = $_GET['tanggal_mulai'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$kategoriFilter = $_GET['kategori'] ?? '';
$tingkatFilter = $_GET['tingkat'] ?? '';

$dataSiap = false;
$pesanKesalahan = '';
$jumlahStatus = ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
$rekap = ['Per Kategori' => [], 'Per Tingkat' => [], 'Per Bulan' => []];

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    // Ambil pengajuan sesuai filter. Filter yang kosong ('') dilewati.
    $stmt = $koneksi->prepare(
        "SELECT p.*, u.nama_lengkap, u.nomor_identitas
         FROM pengajuan AS p
         INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
         WHERE DATE(p.dibuat_pada) BETWEEN ? AND ?
           AND (? = '' OR p.status = ?)
           AND (? = '' OR p.kategori = ?)
           AND (? = '' OR p.tingkat_kegiatan = ?)
         ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC"
    );
    $dari = $tanggalMulai ?: '1000-01-01';
    $sampai = $tanggalAkhir ?: '9999-12-31';
    $stmt->bind_param('ssssssss', $dari, $sampai, $statusFilter, $statusFilter,
        $kategoriFilter, $kategoriFilter, $tingkatFilter, $tingkatFilter);
    $stmt->execute();
    $daftarPengajuan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Hitung rekap per status, kategori, tingkat, dan bulan
    foreach ($daftarPengajuan as $p) {
        $jumlahStatus[$p['status']]++;
        $bulan = date('m/Y', strtotime($p['dibuat_pada']));
        $rekap['Per Kategori'][$p['kategori']] = ($rekap['Per Kategori'][$p['kategori']] ?? 0) + 1;
        $rekap['Per Tingkat'][$p['tingkat_kegiatan']] = ($rekap['Per Tingkat'][$p['tingkat_kegiatan']] ?? 0) + 1;
        $rekap['Per Bulan'][$bulan] = ($rekap['Per Bulan'][$bulan] ?? 0) + 1;
    }
    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat laporan: ' . $exception->getMessage());
    $pesanKesalahan = 'Laporan belum dapat dimuat. Periksa filter dan database RAMS, lalu coba lagi.';
}

// Tulisan periode dan filter untuk judul laporan
$periode = 'Semua tanggal';
if ($tanggalMulai !== '' || $tanggalAkhir !== '') {
    $awal = $tanggalMulai !== '' ? date('d/m/Y', strtotime($tanggalMulai)) : 'awal';
    $akhir = $tanggalAkhir !== '' ? date('d/m/Y', strtotime($tanggalAkhir)) : 'sekarang';
    $periode = $awal . ' - ' . $akhir;
}
$ringkasanFilter = 'Status: ' . ($labelStatus[$statusFilter]['nama'] ?? 'Semua')
    . ' | Kategori: ' . ucwords($kategoriFilter ?: 'Semua')
    . ' | Tingkat: ' . ucwords(str_replace('_', ' ', $tingkatFilter ?: 'Semua'));
$tanggalCetak = date('d/m/Y H:i');

// Pesan dari proses sebelumnya, ditampilkan satu kali saja
$pesanSukses = $_SESSION['pesan_sukses'] ?? '';
$pesanGagal = $_SESSION['pesan_gagal'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_gagal']);

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php';
?>
<main class="rams-content">
    <div class="container-fluid">
        <header class="rams-print-header mb-4">
            <h1 class="h3 mb-1">RAMS - Laporan Prestasi</h1>
            <p class="mb-1">Program Studi Sistem Informasi</p>
            <p class="mb-1">Periode: <?= htmlspecialchars($periode) ?></p>
            <p class="mb-0">Dicetak pada: <?= htmlspecialchars($tanggalCetak) ?> | <?= htmlspecialchars($ringkasanFilter) ?></p>
        </header>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 rams-report-actions">
            <div>
                <h1 class="h3 rams-page-title mb-1">Laporan Prestasi</h1>
                <p class="text-secondary mb-0">
                    Periode: <strong><?= htmlspecialchars($periode) ?></strong>
                    <span class="d-block small"><?= htmlspecialchars($ringkasanFilter) ?></span>
                </p>
            </div>
            <button class="btn btn-primary" type="button" onclick="window.print()">
                <i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak Laporan
            </button>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success alert-dismissible fade show rams-report-actions" role="alert">
                <?= htmlspecialchars($pesanSukses) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanGagal !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show rams-report-actions" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanGagal) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false"><?= htmlspecialchars($pesanKesalahan) ?></div>
        <?php endif; ?>

        <section class="card mb-4 rams-report-filter rams-report-actions" aria-labelledby="judulFilterLaporan">
            <div class="card-body">
                <h2 id="judulFilterLaporan" class="h5 mb-3">Filter Laporan</h2>
                <form method="get" action="laporan.php" class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tanggalMulai" class="form-label">Tanggal mulai</label>
                        <input class="form-control" id="tanggalMulai" name="tanggal_mulai" type="date"
                            value="<?= htmlspecialchars($tanggalMulai) ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tanggalAkhir" class="form-label">Tanggal akhir</label>
                        <input class="form-control" id="tanggalAkhir" name="tanggal_akhir" type="date"
                            value="<?= htmlspecialchars($tanggalAkhir) ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="statusLaporan" class="form-label">Status</label>
                        <select class="form-select" id="statusLaporan" name="status">
                            <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua</option>
                            <option value="terkirim" <?= $statusFilter === 'terkirim' ? 'selected' : '' ?>>Terkirim</option>
                            <option value="tolak" <?= $statusFilter === 'tolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="terbit" <?= $statusFilter === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="kategoriLaporan" class="form-label">Kategori</label>
                        <select class="form-select" id="kategoriLaporan" name="kategori">
                            <option value="" <?= $kategoriFilter === '' ? 'selected' : '' ?>>Semua</option>
                            <option value="akademik" <?= $kategoriFilter === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                            <option value="nonakademik" <?= $kategoriFilter === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tingkatLaporan" class="form-label">Tingkat</label>
                        <select class="form-select" id="tingkatLaporan" name="tingkat">
                            <option value="" <?= $tingkatFilter === '' ? 'selected' : '' ?>>Semua</option>
                            <?php foreach ($daftarTingkat as $tingkat): ?>
                                <option value="<?= $tingkat ?>" <?= $tingkatFilter === $tingkat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $tingkat))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-lg-2 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit">Tampilkan</button>
                        <a class="btn btn-outline-secondary" href="laporan.php">Reset</a>
                    </div>
                </form>
                <p class="small text-secondary mt-3 mb-0">Rentang tanggal menggunakan tanggal pengajuan.</p>
            </div>
        </section>

        <?php if ($dataSiap): ?>
            <section class="row g-3 mb-4" aria-label="Ringkasan laporan">
                <div class="col-6 col-xl-3">
                    <div class="card h-100 rams-stat-card">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Total Data</p>
                            <p class="h3 mb-0"><?= count($daftarPengajuan) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 rams-stat-card rams-stat-terkirim">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Terkirim</p>
                            <p class="h3 mb-0"><?= $jumlahStatus['terkirim'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 rams-stat-card rams-stat-tolak">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Ditolak</p>
                            <p class="h3 mb-0"><?= $jumlahStatus['tolak'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 rams-stat-card rams-stat-terbit">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Terbit</p>
                            <p class="h3 mb-0"><?= $jumlahStatus['terbit'] ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="row g-3 mb-4" aria-label="Rekap per kelompok">
                <?php foreach ($rekap as $judulRekap => $isiRekap): ?>
                    <div class="col-12 col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h2 class="h6 fw-bold"><?= $judulRekap ?></h2>
                                <?php foreach ($isiRekap as $nama => $jumlah): ?>
                                    <div class="d-flex justify-content-between">
                                        <span><?= ucwords(str_replace('_', ' ', $nama)) ?></span>
                                        <strong><?= $jumlah ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card" aria-labelledby="judulTabelLaporan">
                <div class="card-body">
                    <div class="mb-3">
                        <h2 id="judulTabelLaporan" class="h5 mb-1">Rekapitulasi Pengajuan</h2>
                        <p class="small text-secondary mb-0">Periode <?= htmlspecialchars($periode) ?></p>
                    </div>
                    <?php if ($daftarPengajuan): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle rams-report-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">No.</th>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Nama Mahasiswa</th>
                                        <th scope="col">NIM</th>
                                        <th scope="col">Judul Prestasi</th>
                                        <th scope="col">Kategori / Tingkat</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftarPengajuan as $indeks => $pengajuan): ?>
                                        <?php $status = $labelStatus[$pengajuan['status']] ?? ['nama' => 'Tidak diketahui', 'kelas' => 'text-bg-secondary']; ?>
                                        <tr>
                                            <td><?= $indeks + 1 ?></td>
                                            <td class="text-nowrap"><?= htmlspecialchars(date('d/m/Y', strtotime($pengajuan['dibuat_pada']))) ?></td>
                                            <td><?= htmlspecialchars($pengajuan['nama_lengkap']) ?></td>
                                            <td><?= $pengajuan['nomor_identitas'] !== null && $pengajuan['nomor_identitas'] !== ''
                                                ? htmlspecialchars($pengajuan['nomor_identitas'])
                                                : '-' ?></td>
                                            <td>
                                                <span class="fw-semibold"><?= htmlspecialchars($pengajuan['judul']) ?></span>
                                                <span class="d-block small text-secondary"><?= htmlspecialchars($pengajuan['subkategori']) ?></span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $pengajuan['kategori']))) ?>
                                                <span class="d-block small text-secondary"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $pengajuan['tingkat_kegiatan']))) ?></span>
                                            </td>
                                            <td><span class="badge <?= htmlspecialchars($status['kelas']) ?>"><?= htmlspecialchars($status['nama']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-regular fa-folder-open fa-2x text-secondary mb-3" aria-hidden="true"></i>
                            <h3 class="h5">Tidak ada data pada filter ini</h3>
                            <p class="text-secondary mb-0">Ubah periode atau filter untuk melihat rekap pengajuan lainnya.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>