<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Pengelolaan Pengajuan';
$statusDiizinkan = ['semua', 'terkirim', 'tolak', 'terbit'];
$kategoriDiizinkan = ['akademik', 'nonakademik'];
$pesanFilter = [];

$cari = '';
if (isset($_GET['cari'])) {
    if (is_string($_GET['cari']) && strlen($_GET['cari']) <= 1020) {
        $cari = trim($_GET['cari']);
    } else {
        $pesanFilter[] = 'Kata kunci pencarian tidak valid.';
    }
}

$statusFilter = '';
if (isset($_GET['status']) && $_GET['status'] !== '') {
    if (is_string($_GET['status']) && in_array($_GET['status'], $statusDiizinkan, true)) {
        $statusFilter = $_GET['status'] === 'semua' ? '' : $_GET['status'];
    } else {
        $pesanFilter[] = 'Status filter tidak valid.';
    }
}

$kategoriFilter = '';
if (isset($_GET['kategori']) && $_GET['kategori'] !== '') {
    if (is_string($_GET['kategori']) && in_array($_GET['kategori'], $kategoriDiizinkan, true)) {
        $kategoriFilter = $_GET['kategori'];
    } else {
        $pesanFilter[] = 'Kategori filter tidak valid.';
    }
}

$tahunFilter = '';
if (isset($_GET['tahun']) && $_GET['tahun'] !== '') {
    $tahunValid = is_string($_GET['tahun']) && preg_match('/^\d{4}$/', $_GET['tahun']) === 1;
    $tahun = $tahunValid ? (int) $_GET['tahun'] : 0;
    if ($tahunValid && $tahun >= 1900 && $tahun <= (int) date('Y') + 1) {
        $tahunFilter = (string) $tahun;
    } else {
        $pesanFilter[] = 'Tahun pengajuan tidak valid.';
    }
}

$halaman = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT);
if ($halaman === false || $halaman < 1) {
    $halaman = 1;
    $pesanFilter[] = 'Nomor halaman tidak valid.';
}

