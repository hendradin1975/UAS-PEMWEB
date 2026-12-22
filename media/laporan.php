<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Laporan Prestasi';
$statusDiizinkan = ['semua', 'terkirim', 'tolak', 'terbit'];
$kategoriDiizinkan = ['akademik', 'nonakademik'];
$tingkatDiizinkan = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];
$pesanFilter = [];

$bacaTanggal = static function (string $namaParameter, string $label, array &$pesanFilter): string {
    if (!isset($_GET[$namaParameter]) || $_GET[$namaParameter] === '') {
        return '';
    }

    $nilai = $_GET[$namaParameter];
    if (!is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
        $pesanFilter[] = $label . ' tidak valid.';
        return '';
    }

    $tanggal = DateTime::createFromFormat('!Y-m-d', $nilai);
    $kesalahanTanggal = DateTime::getLastErrors();
    $adaKesalahanTanggal = $kesalahanTanggal !== false
        && ($kesalahanTanggal['warning_count'] > 0 || $kesalahanTanggal['error_count'] > 0);
    if (
        $tanggal === false
        || $adaKesalahanTanggal
        || $tanggal->format('Y-m-d') !== $nilai
    ) {
        $pesanFilter[] = $label . ' tidak valid.';
        return '';
    }

    return $nilai;
};

$tanggalMulai = $bacaTanggal('tanggal_mulai', 'Tanggal mulai', $pesanFilter);
$tanggalAkhir = $bacaTanggal('tanggal_akhir', 'Tanggal akhir', $pesanFilter);
if ($tanggalMulai !== '' && $tanggalAkhir !== '' && $tanggalMulai > $tanggalAkhir) {
    $pesanFilter[] = 'Tanggal mulai tidak boleh melewati tanggal akhir.';
    $tanggalMulai = '';
    $tanggalAkhir = '';
}

$statusFilter = 'semua';
if (isset($_GET['status'])) {
    if (is_string($_GET['status']) && in_array($_GET['status'], $statusDiizinkan, true)) {
        $statusFilter = $_GET['status'];
    } else {
        $pesanFilter[] = 'Filter status tidak valid.';
    }
}

$kategoriFilter = 'semua';
if (isset($_GET['kategori'])) {
    if (is_string($_GET['kategori']) && in_array($_GET['kategori'], array_merge(['semua'], $kategoriDiizinkan), true)) {
        $kategoriFilter = $_GET['kategori'];
    } else {
        $pesanFilter[] = 'Filter kategori tidak valid.';
    }
}

$tingkatFilter = 'semua';
if (isset($_GET['tingkat'])) {
    if (is_string($_GET['tingkat']) && in_array($_GET['tingkat'], array_merge(['semua'], $tingkatDiizinkan), true)) {
        $tingkatFilter = $_GET['tingkat'];
    } else {
        $pesanFilter[] = 'Filter tingkat tidak valid.';
    }
}

$ikatParameter = static function (mysqli_stmt $statement, string $jenis, array &$nilai): void {
    if ($jenis === '') {
        return;
    }

    $argumen = [$jenis];
    foreach ($nilai as $indeks => &$item) {
        $argumen[] = &$nilai[$indeks];
    }
    unset($item);
    call_user_func_array([$statement, 'bind_param'], $argumen);
};

$daftarPengajuan = [];
$jumlahStatus = ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
$pesanKesalahan = '';
$dataSiap = false;
$kondisi = [];
$parameter = [];
$jenisParameter = '';

