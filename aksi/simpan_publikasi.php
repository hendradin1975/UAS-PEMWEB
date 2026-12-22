<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../media/pengajuan.php');
    exit;
}

$idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
$media = $_POST['media_publikasi'] ?? '';
$tautan = trim($_POST['tautan_publikasi'] ?? '');
$tanggal = $_POST['tanggal_publikasi'] ?? '';
$idPenerbit = (int) $_SESSION['id_pengguna'];
$urlKembali = '../media/detail_pengajuan.php?id_pengajuan=' . $idPengajuan;

// Periksa token dan isian satu per satu
$tanggalObjek = DateTime::createFromFormat('Y-m-d', $tanggal);
$galat = '';
if (!hash_equals($_SESSION['token_csrf'] ?? '', $_POST['token_csrf'] ?? '') || empty($_POST['token_csrf'])) {
    $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
} elseif (!in_array($media, ['instagram', 'situs_web', 'facebook', 'lainnya'], true)) {
    $galat = 'Pilih media publikasi yang valid.';
} elseif (!filter_var($tautan, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $tautan) || strlen($tautan) > 500) {
    $galat = 'Masukkan URL publikasi HTTP atau HTTPS yang valid (maksimal 500 karakter).';
} elseif (!$tanggalObjek || $tanggalObjek->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) {
    $galat = 'Tanggal publikasi tidak valid.';
}
if ($galat !== '') {
    $_SESSION['pesan_gagal'] = $galat;
    header('Location: ' . $urlKembali);
    exit;
}
$waktuPublikasi = $tanggal . date(' H:i:s');

// Transaksi: publikasi, riwayat, dan status harus tersimpan semua, atau tidak sama sekali
$koneksi->begin_transaction();
try {
    // FOR UPDATE mengunci baris supaya tidak diubah orang lain saat diproses
    $stmt = $koneksi->prepare("SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE");
    $stmt->bind_param('i', $idPengajuan);
    $stmt->execute();
    $pengajuan = $stmt->get_result()->fetch_assoc();

    if (!$pengajuan || $pengajuan['status'] === 'tolak') {
        $koneksi->rollback();
        $_SESSION['pesan_gagal'] = 'Pengajuan tidak ditemukan atau sedang berstatus ditolak.';
    } else {
        $stmt = $koneksi->prepare(
            "INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('iisss', $idPengajuan, $idPenerbit, $media, $tautan, $waktuPublikasi);
        $stmt->execute();

        // Tautan pertama mengubah status menjadi terbit; tautan berikutnya hanya ditambahkan
        if ($pengajuan['status'] === 'terkirim') {
            $stmt = $koneksi->prepare(
                "INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan) VALUES (?, ?, 'terbit')"
            );
            $stmt->bind_param('ii', $idPengajuan, $idPenerbit);
            $stmt->execute();

            $stmt = $koneksi->prepare("UPDATE pengajuan SET status = 'terbit' WHERE id_pengajuan = ?");
            $stmt->bind_param('i', $idPengajuan);
            $stmt->execute();
        }

        $koneksi->commit();
        $_SESSION['pesan_sukses'] = 'Tautan publikasi berhasil disimpan. Pengajuan berstatus terbit.';
    }
} catch (mysqli_sql_exception $exception) {
    $koneksi->rollback();
    error_log('Gagal menyimpan publikasi: ' . $exception->getMessage());
    $_SESSION['pesan_gagal'] = 'Publikasi gagal disimpan. Silakan coba lagi.';
}

header('Location: ' . $urlKembali);
exit;
