<?php
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';

if ($_SESSION['peran'] !== 'mahasiswa') {
    header('Location: ../index.php');
    exit;
}
$id_pengguna = (int) $_SESSION['id_pengguna'];

$stmt = $koneksi->prepare("SELECT nama_lengkap, nomor_identitas, surel, dibuat_pada FROM pengguna WHERE id_pengguna = ?");
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$pengguna = $stmt->get_result()->fetch_assoc();

$judulHalaman = 'Profil';
require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <h1 class="rams-page-title">Profil</h1>
            <div class="rams-card p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Nama lengkap</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($pengguna['nama_lengkap']) ?></dd>
                    <dt class="col-sm-3">NIM</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($pengguna['nomor_identitas'] ?? '-') ?></dd>
                    <dt class="col-sm-3">Email</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($pengguna['surel']) ?></dd>
                    <dt class="col-sm-3">Terdaftar sejak</dt>
                    <dd class="col-sm-9 mb-0"><?= date('d/m/Y', strtotime($pengguna['dibuat_pada'])) ?></dd>
                </dl>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