if ($tanggalMulai !== '') {
    $kondisi[] = 'p.dibuat_pada >= ?';
    $parameter[] = $tanggalMulai . ' 00:00:00';
    $jenisParameter .= 's';
}
if ($tanggalAkhir !== '') {
    $tanggalAkhirObjek = new DateTimeImmutable($tanggalAkhir);
    $tanggalBerikutnya = $tanggalAkhirObjek->modify('+1 day')->format('Y-m-d');
    $kondisi[] = 'p.dibuat_pada < ?';
    $parameter[] = $tanggalBerikutnya . ' 00:00:00';
    $jenisParameter .= 's';
}
if ($statusFilter !== 'semua') {
    $kondisi[] = 'p.status = ?';
    $parameter[] = $statusFilter;
    $jenisParameter .= 's';
}
if ($kategoriFilter !== 'semua') {
    $kondisi[] = 'p.kategori = ?';
    $parameter[] = $kategoriFilter;
    $jenisParameter .= 's';
}
if ($tingkatFilter !== 'semua') {
    $kondisi[] = 'p.tingkat_kegiatan = ?';
    $parameter[] = $tingkatFilter;
    $jenisParameter .= 's';
}
$klausaWhere = $kondisi ? ' WHERE ' . implode(' AND ', $kondisi) : '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';
    $pernyataan = $koneksi->prepare(
        'SELECT p.id_pengajuan, p.dibuat_pada, u.nama_lengkap, u.nomor_identitas,
            p.judul, p.kategori, p.subkategori, p.tingkat_kegiatan, p.status
        FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna' .
        $klausaWhere .
        ' ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC'
    );
    $parameterEksekusi = $parameter;
    $ikatParameter($pernyataan, $jenisParameter, $parameterEksekusi);
    $pernyataan->execute();
    $pernyataan->bind_result(
        $idPengajuan,
        $dibuatPada,
        $namaMahasiswa,
        $nomorIdentitas,
        $judulPrestasi,
        $kategori,
        $subkategori,
        $tingkatKegiatan,
        $statusPengajuan
    );

    while ($pernyataan->fetch()) {
        $daftarPengajuan[] = [
            'id_pengajuan' => $idPengajuan,
            'dibuat_pada' => $dibuatPada,
            'nama_lengkap' => $namaMahasiswa,
            'nomor_identitas' => $nomorIdentitas,
            'judul' => $judulPrestasi,
            'kategori' => $kategori,
            'subkategori' => $subkategori,
            'tingkat_kegiatan' => $tingkatKegiatan,
            'status' => $statusPengajuan,
        ];
        if (isset($jumlahStatus[$statusPengajuan])) {
            $jumlahStatus[$statusPengajuan]++;
        }
    }
    $pernyataan->close();
    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat laporan prestasi RAMS: ' . $exception->getMessage());
    $pesanKesalahan = 'Laporan belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
}

$escape = static function ($nilai): string {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
};
$labelStatus = [
    'terkirim' => ['nama' => 'Terkirim', 'kelas' => 'rams-badge-terkirim'],
    'tolak' => ['nama' => 'Ditolak', 'kelas' => 'rams-badge-tolak'],
    'terbit' => ['nama' => 'Terbit', 'kelas' => 'rams-badge-terbit'],
];
$formatLabel = static function (string $nilai): string {
    return ucwords(str_replace('_', ' ', $nilai));
};

$periode = 'Semua tanggal';
if ($tanggalMulai !== '' && $tanggalAkhir !== '') {
    $periode = date('d/m/Y', strtotime($tanggalMulai)) . ' - ' . date('d/m/Y', strtotime($tanggalAkhir));
} elseif ($tanggalMulai !== '') {
    $periode = 'Mulai ' . date('d/m/Y', strtotime($tanggalMulai));
} elseif ($tanggalAkhir !== '') {
    $periode = 'Sampai ' . date('d/m/Y', strtotime($tanggalAkhir));
}
$filterAktif = [];
if ($statusFilter !== 'semua') {
    $filterAktif[] = 'Status: ' . ($labelStatus[$statusFilter]['nama'] ?? $statusFilter);
}
if ($kategoriFilter !== 'semua') {
    $filterAktif[] = 'Kategori: ' . $formatLabel($kategoriFilter);
}
if ($tingkatFilter !== 'semua') {
    $filterAktif[] = 'Tingkat: ' . $formatLabel($tingkatFilter);
}
$ringkasanFilter = $filterAktif ? implode(' | ', $filterAktif) : 'Semua status, kategori, dan tingkat';
$tanggalCetak = date('d/m/Y H:i');

