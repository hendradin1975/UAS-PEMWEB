<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Publikasi';
$daftarTingkat = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];

// Isian dari formulir cari dan filter
$cari = trim($_GET['cari'] ?? '');
$kategoriFilter = $_GET['kategori'] ?? '';
$tingkatFilter = $_GET['tingkat'] ?? '';
$tahunFilter = $_GET['tahun'] ?? '';
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$perHalaman = 10;
$jumlahHalaman = 1;
$dataSiap = false;
$pesanKesalahan = '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    // 1. Hitung semua prestasi yang sudah terbit
    $hasil = $koneksi->query("SELECT COUNT(*) AS jumlah FROM pengajuan WHERE status = 'terbit'");
    $jumlahTerbit = $hasil->fetch_assoc()['jumlah'];

    // 2. Syarat pencarian. Filter yang kosong ('') dilewati.
    $syarat = "FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
        WHERE p.status = 'terbit'
          AND (u.nama_lengkap LIKE ? OR u.nomor_identitas LIKE ? OR p.judul LIKE ?)
          AND (? = '' OR p.kategori = ?)
          AND (? = '' OR p.tingkat_kegiatan = ?)
          AND (? = '' OR YEAR(p.tanggal_kegiatan) = ?)";
    $pola = '%' . $cari . '%';
    $nilai = [$pola, $pola, $pola, $kategoriFilter, $kategoriFilter,
              $tingkatFilter, $tingkatFilter, $tahunFilter, $tahunFilter];

    // 3. Hitung jumlah hasil untuk menentukan jumlah halaman
    $stmt = $koneksi->prepare("SELECT COUNT(*) AS jumlah $syarat");
    $stmt->bind_param('sssssssss', ...$nilai);
    $stmt->execute();
    $jumlahHasil = $stmt->get_result()->fetch_assoc()['jumlah'];
    $jumlahHalaman = max(1, (int) ceil($jumlahHasil / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    // 4. Ambil data beserta jumlah tautan dan tanggal terbit terakhir
    $stmt = $koneksi->prepare(
        "SELECT p.*, u.nama_lengkap, u.nomor_identitas,
            (SELECT COUNT(*) FROM publikasi WHERE id_pengajuan = p.id_pengajuan) AS jumlah_tautan,
            (SELECT MAX(diterbitkan_pada) FROM publikasi WHERE id_pengajuan = p.id_pengajuan) AS tanggal_terbit
         $syarat
         ORDER BY tanggal_terbit DESC, p.id_pengajuan DESC LIMIT $perHalaman OFFSET $offset"
    );
    $stmt->bind_param('sssssssss', ...$nilai);
    $stmt->execute();
    $daftarPublikasi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat daftar publikasi: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar publikasi belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
}

// Pesan dari proses sebelumnya, ditampilkan satu kali saja
$pesanSukses = $_SESSION['pesan_sukses'] ?? '';
$pesanGagal = $_SESSION['pesan_gagal'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_gagal']);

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
                <?= htmlspecialchars($pesanSukses) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanGagal !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanGagal) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false">
                <?= htmlspecialchars($pesanKesalahan) ?>
            </div>
        <?php endif; ?>

        <?php if ($dataSiap): ?>
            <section class="card rams-card mb-4" aria-labelledby="judul-filter-publikasi">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="judul-filter-publikasi">Cari dan Filter Prestasi</h2>
                    <form class="row g-3 align-items-end"
                        action="publikasi.php" method="get">
                        <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label" for="cari">Judul, nama mahasiswa, atau NIM</label>
                            <input class="form-control" id="cari" name="cari" type="search" maxlength="255"
                                value="<?= htmlspecialchars($cari) ?>"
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
                                <?php foreach ($daftarTingkat as $tingkat): ?>
                                    <option value="<?= $tingkat ?>" <?= $tingkatFilter === $tingkat ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $tingkat)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="tahun">Tahun prestasi</label>
                            <input class="form-control" id="tahun" name="tahun" type="number" min="1900"
                                max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars($tahunFilter) ?>"
                                placeholder="Contoh: <?= date('Y') ?>">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari
                            </button>
                            <a class="btn btn-outline-secondary"
                                href="publikasi.php">Reset</a>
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
                                    $tanggalYangDitampilkan = $publikasi['tanggal_terbit'] ?: $publikasi['tanggal_kegiatan'];
                                    $tanggalUnix = strtotime($tanggalYangDitampilkan);
                                    ?>
                                    <tr>
                                        <td><?= $offset + $indeks + 1 ?></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($publikasi['judul']) ?></span>
                                            <small class="d-block text-secondary"><?= htmlspecialchars($publikasi['nomor_identitas'] ?: 'NIM tidak tersedia') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($publikasi['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="d-block"><?= htmlspecialchars(ucfirst($publikasi['kategori'])) ?></span>
                                            <small class="text-secondary"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $publikasi['tingkat_kegiatan']))) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($tanggalUnix !== false): ?>
                                                <span class="d-block"><?= htmlspecialchars(date('d/m/Y', $tanggalUnix)) ?></span>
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
                                                href="detail_pengajuan.php?id_pengajuan=<?= (int) $publikasi['id_pengajuan'] ?>">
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
                        <h3 class="h6"><?= (int) $jumlahTerbit === 0 ? 'Belum ada prestasi terbit' : 'Prestasi tidak ditemukan' ?></h3>
                        <p class="text-secondary mb-0">
                            <?= (int) $jumlahTerbit === 0
                                ? 'Pengajuan yang sudah diterbitkan akan tampil di sini.'
                                : 'Coba ubah kata kunci atau filter pencarian.' ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($jumlahHalaman > 1): ?>
                    <nav class="p-3 border-top" aria-label="Navigasi halaman">
                        <ul class="pagination pagination-sm justify-content-center flex-wrap mb-0">
                            <?php for ($nomor = 1; $nomor <= $jumlahHalaman; $nomor++): ?>
                                <?php $filter = http_build_query(array_merge($_GET, ['halaman' => $nomor])); ?>
                                <li class="page-item <?= $nomor === $halaman ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= htmlspecialchars($filter) ?>"><?= $nomor ?></a>
                                </li>
                            <?php endfor; ?>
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