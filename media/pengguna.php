<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Pengelolaan Pengguna';
$jalurSkrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$jalurAkar = rtrim(dirname(dirname($jalurSkrip)), '/');
$urlHalaman = $jalurAkar . '/media/pengguna.php';

if (!isset($_SESSION['token_csrf']) || !is_string($_SESSION['token_csrf']) || $_SESSION['token_csrf'] === '') {
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}
$tokenCsrf = $_SESSION['token_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksiPengguna = $_POST['aksi_pengguna'] ?? '';
    $tokenForm = $_POST['token_csrf'] ?? '';
    $pesanProses = '';
    $jenisPesanProses = 'gagal';

    if (!is_string($tokenForm) || !hash_equals($tokenCsrf, $tokenForm)) {
        $pesanProses = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!is_string($aksiPengguna) || !in_array($aksiPengguna, ['tambah', 'ubah', 'hapus'], true)) {
        $pesanProses = 'Aksi pengguna tidak valid.';
    } elseif ($aksiPengguna === 'tambah' || $aksiPengguna === 'ubah') {
        $idPenggunaForm = filter_var($_POST['id_pengguna'] ?? null, FILTER_VALIDATE_INT);
        $namaLengkap = $_POST['nama_lengkap'] ?? '';
        $nomorIdentitas = $_POST['nomor_identitas'] ?? '';
        $surel = $_POST['surel'] ?? '';
        $peran = $_POST['peran'] ?? '';
        $kataSandi = $_POST['kata_sandi'] ?? '';

        if (
            !is_string($namaLengkap) || !is_string($nomorIdentitas)
            || !is_string($surel) || !is_string($peran) || !is_string($kataSandi)
        ) {
            $pesanProses = 'Data pengguna tidak valid.';
        } else {
            $namaLengkap = trim($namaLengkap);
            $nomorIdentitas = trim($nomorIdentitas);
            $surel = trim($surel);
            $peranValid = in_array($peran, ['mahasiswa', 'media'], true);
            $kataSandiWajib = $aksiPengguna === 'tambah';
            $hitungKarakter = static function (string $nilai): int {
                $jumlah = preg_match_all('/./us', $nilai);
                return $jumlah === false ? PHP_INT_MAX : $jumlah;
            };

            if ($aksiPengguna === 'ubah' && ($idPenggunaForm === false || $idPenggunaForm < 1)) {
                $pesanProses = 'ID pengguna tidak valid.';
            } elseif ($namaLengkap === '' || $hitungKarakter($namaLengkap) > 150) {
                $pesanProses = 'Nama wajib diisi dan maksimal 150 karakter.';
            } elseif (!filter_var($surel, FILTER_VALIDATE_EMAIL) || $hitungKarakter($surel) > 150) {
                $pesanProses = 'Surel tidak valid atau melebihi 150 karakter.';
            } elseif ($hitungKarakter($nomorIdentitas) > 30 || ($peran === 'mahasiswa' && $nomorIdentitas === '')) {
                $pesanProses = 'NIM wajib diisi untuk mahasiswa dan maksimal 30 karakter.';
            } elseif (!$peranValid) {
                $pesanProses = 'Peran pengguna tidak valid.';
            } elseif (
                ($kataSandiWajib || $kataSandi !== '')
                && (strlen($kataSandi) < 8 || strlen($kataSandi) > 255)
            ) {
                $pesanProses = 'Kata sandi wajib minimal 8 dan maksimal 255 karakter.';
            } elseif (
                $aksiPengguna === 'ubah'
                && (int) $idPenggunaForm === (int) $idPenggunaSession
                && $peran !== 'media'
            ) {
                $pesanProses = 'Peran akun Tim Media yang sedang digunakan tidak dapat diubah.';
            }

            if ($pesanProses === '') {
                $nomorIdentitasDb = $nomorIdentitas === '' ? null : $nomorIdentitas;
                $berhasilSimpan = false;
                try {
                    require_once __DIR__ . '/../konfigurasi/basis_data.php';

                    if ($aksiPengguna === 'tambah') {
                        $hashKataSandi = password_hash($kataSandi, PASSWORD_DEFAULT);
                        $pernyataan = $koneksi->prepare(
                            'INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran)
                            VALUES (?, ?, ?, ?, ?)'
                        );
                        $pernyataan->bind_param(
                            'sssss',
                            $namaLengkap,
                            $nomorIdentitasDb,
                            $surel,
                            $hashKataSandi,
                            $peran
                        );
                        $pernyataan->execute();
                        $pernyataan->close();
                        $pesanProses = 'Pengguna baru berhasil ditambahkan.';
                        $berhasilSimpan = true;
                    } else {
                        $pernyataanCek = $koneksi->prepare(
                            'SELECT id_pengguna FROM pengguna WHERE id_pengguna = ?'
                        );
                        $pernyataanCek->bind_param('i', $idPenggunaForm);
                        $pernyataanCek->execute();
                        $pernyataanCek->store_result();
                        $penggunaAda = $pernyataanCek->num_rows === 1;
                        $pernyataanCek->close();

                        if (!$penggunaAda) {
                            $pesanProses = 'Pengguna yang akan diubah tidak ditemukan.';
                        } elseif ($kataSandi !== '') {
                            $hashKataSandi = password_hash($kataSandi, PASSWORD_DEFAULT);
                            $pernyataan = $koneksi->prepare(
                                'UPDATE pengguna
                                SET nama_lengkap = ?, nomor_identitas = ?, surel = ?, kata_sandi = ?, peran = ?
                                WHERE id_pengguna = ?'
                            );
                            $pernyataan->bind_param(
                                'sssssi',
                                $namaLengkap,
                                $nomorIdentitasDb,
                                $surel,
                                $hashKataSandi,
                                $peran,
                                $idPenggunaForm
                            );
                            $pernyataan->execute();
                            $pernyataan->close();
                            $pesanProses = 'Data pengguna berhasil diperbarui.';
                            $berhasilSimpan = true;
                        } else {
                            $pernyataan = $koneksi->prepare(
                                'UPDATE pengguna
                                SET nama_lengkap = ?, nomor_identitas = ?, surel = ?, peran = ?
                                WHERE id_pengguna = ?'
                            );
                            $pernyataan->bind_param(
                                'ssssi',
                                $namaLengkap,
                                $nomorIdentitasDb,
                                $surel,
                                $peran,
                                $idPenggunaForm
                            );
                            $pernyataan->execute();
                            $pernyataan->close();
                            $pesanProses = 'Data pengguna berhasil diperbarui.';
                            $berhasilSimpan = true;
                        }

                        if ($berhasilSimpan && (int) $idPenggunaForm === (int) $idPenggunaSession) {
                            $_SESSION['nama_lengkap'] = $namaLengkap;
                        }
                    }
                    if ($berhasilSimpan) {
                        $jenisPesanProses = 'sukses';
                    }
                } catch (mysqli_sql_exception $exception) {
                    error_log('Gagal menyimpan pengguna RAMS: ' . $exception->getMessage());
                    $pesanProses = (int) $exception->getCode() === 1062
                        ? 'Surel atau NIM sudah digunakan oleh pengguna lain.'
                        : 'Data pengguna gagal disimpan. Silakan periksa database dan coba lagi.';
                }
            }
        }
    } else {
        $idHapus = filter_var($_POST['id_pengguna'] ?? null, FILTER_VALIDATE_INT);
        if ($idHapus === false || $idHapus < 1) {
            $pesanProses = 'ID pengguna tidak valid.';
        } elseif ((int) $idHapus === (int) $idPenggunaSession) {
            $pesanProses = 'Akun yang sedang digunakan tidak dapat dihapus.';
        } else {
            $transaksiAktif = false;
            try {
                require_once __DIR__ . '/../konfigurasi/basis_data.php';
                $koneksi->begin_transaction();
                $transaksiAktif = true;

                $pernyataanCek = $koneksi->prepare(
                    'SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? FOR UPDATE'
                );
                $pernyataanCek->bind_param('i', $idHapus);
                $pernyataanCek->execute();
                $pernyataanCek->store_result();
                $penggunaAda = $pernyataanCek->num_rows === 1;
                $pernyataanCek->close();

                if (!$penggunaAda) {
                    $koneksi->rollback();
                    $transaksiAktif = false;
                    $pesanProses = 'Pengguna yang akan dihapus tidak ditemukan.';
                } else {
                    $pernyataanRelasi = $koneksi->prepare(
                        'SELECT
                            (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = ?)
                            + (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = ?)
                            + (SELECT COUNT(*) FROM publikasi WHERE id_penerbit = ?)'
                    );
                    $pernyataanRelasi->bind_param('iii', $idHapus, $idHapus, $idHapus);
                    $pernyataanRelasi->execute();
                    $pernyataanRelasi->bind_result($jumlahRelasi);
                    $pernyataanRelasi->fetch();
                    $pernyataanRelasi->close();

                    if ((int) $jumlahRelasi > 0) {
                        $koneksi->rollback();
                        $transaksiAktif = false;
                        $pesanProses = 'Akun tidak dapat dihapus karena masih terkait dengan pengajuan, riwayat pemeriksaan, atau publikasi.';
                    } else {
                        $pernyataanHapus = $koneksi->prepare(
                            'DELETE FROM pengguna WHERE id_pengguna = ?'
                        );
                        $pernyataanHapus->bind_param('i', $idHapus);
                        $pernyataanHapus->execute();
                        $berhasilHapus = $pernyataanHapus->affected_rows === 1;
                        $pernyataanHapus->close();

                        if (!$berhasilHapus) {
                            $koneksi->rollback();
                            $transaksiAktif = false;
                            $pesanProses = 'Pengguna tidak dapat dihapus. Muat ulang halaman lalu coba lagi.';
                        } else {
                            $koneksi->commit();
                            $transaksiAktif = false;
                            $pesanProses = 'Pengguna berhasil dihapus.';
                            $jenisPesanProses = 'sukses';
                        }
                    }
                }
            } catch (mysqli_sql_exception $exception) {
                if ($transaksiAktif) {
                    $koneksi->rollback();
                }
                error_log('Gagal menghapus pengguna RAMS: ' . $exception->getMessage());
                $pesanProses = 'Pengguna gagal dihapus. Akun mungkin masih terkait dengan data RAMS.';
            }
        }
    }

    $_SESSION[$jenisPesanProses === 'sukses' ? 'pesan_sukses' : 'pesan_gagal'] = $pesanProses;
    header('Location: ' . $urlHalaman);
    exit;
}

