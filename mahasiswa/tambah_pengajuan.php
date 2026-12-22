<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 6
$dasar = '../';
require_once __DIR__ . '/../konfigurasi/basis_data.php';
require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
require_once __DIR__ . '/../konfigurasi/aturan_pengajuan.php';

if ($_SESSION['peran'] !== 'mahasiswa') {
    header('Location: ../index.php');
    exit;
}

$p = [];
$aksi = '../aksi/simpan_pengajuan.php';

require_once __DIR__ . '/../komponen/kepala.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../komponen/navigasi.php'; ?>
        <main class="col-md-9 col-lg-10 rams-content">
            <h1 class="rams-page-title">Pengajuan Baru</h1>
            <?php require_once __DIR__ . '/../komponen/pesan.php'; ?>
            <?php require_once __DIR__ . '/_formulir.php'; ?>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/../komponen/kaki.php'; ?>
