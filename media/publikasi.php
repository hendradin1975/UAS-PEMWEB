<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Publikasi';
$kategoriDiizinkan = ['akademik', 'nonakademik'];
$tingkatDiizinkan = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];
$pesanFilter = [];

$cari = '';
if (isset($_GET['cari'])) {
    if (is_string($_GET['cari']) && strlen($_GET['cari']) <= 1020) {
        $cari = trim($_GET['cari']);
    } else {
        $pesanFilter[] = 'Kata kunci pencarian tidak valid.';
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

$tingkatFilter = '';
if (isset($_GET['tingkat']) && $_GET['tingkat'] !== '') {
    if (is_string($_GET['tingkat']) && in_array($_GET['tingkat'], $tingkatDiizinkan, true)) {
        $tingkatFilter = $_GET['tingkat'];
    } else {
        $pesanFilter[] = 'Tingkat kegiatan tidak valid.';
    }
}

$tahunFilter = '';
if (isset($_GET['tahun']) && $_GET['tahun'] !== '') {
    $tahunValid = is_string($_GET['tahun']) && preg_match('/^\d{4}$/', $_GET['tahun']) === 1;
    $tahun = $tahunValid ? (int) $_GET['tahun'] : 0;
    if ($tahunValid && $tahun >= 1900 && $tahun <= (int) date('Y') + 1) {
        $tahunFilter = (string) $tahun;
    } else {
        $pesanFilter[] = 'Tahun prestasi tidak valid.';
    }
}

$halaman = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT);
if ($halaman === false || $halaman < 1) {
    $halaman = 1;
    $pesanFilter[] = 'Nomor halaman tidak valid.';
}

$perHalaman = 10;
$jumlahTerbit = 0;
$jumlahHasil = 0;
$jumlahHalaman = 1;
$daftarPublikasi = [];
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

    $hasilJumlahTerbit = $koneksi->query(
        "SELECT COUNT(*) AS jumlah FROM pengajuan WHERE status = 'terbit'"
    );
    $barisJumlahTerbit = $hasilJumlahTerbit->fetch_assoc();
    $jumlahTerbit = (int) $barisJumlahTerbit['jumlah'];

    $kondisi = ["p.status = 'terbit'"];
    $parameterFilter = [];
    $jenisParameterFilter = '';

    if ($cari !== '') {
        $kondisi[] = '(u.nama_lengkap LIKE ? OR u.nomor_identitas LIKE ? OR p.judul LIKE ?)';
        $kataKunci = '%' . $cari . '%';
        array_push($parameterFilter, $kataKunci, $kataKunci, $kataKunci);
        $jenisParameterFilter .= 'sss';
    }
    if ($kategoriFilter !== '') {
        $kondisi[] = 'p.kategori = ?';
        $parameterFilter[] = $kategoriFilter;
        $jenisParameterFilter .= 's';
    }
    if ($tingkatFilter !== '') {
        $kondisi[] = 'p.tingkat_kegiatan = ?';
        $parameterFilter[] = $tingkatFilter;
        $jenisParameterFilter .= 's';
    }
    if ($tahunFilter !== '') {
        $tahunMulai = $tahunFilter . '-01-01';
        $tahunBerikutnya = sprintf('%04d-01-01', (int) $tahunFilter + 1);
        $kondisi[] = 'p.tanggal_kegiatan >= ? AND p.tanggal_kegiatan < ?';
        array_push($parameterFilter, $tahunMulai, $tahunBerikutnya);
        $jenisParameterFilter .= 'ss';
    }

    $joinPengajuan = ' FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna';
    $klausaWhere = ' WHERE ' . implode(' AND ', $kondisi);

    $pernyataanJumlah = $koneksi->prepare('SELECT COUNT(*)' . $joinPengajuan . $klausaWhere);
    $parameterJumlah = $parameterFilter;
    $ikatParameter($pernyataanJumlah, $jenisParameterFilter, $parameterJumlah);
    $pernyataanJumlah->execute();
    $pernyataanJumlah->bind_result($jumlahHasil);
    $pernyataanJumlah->fetch();
    $pernyataanJumlah->close();
    $jumlahHasil = (int) $jumlahHasil;

    $jumlahHalaman = max(1, (int) ceil($jumlahHasil / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    $pernyataanDaftar = $koneksi->prepare(
        'SELECT p.id_pengajuan, p.judul, p.kategori, p.tingkat_kegiatan,
            p.tanggal_kegiatan, p.dibuat_pada, u.nama_lengkap, u.nomor_identitas,
            COALESCE(pub.jumlah_tautan, 0) AS jumlah_tautan, pub.tanggal_terbit
        ' . $joinPengajuan . '
        LEFT JOIN (
            SELECT id_pengajuan, COUNT(*) AS jumlah_tautan, MAX(diterbitkan_pada) AS tanggal_terbit
            FROM publikasi
            GROUP BY id_pengajuan
        ) AS pub ON pub.id_pengajuan = p.id_pengajuan' .
        $klausaWhere . '
        ORDER BY pub.tanggal_terbit DESC, p.tanggal_kegiatan DESC, p.id_pengajuan DESC
        LIMIT ? OFFSET ?'
    );
    $parameterDaftar = $parameterFilter;
    $parameterDaftar[] = $perHalaman;
    $parameterDaftar[] = $offset;
    $ikatParameter($pernyataanDaftar, $jenisParameterFilter . 'ii', $parameterDaftar);
    $pernyataanDaftar->execute();
    $pernyataanDaftar->bind_result(
        $idPengajuan,
        $judulPrestasi,
        $kategoriPrestasi,
        $tingkatPrestasi,
        $tanggalPrestasi,
        $tanggalPengajuan,
        $namaMahasiswa,
        $nimMahasiswa,
        $jumlahTautan,
        $tanggalTerbit
    );
    while ($pernyataanDaftar->fetch()) {
        $daftarPublikasi[] = [
            'id_pengajuan' => $idPengajuan,
            'judul' => $judulPrestasi,
            'kategori' => $kategoriPrestasi,
            'tingkat' => $tingkatPrestasi,
            'tanggal_prestasi' => $tanggalPrestasi,
            'tanggal_pengajuan' => $tanggalPengajuan,
            'nama_mahasiswa' => $namaMahasiswa,
            'nim' => $nimMahasiswa,
            'jumlah_tautan' => $jumlahTautan,
            'tanggal_terbit' => $tanggalTerbit,
        ];
    }
    $pernyataanDaftar->close();
    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat daftar publikasi RAMS: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar publikasi belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 rams-page-title mb-1">Publikasi</h1>
                <p class="text-secondary mb-0">Pantau prestasi mahasiswa yang sudah diterbitkan.</p>
            </div>
            <?php if ($dataSiap): ?>
                <div class="card rams-card px-3 py-2">
                    <span class="small text-secondary">Prestasi Terbit</span>
                    <strong class="h4 mb-0"><?= number_format($jumlahTerbit, 0, ',', '.') ?></strong>
                </div>
            <?php endif; ?>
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
            <section class="card rams-card mb-4" aria-labelledby="judul-filter-publikasi">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="judul-filter-publikasi">Cari dan Filter Prestasi</h2>
                    <form class="row g-3 align-items-end"
                        action="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/publikasi.php" method="get">
                        <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label" for="cari">Judul, nama mahasiswa, atau NIM</label>
                            <input class="form-control" id="cari" name="cari" type="search" maxlength="255"
                                value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Masukkan kata kunci">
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
                            <label class="form-label" for="tingkat">Tingkat</label>
                            <select class="form-select" id="tingkat" name="tingkat">
                                <option value="">Semua tingkat</option>
                                <option value="institusi" <?= $tingkatFilter === 'institusi' ? 'selected' : '' ?>>Institusi</option>
                                <option value="kabupaten_kota" <?= $tingkatFilter === 'kabupaten_kota' ? 'selected' : '' ?>>Kabupaten/Kota</option>
                                <option value="provinsi" <?= $tingkatFilter === 'provinsi' ? 'selected' : '' ?>>Provinsi</option>
                                <option value="nasional" <?= $tingkatFilter === 'nasional' ? 'selected' : '' ?>>Nasional</option>
                                <option value="internasional" <?= $tingkatFilter === 'internasional' ? 'selected' : '' ?>>Internasional</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="tahun">Tahun prestasi</label>
                            <input class="form-control" id="tahun" name="tahun" type="number" min="1900"
                                max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars($tahunFilter, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Contoh: <?= date('Y') ?>">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari
                            </button>
                            <a class="btn btn-outline-secondary"
                                href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/publikasi.php">Reset</a>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card rams-card" aria-labelledby="judul-daftar-publikasi">
                <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                    <h2 class="h5 mb-0" id="judul-daftar-publikasi">Prestasi Terbit</h2>
                    <span class="small text-secondary"><?= number_format($jumlahHasil, 0, ',', '.') ?> hasil</span>
                </div>
                <?php if ($daftarPublikasi): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Judul Prestasi</th>
                                    <th scope="col">Nama Mahasiswa</th>
                                    <th scope="col">Kategori / Tingkat</th>
                                    <th scope="col">Tanggal Terbit / Prestasi</th>
                                    <th scope="col">Publikasi</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarPublikasi as $indeks => $publikasi): ?>
                                    <?php
                                    $tanggalYangDitampilkan = $publikasi['tanggal_terbit'] ?: $publikasi['tanggal_prestasi'];
                                    $tanggalUnix = strtotime($tanggalYangDitampilkan);
                                    ?>
                                    <tr>
                                        <td><?= $offset + $indeks + 1 ?></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($publikasi['judul'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="d-block text-secondary"><?= htmlspecialchars($publikasi['nim'] ?: 'NIM tidak tersedia', ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($publikasi['nama_mahasiswa'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="d-block"><?= htmlspecialchars(ucfirst($publikasi['kategori']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-secondary"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $publikasi['tingkat'])), ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td>
                                            <?php if ($tanggalUnix !== false): ?>
                                                <span class="d-block"><?= htmlspecialchars(date('d/m/Y', $tanggalUnix), ENT_QUOTES, 'UTF-8') ?></span>
                                                <small class="text-secondary"><?= $publikasi['tanggal_terbit'] ? 'Tanggal terbit' : 'Tanggal prestasi' ?></small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge text-bg-light">
                                                <?= number_format((int) $publikasi['jumlah_tautan'], 0, ',', '.') ?> tautan
                                            </span>
                                        </td>
                                        <td><span class="badge rams-badge-terbit">Terbit</span></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-primary"
                                                href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/detail_pengajuan.php?id_pengajuan=<?= (int) $publikasi['id_pengajuan'] ?>">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="card-body text-center py-5">
                        <i class="fa-regular fa-newspaper fa-2x text-secondary mb-3" aria-hidden="true"></i>
                        <h3 class="h6"><?= $jumlahTerbit === 0 ? 'Belum ada prestasi terbit' : 'Prestasi tidak ditemukan' ?></h3>
                        <p class="text-secondary mb-0">
                            <?= $jumlahTerbit === 0
                                ? 'Pengajuan yang sudah diterbitkan akan tampil di sini.'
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
                    if ($kategoriFilter !== '') {
                        $parameterHalaman['kategori'] = $kategoriFilter;
                    }
                    if ($tingkatFilter !== '') {
                        $parameterHalaman['tingkat'] = $tingkatFilter;
                    }
                    if ($tahunFilter !== '') {
                        $parameterHalaman['tahun'] = $tahunFilter;
                    }
                    $halamanAwal = max(1, $halaman - 2);
                    $halamanAkhir = min($jumlahHalaman, $halaman + 2);
                    $tautanSebelumnya = $jalurAkar . '/media/publikasi.php?' . http_build_query(
                        array_merge($parameterHalaman, ['halaman' => max(1, $halaman - 1)])
                    );
                    $tautanBerikutnya = $jalurAkar . '/media/publikasi.php?' . http_build_query(
                        array_merge($parameterHalaman, ['halaman' => min($jumlahHalaman, $halaman + 1)])
                    );
                    ?>
                    <nav class="p-3 border-top" aria-label="Navigasi halaman publikasi">
                        <ul class="pagination pagination-sm justify-content-center flex-wrap mb-0">
                            <li class="page-item <?= $halaman <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars($tautanSebelumnya, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Halaman sebelumnya">Sebelumnya</a>
                            </li>
                            <?php for ($nomorHalaman = $halamanAwal; $nomorHalaman <= $halamanAkhir; $nomorHalaman++): ?>
                                <?php
                                $parameterHalaman['halaman'] = $nomorHalaman;
                                $tautanHalaman = $jalurAkar . '/media/publikasi.php?' . http_build_query($parameterHalaman);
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

        <p class="small text-secondary mt-3 mb-0">
            Tautan publikasi dapat ditambahkan dari halaman detail. Status terbit tidak dapat dikembalikan ke status sebelumnya.
        </p>
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>