$escape = static function ($nilai): string {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
};
$pesanFilter = [];
$cari = '';
if (isset($_GET['cari'])) {
    if (is_string($_GET['cari']) && strlen($_GET['cari']) <= 450) {
        $cari = trim($_GET['cari']);
    } else {
        $pesanFilter[] = 'Kata kunci pencarian tidak valid.';
    }
}

$peranFilter = 'semua';
if (isset($_GET['peran'])) {
    if (is_string($_GET['peran']) && in_array($_GET['peran'], ['semua', 'mahasiswa', 'media'], true)) {
        $peranFilter = $_GET['peran'];
    } else {
        $pesanFilter[] = 'Filter peran tidak valid.';
    }
}

$halaman = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT);
if ($halaman === false || $halaman < 1) {
    $halaman = 1;
    $pesanFilter[] = 'Nomor halaman tidak valid.';
}

$perHalaman = 10;
$jumlahPengguna = 0;
$jumlahMahasiswa = 0;
$jumlahMedia = 0;
$jumlahHasil = 0;
$jumlahHalaman = 1;
$daftarPengguna = [];
$pesanKesalahan = '';
$dataSiap = false;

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

    $hasilRingkasan = $koneksi->query(
        "SELECT COUNT(*) AS total,
            COALESCE(SUM(peran = 'mahasiswa'), 0) AS mahasiswa,
            COALESCE(SUM(peran = 'media'), 0) AS media
        FROM pengguna"
    );
    $ringkasan = $hasilRingkasan->fetch_assoc();
    $jumlahPengguna = (int) $ringkasan['total'];
    $jumlahMahasiswa = (int) $ringkasan['mahasiswa'];
    $jumlahMedia = (int) $ringkasan['media'];

    $kondisi = [];
    $parameter = [];
    $jenisParameter = '';
    if ($cari !== '') {
        $kondisi[] = '(u.nama_lengkap LIKE ? OR u.surel LIKE ? OR u.nomor_identitas LIKE ?)';
        $kataKunci = '%' . $cari . '%';
        array_push($parameter, $kataKunci, $kataKunci, $kataKunci);
        $jenisParameter .= 'sss';
    }
    if ($peranFilter !== 'semua') {
        $kondisi[] = 'u.peran = ?';
        $parameter[] = $peranFilter;
        $jenisParameter .= 's';
    }
    $klausaWhere = $kondisi ? ' WHERE ' . implode(' AND ', $kondisi) : '';
    $dariPengguna = ' FROM pengguna AS u' . $klausaWhere;

    $pernyataanJumlah = $koneksi->prepare('SELECT COUNT(*)' . $dariPengguna);
    $parameterJumlah = $parameter;
    $ikatParameter($pernyataanJumlah, $jenisParameter, $parameterJumlah);
    $pernyataanJumlah->execute();
    $pernyataanJumlah->bind_result($jumlahHasil);
    $pernyataanJumlah->fetch();
    $pernyataanJumlah->close();
    $jumlahHasil = (int) $jumlahHasil;

    $jumlahHalaman = max(1, (int) ceil($jumlahHasil / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;
    $pernyataanDaftar = $koneksi->prepare(
        'SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.peran, u.dibuat_pada,
            (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = u.id_pengguna)
            + (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = u.id_pengguna)
            + (SELECT COUNT(*) FROM publikasi WHERE id_penerbit = u.id_pengguna) AS jumlah_relasi' .
        $dariPengguna .
        ' ORDER BY u.dibuat_pada DESC, u.id_pengguna DESC LIMIT ? OFFSET ?'
    );
    $parameterDaftar = $parameter;
    $jenisParameterDaftar = $jenisParameter . 'ii';
    $parameterDaftar[] = $perHalaman;
    $parameterDaftar[] = $offset;
    $ikatParameter($pernyataanDaftar, $jenisParameterDaftar, $parameterDaftar);
    $pernyataanDaftar->execute();
    $pernyataanDaftar->bind_result(
        $idPengguna,
        $namaLengkap,
        $nomorIdentitas,
        $surel,
        $peran,
        $dibuatPada,
        $jumlahRelasi
    );
    while ($pernyataanDaftar->fetch()) {
        $daftarPengguna[] = [
            'id_pengguna' => $idPengguna,
            'nama_lengkap' => $namaLengkap,
            'nomor_identitas' => $nomorIdentitas,
            'surel' => $surel,
            'peran' => $peran,
            'dibuat_pada' => $dibuatPada,
            'jumlah_relasi' => (int) $jumlahRelasi,
        ];
    }
    $pernyataanDaftar->close();
    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat pengelolaan pengguna RAMS: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar pengguna belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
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
                <h1 class="h3 rams-page-title mb-1">Pengelolaan Pengguna</h1>
                <p class="text-secondary mb-0">Kelola akun mahasiswa dan Tim Media RAMS.</p>
            </div>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalTambahPengguna">
                <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Tambah Pengguna
            </button>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $escape($pesanSukses) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanGagal !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" data-autoclose="false">
                <?= $escape($pesanGagal) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesanKesalahan !== ''): ?>
            <div class="alert alert-danger" role="alert" data-autoclose="false">
                <?= $escape($pesanKesalahan) ?>
            </div>
        <?php endif; ?>
        <?php foreach ($pesanFilter as $pesan): ?>
            <div class="alert alert-warning" role="alert">
                <?= $escape($pesan) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($dataSiap): ?>
            <section class="row g-3 mb-4" aria-label="Ringkasan pengguna">
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Total Pengguna</p>
                            <p class="h3 mb-0"><?= $jumlahPengguna ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Mahasiswa</p>
                            <p class="h3 mb-0"><?= $jumlahMahasiswa ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Tim Media</p>
                            <p class="h3 mb-0"><?= $jumlahMedia ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-4" aria-labelledby="judulFilterPengguna">
                <div class="card-body">
                    <h2 id="judulFilterPengguna" class="h5 mb-3">Cari dan Filter</h2>
                    <form method="get" action="<?= $escape($urlHalaman) ?>" class="row g-3 align-items-end">
                        <div class="col-12 col-md-7">
                            <label for="cariPengguna" class="form-label">Nama, surel, atau NIM</label>
                            <input class="form-control" id="cariPengguna" name="cari" type="search"
                                value="<?= $escape($cari) ?>" maxlength="450" placeholder="Masukkan kata kunci">
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="filterPeran" class="form-label">Peran</label>
                            <select class="form-select" id="filterPeran" name="peran">
                                <option value="semua" <?= $peranFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
                                <option value="mahasiswa" <?= $peranFilter === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                                <option value="media" <?= $peranFilter === 'media' ? 'selected' : '' ?>>Tim Media</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">Terapkan</button>
                            <a class="btn btn-outline-secondary" href="<?= $escape($urlHalaman) ?>">Reset</a>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h2 class="h5 mb-0">Daftar Pengguna</h2>
                        <span class="small text-secondary"><?= $jumlahHasil ?> pengguna ditemukan</span>
                    </div>
                    <p class="small text-secondary mb-3">
                        Penghapusan hanya tersedia untuk akun tanpa data terkait; skema database tidak menyediakan status nonaktif.
                    </p>

                    <?php if ($daftarPengguna): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">No.</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Surel</th>
                                        <th scope="col">NIM</th>
                                        <th scope="col">Peran</th>
                                        <th scope="col">Dibuat pada</th>
                                        <th scope="col" class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftarPengguna as $indeks => $pengguna): ?>
                                        <?php
                                        $penggunaSendiri = (int) $pengguna['id_pengguna'] === (int) $idPenggunaSession;
                                        $labelPeran = $pengguna['peran'] === 'media' ? 'Tim Media' : 'Mahasiswa';
                                        ?>
                                        <tr>
                                            <td><?= $offset + $indeks + 1 ?></td>
                                            <td class="fw-semibold"><?= $escape($pengguna['nama_lengkap']) ?></td>
                                            <td><?= $escape($pengguna['surel']) ?></td>
                                            <td><?= $pengguna['nomor_identitas'] !== null && $pengguna['nomor_identitas'] !== ''
                                                ? $escape($pengguna['nomor_identitas'])
                                                : '<span class="text-secondary">-</span>' ?></td>
                                            <td>
                                                <span class="badge <?= $pengguna['peran'] === 'media' ? 'text-bg-primary' : 'text-bg-secondary' ?>">
                                                    <?= $escape($labelPeran) ?>
                                                </span>
                                            </td>
                                            <td><?= $escape(date('d/m/Y', strtotime($pengguna['dibuat_pada']))) ?></td>
                                            <td class="text-end text-nowrap">
                                                <button class="btn btn-sm btn-outline-primary" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#modalUbahPengguna"
                                                    data-bs-id="<?= (int) $pengguna['id_pengguna'] ?>"
                                                    data-modal-nama_lengkap="<?= $escape($pengguna['nama_lengkap']) ?>"
                                                    data-modal-nomor_identitas="<?= $escape($pengguna['nomor_identitas'] ?? '') ?>"
                                                    data-modal-surel="<?= $escape($pengguna['surel']) ?>"
                                                    data-modal-peran="<?= $escape($pengguna['peran']) ?>">
                                                    <i class="fa-regular fa-pen-to-square me-1" aria-hidden="true"></i>Edit
                                                </button>
                                                <?php if ($penggunaSendiri): ?>
                                                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled
                                                        title="Akun yang sedang digunakan tidak dapat dihapus">
                                                        <i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus
                                                    </button>
                                                <?php elseif ($pengguna['jumlah_relasi'] > 0): ?>
                                                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled
                                                        title="Akun masih terkait dengan data RAMS dan tidak dapat dihapus">
                                                        <i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Terkait
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-danger" type="button"
                                                        data-bs-toggle="modal" data-bs-target="#modalHapusPengguna"
                                                        data-bs-id="<?= (int) $pengguna['id_pengguna'] ?>"
                                                        data-bs-title="Hapus akun pengguna"
                                                        data-bs-message="Akun <?= $escape($pengguna['nama_lengkap']) ?> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan."
                                                        data-bs-confirm="Hapus Pengguna">
                                                        <i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Hapus
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($jumlahHalaman > 1): ?>
                            <?php
                            $parameterHalaman = [];
                            if ($cari !== '') {
                                $parameterHalaman['cari'] = $cari;
                            }
                            if ($peranFilter !== 'semua') {
                                $parameterHalaman['peran'] = $peranFilter;
                            }
                            ?>
                            <nav class="mt-4" aria-label="Navigasi halaman pengguna">
                                <ul class="pagination justify-content-end mb-0">
                                    <?php for ($nomorHalaman = 1; $nomorHalaman <= $jumlahHalaman; $nomorHalaman++): ?>
                                        <?php
                                        $parameterHalaman['halaman'] = $nomorHalaman;
                                        $urlHalamanNomor = $urlHalaman . '?' . http_build_query($parameterHalaman);
                                        ?>
                                        <li class="page-item <?= $nomorHalaman === $halaman ? 'active' : '' ?>">
                                            <a class="page-link" href="<?= $escape($urlHalamanNomor) ?>"
                                                <?= $nomorHalaman === $halaman ? 'aria-current="page"' : '' ?>>
                                                <?= $nomorHalaman ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-solid fa-users fa-2x text-secondary mb-3" aria-hidden="true"></i>
                            <h3 class="h5">Pengguna tidak ditemukan</h3>
                            <p class="text-secondary mb-0">Ubah kata kunci atau filter, atau tambahkan pengguna baru.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

