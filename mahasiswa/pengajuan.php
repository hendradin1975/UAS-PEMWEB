<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 8
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];

$cari   = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';
if (!array_key_exists($status, LABEL_STATUS)) {
    $status = '';
}
$pola = '%' . $cari . '%';

$stmt = $koneksi->prepare(
    "SELECT id_pengajuan, judul, kategori, subkategori, tingkat_kegiatan, tanggal_kegiatan, status
     FROM pengajuan
     WHERE id_pengguna = ?
       AND (judul LIKE ? OR nama_kegiatan LIKE ? OR penyelenggara LIKE ?)
       AND (? = '' OR status = ?)
     ORDER BY dibuat_pada DESC"
);
$stmt->bind_param('isssss', $id_pengguna, $pola, $pola, $pola, $status, $status);
$stmt->execute();
$hasil = $stmt->get_result();

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="rams-page-title mb-0">Pengajuan Saya</h1>
                <a href="tambah_pengajuan.php" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Pengajuan Baru</a>
            </div>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>

            <form method="get" class="row g-2 mb-3">
                <div class="col-md-7">
                    <input type="search" name="cari" class="form-control" placeholder="Cari judul, kegiatan, atau penyelenggara..."
                        value="<?= htmlspecialchars($cari) ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        <?php foreach (LABEL_STATUS as $kode => $label): ?>
                            <option value="<?= $kode ?>" <?= $status === $kode ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
                </div>
            </form>

            <div class="rams-card p-3">
                <?php if ($hasil->num_rows === 0): ?>
                    <p class="text-secondary text-center my-4">Belum ada pengajuan.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Tingkat</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($p = $hasil->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['judul']) ?></td>
                                        <td><?= ucfirst($p['kategori']) ?><div class="small text-secondary"><?= htmlspecialchars($p['subkategori']) ?></div></td>
                                        <td><?= TINGKAT_KEGIATAN[$p['tingkat_kegiatan']] ?></td>
                                        <td><?= date('d/m/Y', strtotime($p['tanggal_kegiatan'])) ?></td>
                                        <td><span class="rams-status rams-status-<?= $p['status'] ?>"><?= LABEL_STATUS[$p['status']] ?></span></td>
                                        <td class="text-end">
                                            <a href="detail_pengajuan.php?id=<?= $p['id_pengajuan'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        </td>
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
