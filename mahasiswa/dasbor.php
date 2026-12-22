<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 3
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];

$stmt = $koneksi->prepare(
    "SELECT status, COUNT(*) AS jumlah FROM pengajuan WHERE id_pengguna = ? GROUP BY status"
);
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$hasil = $stmt->get_result();

$jumlah = ['terkirim' => 0, 'tolak' => 0, 'terbit' => 0];
while ($baris = $hasil->fetch_assoc()) {
    $jumlah[$baris['status']] = (int) $baris['jumlah'];
}

$kartu = [
    ['Total',    array_sum($jumlah),  'var(--rams-primary)', 'fa-folder-open'],
    ['Terkirim', $jumlah['terkirim'], 'var(--rams-warning)', 'fa-paper-plane'],
    ['Tolak',    $jumlah['tolak'],    'var(--rams-error)',   'fa-circle-xmark'],
    ['Terbit',   $jumlah['terbit'],   'var(--rams-success)', 'fa-circle-check'],
];

// NIM mahasiswa yang sedang masuk
$stmt = $koneksi->prepare("SELECT nomor_identitas FROM pengguna WHERE id_pengguna = ?");
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$nim = $stmt->get_result()->fetch_assoc()['nomor_identitas'] ?? '-';

// Lima pengajuan terbaru milik mahasiswa ini
$stmt = $koneksi->prepare(
    "SELECT id_pengajuan, judul, kategori, status, dibuat_pada FROM pengajuan
     WHERE id_pengguna = ? ORDER BY dibuat_pada DESC, id_pengajuan DESC LIMIT 5"
);
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$terbaru = $stmt->get_result();

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <h1 class="rams-page-title">Dasbor</h1>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>
            <p class="text-secondary">Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>. Ini ringkasan pengajuan prestasimu.</p>
            <p class="fw-bold">NIM <?= htmlspecialchars($nim) ?></p>

            <div class="row g-3">
                <?php foreach ($kartu as [$label, $angka, $warna, $ikon]): ?>
                    <div class="col-6 col-lg-3">
                        <div class="rams-card p-4 h-100">
                            <i class="fa-solid <?= $ikon ?> fa-lg" style="color: <?= $warna ?>"></i>
                            <div class="fs-2 fw-bold mt-2" style="color: <?= $warna ?>"><?= $angka ?></div>
                            <div class="text-secondary"><?= $label ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <a href="tambah_pengajuan.php" class="btn btn-primary mt-4">
                <i class="fa-solid fa-plus me-1"></i> Pengajuan Baru
            </a>

            <div class="rams-card p-4 mt-4">
                <div class="d-flex justify-content-between mb-3">
                    <h2 class="h5 fw-bold mb-0">Pengajuan Terbaru</h2>
                    <a href="pengajuan.php" class="fw-bold text-decoration-none">Lihat Semua Pengajuan</a>
                </div>
                <?php if ($terbaru->num_rows === 0): ?>
                    <p class="text-secondary mb-0">Belum ada pengajuan.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle mb-0">
                            <thead>
                                <tr><th>Prestasi</th><th>Kategori</th><th>Tanggal Pengajuan</th><th>Status</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php while ($p = $terbaru->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['judul']) ?></td>
                                        <td><?= ucfirst($p['kategori']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($p['dibuat_pada'])) ?></td>
                                        <td><span class="rams-status rams-status-<?= $p['status'] ?>"><?= LABEL_STATUS[$p['status']] ?></span></td>
                                        <td class="text-end"><a href="detail_pengajuan.php?id=<?= $p['id_pengajuan'] ?>" class="text-decoration-none">Detail</a></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
