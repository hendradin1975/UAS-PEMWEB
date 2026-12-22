<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

$judulHalaman = 'Pengelolaan Pengguna';
$idSaya = (int) $_SESSION['id_pengguna'];

// Token CSRF: bukti bahwa formulir dikirim dari halaman ini
if (empty($_SESSION['token_csrf'])) {
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}
$tokenCsrf = $_SESSION['token_csrf'];

// ===== PROSES TAMBAH, UBAH, DAN HAPUS =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi_pengguna'] ?? '';
    $id = (int) ($_POST['id_pengguna'] ?? 0);
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $nim = trim($_POST['nomor_identitas'] ?? '');
    $surel = trim($_POST['surel'] ?? '');
    $peran = $_POST['peran'] ?? '';
    $kataSandi = $_POST['kata_sandi'] ?? '';

    // Periksa isian satu per satu
    $galat = '';
    if (!hash_equals($tokenCsrf, $_POST['token_csrf'] ?? '')) {
        $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!in_array($aksi, ['tambah', 'ubah', 'hapus'], true)) {
        $galat = 'Aksi pengguna tidak valid.';
    } elseif ($aksi !== 'tambah' && $id < 1) {
        $galat = 'ID pengguna tidak valid.';
    } elseif ($aksi === 'hapus') {
        if ($id === $idSaya) {
            $galat = 'Akun yang sedang digunakan tidak dapat dihapus.';
        }
    } elseif ($nama === '' || mb_strlen($nama) > 150) {
        $galat = 'Nama wajib diisi dan maksimal 150 karakter.';
    } elseif (!filter_var($surel, FILTER_VALIDATE_EMAIL) || mb_strlen($surel) > 150) {
        $galat = 'Surel tidak valid atau melebihi 150 karakter.';
    } elseif (!in_array($peran, ['mahasiswa', 'media'], true)) {
        $galat = 'Peran pengguna tidak valid.';
    } elseif (mb_strlen($nim) > 30 || ($peran === 'mahasiswa' && $nim === '')) {
        $galat = 'NIM wajib diisi untuk mahasiswa dan maksimal 30 karakter.';
    } elseif (($aksi === 'tambah' || $kataSandi !== '') && strlen($kataSandi) < 8) {
        $galat = 'Kata sandi minimal 8 karakter.';
    } elseif ($aksi === 'ubah' && $id === $idSaya && $peran !== 'media') {
        $galat = 'Peran akun yang sedang digunakan tidak dapat diubah.';
    }

    if ($galat === '') {
        $nim = $nim === '' ? null : $nim;
        $hash = password_hash($kataSandi, PASSWORD_DEFAULT);
        try {
            require_once __DIR__ . '/../konfigurasi/basis_data.php';

            if ($aksi === 'tambah') {
                $stmt = $koneksi->prepare(
                    "INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('sssss', $nama, $nim, $surel, $hash, $peran);
                $stmt->execute();
                $_SESSION['pesan_sukses'] = 'Pengguna baru berhasil ditambahkan.';
            } elseif ($aksi === 'ubah') {
                $stmt = $koneksi->prepare(
                    "UPDATE pengguna SET nama_lengkap = ?, nomor_identitas = ?, surel = ?, peran = ? WHERE id_pengguna = ?"
                );
                $stmt->bind_param('ssssi', $nama, $nim, $surel, $peran, $id);
                $stmt->execute();

                // Kata sandi hanya diganti kalau kolomnya diisi
                if ($kataSandi !== '') {
                    $stmt = $koneksi->prepare("UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?");
                    $stmt->bind_param('si', $hash, $id);
                    $stmt->execute();
                }
                if ($id === $idSaya) {
                    $_SESSION['nama_lengkap'] = $nama;
                }
                $_SESSION['pesan_sukses'] = 'Data pengguna berhasil diperbarui.';
            } else {
                // Kalau pengguna masih punya data, FOREIGN KEY menolak penghapusan
                $stmt = $koneksi->prepare("DELETE FROM pengguna WHERE id_pengguna = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $_SESSION['pesan_sukses'] = 'Pengguna berhasil dihapus.';
            }
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $galat = 'Surel atau NIM sudah digunakan oleh pengguna lain.';
            } elseif ($exception->getCode() === 1451) {
                $galat = 'Akun tidak dapat dihapus karena masih terkait dengan data RAMS.';
            } else {
                error_log('Gagal memproses pengguna: ' . $exception->getMessage());
                $galat = 'Data pengguna gagal disimpan. Silakan coba lagi.';
            }
        }
    }

    if ($galat !== '') {
        $_SESSION['pesan_gagal'] = $galat;
    }
    header('Location: pengguna.php');
    exit;
}

// ===== TAMPILKAN DAFTAR PENGGUNA =====
$cari = trim($_GET['cari'] ?? '');
$peranFilter = $_GET['peran'] ?? '';
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$perHalaman = 10;
$jumlahHalaman = 1;
$dataSiap = false;
$pesanKesalahan = '';

