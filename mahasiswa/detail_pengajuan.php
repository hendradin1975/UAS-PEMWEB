<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 9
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
    "SELECT keputusan, catatan, diperiksa_pada FROM riwayat_verifikasi
     WHERE id_pengajuan = ? ORDER BY diperiksa_pada DESC, id_verifikasi DESC"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare(
    "SELECT media_publikasi, tautan_publikasi, diterbitkan_pada FROM publikasi
     WHERE id_pengajuan = ? ORDER BY diterbitkan_pada"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$publikasi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$alasanTolak = $p['status'] === 'tolak' ? ($riwayat[0]['catatan'] ?? '') : '';

$rincian = [
    'Kategori'         => ucfirst($p['kategori']) . ' — ' . $p['subkategori'],
    'Nama kegiatan'    => $p['nama_kegiatan'],
    'Penyelenggara'    => $p['penyelenggara'],
    'Tanggal kegiatan' => date('d/m/Y', strtotime($p['tanggal_kegiatan'])),
    'Lokasi'           => $p['lokasi'] ?? '-',
    'Tingkat'          => TINGKAT_KEGIATAN[$p['tingkat_kegiatan']],
    'Capaian'          => $p['capaian'],
    'Deskripsi'        => $p['deskripsi'],
];

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <a href="pengajuan.php" class="text-decoration-none small"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
            <div class="d-flex justify-content-between align-items-start mt-2 mb-3 gap-3">
                <h1 class="rams-page-title mb-0"><?= htmlspecialchars($p['judul']) ?></h1>
                <span class="rams-status rams-status-<?= $p['status'] ?>"><?= LABEL_STATUS[$p['status']] ?></span>
            </div>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>

            <?php if ($alasanTolak !== ''): ?>
                <div class="alert alert-danger">
                    <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Pengajuan ditolak.</strong>
                    Alasan: <?= nl2br(htmlspecialchars($alasanTolak)) ?>
                    <div class="small mt-1">Perbaiki lalu kirim ulang pengajuan ini.</div>
                </div>
            <?php endif; ?>

            <div class="rams-card p-4 mb-3">
                <dl class="row mb-0">
                    <?php foreach ($rincian as $label => $isi): ?>
                        <dt class="col-sm-3"><?= $label ?></dt>
                        <dd class="col-sm-9"><?= nl2br(htmlspecialchars($isi)) ?></dd>
                    <?php endforeach; ?>
                    <dt class="col-sm-3">Tautan bukti</dt>
                    <dd class="col-sm-9">
                        <?php if ($p['tautan_bukti']): ?>
                            <a href="<?= htmlspecialchars($p['tautan_bukti']) ?>" target="_blank" rel="noopener">Buka tautan</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>

            <?php if ($publikasi): ?>
                <div class="rams-card p-4 mb-3">
                    <h2 class="h5 rams-page-title mb-3">Publikasi</h2>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($publikasi as $pub): ?>
                            <li class="mb-2">
                                <i class="fa-solid fa-link me-1"></i>
                                <a href="<?= htmlspecialchars($pub['tautan_publikasi']) ?>" target="_blank" rel="noopener">
                                    <?= ucfirst(str_replace('_', ' ', $pub['media_publikasi'])) ?></a>
                                <span class="small text-secondary">· <?= date('d/m/Y', strtotime($pub['diterbitkan_pada'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($riwayat): ?>
                <div class="rams-card p-4 mb-3">
                    <h2 class="h5 rams-page-title mb-3">Riwayat pemeriksaan</h2>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Waktu</th><th>Keputusan</th><th>Catatan</th></tr></thead>
                        <tbody>
                            <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($r['diperiksa_pada'])) ?></td>
                                    <td><span class="rams-status rams-status-<?= $r['keputusan'] ?>"><?= LABEL_STATUS[$r['keputusan']] ?></span></td>
                                    <td><?= nl2br(htmlspecialchars($r['catatan'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex gap-2">
                <?php if (bolehUbah($p['status'], count($riwayat))): ?>
                    <a href="ubah_pengajuan.php?id=<?= $id ?>" class="btn btn-primary">
                        <i class="fa-solid fa-pen me-1"></i> <?= $p['status'] === 'tolak' ? 'Perbaiki' : 'Ubah' ?>
                    </a>
                <?php endif; ?>
                <?php if (bolehHapus($p['status'], count($riwayat))): ?>
                    <form method="post" action="../aksi/hapus_pengajuan.php" onsubmit="return confirm('Hapus pengajuan ini?')">
                        <input type="hidden" name="id_pengajuan" value="<?= $id ?>">
                        <button class="btn btn-outline-danger"><i class="fa-solid fa-trash me-1"></i> Hapus</button>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