$pesanSukses = $_SESSION['pesan_sukses'] ?? '';
$pesanGagal = $_SESSION['pesan_gagal'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_gagal']);
if (!is_string($pesanSukses)) {
    $pesanSukses = '';
}
if (!is_string($pesanGagal)) {
    $pesanGagal = '';
}

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php';
?>
<main class="rams-content">
    <div class="container-fluid">
        <header class="rams-print-header mb-4">
            <h1 class="h3 mb-1">RAMS - Laporan Prestasi</h1>
            <p class="mb-1">Program Studi Sistem Informasi</p>
            <p class="mb-1">Periode: <?= $escape($periode) ?></p>
            <p class="mb-0">Dicetak pada: <?= $escape($tanggalCetak) ?> | <?= $escape($ringkasanFilter) ?></p>
        </header>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 rams-report-actions">
            <div>
                <h1 class="h3 rams-page-title mb-1">Laporan Prestasi</h1>
                <p class="text-secondary mb-0">
                    Periode: <strong><?= $escape($periode) ?></strong>
                    <span class="d-block small"><?= $escape($ringkasanFilter) ?></span>
                </p>
            </div>
            <button class="btn btn-primary" type="button" onclick="window.print()">
                <i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak Laporan
            </button>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success alert-dismissible fade show rams-report-actions" role="alert">
                <?= $escape($pesanSukses) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanGagal !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show rams-report-actions" role="alert" data-autoclose="false">
                <?= $escape($pesanGagal) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false"><?= $escape($pesanKesalahan) ?></div>
        <?php endif; ?>
        <?php foreach ($pesanFilter as $pesan): ?>
            <div class="alert alert-warning rams-report-actions" role="alert"><?= $escape($pesan) ?></div>
        <?php endforeach; ?>

        <section class="card mb-4 rams-report-filter rams-report-actions" aria-labelledby="judulFilterLaporan">
            <div class="card-body">
                <h2 id="judulFilterLaporan" class="h5 mb-3">Filter Laporan</h2>
                <form method="get" action="<?= $escape($jalurAkar . '/media/laporan.php') ?>" class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tanggalMulai" class="form-label">Tanggal mulai</label>
                        <input class="form-control" id="tanggalMulai" name="tanggal_mulai" type="date"
                            value="<?= $escape($tanggalMulai) ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tanggalAkhir" class="form-label">Tanggal akhir</label>
                        <input class="form-control" id="tanggalAkhir" name="tanggal_akhir" type="date"
                            value="<?= $escape($tanggalAkhir) ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="statusLaporan" class="form-label">Status</label>
                        <select class="form-select" id="statusLaporan" name="status">
                            <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
                            <option value="terkirim" <?= $statusFilter === 'terkirim' ? 'selected' : '' ?>>Terkirim</option>
                            <option value="tolak" <?= $statusFilter === 'tolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="terbit" <?= $statusFilter === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="kategoriLaporan" class="form-label">Kategori</label>
                        <select class="form-select" id="kategoriLaporan" name="kategori">
                            <option value="semua" <?= $kategoriFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
                            <option value="akademik" <?= $kategoriFilter === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                            <option value="nonakademik" <?= $kategoriFilter === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="tingkatLaporan" class="form-label">Tingkat</label>
                        <select class="form-select" id="tingkatLaporan" name="tingkat">
                            <option value="semua" <?= $tingkatFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
                            <?php foreach ($tingkatDiizinkan as $tingkat): ?>
                                <option value="<?= $escape($tingkat) ?>" <?= $tingkatFilter === $tingkat ? 'selected' : '' ?>>
                                    <?= $escape($formatLabel($tingkat)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-lg-2 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit">Tampilkan</button>
                        <a class="btn btn-outline-secondary" href="<?= $escape($jalurAkar . '/media/laporan.php') ?>">Reset</a>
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

            <section class="card" aria-labelledby="judulTabelLaporan">
                <div class="card-body">
                    <div class="mb-3">
                        <h2 id="judulTabelLaporan" class="h5 mb-1">Rekapitulasi Pengajuan</h2>
                        <p class="small text-secondary mb-0">Periode <?= $escape($periode) ?></p>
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
                                            <td class="text-nowrap"><?= $escape(date('d/m/Y', strtotime($pengajuan['dibuat_pada']))) ?></td>
                                            <td><?= $escape($pengajuan['nama_lengkap']) ?></td>
                                            <td><?= $pengajuan['nomor_identitas'] !== null && $pengajuan['nomor_identitas'] !== ''
                                                ? $escape($pengajuan['nomor_identitas'])
                                                : '-' ?></td>
                                            <td>
                                                <span class="fw-semibold"><?= $escape($pengajuan['judul']) ?></span>
                                                <span class="d-block small text-secondary"><?= $escape($pengajuan['subkategori']) ?></span>
                                            </td>
                                            <td>
                                                <?= $escape($formatLabel($pengajuan['kategori'])) ?>
                                                <span class="d-block small text-secondary"><?= $escape($formatLabel($pengajuan['tingkat_kegiatan'])) ?></span>
                                            </td>
                                            <td><span class="badge <?= $escape($status['kelas']) ?>"><?= $escape($status['nama']) ?></span></td>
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