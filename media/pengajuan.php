<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Pengelolaan Pengajuan';
$daftarTingkat = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];

// Isian dari formulir cari dan filter
$cari = trim($_GET['cari'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$kategoriFilter = $_GET['kategori'] ?? '';
$tingkatFilter = $_GET['tingkat'] ?? '';
$tahunFilter = $_GET['tahun'] ?? '';
$tanggalMulai = $_GET['tanggal_mulai'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$perHalaman = 10;
$jumlahHalaman = 1;
$dataSiap = false;
$pesanKesalahan = '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    // 1. Hitung pengajuan untuk setiap status
    $jumlahStatus = ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
    $hasil = $koneksi->query("SELECT status, COUNT(*) AS jumlah FROM pengajuan GROUP BY status");
    while ($baris = $hasil->fetch_assoc()) {
        $jumlahStatus[$baris['status']] = $baris['jumlah'];
    }

    // 2. Syarat pencarian. Filter yang kosong ('') dilewati.
    $syarat = "FROM pengajuan AS p
        INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
        WHERE (u.nama_lengkap LIKE ? OR u.nomor_identitas LIKE ? OR p.judul LIKE ?)
          AND (? = '' OR p.status = ?)
          AND (? = '' OR p.kategori = ?)
          AND (? = '' OR p.tingkat_kegiatan = ?)
          AND (? = '' OR YEAR(p.dibuat_pada) = ?)
          AND DATE(p.dibuat_pada) BETWEEN ? AND ?";
    $pola = '%' . $cari . '%';
    $dari = $tanggalMulai ?: '1000-01-01';
    $sampai = $tanggalAkhir ?: '9999-12-31';
    $nilai = [$pola, $pola, $pola, $statusFilter, $statusFilter, $kategoriFilter, $kategoriFilter,
              $tingkatFilter, $tingkatFilter, $tahunFilter, $tahunFilter, $dari, $sampai];

    // 3. Hitung jumlah data untuk menentukan jumlah halaman
    $stmt = $koneksi->prepare("SELECT COUNT(*) AS jumlah $syarat");
    $stmt->bind_param('sssssssssssss', ...$nilai);
    $stmt->execute();
    $jumlahData = $stmt->get_result()->fetch_assoc()['jumlah'];
    $jumlahHalaman = max(1, (int) ceil($jumlahData / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    // 4. Ambil data untuk halaman ini
    $stmt = $koneksi->prepare(
        "SELECT p.*, u.nama_lengkap, u.nomor_identitas $syarat
         ORDER BY p.dibuat_pada DESC, p.id_pengajuan DESC LIMIT $perHalaman OFFSET $offset"
    );
    $stmt->bind_param('sssssssssssss', ...$nilai);
    $stmt->execute();
    $daftarPengajuan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat daftar pengajuan: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar pengajuan belum dapat dimuat. Periksa filter dan database RAMS, lalu coba lagi.';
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
        <div class="mb-4">
            <h1 class="h3 rams-page-title mb-1">Pengelolaan Pengajuan</h1>
            <p class="text-secondary mb-0">Cari, filter, dan periksa pengajuan prestasi mahasiswa.</p>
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
                        <div class="card rams-card rams-stat-card <?= htmlspecialchars($kartu['kelas']) ?>">
                            <div class="card-body">
                                <p class="text-secondary mb-1"><?= htmlspecialchars($kartu['judul']) ?></p>
                                <p class="h3 mb-0"><?= number_format((int) $kartu['jumlah'], 0, ',', '.') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="card rams-card mb-4" aria-labelledby="judul-filter">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="judul-filter">Cari dan Filter Pengajuan</h2>
                    <form class="row g-3 align-items-end" action="pengajuan.php" method="get">
                        <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label" for="cari">Nama mahasiswa, NIM, atau judul prestasi</label>
                            <input class="form-control" id="cari" name="cari" type="search" maxlength="255"
                                value="<?= htmlspecialchars($cari) ?>"
                                placeholder="Masukkan kata kunci">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua status</option>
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
                                max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars($tahunFilter) ?>"
                                placeholder="Contoh: <?= date('Y') ?>">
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
                            <label class="form-label" for="tanggal_mulai">Dari tanggal</label>
                            <input class="form-control" id="tanggal_mulai" name="tanggal_mulai" type="date" value="<?= htmlspecialchars($tanggalMulai) ?>">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2">
                            <label class="form-label" for="tanggal_akhir">Sampai tanggal</label>
                            <input class="form-control" id="tanggal_akhir" name="tanggal_akhir" type="date" value="<?= htmlspecialchars($tanggalAkhir) ?>">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-xl-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari
                            </button>
                            <a class="btn btn-outline-secondary" href="pengajuan.php">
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
                                            <span class="d-block fw-semibold"><?= htmlspecialchars($pengajuan['judul']) ?></span>
                                            <small class="text-secondary"><?= htmlspecialchars(ucfirst($pengajuan['kategori'])) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($pengajuan['nama_lengkap']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($pengajuan['nomor_identitas'] ?: '-') ?>
                                        </td>
                                        <td>
                                            <?= $tanggalPengajuan !== false ? htmlspecialchars(date('d/m/Y', $tanggalPengajuan)) : '-' ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= htmlspecialchars($badgeStatus['kelas']) ?>">
                                                <?= htmlspecialchars($badgeStatus['label']) ?>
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
                        <h3 class="h6"><?= array_sum($jumlahStatus) === 0 ? 'Belum ada pengajuan' : 'Pengajuan tidak ditemukan' ?></h3>
                        <p class="text-secondary mb-0">
                            <?= array_sum($jumlahStatus) === 0
                                ? 'Pengajuan prestasi mahasiswa akan tampil di sini.'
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
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>