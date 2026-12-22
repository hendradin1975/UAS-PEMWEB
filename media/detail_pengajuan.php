<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Detail & Pemeriksaan Pengajuan';
$idPengajuan = filter_var($_GET['id_pengajuan'] ?? null, FILTER_VALIDATE_INT);
$dataPengajuan = null;
$riwayatVerifikasi = [];
$daftarPublikasi = [];
$pesanKesalahan = '';

if ($idPengajuan === false || $idPengajuan === null || $idPengajuan < 1) {
    http_response_code(400);
    $pesanKesalahan = 'ID pengajuan tidak valid. Periksa kembali tautan yang dibuka.';
} else {
    try {
        require_once __DIR__ . '/../konfigurasi/basis_data.php';

        $pernyataanPengajuan = $koneksi->prepare(
            'SELECT p.id_pengajuan, p.id_pengguna, p.kategori, p.subkategori, p.judul,
                p.nama_kegiatan, p.penyelenggara, p.tanggal_kegiatan, p.lokasi,
                p.tingkat_kegiatan, p.capaian, p.deskripsi, p.tautan_bukti,
                p.status, p.dibuat_pada, p.diubah_pada,
                u.nama_lengkap, u.nomor_identitas, u.surel
            FROM pengajuan AS p
            INNER JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
            WHERE p.id_pengajuan = ?'
        );
        $pernyataanPengajuan->bind_param('i', $idPengajuan);
        $pernyataanPengajuan->execute();
        $pernyataanPengajuan->bind_result(
            $idPengajuanHasil,
            $idPengguna,
            $kategori,
            $subkategori,
            $judul,
            $namaKegiatan,
            $penyelenggara,
            $tanggalKegiatan,
            $lokasi,
            $tingkatKegiatan,
            $capaian,
            $deskripsi,
            $tautanBukti,
            $status,
            $dibuatPada,
            $diubahPada,
            $namaMahasiswa,
            $nomorIdentitas,
            $surelMahasiswa
        );

        if ($pernyataanPengajuan->fetch()) {
            $dataPengajuan = [
                'id_pengajuan' => $idPengajuanHasil,
                'id_pengguna' => $idPengguna,
                'kategori' => $kategori,
                'subkategori' => $subkategori,
                'judul' => $judul,
                'nama_kegiatan' => $namaKegiatan,
                'penyelenggara' => $penyelenggara,
                'tanggal_kegiatan' => $tanggalKegiatan,
                'lokasi' => $lokasi,
                'tingkat_kegiatan' => $tingkatKegiatan,
                'capaian' => $capaian,
                'deskripsi' => $deskripsi,
                'tautan_bukti' => $tautanBukti,
                'status' => $status,
                'dibuat_pada' => $dibuatPada,
                'diubah_pada' => $diubahPada,
                'nama_lengkap' => $namaMahasiswa,
                'nomor_identitas' => $nomorIdentitas,
                'surel' => $surelMahasiswa,
            ];
        }
        $pernyataanPengajuan->close();

        if ($dataPengajuan === null) {
            http_response_code(404);
            $pesanKesalahan = 'Pengajuan tidak ditemukan.';
        } else {
            $pernyataanRiwayat = $koneksi->prepare(
                'SELECT rv.keputusan, rv.catatan, rv.diperiksa_pada, u.nama_lengkap
                FROM riwayat_verifikasi AS rv
                INNER JOIN pengguna AS u ON u.id_pengguna = rv.id_pemeriksa
                WHERE rv.id_pengajuan = ?
                ORDER BY rv.id_verifikasi DESC
                LIMIT 5'
            );
            $pernyataanRiwayat->bind_param('i', $idPengajuan);
            $pernyataanRiwayat->execute();
            $pernyataanRiwayat->bind_result($keputusan, $catatanRiwayat, $diperiksaPada, $namaPemeriksa);
            while ($pernyataanRiwayat->fetch()) {
                $riwayatVerifikasi[] = [
                    'keputusan' => $keputusan,
                    'catatan' => $catatanRiwayat,
                    'diperiksa_pada' => $diperiksaPada,
                    'nama_pemeriksa' => $namaPemeriksa,
                ];
            }
            $pernyataanRiwayat->close();

            $pernyataanPublikasi = $koneksi->prepare(
                'SELECT pub.media_publikasi, pub.tautan_publikasi, pub.diterbitkan_pada,
                    u.nama_lengkap
                FROM publikasi AS pub
                INNER JOIN pengguna AS u ON u.id_pengguna = pub.id_penerbit
                WHERE pub.id_pengajuan = ?
                ORDER BY pub.diterbitkan_pada DESC, pub.id_publikasi DESC'
            );
            $pernyataanPublikasi->bind_param('i', $idPengajuan);
            $pernyataanPublikasi->execute();
            $pernyataanPublikasi->bind_result($mediaPublikasi, $tautanPublikasi, $diterbitkanPada, $namaPenerbit);
            while ($pernyataanPublikasi->fetch()) {
                $daftarPublikasi[] = [
                    'media_publikasi' => $mediaPublikasi,
                    'tautan_publikasi' => $tautanPublikasi,
                    'diterbitkan_pada' => $diterbitkanPada,
                    'nama_penerbit' => $namaPenerbit,
                ];
            }
            $pernyataanPublikasi->close();
        }
    } catch (mysqli_sql_exception $exception) {
        error_log('Gagal memuat detail pengajuan: ' . $exception->getMessage());
        $pesanKesalahan = 'Detail pengajuan belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
    }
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

$tokenCsrf = $_SESSION['token_csrf'] ?? '';
if ($dataPengajuan !== null && !is_string($tokenCsrf)) {
    $tokenCsrf = '';
}
if ($dataPengajuan !== null && $tokenCsrf === '') {
    $tokenCsrf = bin2hex(random_bytes(32));
    $_SESSION['token_csrf'] = $tokenCsrf;
}

$statusLabel = [
    'terkirim' => ['label' => 'Terkirim', 'kelas' => 'rams-badge-terkirim'],
    'tolak' => ['label' => 'Ditolak', 'kelas' => 'rams-badge-tolak'],
    'terbit' => ['label' => 'Terbit', 'kelas' => 'rams-badge-terbit'],
];

$tautanBukti = $dataPengajuan['tautan_bukti'] ?? '';
$buktiValid = is_string($tautanBukti)
    && filter_var($tautanBukti, FILTER_VALIDATE_URL)
    && in_array(strtolower((string) parse_url($tautanBukti, PHP_URL_SCHEME)), ['http', 'https'], true);
$ekstensiBukti = $buktiValid
    ? strtolower(pathinfo((string) parse_url($tautanBukti, PHP_URL_PATH), PATHINFO_EXTENSION))
    : '';
$buktiGambar = in_array($ekstensiBukti, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);

require_once __DIR__ . '/../komponen/kepala.php';
require_once __DIR__ . '/../komponen/navigasi.php';
$urlKembali = $jalurAkar . '/media/pengajuan.php';
?>
<main class="rams-content">
    <div class="container-fluid">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3 mb-4">
            <div>
                <a class="btn btn-outline-secondary btn-sm mb-3" href="<?= htmlspecialchars($urlKembali, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Pengajuan
                </a>
                <?php if ($dataPengajuan !== null): ?>
                    <h1 class="h3 rams-page-title mb-2"><?= htmlspecialchars($dataPengajuan['judul'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <span class="badge <?= htmlspecialchars($statusLabel[$dataPengajuan['status']]['kelas'] ?? 'text-bg-secondary', ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($statusLabel[$dataPengajuan['status']]['label'] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php else: ?>
                    <h1 class="h3 rams-page-title mb-0">Detail Pengajuan</h1>
                <?php endif; ?>
            </div>
            <?php if ($dataPengajuan !== null && $dataPengajuan['status'] === 'terbit'): ?>
                <a class="btn btn-primary" href="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/media/publikasi.php">
                    <i class="fa-solid fa-bullhorn me-1" aria-hidden="true"></i>Kelola Publikasi
                </a>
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

        <?php if ($dataPengajuan !== null): ?>
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <section class="card rams-card mb-4" aria-labelledby="judul-mahasiswa">
                        <div class="card-header bg-white py-3">
                            <h2 class="h5 mb-0" id="judul-mahasiswa">Informasi Mahasiswa</h2>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-secondary">Nama Lengkap</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">NIM</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['nomor_identitas'] ?: '-', ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Surel</dt>
                                <dd class="col-sm-8 mb-0"><?= htmlspecialchars($dataPengajuan['surel'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </dl>
                        </div>
                    </section>

                    <section class="card rams-card mb-4" aria-labelledby="judul-prestasi">
                        <div class="card-header bg-white py-3">
                            <h2 class="h5 mb-0" id="judul-prestasi">Informasi Prestasi</h2>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-secondary">Judul Prestasi</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['judul'], ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Nama Kegiatan</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['nama_kegiatan'], ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Kategori</dt>
                                <dd class="col-sm-8">
                                    <?= htmlspecialchars(ucfirst($dataPengajuan['kategori']), ENT_QUOTES, 'UTF-8') ?>
                                    — <?= htmlspecialchars($dataPengajuan['subkategori'], ENT_QUOTES, 'UTF-8') ?>
                                </dd>
                                <dt class="col-sm-4 text-secondary">Penyelenggara</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['penyelenggara'], ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Tanggal Kegiatan</dt>
                                <dd class="col-sm-8">
                                    <?= htmlspecialchars(date('d/m/Y', strtotime($dataPengajuan['tanggal_kegiatan'])), ENT_QUOTES, 'UTF-8') ?>
                                </dd>
                                <dt class="col-sm-4 text-secondary">Tingkat</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $dataPengajuan['tingkat_kegiatan'])), ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Capaian</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['capaian'], ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Lokasi</dt>
                                <dd class="col-sm-8"><?= htmlspecialchars($dataPengajuan['lokasi'] ?: '-', ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-sm-4 text-secondary">Tanggal Pengajuan</dt>
                                <dd class="col-sm-8">
                                    <?= htmlspecialchars(date('d/m/Y H:i', strtotime($dataPengajuan['dibuat_pada'])), ENT_QUOTES, 'UTF-8') ?>
                                </dd>
                                <dt class="col-sm-4 text-secondary">Deskripsi</dt>
                                <dd class="col-sm-8 mb-0"><?= nl2br(htmlspecialchars($dataPengajuan['deskripsi'], ENT_QUOTES, 'UTF-8')) ?></dd>
                            </dl>
                        </div>
                    </section>

                    <section class="card rams-card mb-4" aria-labelledby="judul-bukti">
                        <div class="card-header bg-white py-3">
                            <h2 class="h5 mb-0" id="judul-bukti">Bukti Prestasi</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($buktiValid): ?>
                                <?php if ($buktiGambar): ?>
                                    <a href="<?= htmlspecialchars($tautanBukti, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                        <img class="img-fluid rounded border mb-3" src="<?= htmlspecialchars($tautanBukti, ENT_QUOTES, 'UTF-8') ?>"
                                            alt="Pratinjau bukti prestasi" loading="lazy">
                                    </a>
                                <?php endif; ?>
                                <a class="btn btn-outline-primary" href="<?= htmlspecialchars($tautanBukti, ENT_QUOTES, 'UTF-8') ?>"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i>
                                    <?= $buktiGambar ? 'Lihat Bukti' : 'Buka Tautan Bukti' ?>
                                </a>
                            <?php elseif (is_string($tautanBukti) && trim($tautanBukti) !== ''): ?>
                                <p class="text-secondary mb-0">Tautan bukti tidak valid dan tidak dapat dibuka.</p>
                            <?php else: ?>
                                <p class="text-secondary mb-0">Mahasiswa tidak menyertakan tautan bukti.</p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <?php if ($dataPengajuan['status'] === 'terbit'): ?>
                        <section class="card rams-card mb-4" aria-labelledby="judul-publikasi">
                            <div class="card-header bg-white py-3">
                                <h2 class="h5 mb-0" id="judul-publikasi">Tautan Publikasi</h2>
                            </div>
                            <?php if ($daftarPublikasi): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($daftarPublikasi as $publikasi): ?>
                                        <li class="list-group-item d-flex flex-column flex-sm-row justify-content-between gap-2">
                                            <div>
                                                <span class="badge text-bg-light"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $publikasi['media_publikasi'])), ENT_QUOTES, 'UTF-8') ?></span>
                                                <a class="d-block mt-1" href="<?= htmlspecialchars($publikasi['tautan_publikasi'], ENT_QUOTES, 'UTF-8') ?>"
                                                    target="_blank" rel="noopener noreferrer">
                                                    <?= htmlspecialchars($publikasi['tautan_publikasi'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                                <small class="text-secondary">
                                                    Diterbitkan <?= htmlspecialchars(date('d/m/Y H:i', strtotime($publikasi['diterbitkan_pada'])), ENT_QUOTES, 'UTF-8') ?>
                                                    oleh <?= htmlspecialchars($publikasi['nama_penerbit'], ENT_QUOTES, 'UTF-8') ?>
                                                </small>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="card-body">
                                    <p class="text-secondary mb-0">Belum ada tautan publikasi tercatat.</p>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-lg-4">
                    <section class="card rams-card mb-4" aria-labelledby="judul-pemeriksaan">
                        <div class="card-header bg-white py-3">
                            <h2 class="h5 mb-0" id="judul-pemeriksaan">Panel Pemeriksaan</h2>
                        </div>
                        <div class="card-body">
                            <p class="text-secondary">Status saat ini</p>
                            <span class="badge mb-3 <?= htmlspecialchars($statusLabel[$dataPengajuan['status']]['kelas'] ?? 'text-bg-secondary', ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($statusLabel[$dataPengajuan['status']]['label'] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <?php if ($dataPengajuan['status'] === 'terkirim'): ?>
                                <button class="btn btn-outline-danger w-100 mb-3" type="button" data-bs-toggle="modal" data-bs-target="#modalTolak">
                                    <i class="fa-solid fa-xmark me-1" aria-hidden="true"></i>Tolak Pengajuan
                                </button>
                                <button class="btn btn-primary w-100" type="button" data-bs-toggle="modal" data-bs-target="#modalTerbit">
                                    <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Terbitkan Pengajuan
                                </button>
                            <?php elseif ($dataPengajuan['status'] === 'terbit'): ?>
                                <p class="small text-secondary">Pengajuan ini sudah terbit. Tambahkan tautan publikasi baru bila diperlukan.</p>
                                <button class="btn btn-outline-primary w-100" type="button" data-bs-toggle="modal" data-bs-target="#modalTerbit">
                                    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Tautan Publikasi
                                </button>
                            <?php else: ?>
                                <p class="small text-secondary mb-0">
                                    Pengajuan yang sudah ditolak tidak dapat diperiksa ulang. Mahasiswa perlu memperbaiki dan mengirimkannya kembali.
                                </p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="card rams-card" aria-labelledby="judul-riwayat">
                        <div class="card-header bg-white py-3">
                            <h2 class="h5 mb-0" id="judul-riwayat">Riwayat Pemeriksaan</h2>
                        </div>
                        <?php if ($riwayatVerifikasi): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($riwayatVerifikasi as $riwayat): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between gap-2">
                                            <strong><?= $riwayat['keputusan'] === 'tolak' ? 'Ditolak' : 'Diterbitkan' ?></strong>
                                            <small class="text-secondary">
                                                <?= htmlspecialchars(date('d/m/Y', strtotime($riwayat['diperiksa_pada'])), ENT_QUOTES, 'UTF-8') ?>
                                            </small>
                                        </div>
                                        <small class="text-secondary">Oleh <?= htmlspecialchars($riwayat['nama_pemeriksa'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php if (is_string($riwayat['catatan']) && trim($riwayat['catatan']) !== ''): ?>
                                            <p class="small mb-0 mt-2"><?= nl2br(htmlspecialchars($riwayat['catatan'], ENT_QUOTES, 'UTF-8')) ?></p>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="card-body">
                                <p class="text-secondary mb-0">Belum ada riwayat pemeriksaan.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
            </div>

            <?php if ($dataPengajuan['status'] === 'terkirim'): ?>
                <div class="modal fade" id="modalTolak" tabindex="-1" aria-labelledby="judulModalTolak" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="judulModalTolak">Konfirmasi Penolakan</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <form action="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/aksi/tolak_pengajuan.php" method="post">
                                <div class="modal-body">
                                    <input type="hidden" name="id_pengajuan" value="<?= (int) $dataPengajuan['id_pengajuan'] ?>">
                                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="form-label" for="catatan">Catatan penolakan <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="catatan" name="catatan" rows="4" maxlength="2000"
                                        placeholder="Tuliskan alasan penolakan" required></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-danger">Ya, Tolak Pengajuan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (in_array($dataPengajuan['status'], ['terkirim', 'terbit'], true)): ?>
                <div class="modal fade" id="modalTerbit" tabindex="-1" aria-labelledby="judulModalTerbit" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="judulModalTerbit">
                                    <?= $dataPengajuan['status'] === 'terbit' ? 'Konfirmasi Tautan Publikasi' : 'Konfirmasi Penerbitan' ?>
                                </h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <form action="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/aksi/simpan_publikasi.php" method="post">
                                <div class="modal-body">
                                    <input type="hidden" name="id_pengajuan" value="<?= (int) $dataPengajuan['id_pengajuan'] ?>">
                                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <p>
                                        <?= $dataPengajuan['status'] === 'terbit'
                                            ? 'Tambahkan tautan publikasi baru untuk prestasi ini.'
                                            : 'Tautan publikasi akan disimpan dan status pengajuan berubah menjadi terbit.' ?>
                                    </p>
                                    <label class="form-label" for="media_publikasi">Media publikasi</label>
                                    <select class="form-select mb-3" id="media_publikasi" name="media_publikasi" required>
                                        <option value="">Pilih media</option>
                                        <option value="instagram">Instagram</option>
                                        <option value="situs_web">Situs Web</option>
                                        <option value="facebook">Facebook</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                    <label class="form-label" for="tautan_publikasi">URL publikasi</label>
                                    <input class="form-control" id="tautan_publikasi" name="tautan_publikasi"
                                        type="url" maxlength="500" placeholder="https://..." required>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">
                                        <?= $dataPengajuan['status'] === 'terbit' ? 'Simpan Tautan' : 'Ya, Terbitkan' ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>