$perHalaman = 10;
$jumlahStatus = null;
$jumlahTotalKeseluruhan = 0;
$jumlahData = 0;
$jumlahHalaman = 1;
$daftarPengajuan = [];
$dataSiap = false;
$pesanKesalahan = '';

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

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    $hasilStatus = $koneksi->query(
        "SELECT
            COALESCE(SUM(status = 'terkirim'), 0) AS terkirim,
            COALESCE(SUM(status = 'tolak'), 0) AS tolak,
            COALESCE(SUM(status = 'terbit'), 0) AS terbit
        FROM pengajuan"
    );
    $jumlahStatus = $hasilStatus->fetch_assoc();
    $jumlahTotalKeseluruhan = (int) $jumlahStatus['terkirim']
        + (int) $jumlahStatus['tolak']
        + (int) $jumlahStatus['terbit'];

    $kondisi = [];
    $parameterFilter = [];
    $jenisParameterFilter = '';

    if ($cari !== '') {
        $kondisi[] = '(u.nama_lengkap LIKE ? OR u.nomor_identitas LIKE ? OR p.judul LIKE ?)';
        $kataKunci = '%' . $cari . '%';
        array_push($parameterFilter, $kataKunci, $kataKunci, $kataKunci);
        $jenisParameterFilter .= 'sss';
    }
    if ($statusFilter !== '') {
        $kondisi[] = 'p.status = ?';
        $parameterFilter[] = $statusFilter;
        $jenisParameterFilter .= 's';
    }
    if ($kategoriFilter !== '') {
        $kondisi[] = 'p.kategori = ?';
        $parameterFilter[] = $kategoriFilter;
        $jenisParameterFilter .= 's';
    }
    if ($tahunFilter !== '') {
        $tahunMulai = $tahunFilter . '-01-01 00:00:00';
        $tahunBerikutnya = sprintf('%04d-01-01 00:00:00', (int) $tahunFilter + 1);
        $kondisi[] = 'p.dibuat_pada >= ? AND p.dibuat_pada < ?';
        array_push($parameterFilter, $tahunMulai, $tahunBerikutnya);
        $jenisParameterFilter .= 'ss';
    }

    $klausaWhere = $kondisi ? ' WHERE ' . implode(' AND ', $kondisi) : '';
    $tabelPengajuan = ' FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna' . $klausaWhere;

    $pernyataanJumlah = $koneksi->prepare('SELECT COUNT(*)' . $tabelPengajuan);
    $parameterJumlah = $parameterFilter;
    $ikatParameter($pernyataanJumlah, $jenisParameterFilter, $parameterJumlah);
    $pernyataanJumlah->execute();
    $pernyataanJumlah->bind_result($jumlahData);
    $pernyataanJumlah->fetch();
    $pernyataanJumlah->close();
    $jumlahData = (int) $jumlahData;

    $jumlahHalaman = max(1, (int) ceil($jumlahData / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    $pernyataanPengajuan = $koneksi->prepare(
        'SELECT p.id_pengajuan, p.judul, p.dibuat_pada, p.status, p.kategori,
            u.nama_lengkap, u.nomor_identitas' .
        $tabelPengajuan .
        ' ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC LIMIT ? OFFSET ?'
    );
    $parameterDaftar = $parameterFilter;
    $parameterDaftar[] = $perHalaman;
    $parameterDaftar[] = $offset;
    $ikatParameter($pernyataanPengajuan, $jenisParameterFilter . 'ii', $parameterDaftar);
    $pernyataanPengajuan->execute();
    $pernyataanPengajuan->bind_result(
        $idPengajuan,
        $judulPrestasi,
        $dibuatPada,
        $statusPengajuan,
        $kategoriPengajuan,
        $namaMahasiswa,
        $nomorIdentitas
    );

    while ($pernyataanPengajuan->fetch()) {
        $daftarPengajuan[] = [
            'id_pengajuan' => $idPengajuan,
            'judul' => $judulPrestasi,
            'dibuat_pada' => $dibuatPada,
            'status' => $statusPengajuan,
            'kategori' => $kategoriPengajuan,
            'nama_lengkap' => $namaMahasiswa,
            'nomor_identitas' => $nomorIdentitas,
        ];
    }
    $pernyataanPengajuan->close();

    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat pengelolaan pengajuan Tim Media: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar pengajuan belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
}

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
        <div class="mb-4">
            <h1 class="h3 rams-page-title mb-1">Pengelolaan Pengajuan</h1>
            <p class="text-secondary mb-0">Cari, filter, dan periksa pengajuan prestasi mahasiswa.</p>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanGagal !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanGagal, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanKesalahan, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php foreach ($pesanFilter as $pesan): ?>
            <div class="alert alert-warning" role="alert">
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endforeach; ?>

        <?php if ($dataSiap): ?>
            <section class="row g-3 mb-4" aria-label="Ringkasan status pengajuan">
                <?php
                $kartuStatus = [
                    ['judul' => 'Terkirim', 'jumlah' => $jumlahStatus['terkirim'], 'kelas' => 'rams-stat-terkirim'],
                    ['judul' => 'Ditolak', 'jumlah' => $jumlahStatus['tolak'], 'kelas' => 'rams-stat-tolak'],
                    ['judul' => 'Terbit', 'jumlah' => $jumlahStatus['terbit'], 'kelas' => 'rams-stat-terbit'],
                ];
                ?>
                <?php foreach ($kartuStatus as $kartu): ?>
                    <div class="col-12 col-sm-4">
                        <div class="card rams-card rams-stat-card <?= htmlspecialchars($kartu['kelas'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="card-body">
                                <p class="text-secondary mb-1"><?= htmlspecialchars($kartu['judul'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="h3 mb-0"><?= number_format((int) $kartu['jumlah'], 0, ',', '.') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card rams-card mb-4" aria-labelledby="judul-filter">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="judul-filter">Cari dan Filter Pengajuan</h2>
                    <form class="row g-3 align-items-end" action="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/pengajuan.php" method="get">
                        <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label" for="cari">Nama mahasiswa, NIM, atau judul prestasi</label>
                            <input class="form-control" id="cari" name="cari" type="search" maxlength="255"
                                value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Masukkan kata kunci">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="semua" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua status</option>
                                <option value="terkirim" <?= $statusFilter === 'terkirim' ? 'selected' : '' ?>>Terkirim</option>
                                <option value="tolak" <?= $statusFilter === 'tolak' ? 'selected' : '' ?>>Ditolak</option>
                                <option value="terbit" <?= $statusFilter === 'terbit' ? 'selected' : '' ?>>Terbit</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="kategori">Kategori</label>
                            <select class="form-select" id="kategori" name="kategori">
                                <option value="">Semua kategori</option>
                                <option value="akademik" <?= $kategoriFilter === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                                <option value="nonakademik" <?= $kategoriFilter === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="tahun">Tahun pengajuan</label>
                            <input class="form-control" id="tahun" name="tahun" type="number" min="1900"
                                max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars($tahunFilter, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Contoh: <?= date('Y') ?>">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari
                            </button>
                            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/pengajuan.php">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card rams-card" aria-labelledby="judul-daftar">
                <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                    <h2 class="h5 mb-0" id="judul-daftar">Daftar Pengajuan</h2>
                    <span class="small text-secondary">
                        <?= number_format($jumlahData, 0, ',', '.') ?> pengajuan ditemukan
                    </span>
                </div>
                <?php if ($daftarPengajuan): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Judul Prestasi</th>
                                    <th scope="col">Nama Mahasiswa</th>
                                    <th scope="col">NIM</th>
                                    <th scope="col">Tanggal Pengajuan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarPengajuan as $indeks => $pengajuan): ?>
                                    <?php
                                    $badgeStatus = [
                                        'terkirim' => ['label' => 'Terkirim', 'kelas' => 'rams-badge-terkirim'],
                                        'tolak' => ['label' => 'Ditolak', 'kelas' => 'rams-badge-tolak'],
                                        'terbit' => ['label' => 'Terbit', 'kelas' => 'rams-badge-terbit'],
                                    ][$pengajuan['status']] ?? ['label' => 'Tidak diketahui', 'kelas' => 'text-bg-secondary'];
                                    $tanggalPengajuan = strtotime($pengajuan['dibuat_pada']);
                                    ?>
                                    <tr>
                                        <td><?= $offset + $indeks + 1 ?></td>
                                        <td>
                                            <span class="d-block fw-semibold"><?= htmlspecialchars($pengajuan['judul'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-secondary"><?= htmlspecialchars(ucfirst($pengajuan['kategori']), ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($pengajuan['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $pengajuan['nomor_identitas'] !== null && $pengajuan['nomor_identitas'] !== ''
                                                    ? $pengajuan['nomor_identitas']
                                                    : '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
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
                        <h3 class="h6"><?= $jumlahTotalKeseluruhan === 0 ? 'Belum ada pengajuan' : 'Pengajuan tidak ditemukan' ?></h3>
                        <p class="text-secondary mb-0">
                            <?= $jumlahTotalKeseluruhan === 0
                                ? 'Pengajuan prestasi mahasiswa akan tampil di sini.'
                                : 'Coba ubah kata kunci atau filter pencarian.' ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($jumlahHalaman > 1): ?>
                    <?php
                    $parameterHalaman = [];
                    if ($cari !== '') {
                        $parameterHalaman['cari'] = $cari;
                    }
                    if ($statusFilter !== '') {
                        $parameterHalaman['status'] = $statusFilter;
                    }
                    if ($kategoriFilter !== '') {
                        $parameterHalaman['kategori'] = $kategoriFilter;
                    }
                    if ($tahunFilter !== '') {
                        $parameterHalaman['tahun'] = $tahunFilter;
                    }
                    $halamanAwal = max(1, $halaman - 2);
                    $halamanAkhir = min($jumlahHalaman, $halaman + 2);
                    $tautanSebelumnya = $jalurAkar . '/media/pengajuan.php?' . http_build_query(
                        array_merge($parameterHalaman, ['halaman' => max(1, $halaman - 1)])
                    );
                    $tautanBerikutnya = $jalurAkar . '/media/pengajuan.php?' . http_build_query(
                        array_merge($parameterHalaman, ['halaman' => min($jumlahHalaman, $halaman + 1)])
                    );
                    ?>
                    <nav class="p-3 border-top" aria-label="Navigasi halaman pengajuan">
                        <ul class="pagination pagination-sm justify-content-center flex-wrap mb-0">
                            <li class="page-item <?= $halaman <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars($tautanSebelumnya, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Halaman sebelumnya">Sebelumnya</a>
                            </li>
                            <?php for ($nomorHalaman = $halamanAwal; $nomorHalaman <= $halamanAkhir; $nomorHalaman++): ?>
                                <?php
                                $parameterHalaman['halaman'] = $nomorHalaman;
                                $tautanHalaman = $jalurAkar . '/media/pengajuan.php?' . http_build_query($parameterHalaman);
                                ?>
                                <li class="page-item <?= $nomorHalaman === $halaman ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars($tautanHalaman, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $nomorHalaman === $halaman ? 'aria-current="page"' : '' ?>>
                                        <?= $nomorHalaman ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $halaman >= $jumlahHalaman ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars($tautanBerikutnya, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Halaman berikutnya">Selanjutnya</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>