try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    // 1. Hitung pengguna untuk setiap peran
    $jumlahPeran = ['mahasiswa' => 0, 'media' => 0];
    $hasil = $koneksi->query("SELECT peran, COUNT(*) AS jumlah FROM pengguna GROUP BY peran");
    while ($baris = $hasil->fetch_assoc()) {
        $jumlahPeran[$baris['peran']] = $baris['jumlah'];
    }

    // 2. Hitung hasil pencarian untuk menentukan jumlah halaman
    $syarat = "FROM pengguna AS u
        WHERE (u.nama_lengkap LIKE ? OR u.surel LIKE ? OR u.nomor_identitas LIKE ?)
          AND (? = '' OR u.peran = ?)";
    $pola = '%' . $cari . '%';
    $stmt = $koneksi->prepare("SELECT COUNT(*) AS jumlah $syarat");
    $stmt->bind_param('sssss', $pola, $pola, $pola, $peranFilter, $peranFilter);
    $stmt->execute();
    $jumlahHasil = $stmt->get_result()->fetch_assoc()['jumlah'];
    $jumlahHalaman = max(1, (int) ceil($jumlahHasil / $perHalaman));
    $halaman = min($halaman, $jumlahHalaman);
    $offset = ($halaman - 1) * $perHalaman;

    // 3. Ambil pengguna; jumlah_relasi dipakai untuk mematikan tombol hapus
    $stmt = $koneksi->prepare(
        "SELECT u.*,
            (SELECT COUNT(*) FROM pengajuan WHERE id_pengguna = u.id_pengguna)
            + (SELECT COUNT(*) FROM riwayat_verifikasi WHERE id_pemeriksa = u.id_pengguna)
            + (SELECT COUNT(*) FROM publikasi WHERE id_penerbit = u.id_pengguna) AS jumlah_relasi
         $syarat
         ORDER BY u.dibuat_pada DESC, u.id_pengguna DESC LIMIT $perHalaman OFFSET $offset"
    );
    $stmt->bind_param('sssss', $pola, $pola, $pola, $peranFilter, $peranFilter);
    $stmt->execute();
    $daftarPengguna = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $dataSiap = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Gagal memuat daftar pengguna: ' . $exception->getMessage());
    $pesanKesalahan = 'Daftar pengguna belum dapat dimuat. Pastikan database RAMS sudah tersedia dan coba lagi.';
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
                <h1 class="h3 rams-page-title mb-1">Pengelolaan Pengguna</h1>
                <p class="text-secondary mb-0">Kelola akun mahasiswa dan Tim Media RAMS.</p>
            </div>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalTambahPengguna">
                <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>Tambah Pengguna
            </button>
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
            <section class="row g-3 mb-4" aria-label="Ringkasan pengguna">
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Total Pengguna</p>
                            <p class="h3 mb-0"><?= array_sum($jumlahPeran) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Mahasiswa</p>
                            <p class="h3 mb-0"><?= $jumlahPeran['mahasiswa'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <p class="text-secondary mb-2">Tim Media</p>
                            <p class="h3 mb-0"><?= $jumlahPeran['media'] ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-4" aria-labelledby="judulFilterPengguna">
                <div class="card-body">
                    <h2 id="judulFilterPengguna" class="h5 mb-3">Cari dan Filter</h2>
                    <form method="get" action="pengguna.php" class="row g-3 align-items-end">
                        <div class="col-12 col-md-7">
                            <label for="cariPengguna" class="form-label">Nama, surel, atau NIM</label>
                            <input class="form-control" id="cariPengguna" name="cari" type="search"
                                value="<?= htmlspecialchars($cari) ?>" maxlength="150" placeholder="Masukkan kata kunci">
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="filterPeran" class="form-label">Peran</label>
                            <select class="form-select" id="filterPeran" name="peran">
                                <option value="" <?= $peranFilter === '' ? 'selected' : '' ?>>Semua</option>
                                <option value="mahasiswa" <?= $peranFilter === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                                <option value="media" <?= $peranFilter === 'media' ? 'selected' : '' ?>>Tim Media</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1" type="submit">Terapkan</button>
                            <a class="btn btn-outline-secondary" href="pengguna.php">Reset</a>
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
                                        $penggunaSendiri = (int) $pengguna['id_pengguna'] === (int) $idSaya;
                                        $labelPeran = $pengguna['peran'] === 'media' ? 'Tim Media' : 'Mahasiswa';
                                        ?>
                                        <tr>
                                            <td><?= $offset + $indeks + 1 ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($pengguna['nama_lengkap']) ?></td>
                                            <td><?= htmlspecialchars($pengguna['surel']) ?></td>
                                            <td><?= $pengguna['nomor_identitas'] !== null && $pengguna['nomor_identitas'] !== ''
                                                ? htmlspecialchars($pengguna['nomor_identitas'])
                                                : '<span class="text-secondary">-</span>' ?></td>
                                            <td>
                                                <span class="badge <?= $pengguna['peran'] === 'media' ? 'text-bg-primary' : 'text-bg-secondary' ?>">
                                                    <?= htmlspecialchars($labelPeran) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($pengguna['dibuat_pada']))) ?></td>
                                            <td class="text-end text-nowrap">
                                                <button class="btn btn-sm btn-outline-primary" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#modalUbahPengguna"
                                                    data-bs-id="<?= (int) $pengguna['id_pengguna'] ?>"
                                                    data-modal-nama_lengkap="<?= htmlspecialchars($pengguna['nama_lengkap']) ?>"
                                                    data-modal-nomor_identitas="<?= htmlspecialchars($pengguna['nomor_identitas'] ?? '') ?>"
                                                    data-modal-surel="<?= htmlspecialchars($pengguna['surel']) ?>"
                                                    data-modal-peran="<?= htmlspecialchars($pengguna['peran']) ?>">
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
                                                        data-bs-message="Akun <?= htmlspecialchars($pengguna['nama_lengkap']) ?> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan."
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
            <form method="post" action="pengguna.php">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalTambah">Tambah Pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi_pengguna" value="tambah">
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf) ?>">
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
            <form method="post" action="pengguna.php">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalUbah">Ubah Pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi_pengguna" value="ubah">
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf) ?>">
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
            <form method="post" action="pengguna.php" data-modal-form>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judulModalHapus" data-modal-title>Hapus akun pengguna</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p data-modal-message class="mb-0">Akun akan dihapus permanen.</p>
                    <input type="hidden" name="aksi_pengguna" value="hapus">
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf) ?>">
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