<div class="modal fade" id="modalTambahPengguna" tabindex="-1" aria-labelledby="judulModalTambah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= $escape($urlHalaman) ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalTambah">Tambah Pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi_pengguna" value="tambah">
                    <input type="hidden" name="token_csrf" value="<?= $escape($tokenCsrf) ?>">
                    <div class="mb-3">
                        <label for="namaTambah" class="form-label">Nama lengkap</label>
                        <input class="form-control" id="namaTambah" name="nama_lengkap" type="text" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label for="surelTambah" class="form-label">Surel</label>
                        <input class="form-control" id="surelTambah" name="surel" type="email" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label for="peranTambah" class="form-label">Peran</label>
                        <select class="form-select" id="peranTambah" name="peran" data-nim-required="nimTambah" required>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="media">Tim Media</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="nimTambah" class="form-label">NIM</label>
                        <input class="form-control" id="nimTambah" name="nomor_identitas" type="text" maxlength="30" required>
                        <div class="form-text">Wajib untuk mahasiswa, opsional untuk Tim Media.</div>
                    </div>
                    <div>
                        <label for="kataSandiTambah" class="form-label">Kata sandi</label>
                        <input class="form-control" id="kataSandiTambah" name="kata_sandi" type="password"
                            minlength="8" maxlength="255" autocomplete="new-password" required>
                        <div class="form-text">Minimal 8 karakter.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUbahPengguna" tabindex="-1" aria-labelledby="judulModalUbah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= $escape($urlHalaman) ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalUbah">Ubah Pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi_pengguna" value="ubah">
                    <input type="hidden" name="token_csrf" value="<?= $escape($tokenCsrf) ?>">
                    <input type="hidden" name="id_pengguna" data-modal-id>
                    <div class="mb-3">
                        <label for="namaUbah" class="form-label">Nama lengkap</label>
                        <input class="form-control" id="namaUbah" name="nama_lengkap" type="text"
                            data-modal-field="nama_lengkap" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label for="surelUbah" class="form-label">Surel</label>
                        <input class="form-control" id="surelUbah" name="surel" type="email"
                            data-modal-field="surel" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label for="peranUbah" class="form-label">Peran</label>
                        <select class="form-select" id="peranUbah" name="peran" data-modal-field="peran"
                            data-nim-required="nimUbah" required>
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="media">Tim Media</option>
                        </select>
                        <div class="form-text">Peran akun Tim Media yang sedang digunakan tidak dapat diubah.</div>
                    </div>
                    <div class="mb-3">
                        <label for="nimUbah" class="form-label">NIM</label>
                        <input class="form-control" id="nimUbah" name="nomor_identitas" type="text"
                            data-modal-field="nomor_identitas" maxlength="30">
                        <div class="form-text">Wajib untuk mahasiswa, opsional untuk Tim Media.</div>
                    </div>
                    <div>
                        <label for="kataSandiUbah" class="form-label">Kata sandi baru</label>
                        <input class="form-control" id="kataSandiUbah" name="kata_sandi" type="password"
                            minlength="8" maxlength="255" autocomplete="new-password">
                        <div class="form-text">Kosongkan jika tidak ingin mengganti kata sandi.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalHapusPengguna" tabindex="-1" aria-labelledby="judulModalHapus" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= $escape($urlHalaman) ?>" data-modal-form>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalHapus" data-modal-title>Hapus akun pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p data-modal-message class="mb-0">Akun akan dihapus permanen.</p>
                    <input type="hidden" name="aksi_pengguna" value="hapus">
                    <input type="hidden" name="token_csrf" value="<?= $escape($tokenCsrf) ?>">
                    <input type="hidden" name="id_pengguna" data-modal-id>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger" data-modal-confirm>Hapus Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>