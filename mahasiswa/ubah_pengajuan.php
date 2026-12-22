<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 10
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];
$id = (int) ($_GET['id'] ?? 0);

$stmt = $koneksi->prepare("SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?");
$stmt->bind_param('ii', $id, $id_pengguna);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) {
    $_SESSION['galat'] = 'Pengajuan tidak ditemukan.';
    header('Location: pengajuan.php');
    exit;
}

$stmt = $koneksi->prepare(
    "SELECT catatan FROM riwayat_verifikasi
     WHERE id_pengajuan = ? ORDER BY diperiksa_pada DESC, id_verifikasi DESC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (!bolehUbah($p['status'], count($riwayat))) {
    $_SESSION['galat'] = 'Pengajuan ini sudah diperiksa Tim Media dan tidak dapat diubah.';
    header('Location: detail_pengajuan.php?id=' . $id);
    exit;
}

$aksi = '../aksi/ubah_pengajuan.php';
$judulHalaman = $p['status'] === 'tolak' ? 'Perbaiki Pengajuan' : 'Ubah Pengajuan';

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <h1 class="rams-page-title"><?= $judulHalaman ?></h1>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>
            <?php if ($p['status'] === 'tolak'): ?>
                <div class="alert alert-danger">
                    <strong>Alasan penolakan:</strong> <?= nl2br(htmlspecialchars($riwayat[0]['catatan'] ?? '-')) ?>
                </div>
            <?php endif; ?>
            <?php require_once __DIR__ . '/_formulir.php'; ?>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
