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

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <h1 class="rams-page-title">Dasbor</h1>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>
            <p class="text-secondary">Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>. Ini ringkasan pengajuan prestasimu.</p>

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
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
